THIS IS HOW DMZ WORKS

GO TO ./git/rabbitmqphp_example/dmz/scripts

THERE SHOULD BE 2 FILES: publish_events.php, update_events.sh

THESE FILES SHOULD BE CRONTABBED

check crontab -e 

0 */6 * * * ( /home/nickd1019/git/rabbitmqphp_example/dmz/scripts/update_events.sh && /usr/bin/php /home/nickd1019/git/rabbitmqphp_example/dmz/scripts/publish_events.php; ) >> /opt/eventplanner/cron.log 2>&1

TWO FILES RAN AUTOMATICALLY TO GRAB EVENTS AND PUBLISH THEM

that is all.

VM Specs:
-VMware Workstation Pro
-CPU 2vCPUs (Intel Core Ultra 7 258V host processor)
-RAM 5.2 GB
-Swap: 3.3 GB
-Storage 20 GB ext4 root filesystem

-DEV-
-NAT IP: 192.168.130.128
-Default Gateway: 192.168.130.2
-Tailscale IP: 100.115.233.121

-QA-
-NAT IP: 192.168.130.129
-VMnet2 IP: 192.168.140.128
-Tailscale IP: 100.73.166.77

-PROD-
-NAT IP: 192.168.130.130
-VMnet2 IP: 192.168.150.10
-Tailscale IP: 100.71.76.5

OS Versions:
-Ubuntu 26.04 LTS (Resolute Raccoon)
-Kernel: 7.0.0-43-generic
-Architecture: x86-64

Users:
-nickd1019
-admin access: sudo
-ssh access: authorized team members using SSH and tailscale
-Repo access

Software to Install:
-Ubuntu Server
-Git
-Open SSH
-Tailscale VPN
-PHP CLI
-PHP AMQP
-Apache2
-rabbitmq server
-mysql
-php-mysql
-ufw

Git and application
-Repository: https://github.com/AlizehHussain/rabbitmqphp_example
-Configure Git SSH authentication.
-Clone the application repository.
-Use the correct branch for each environment.
-Configure each VM's own testRabbitMQ.ini.
-Back up configuration templates without exposing passwords.

RabbitMQ
-Configure RabbitMQ broker hostname, port, users, passwords, and virtual hosts.
-Configure application exchanges and queues.
-Configure the logging exchange logs.fanout.
-Configure logging queues and bindings.
-Use separate queues if multiple machines need independent copies of each log.
-Back up RabbitMQ definitions (users, virtual hosts, permissions, exchanges, queues, and bindings) without including plaintext credentials.

Distributed logging
-distributed_logger.php — creates and publishes JSON logs.
-log_bootstrap.php — initializes the logger and captures PHP errors.
-log_listener.php — consumes and stores log messages.
-/etc/systemd/system/it490-log-listener.service — starts and maintains the listener.
-/var/log/it490/distributed.log — stores local distributed logs.
-Configure IT490_ENV=dev, qa, or prod.
-Back up the systemd service file and logging scripts.

Apache2
-Configure the application website and document root.
-Configure virtual hosts under /etc/apache2/sites-available/.
-Enable the required site and PHP support.
-Back up Apache site configurations and any custom modules/settings.

DMZ event ingestion
-Configure update_events.sh and update_events.php.
-Configure Ticketmaster API access.
-Configure publish_events.php.
-Configure cron to update event data periodically.
-Store fetched events in events.json.
-Back up cron schedules, scripts, and API configuration templates.

Firewalls Devs:
22/tcp on tailscale0       ALLOW       Anywhere                  
5672/tcp on tailscale0     ALLOW       100.81.20.105             
5672/tcp on tailscale0     ALLOW       100.80.126.18             
22/tcp (v6) on tailscale0  ALLOW       Anywhere (v6) 


