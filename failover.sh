#!/bin/bash
# failover.sh file run on my standby machine when Prod goes down.
# It turns the standby into the new Prod backend.

echo "=== 1. Stop copying from Prod and make the database writable ==="
# STOP REPLICA      = stop pulling changes from Prod
# RESET REPLICA ALL = forget Prod, so it doesn't start copying again after a reboot
# read_only = OFF   = let the listener save new data (logins, picks, etc.)
sudo mysql -e "STOP REPLICA; RESET REPLICA ALL; SET GLOBAL read_only = OFF;"

# This line changes the config file too, so read_only stays OFF after a reboot
sudo sed -i 's/read_only = ON/read_only = OFF/' /etc/mysql/mysql.conf.d/z-replication.cnf

echo "=== 2. Start the listeners and the reminder timer ==="
# enable = start on every boot, --now = also start right now
sudo systemctl enable --now db-listener email-listener send-reminders.timer

echo "=== 3. Check that everything is running ==="
systemctl is-active rabbitmq-server db-listener email-listener send-reminders.timer
sudo mysql -e "SELECT @@read_only AS read_only;"

echo "Failover done. Tell the team to set BROKER_HOST = 100.86.179.125"
