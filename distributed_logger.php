<?php
//this basically makes a reusable logger that records where a message comes from and publishes it to 'logs.fanout'
require_once __DIR__ . '/get_host_info.inc';

class rabbitMQLogger{
	//grabs the broker settings, exchangename tells rabbitmq what we're gonna do
	private $settings;
	private $exchangeName = 'logs.fanout';

	public function __construct($configFile, $server = 'testServer'){
		//just getting the rabbitmq configurations
		//this part can be done differently but our stuff is hectic rn so if stuff changes we wont have to change this code
		//lowkey might change it up if setting up is annoying
		$config = getHostInfo([$configFile]);

		if (!isset($config[$server])){
			throw new RuntimeException("RabbitMQ config section not found: " . $server);
		}

		$this->settings = $config[$server];
	}

	public function log($level, $message, $component = 'application'){
		//this is the important function
		//acccepts a log level, message, and app component to be recording, ('INFO', 'Prepared 50 events', 'dmz')
		$caller = debug_backtrace(
			DEBUG_BACKTRACE_IGNORE_ARGS,
			1
		)[0] ?? []; //[0] first backtrace entry, [] or just an empty array
		//^ built in php function that provides info about the sequence of functions calls that got it to that point
		//i'm using this to get the source file and line number associated with that call

		$log = [
			'timestamp' => gmdate('c'),
			'level' => strtoupper($level),
			'machine' => gethostname(),
			'component' => $component,
            		'file' => $caller['file'] ?? 'unknown',
            		'line' => $caller['line'] ?? 0,
            		'message' => $message
		];
		//just preparing the connection initialization before the try block
		$connection = null;

		try{
			//using AMQPConnection, part of rabbitmq extension for php, because we need to publish messages instead of receiving or processing them
			//hypothetically i couldve used rabbitmq client instead but im specifically publishing to logs.fanout
			$connection = new AMQPConnection([
				'host' => $this->settings['BROKER_HOST'],
                		'port' => (int) $this->settings['BROKER_PORT'],
                		'login' => $this->settings['USER'],
                		'password' => $this->settings['PASSWORD'],
                		'vhost' => $this->settings['VHOST'],
                		'connect_timeout' => 3,
                		'read_timeout' => 3,
                		'write_timeout' => 3
			]);

			$connection->connect();

			$channel = new AMQPChannel($connection);

			$exchange = new AMQPExchange($channel); //make the path for the message
			$exchange->setName($this->exchangeName); //sets exchange to log.fanout
			$exchange->setType(AMQP_EX_TYPE_FANOUT);
			$exchange->setFlags(AMQP_DURABLE); //makes the exchange survive rabbitmq restart just in case
			$exchange->declareExchange();

			$payload = json_encode($log, JSON_THROW_ON_ERROR);

			//this sends the json log message to the logs.fanout exchange
			//the payload contains the json string containing the log record
			//'' is the routing key
			//AMQP_NOPARAM makes it so i dont have to specify any publish flags
			//delivery mode 2 marks the message as persistent, this combines with durable queues making it OP
			$exchange->publish(
				$payload,
				'',
				AMQP_NOPARAM,
				[
					'content_type' => 'application/json',
					'delivery_mode' => 2
				]
			);

			return true;
		} catch (Throwable $e){
			error_log('Distributed logging messed up: ' . $e->getMessage());
			return false;
		} finally{
			if ($connection !== null && $connection->isConnected()){
				$connection->disconnect();
			}
		}
	}
}
