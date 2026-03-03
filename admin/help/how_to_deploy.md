# Deployment Guide for Satvarth

This guide outlines the steps required to deploy the Satvarth application from a local development environment (e.g., XAMPP) to a production server.

## 1. Prerequisites
Before deploying, ensure you have the following:
*   A production server (e.g., VPS, Dedicated Server, or Cloud hosting like AWS, DigitalOcean) with a LAMP/LEMP stack (Linux, Apache/Nginx, MySQL/MariaDB, PHP).
*   Domain name pointing to your server's IP address.
*   SSL Certificate (e.g., Let's Encrypt) installed for HTTPS.
*   Access to the server via SSH.
*   FTP/SFTP client or version control (Git) for transferring files.

## 2. Prepare the Application for Production
1.  **Environment Variables/Configuration:**
    *   Locate your database configuration file (e.g., `admin/config.php`).
    *   Update the database credentials (host, username, password, database name) to match your production database server.
    *   Update any API keys, SMTP credentials, or third-party service URLs to their production equivalents.
    *   *Security Note:* Ensure configuration files are not publicly accessible.
2.  **Error Reporting:**
    *   In your production environment, disable the display of PHP errors to prevent sensitive information disclosure.
    *   Set `display_errors = Off` in your `php.ini` or add `ini_set('display_errors', 0);` and `error_reporting(0);` at the entry points of your application.
    *   Log errors to a file instead.
3.  **Optimize Assets:**
    *   Minify CSS and JavaScript files to reduce load times.
    *   Optimize images for web without losing significant quality.

## 3. Database Migration
1.  **Export Local Database:**
    *   Use phpMyAdmin or the `mysqldump` command-line tool to export your local database to a `.sql` file.
    *   Example: `mysqldump -u local_user -p local_db > satvarth_db.sql`
2.  **Create Production Database:**
    *   On your production server, create a new database and a dedicated user with strong credentials. Grant the user privileges only for that specific database.
3.  **Import Database:**
    *   Import the exported `.sql` file into the new production database using phpMyAdmin or the mysql command-line tool.
    *   Example: `mysql -u prod_user -p prod_db < satvarth_db.sql`

## 4. Transfer Files
Choose one of the following methods to transfer your application files (`c:\xampp\htdocs\satvarth\*`) to the production server:

*   **Method A: FTP/SFTP (Easier, but slower)**
    *   Use a client like FileZilla to connect to your server.
    *   Upload all files and directories to the web document root (e.g., `/var/www/html/satvarth` or `/var/www/yourdomain.com/public_html`).
*   **Method B: Git (Recommended for version control)**
    *   Ensure your code is pushed to a remote repository (e.g., GitHub, GitLab).
    *   SSH into your production server.
    *   Clone or pull the repository into the web document root.

## 5. Server Configuration & Permissions
1.  **Directory Permissions:**
    *   Ensure the web server user (e.g., `www-data` on Apache/Ubuntu) has appropriate read permissions for the application files.
    *   Directories that require uploads (e.g., `images/profiles/`, `uploads/`) must be writable by the web server user. Fix permissions using:
        *   `sudo chown -R www-data:www-data /var/www/html/satvarth`
        *   `sudo find /var/www/html/satvarth -type f -exec chmod 644 {} \;`
        *   `sudo find /var/www/html/satvarth -type d -exec chmod 755 {} \;`
        *   `sudo chmod -R 775 /var/www/html/satvarth/images/profiles/` (Example for an upload directory)
2.  **Web Server Configuration (Apache Example):**
    *   Create a virtual host file for your domain.
    *   Ensure the `DocumentRoot` points to the correct directory.
    *   Enable the `mod_rewrite` module if your application uses URL routing or clean URLs.
3.  **SSL Configuration:**
    *   Ensure HTTPS is forced (redirect HTTP to HTTPS) in your web server configuration or `.htaccess` file.

## 6. Final Testing
1.  Navigate to your domain in a web browser.
2.  Test all core functionalities: login, user creation, uploading files, submitting forms.
3.  Check the server error logs (e.g., `/var/log/apache2/error.log`) to verify there are no hidden issues.
