BACKEND (James)

App folder: /home/james/rabbitmqphp_example

Runs: MySQL, RabbitMQ, db_listner.php, emailListener.php, sendReminders.php

VM Specs:
-UTM on MacBook Pro
-CPU 4 vCPUs
-RAM: Dev 3.3 GB, QA/Prod/Standby 2 GB
-Swap: 4 GB
-Storage 60 GB ext4 root filesystem

-DEV-
-Hostname: james-QEMU-Virtual-Machine
-Local IP: 192.168.65.3
-Tailscale IP: 100.67.71.47

-QA-
-Hostname: james-qa
-Local IP: 192.168.65.4
-Tailscale IP: 100.123.59.51

-PROD-
-Hostname: james-prod
-Local IP: 192.168.65.5
-Tailscale IP: 100.110.248.19

-PROD STANDBY (database replica)-
-Hostname: james-standby
-Local IP: 192.168.65.6
-Tailscale IP: 100.86.179.125

OS Versions:
-Ubuntu 26.04.1 LTS
-Kernel: 7.0.0-48-generic
-Architecture: aarch64

Users:
-james
-admin access: sudo
-ssh access: authorized team members using SSH and tailscale
-Repo access
-deploy (for the deployment installer, sudo only for restarting db-listener and email-listener)
-MySQL users: webapp (app), repl (replication)
-RabbitMQ user: test (vhost testHost)

Software to Install:
-Ubuntu Server
-Git
-Open SSH
-Tailscale VPN
-mysql
-rabbitmq server
-PHP CLI
-PHP AMQP
-php-mysql
-Composer (PHPMailer)
-acl
-ufw

Git and application
-Repository: https://github.com/AlizehHussain/rabbitmqphp_example
-Clone the repository into /home/james/rabbitmqphp_example
-Configure each VM's own testRabbitMQ.ini (BROKER_HOST = that VM's Tailscale IP)
-Install PHPMailer in dmz/email with composer
-Gmail settings go in /etc/eventplanner/email.ini (not in git)
-Database password is set with the DB_PASSWORD environment variable (not in git)

RabbitMQ
-Create vhost testHost and user test
-Create testExchange -> testQueue and emailExchange -> emailQueue

MySQL
-Database: webdb
-users table has mfa_code and mfa_expires columns for email MFA
-UserPicks table has reminder_sent column for reminder emails
-Passwords are stored as hashes

systemd
-/etc/systemd/system/db-listener.service
-/etc/systemd/system/email-listener.service
-/etc/systemd/system/send-reminders.service
-/etc/systemd/system/send-reminders.timer (runs every hour)
-Enable: sudo systemctl enable --now db-listener email-listener send-reminders.timer

Database Replication (Prod -> Standby)
-Prod: /etc/mysql/mysql.conf.d/z-replication.cnf (server-id = 1, log_bin on)
-Standby: /etc/mysql/mysql.conf.d/z-replication.cnf (server-id = 2, read_only = ON)
-Create repl user on Prod
-Dump webdb on Prod, load it on Standby, then CHANGE REPLICATION SOURCE and START REPLICA
-Check: SHOW REPLICA STATUS (both Running = Yes)

Distributed logging (Dev)
-distributed_logger.php, log_bootstrap.php, log_listener.php
-db_listner.php sends errors with group_log
-/etc/systemd/system/it490-log-listener.service
-/var/log/it490/distributed.log
-IT490_ENV=dev

Deployment (QA and Prod)
-Installer in /opt/deploy-installer
-/etc/systemd/system/installer-listener.service
-QA section: installerQABackend
-Prod section: installerProdBackend

Clusters
-QA, Prod, and Standby were cloned from Dev
-After cloning: change hostname, new machine-id, reset tailscale, update BROKER_HOST, redo RabbitMQ setup

Firewalls:
22/tcp                     ALLOW       Anywhere
41641/udp                  ALLOW       Anywhere
5672,15672/tcp             ALLOW       teammates in the same cluster only
3306/tcp (Prod only)       ALLOW       100.86.179.125 (standby)
Other clusters' IPs        DENY        (cluster isolation)
-tailscale set --netfilter-mode=nodivert

Backups (config_backups folder)
-systemd service files
-z-replication.cnf
-ufw rules
-testRabbitMQ.ini template
-webdb schema (no data)
-Passwords are not backed up
