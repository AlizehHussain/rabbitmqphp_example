#!/usr/bin/php
<?php
require_once('path.inc');
require_once('get_host_info.inc');
require_once('rabbitMQLib.inc');

function cleanup($temp_folder) {
  // function to remove a directory and all its contents
  // from php cookbook, yes i looked up a book
  $temp_folder = escapeshellarg($temp_folder);
  exec("rm -rf $temp_folder");
}

function doInstallBundle($bundle_path) 
{
  //check if the bundle path given and is valid
  if(empty($bundle_path) || !is_string($bundle_path) || !is_file($bundle_path) ||
  !preg_match('#^/opt/deploy/bundles/[a-zA-Z0-9_-]+-v[0-9]+\.tar\.gz$#', $bundle_path))
  {
    return [
      "success" => false, 
      "message" => "Bundle file not found"
      ];
  }

  //create a temp folder to unpack the bundle (stack overflow 17yrs ago eg)
  //creates a temp folder with a unique name
  $temp_folder = tempnam(sys_get_temp_dir(), "install_");
  //check if the filename was created
  if ($temp_folder === false) {
    return [
      "success" => false, 
      "message" => "Failed to create temporary folder"
    ];
  }
// remove the temp file
  unlink($temp_folder);
  
//check if the temp folder was created
  if(!mkdir($temp_folder)) 
    {
      return [
        "success" => false, 
        "message" => "Failed to create temporary folder"
      ];
    }

  //unpack the bundle
  $command = "tar -xzf " . escapeshellarg($bundle_path) . " -C " . escapeshellarg($temp_folder);
  //execute the command (php manual)
  exec($command, $output, $result_code);
  //check if the execution was even done
  if($result_code !== 0) {
    //remover the temp folder if unpackaging fails
    cleanup($temp_folder);
    return [
      "success" => false, 
      "message" => "Failed to unpack bundle"
    ];
  }

  // read bundle.ini file (php manual)
  $manifest = parse_ini_file($temp_folder . "/bundle.ini", true);
  //check if the file was read
  if($manifest === false) {
    cleanup($temp_folder);
    return [
      "success" => false, 
      "message" => "Failed to read bundle.ini"
    ];

}
  //copy the bundle files
  $files = $manifest['files'] ?? [];
  foreach($files as $source => $destination) 
    {
      $source_path = $temp_folder . "/" . $source;
      //create a dest folder if doesnt exist
      if(!is_dir(dirname($destination))) 
      {
        //check if a recursive directory pathwith permissions 
        if(!mkdir(dirname($destination), 0755, true))
        {
          //clean up if the directory creation fails
          cleanup($temp_folder);
          return [
            "success" => false, 
            "message" => "Failed to create destination directory: " . dirname($destination)
          ];
        }
      }
       //check if the file was copied to dest
  if(!copy($source_path, $destination)) 
    {
      cleanup($temp_folder);
      return [
        "success" => false, 
        "message" => "Failed to copy file: $source"
      ];
    }

  }
  //run the bundle commands
  $commands = $manifest['commands'] ['cmd'] ?? [];

  //loop through commands and execute
  foreach($commands as $cmd )
    {
      $output = [];
      exec($cmd, $output, $result_code);
      //check if the command was executed
      if($result_code !== 0) 
      {
        cleanup($temp_folder);
        return [
          "success" => false, 
          "message" => "Failed to execute command: $cmd"
        ];
      }
    }

    //run services
    $services = $manifest['services'] ['svc'] ?? [];
    //loop through services and start them
    foreach($services as $svc)
      {
        //check if service name is valid
        if(!preg_match('/^[a-zA-Z0-9._@-]+$/', $svc)) 
        {
          cleanup($temp_folder);
          return [
            "success" => false, 
            "message" => "Invalid service name: $svc"
          ];
        }

        //restart the service
        exec("sudo -n systemctl restart " . escapeshellarg($svc), $output, $result_code);
        //check if the service was restarted
        if($result_code !== 0)
          { 
            cleanup($temp_folder);
            return [
              "success" => false, 
              "message" => "Failed to restart service: $svc"
            ];
          }
      }
    //clean up the temp folder
    cleanup($temp_folder);

    return [
      "success" => true, 
      "message" => "Bundle installed successfully"
    ];


 }

function requestProcessor($request)
{
  //check if we got a good request type
  if(!is_array($request) || !isset($request['type']))
  {
    return ["success" => false, "message" => "Invalid request type"];
  }

  echo "Received request". $request['type'] . PHP_EOL;
  try{
      switch ($request['type'])
  {
    case "install_bundle":
      return doInstallBundle($request['bundle_path'] ?? "");
   

    default:
      return [
        "success" => false, 
        "message" => "Unknown request type"];
    
  }
  }
  catch(Throwable $e)
  {
    error_log("Installer listener error: " . $e->getMessage());
    return [
      "success" => false, 
      "message" => "Installer listener error"
      ];

}
}
// start the server
$server = new rabbitMQServer("testRabbitMQ.ini","installerServer");

echo "Installer listener started".PHP_EOL;
$server->process_requests('requestProcessor');

exit();
?>