#!/usr/bin/php
<?php
require_once('path.inc');
require_once('get_host_info.inc');
require_once('rabbitMQLib.inc');


function getConnection(){
	require('db_connection.php');

	if (!isset($connection) || !($connection instanceof mysqli)){
		throw new Exception("Database cannot connect");
	}

	return $connection;
}

function doReserveVersion($bundle_name)
{
 //get teh bundle name from request & check if its valid
 if(empty($bundle_name) || 
    !is_string($bundle_name) || strlen($bundle_name) > 255 ||
    !preg_match ('/^[a-zA-Z0-9_-]+$/', $bundle_name))
    {
    return[
      "success" => false, 
      "message" => "Invalid bundle name"
      ];
      }

    try{

    // connect to database
      $connection = getConnection();
      // transaction so the entire batch fails or succeeds
      $connection->begin_transaction();

//get the highest version num for this bundle
      $stmt = $connection->prepare(
        "SELECT version_num
        FROM Versions
        WHERE bundle_name = ?
        ORDER BY version_num DESC
        LIMIT 1
        FOR UPDATE"
      );

      //bind parameters
      $stmt->bind_param("s", $bundle_name);
      //execute
      $stmt->execute();
      //bind result
      $stmt->bind_result($highest_version);

      // next version num calculation
      if($stmt->fetch()) 
        {
          $version_num = $highest_version + 1;
        }
      else {
        $version_num = 1;
      }

      //close the stmt
      $stmt->close();

      //insert new version into database
      $stmt = $connection->prepare(
        "INSERT INTO Versions (bundle_name, version_num)
        VALUES (?, ?)"
      );

      //bind parameters
      $stmt->bind_param("si", $bundle_name, $version_num);
      //execute
      $stmt->execute();
      //close the stmt
      $stmt->close();

      // transaction commitment
      $connection->commit();

      return [
        "success" => true,
        "version_num" => $version_num,
        "message" => "Version reserved successfully"
      ];

    }
    catch(Throwable $e)
    {
      // rollback error transaction
      if (isset($connection)) 
      {
        $connection->rollback();
      }
//log errors
      error_log("Transaction rolled back due to error: " . $e->getMessage());

      return [
        "success" => false,
        "message" => "Error reserving version" 
      ];
    }

}

function doSetStatus($bundle_name, $version_num, $status)
{
   //get teh bundle name from request & check if its valid, not empty,
   //not longer than 255 char and matches regex
    if(empty($bundle_name) || 
    !is_string($bundle_name) || strlen($bundle_name) > 255 ||
    !preg_match ('/^[a-zA-Z0-9_-]+$/', $bundle_name))
    {
    return[
      "success" => false, 
      "message" => "Invalid bundle name"
      ];
      }
    // check if the version num is a number, int and greater than 0
    if(!is_numeric($version_num) || $version_num != (int)$version_num ||
        $version_num <=0) 
      {
        return [
          "success" => false, 
          "message" => "Invalid version number"
        ];
      }

      //check the status only includes passed or failed
      if($status !== "new" &&$status !== "passed" && $status !== "failed")
      {
        return [
          "success" => false, 
          "message" => "Invalid status"
        ];
      }
    try{

    // connect to database
      $connection = getConnection();
      // transaction so the entire batch fails or succeeds
      $connection->begin_transaction();

//get the = version num for this bundle
      $stmt = $connection->prepare(
        "SELECT version_num
        FROM Versions
        WHERE bundle_name = ? AND version_num = ?
        FOR UPDATE"
      );

      //bind parameters
      $stmt->bind_param("si", $bundle_name, $version_num);
      //execute
      $stmt->execute();
      //store result
      $stmt->store_result();

      // ncheck is the version exists for the bundle
      if($stmt->num_rows == 0) 
        {
          $stmt->close();
          $connection->rollback();

          return [
            "success" => false,
            "message" => "Version does not exist for the bundle"
          ];
        }

        $stmt->close();

        // if ther version existss then update thes status bro
      $stmt = $connection->prepare(
        "UPDATE Versions
        SET status = ?
        WHERE bundle_name = ? AND version_num = ?"
      );

      // bind it 
      $stmt->bind_param("ssi", $status, $bundle_name, $version_num);
      //execute
      $stmt->execute();
      $stmt->close();

      //commit the transaction
      $connection->commit();

      return [
        "success" => true,
        "message" => "Status updated successfully"
      ];

    }
    catch(Throwable $e)
    {
      // rollback error transaction
      if (isset($connection)) 
      {
        $connection->rollback();
      }
//log errors
      error_log("Transaction rolled back due to error: " . $e->getMessage());

      return [
        "success" => false,
        "message" => "Error updating status forS version" 
      ];
    }
  
}

