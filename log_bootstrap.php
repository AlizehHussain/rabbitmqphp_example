<?php

require_once __DIR__ . '/distributed_logger.php';

$groupLogger = null;
$groupLoggingActive = false;

try{
	$groupLogger = new rabbitMQLogger(
		__DIR__ . '/testRabbitMQ.ini',
		'testServer'
	);
} catch (Throwable $e){
	error_log('Group logger initialization failed: ' . $e->getMessage());
}

function group_log($level, $message, $component = 'application'){
	global $groupLogger, $groupLoggingActive;

	if ($groupLoggingActive){
		return false;
	}

	if ($groupLogger === null){
		return false;
	}

	$groupLoggingActive = true;

	try{
		return $groupLogger->log($level, $message, $component);
	} catch (Throwable $e){
		error_log('Group logging error: ' . $e->getMessage());

		return false;
	} finally{
		$groupLoggingActive = false;
	}
}

set_error_handler(function ($severity, $message, $file, $line){
	if(!(error_reporting() & $severity)){
		return false;
	}

	$details = $message . ' in ' . $file . ':' . $line;

	group_log('WARNING', $details, 'php');

	return false;
});

set_exception_handler(function ($exception){
	$details = get_class($exception) . ': ' .
		$exception->getMessage() . ' in ' .
        	$exception->getFile() . ':' .
        	$exception->getLine();

	group_log('ERROR', $details, 'php');

	error_log($details);
});

register_shutdown_function(function () {
	$error = error_get_last();

	if ($error === null){
		return;
	}

	$fatalTypes = [
		E_ERROR,
		E_PARSE,
		E_CORE_ERROR,
		E_COMPILE_ERROR,
		E_USER_ERROR
	];

	if (!in_array($error['type'], $fatalTypes, true)){
		return;
	}

	$details = $error['message'] . ' in ' . $error['file'] . ':' . $error['line'];

	group_log('CRITICAL', $details, 'php');
});
