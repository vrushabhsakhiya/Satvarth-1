# How to Deploy Satvarth on Hostinger

This guide covers the step-by-step process of deploying your PHP/MySQL application (Satvarth) from your local XAMPP environment to Hostinger using their hPanel.

## Step 1: Export Your Local Database
1. Open your local XAMPP control panel and ensure both **Apache** and **MySQL** are running.
2. Go to `http://localhost/phpmyadmin` in your browser.
3. Select your local `satvarth` database from the left sidebar.
4. Click on the **Export** tab at the top.
5. Choose the **Quick** export method and **SQL** format.
6. Click **Go** (or Export) to download the `.sql` file to your computer.

## Step 2: Prepare Your Files
1. Go to your local XAMPP folder (`c:\xampp\htdocs\satvarth`).
2. Select all the files and folders inside the `satvarth` directory.
3. Compress them into a single `.zip` file (do not zip the `satvarth` folder itself, but the contents inside it so that `index.php` is at the root of the zip file).

## Step 3: Set Up the Database on Hostinger
1. Log in to your Hostinger account and go to the **hPanel**.
2. Click on **Manage** next to your hosting plan.
3. Scroll down to the **Databases** section and click on **MySQL Databases**.
4. Create a new database by entering:
   * **MySQL Database Name**
   * **MySQL Username**
   * **Password** 
   *(Note down these credentials securely, you will need them shortly).*
5. Click **Create**.
6. Once created, click on **Enter phpMyAdmin** next to your new database.
7. In Hostinger's phpMyAdmin, select your database on the left, click the **Import** tab, choose the `.sql` file you downloaded in Step 1, and click **Go** to import your tables.

## Step 4: Upload Your Files to Hostinger
1. Go back to your Hostinger hPanel dashboard.
2. Under the **Files** section, click on **File Manager**.
3. Navigate to the `public_html` directory (this is the root of your website).
4. Click the **Upload** icon (up arrow) in the top right menu and select the `.zip` file you created in Step 2.
5. Once uploaded, right-click the `.zip` file and select **Extract**. 
6. Choose `public_html` as the destination folder.
7. After extraction, you can delete the `.zip` file from the server to save space.

## Step 5: Update the Database Configuration
1. Still inside the Hostinger **File Manager** (`public_html`), locate your database connection file (usually `admin/config.php` or `config.php`).
2. Double-click the file to edit it.
3. Update the database connection variables to match the credentials you created in Step 3:
   ```php
   $host = 'localhost'; // Usually remains localhost on Hostinger
   $dbname = 'u123456789_your_database_name'; // Ensure you use the full name with prefix
   $username = 'u123456789_your_user_name'; // Ensure you use the full user with prefix
   $password = 'YourStrongPassword123!';
   ```
4. Click **Save** in the top right corner.

## Step 6: Final Checks
1. **PHP Version:** Hostinger allows you to change your PHP version. Go to hPanel > Advanced > PHP Configuration and ensure the PHP version matches your local environment (e.g., PHP 8.1 or 8.2).
2. **Visit your website:** Type your domain name in the browser and test the site. Ensure the frontend loads, and try logging into the admin panel to confirm the database connects correctly.
3. **Check Profile Image Uploads:** If your application uploads images, test that feature. Hostinger automatically gives the `public_html` directory correct write permissions (755 for folders, 644 for files), so uploads should work seamlessly.
