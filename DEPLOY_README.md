**Deploy Server Documentation**
Owner: Alizeh Hussain

Overview:
The deploy server is only to be used to reserve version numbers, store bundle archives , records each bundle status (new, passed, failed) which ensures that the deployment guards are and tell the qa and prod installer's machines what to install

**VM specs and OS**
- Hostname: deploy
- Tailscale IP: 100.94.129.76
- Github repo: https://github.com/AlizehHussain/rabbitmqphp_example (branch deployment)
- Hypervisor: Oracle VirtualBox Manager
- CPU: 2 cores, Intel Core i5-8365U @ 1.60 GHz
- RAM: 10 GiB
- Disk: 30 GB
- OS: Ubuntu 26.04.1 LTS

**Users and Permissions**
- alizeh : sudo, installers use key only ssh
- deploymquser: password from local rabbit mq config file
- deploy: mysql user - password in etc/deploy/deploy.env
- deploy : on qa, prod  machine as well (sudo permission on each machine)
- /home/alizeh/.ssh/authorized_keys: hold public keys of all the machines( dev, qa, prod for each layer frontend, backend, dmz)
- sudo rules: /etc/sudoers.d/installer has alizeh ALL=(root) NOPASSWD: /usr/bin/systemctl restart apache2

**Software to install**
- php cli with amqp extension adn mysql extension
- rabbitmq serveer
- mysql server
- git
- acl
- tailscale
- opemssh-server

  **Software to configure**
  
  Rabbitmq:
  - vhost: deploy
  - user: deploymquser
  - exchange: testExchange
  - queue: testQueue
  - installer queues for each layer and section with their own exchange : installQAFrontendQueue, installQADMZQueue, installQABackendQueue, installProdFrontendQueue, installProdDMZQueue, installProdBackendQueue
  - config file: testRabbitMQ.ini (queue, exchange, user, password, ip goes here)

  MySQL:
  - Database: deploy
  - Table: Versions
  - columns: bundle_name (primary key), version_num (primary key), status (new,passed,failed), disk_loc (null until registered; path of archive /opt/deploy/bundles/)

  Environment file:
  /etc/deploy/deploy.env has DB_HOST, DB_NAME, DB_USERc, DB_PASSWORD (chmod 600)

  Directories:
- /opt/deploy/bundles/: bundles saved here ( bundle-versionNum.tar.gz) (chmod 755). Use scp using deploy_upload key. Insatllers get the deploy_fetch key
- /home/alizeh/git/rabbitmqphp_example: repo being cloned for deploying and installing
- /opt/deploy-insatller: only on qa and prod

systemd services:
- deploy-listener.service runs deploy listener:
  User=alizeh
  Restart=always
  RestartSec=5
  EnvironmentFile=/etc/deploy/deploy.env
- insstaller-listenser.service runs installer listener
  same thing as deploy listener and
  DEPLOY_HOST=localhost
  DEPLOY_USER=alizeh
  DEPLOY_KEY=/home/alizeh/.ssh/deploy_fetch

  **Steps to recreate**
  1.  Create the VM, install Ubuntu, join Tailscale.
  2.  Create users alizeh and deploy (on qa and prod only); add the teammates’ public keys to authorized_keys.
  3.  Install the packages from software to install section.
  4.  Create the RabbitMQ vhost deploy and the user deploymquser. set permissions.
  5.  Create the MySQL database deploy, the user and the Versions table.
  6.  Create /etc/deploy/deploy.env (root, mode 600).
  7.  Create /opt/deploy/bundles/ with ACLs for the alizeh user (755 )
  8.  Clone the repo (branch deployment) and create the local testRabbitMQ.ini 
  9.  Install the two unit files, then sudo systemctl daemon-reload and sudo systemctl enable --now deploy-listner.service.
  10.  Verify with the checks below
      - systemctl is-active deploy-listner.service
      - sudo rabbitmqctl list_queues -p deploy name consumers messages_ready messages_unacknowledged
  
