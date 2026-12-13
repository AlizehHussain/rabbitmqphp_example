<?php
require_once('path.inc');
require_once('get_host_info.inc');
require_once("rabbitMQLib.inc");

// read the bundle name and folder from cli
if ($argc < 3)
    {
        echo "Please use this format: php build_bundle.php <bundle_name> <bundle_folder>\n";
        exit;
    }
//assigning cli aruments
$bundle_name = $argv[1];
$bundle_folder = $argv[2];

// check the name is valid pattern
if(empty($bundle_name) || 
    !is_string($bundle_name) || strlen($bundle_name) > 255 ||
    !preg_match ('/^[a-zA-Z0-9_-]+$/', $bundle_name))
    {
        echo "Invalid bundle name\n";
        exit;
    }

// check the folder exists and  has bundle.ini
if(!is_dir($bundle_folder) || !is_file($bundle_folder . "/bundle.ini"))
    {
        echo "Bundle folder does not exist or bundle.ini is missing\n";
        exit;
    }

// convert folder path into absolute path to be used by tar
$bundle_folder = realpath($bundle_folder);

// connection to deploy server via rabbitmq and getting the appropriate section
$deploy_section = getenv("DEPLOY_SECTION") ?: "testServer";
$client = new rabbitMQClient("testRabbitMQ.ini",$deploy_section);
// request of reserving version & bundle name
$request = array();
$request['type'] = "reserve_version";
$request['bundle_name'] = $bundle_name;

// sending the request and getting the response
$response = $client->send_request($request);

// check if the response is successful and  is an array
if(!is_array($response) || !isset($response['success']) || $response['success'] !== true)
    {
        echo ($response['message'] ?? "Failed to reserve version") . "\n";
        exit(1);
    }

//get teh version num and print it
$version_num = $response['version_num'];
echo "Reserved version number: $version_num\n";

// creating a tar file name 
$tar_file = $bundle_name . "-v" . $version_num . ".tar.gz";
//assigning a temp path to the tar file
$tar_path = "/tmp/" . $tar_file;
// create the command to create and compress and save archive
//escapeshellarg to pass a string such as the file path to shell command safely
$command = "tar -czf " . escapeshellarg($tar_path) . " -C " . escapeshellarg($bundle_folder) . " .";

//execute the command (php manual)
exec($command, $output, $result_code);
//check if the execution was even done 
if($result_code !== 0)
    {
        echo "Failed to create tar file\n";
        exit(1);
    }

//get the deploy server connection details
$deploy_host = getenv("DEPLOY_HOST") ?: "100.94.129.76";
$deploy_user = getenv("DEPLOY_USER") ?: "alizeh";
$deploy_key = getenv("DEPLOY_KEY") ?: "/home/alizeh/.ssh/deploy_fetch";

//buid remote path
$remote_file = $deploy_user . "@" . $deploy_host . ":/opt/deploy/bundles/";

  //upload tar file to deploy server using scp
  $command = "scp -i " . escapeshellarg($deploy_key) . " -o BatchMode=yes " . " -o ConnectTimeout=10 " .
  escapeshellarg($tar_path) . " " . escapeshellarg($remote_file);

  exec($command, $output, $result_code);

  //checl if it was uploaded
  if($result_code !== 0)
    {
        unlink($tar_path);
        echo "Failed to upload bundle\n";
        exit(1);
        
    }
    //delete tmp file
    unlink($tar_path);

// else build the path in the deploy folder to move the tar file into it
$path = "/opt/deploy/bundles/". $tar_file;
// print the final path 
echo "Bundle created successfully at: $path\n";

$request['type'] = "register_bundle";
$request['version_num'] = $version_num;

// sending the request and getting the response
$response = $client->send_request($request);

// check if the response is successful and  is an array
if(!is_array($response) || !isset($response['success']) || $response['success'] !== true)
    {
        echo ($response['message'] ?? "Failed to register bundle") . "\n";
        exit(1);
    }

// bundle susccessfully registered if no errors
echo "Bundle registered successfully\n";
?>