function doRegisterBundle($bundle_name, $version_num)
{
  //get teh bundle name from request & check if its valid, not empty,
   //not longer than 255 char and matches regex
    if(empty($bundle_name) || 
    !is_string($bundle_name) || strlen($bundle_name) > 255 ||
    !preg_match ('/^[a-zA-Z0-9_-]+$/', $bundle_name))
    {
    return[
      "success" => false, 
      "message" => "Invalid bundle name"
      ];
      }
    // check if the version num is a number, int and greater than 0
    if(!is_numeric($version_num) || $version_num != (int)$version_num ||
        $version_num <=0) 
      {
        return [
          "success" => false, 
          "message" => "Invalid version number"
        ];
      }

    // creating a tar file name 
    $tar_file = $bundle_name . "-v" . $version_num . ".tar.gz";
    //build the path in the deploy folder to move the tar file into it
    $disk_location = "/opt/deploy/bundles/". $tar_file;

    //check if the file exists there (php manual & stack overflow)
    if(!is_file($disk_location))
    {
      return [
        "success" => false, 
        "message" => "Bundle file does not exist"
      ];
    }

    try{

    // connect to database
      $connection = getConnection();
      // transaction so the entire batch fails or succeeds
      $connection->begin_transaction();

//get the = version num for this bundle
      $stmt = $connection->prepare(
        "SELECT version_num
        FROM Versions
        WHERE bundle_name = ? AND version_num = ?
        FOR UPDATE"
      );

      //bind parameters
      $stmt->bind_param("si", $bundle_name, $version_num);
      //execute
      $stmt->execute();
      //store result
      $stmt->store_result();

      // ncheck is the version exists for the bundle
      if($stmt->num_rows == 0) 
        {
          $stmt->close();
          $connection->rollback();

          return [
            "success" => false,
            "message" => "Version does not exist for the bundle"
          ];
        }

        $stmt->close();

        // if ther version existss then update thes disk location
      $stmt = $connection->prepare(
        "UPDATE Versions
        SET disk_loc = ?
        WHERE bundle_name = ? AND version_num = ?"
      );

      // bind it 
      $stmt->bind_param("ssi", $disk_location, $bundle_name, $version_num);
      //execute
      $stmt->execute();
      $stmt->close();

      //commit the transaction
      $connection->commit();

      return [
        "success" => true,
        "message" => "Disk location updated successfully"
      ];

    }
    catch(Throwable $e)
    {
      // rollback error transaction
      if (isset($connection)) 
      {
        $connection->rollback();
      }
//log errors
      error_log("Transaction rolled back due to error: " . $e->getMessage());

      return [
        "success" => false,
        "message" => "Error updating disk location for version" 
      ];
    }
}

//check to see if bundle status is allowed for the diff env
function checkGuard($status, $env)
{
  //no failed bundles allowed 
  if ($status === "failed") 
  {
    return [
      "success" => false, 
      "message" => "Failed bundles cannot be deployed"
    ];
  }
  //allow new and passed bundles in qa
  if ($env === "qa" && ($status === "new" || $status === "passed")) 
  {
    return [
      "success" => true, 
      "message" => "Bundle can be deployed to QA"
    ];
  }
  //allow only passed bundles in prod
  if ($env === "prod" && $status === "passed")
  {
    return [
      "success" => true, 
      "message" => "Bundle can be deployed to Prod"
    ];
    }
    //reject all other options
    return [
      "success" => false, 
      "message" => "Bundle cannot be deployed to $env"
    ];
}

