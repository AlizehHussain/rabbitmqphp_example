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
    !preg_match ('/^[a-zA-Z0-9_-]+$/D', $bundle_name))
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

      error_log("Transaction rolled back due to error: " . $e->getMessage());

      return [
        "success" => false,
        "message" => "Error reserving version" 
      ];
    }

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