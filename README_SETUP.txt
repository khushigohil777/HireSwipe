HIRESWIPE - UBUNTU LOCAL SETUP
==============================

PROJECT URL:
  http://localhost/hireswipe/
PROJECT DIRECTORY:
  /var/www/html/hireswipe/

1) INSTALL REQUIRED PACKAGES
  sudo apt update
  sudo apt install apache2 mysql-server php libapache2-mod-php php-mysql php-mbstring php-xml php-curl php-zip php-gd unzip -y
  sudo systemctl enable --now apache2
  sudo systemctl enable --now mysql

2) COPY THIS PROJECT
  Extract the ZIP. From the folder containing the extracted "hireswipe" folder, run:
  sudo cp -r hireswipe /var/www/html/
  If /var/www/html/hireswipe already exists, back it up before replacing it.

3) CREATE DATABASE AND A LOCAL DATABASE USER
  sudo mysql
  Then enter these SQL commands in the MySQL prompt:
    CREATE DATABASE IF NOT EXISTS hireswipe CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    CREATE USER IF NOT EXISTS 'hireswipe_user'@'localhost' IDENTIFIED BY 'ChangeThisPassword123!';
    GRANT ALL PRIVILEGES ON hireswipe.* TO 'hireswipe_user'@'localhost';
    FLUSH PRIVILEGES;
    EXIT;

4) IMPORT THE SCHEMA
  cd /var/www/html/hireswipe
  sudo mysql < database/hireswipe_schema.sql
  (The schema file creates/selects the hireswipe database and creates the tables.)

5) CONFIGURATION
  Edit config/config.php and make sure these values match the local database user you created:
    define('BASE_URL', '/hireswipe');
    define('DB_HOST', '127.0.0.1');
    define('DB_NAME', 'hireswipe');
    define('DB_USER', 'hireswipe_user');
    define('DB_PASS', 'ChangeThisPassword123!');
  Change the example password if you choose a different one.

6) ALLOW APACHE TO WRITE UPLOADS
  sudo chown -R www-data:www-data /var/www/html/hireswipe/uploads
  sudo find /var/www/html/hireswipe/uploads -type d -exec chmod 750 {} \;
  sudo find /var/www/html/hireswipe/uploads -type f -exec chmod 640 {} \;

7) TEST
  Open http://localhost/hireswipe/ in your browser.
  Register a test account, sign in, choose a role, and complete onboarding.

FEATURES IN THIS LOCAL STARTER
- Registration and login
- Role selection: job seeker or employer
- Seeker profile, work preferences, photo and PDF CV upload
- Employer company setup and first job
- Job cards, applications, candidate search/invitations, interview scheduling
- Password reset development flow

IMPORTANT LIMITATIONS
- SMS OTP is a placeholder; no real SMS provider is connected.
- Password reset currently uses a development flow; connect an email provider before production.
- This is a starter project. Test all flows locally and add production-grade security, logging,
  rate limits, HTTPS, secure cookie settings, and upload scanning before public deployment.
- MySQL 8.0+ is recommended because the schema uses JSON and CHECK constraints.
