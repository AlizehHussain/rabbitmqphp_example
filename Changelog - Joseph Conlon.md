Joseph Conlon  
IT490  
12/16/2026  
**Changelog**

**VM Specs-**

|  | Dev | QA | Prod |
| :---: | :---: | :---: | :---: |
| VM Name | 490TR Dev | 490TR QA | 490TR Prod |
| Hostname | 490TR | joseph-qa | joseph-prod |
| Tailscale IP | 100.80.126.18 | 100.100.106.24 | 100.119.71.47 |

**OS version-**  
Ubuntu 26.04 on Dev, QA, and Prod machines

**Users-**   
 **vboxuser** was the admin account for every machine and **deploy** was created on Prod and QA machines. deploy is only able to run sudo systemctl restart apache2. 

**Permissions-**  
The /var/www/webservice is able to be accessed by deploy and vboxuser, using mode 775\. This allows for the installer and apache2 to read from our site files

**Software-**  
The software needed to run the site is Tailscale, apache2, php, AMQP libraries, MySQLi, git, and command packages like curl.

**Software Configs-**

|  | Directory | Details |
| :---: | :---: | :---: |
| Apache site | /etc/apache2/sites-enabled/002-webservice.conf | Port number (8080), Site files path /var/www/webservice |
| Sudo rule | /etc/sudoers.d/deploy | Restarts apache2 for deploy user |
| Installer and config | /opt/deploy-installer, /opt/deploy-installer/testRabbitMQ.ini | Deployment broker creds stored here |
| Site broker config | /var/www/webservice/testRabbitMQ.ini | Configuration for reaching backend |
| DB settings | env variables | Variables for DB\_HOST, DB\_USER, DB\_PASSWORD, DB\_NAME, DB\_PORT, read by db\_connection.php |

**Build from Scratch-**  
Make sure you can join Tailscale and accept a tailscale link from deploy’s VM to grant access. Ping the different machines on cluster and deployment afterwards. Make sure deployment has your ssh key.

Make sure ports listed below are usable:

- 8080  
- 5672  
- 22  
- 3306