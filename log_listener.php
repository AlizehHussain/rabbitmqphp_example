<?php

require_once __DIR__ . '/get_host_info.inc';

$config = getHostInfo([__DIR__ . '/testRabbitMQ.ini']);

if (!isset($config['testServer'])){
	die("Missing testServer RabbitMQ config\n");
}

$settings = $config['testServer'];

$environment = getenv('IT490_ENV') ?: 'unknown';

$logDirectory = '/var/log/it490';
$logFile = $logDirectory . '/distributed.log';

$exchangeName = 'logs.fanout';
$queueName = 'it490.logs.central';

if (!is_dir($logDirectory)){
	if (!mkdir($logDirectory, 0750, true) && !is_dir($logDirectory)){
		throw new RuntimeException("Cannot create log dir, yell at nick");
	}
}

$connection = new AMQPConnection([
	'host' => $settings['BROKER_HOST'],
    	'port' => (int) $settings['BROKER_PORT'],
    	'login' => $settings['USER'],
    	'password' => $settings['PASSWORD'],
    	'vhost' => $settings['VHOST']
]);

$connection->connect();

$channel = new AMQPChannel($connection);

$exchange = new AMQPExchange($channel);
$exchange->setName($exchangeName);
$exchange->setType(AMQP_EX_TYPE_FANOUT);
$exchange->setFlags(AMQP_DURABLE);
$exchange->declareExchange();

$queue = new AMQPQueue($channel);
$queue->setName($queueName);
$queue->setFlags(AMQP_DURABLE);
$queue->declareQueue();
$queue->bind($exchangeName, '');

echo "Group distributed logging listener started.\n";
echo "Environment: $environment\n";
echo "Log file: $logFile\n";


$queue->consume(function ($message, $queue) use ($logFile, $environment){
	try{
		$data = json_decode(
			$message->getBody(),
			true,
			512,
			JSON_THROW_ON_ERROR
		);

		if (!is_array($data) || !isset($data['message']) || !is_string($data['message'])){
			//if you get this message thats on you bruh
			throw new UnexpectedValueException('Invalid log message');
		}

		$record = [
			'timestamp' => $data['timestamp'] ?? gmdate('c'),
			'environment' => $environment,
            		'level' => $data['level'] ?? 'INFO',
         		'machine' => $data['machine'] ?? 'unknown',
            		'component' => $data['component'] ?? 'unknown',
            		'file' => $data['file'] ?? 'unknown',
            		'line' => $data['line'] ?? 0,
            		'message' => $data['message'] ?? ''
		];

		$line = json_encode($record, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";

		$bytes = file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);

		if ($bytes === false || $bytes !== strlen($line)){
			throw new RuntimeException('Failed to write log entry');
		}

		$queue->ack($message->getDeliveryTag());
	} catch (JsonException | UnexpectedValueException $e){
		error_log('Invalid log message: ' . $e->getMessage());
		//rejects malformed messages and doesnt requeue them
		$queue->nack($message->getDeliveryTag(), 0);
	} catch (Throwable $e){
		error_log('Group log listener error: ' . $e->getMessage());
		//retry temporary fails, something like a log file write error
		$queue->nack($message->getDeliveryTag(), AMQP_REQUEUE);
		throw $e;
	}
});