//
function doDeployBundle($bundle_name, $version_num, $env, $layer)
{
  //get teh bundle name from request & check if its valid, not empty,
   //not longer than 255 char and matches regex
    if(empty($bundle_name) || 
    !is_string($bundle_name) || strlen($bundle_name) > 255 ||
    !preg_match ('/^[a-zA-Z0-9_-]+$/', $bundle_name))
    {
    return[
      "success" => false, 
      "message" => "Invalid bundle name"
      ];
      }
    // check if the version num is a number, int and greater than 0
    if(!is_numeric($version_num) || $version_num != (int)$version_num ||
        $version_num <=0) 
      {
        return [
          "success" => false, 
          "message" => "Invalid version number"
        ];
      }
    //check env is either qa or prod
    if($env !== "qa" && $env !== "prod")
    {
      return [
        "success" => false, 
        "message" => "Invalid environment"
      ];
    }
    $conn = getConnection();
    //get the status and location of the bundle 
    $stmt = $conn->prepare(
      "SELECT status, disk_loc
      FROM Versions
      WHERE bundle_name = ? AND version_num = ?"
    );
    $stmt->bind_param("si", $bundle_name, $version_num);
    $stmt->execute();
    $stmt->bind_result($status, $disk_loc);
    //checl version exists
    if(!$stmt->fetch())
    {
      $stmt->close();
      return [
        "success" => false, 
        "message" => "Bundle version not found"
      ];
    }
    $stmt->close();

    //check if bundle is registered and has a disk location
    if($disk_loc === null) 
      {
        return [
          "success" => false, 
          "message" => "Bundle version is not registered"
        ];
      }

    //check if bundle can be deployed
    $guard_result = checkGuard($status, $env);
    if(!$guard_result['success'])
    {
      return $guard_result;
    }

    //send installer request
    $request = [
      "type" => "install_bundle",
      "bundle_path" => $disk_loc
    ];

    $installer_section = getInstallerSection($env, $layer);
    if($installer_section === null)
    {
      return [
        "success" => false,
        "message" => "Invalid environment/layer combination"
      ];
    }

    //retuen the installer response to the deploy listener
    $client = new rabbitMQClient("testRabbitMQ.ini", $installer_section);
    $response = $client->send_request($request);
    return $response; 
}

function doRollBack($bundle_name, $env, $layer)
{
  //check bundle name is valid
  if(empty($bundle_name) ||
    !is_string($bundle_name) || strlen($bundle_name) > 255 ||
    !preg_match ('/^[a-zA-Z0-9_-]+$/', $bundle_name))
  {
    return [
      "success" => false, 
      "message" => "Invalid bundle name"
    ];  
  }
    //check env is either qa or prod
    if($env !== "qa" && $env !== "prod")
    {
      return [
        "success" => false, 
        "message" => "Invalid environment"
      ];
    } 

    try {
      // connect to database
      $conn = getConnection();
      // get the highest version
      $stmt = $conn->prepare(
        "SELECT MAX(version_num)
        FROM Versions 
        WHERE bundle_name = ? AND status = 'passed' AND disk_loc IS NOT NULL"
      );
      //bind, execute, and fetch the result
      $stmt->bind_param("s", $bundle_name);
      $stmt->execute();
      $stmt->bind_result($highest_version);
      $stmt->fetch();
      $stmt->close();

      //check if the version is passed
      if($highest_version === null) 
      {
        return [
          "success" => false, 
          "message" => "No passed version found to rollback to"
        ];
      } 
      //deploy the highest passed version
      return doDeployBundle($bundle_name, $highest_version, $env, $layer);
    }
    catch(Throwable $e)
    {
      error_log("Rollback error: " . $e->getMessage());
      return [
        "success" => false, 
        "message" => "Rollback error"
      ];
    }
}

 function getInstallerSection ($env, $layer)
 {
  //check if the env and layer are valid strings
  if(!is_string($env) || !is_string($layer) || empty($env) || empty($layer))
  {
    return null;
  }
  // check from the list of env and layer combo
  $sections = [
    "qa" => [
    "frontend" => "installerQAFrontend",
    "dmz" => "installerQADMZ",
    "backend" => "installerQABackend"
    ],
    "prod" => [
    "frontend" => "installerProdFrontend",
    "dmz" => "installerProdDMZ",
    "backend" => "installerProdBackend"    
  ]
  ];

  //check if the combo even exists
  if(!isset($sections[$env][$layer]))
    {
      return null;
    }

  return $sections[$env][$layer];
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
    case "reserve_version":
      return doReserveVersion($request['bundle_name'] ?? "");
    case "set_status":
      return doSetStatus($request['bundle_name'] ??  "", $request['version_num'] ?? "",
      $request['status'] ?? "");
    case "register_bundle":
      return doRegisterBundle($request['bundle_name'] ??  "", $request['version_num'] ?? "",
      $request['disk_location'] ?? "");
    case "deploy_bundle":
      return doDeployBundle($request['bundle_name'] ??  "", $request['version_num'] ?? "", 
      $request['env'] ?? "", $request['layer'] ?? "");
    case "rollback":
      return doRollBack($request['bundle_name'] ??  "", $request['env'] ?? "", $request['layer'] ?? "");


    default:
      return [
        "success" => false, 
        "message" => "Unknown request type"];
    
  }
  }
  catch(Throwable $e)
  {
    error_log("Deploy listener error: " . $e->getMessage());
    return [
      "success" => false, 
      "message" => "Deploy listener error"
      ];

}
}
// start the server
$server = new rabbitMQServer("testRabbitMQ.ini","testServer");

echo "Deploy listener started".PHP_EOL;
$server->process_requests('requestProcessor');

exit();
?>