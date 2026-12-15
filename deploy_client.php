#!/usr/bin/php
<?php
require_once('path.inc');
require_once('get_host_info.inc');
require_once('rabbitMQLib.inc');

//get the action from cli
$action = $argv[1] ?? "";

//check if its deploy
if ($action == "deploy")
  {
    //check if all the arguments were present
    if($argc !=6)
      {
        echo "Please use this format: php deploy_client.php deploy <bundle_name> <version_num> <env> <layer> \n";
        exit(1);
      }
  //build request using cli arg
  $request = array();
  $request['type'] = "deploy_bundle";
  $request['bundle_name'] = $argv[2];
  $request['version_num'] = $argv[3];
  $request['env'] = $argv[4];
  $request['layer'] = $argv[5];
  }
//check if its rollback
  elseif ($action == "rollback") 
  {
    if ($argc != 5)
      {
        echo "Please use this format: php deploy_client.php rollback <bundle_name> <env> <layer>\n";
        exit(1);

      }
      $request = array();
      $request['type'] = "rollback";
      $request['bundle_name'] = $argv[2];
      $request['env'] = $argv[3];
      $request['layer'] = $argv[4];
  }
//check if its sets status
  elseif ($action == "status") 
  {
    if ($argc != 5)
      {
        echo "Please use this format: php deploy_client.php status <bundle_name> <version_num> <status>\n";
        exit(1);

      }
      $request = array();
      $request['type'] = "set_status";
      $request['bundle_name'] = $argv[2];
      $request['version_num'] = $argv[3];
      $request['status'] = $argv[4];
  }

  else 
    //any other action
  {
    echo "Please use this format:\n";
    echo "php deploy_client.php deploy <bundle_name> <version_num> <env> <layer>\n";
    echo "php deploy_client.php rollback <bundle_name> <env> <layer>\n";
    echo "php deploy_client.php status <bundle_name> <version_num> <status>\n";
    exit(1);


  }

//connect to deployment server
$deploy_section = getenv("DEPLOY_SECTION") ?: "testServer";
$client = new rabbitMQClient("testRabbitMQ.ini", $deploy_section);
$response = $client->send_request($request);
//$response = $client->publish($request);

echo "client received response: ".PHP_EOL;
print_r($response);
?>

