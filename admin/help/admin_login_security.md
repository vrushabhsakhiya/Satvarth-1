# Admin Login & Superadmin Security Guide

This guide explains how to access the Satvarth Admin Panel and the security measures in place to protect your Superadmin account.

## 1. How to Login to the Admin Panel

The admin panel is located in the `/admin` directory of your website.

1.  **Navigate to the Login Page:**
    Open your browser and go to `https://yourdomain.com/admin/login.php`.
2.  **Enter Your Credentials:**
    *   **Email:** Use the professional email address associated with your account.
    *   **Password:** Enter your secure password.
3.  **Authentication Features:**
    *   **Secure Session:** The system uses `Strict` SameSite cookies and `HttpOnly` flags to prevent session hijacking.
    *   **First-Time Login:** If your account was newly created, you will be automatically redirected to the **Profile** page and forced to change your temporary password.
    *   **Simulated Emails:** In the local XAMPP environment, emails are not actually sent to Gmail. Instead, you can find the login details and temporary passwords in `admin/simulated_emails.log`.

## 2. Superadmin Security Features

The "Superadmin" role has absolute authority over the system. To protect this account, several security layers are active:

### Built-in Protections
*   **Brute Force Protection:** After 5 failed login attempts, the account is locked for 15 minutes. This prevents automated scripts from guessing your password.
*   **CSRF Protection:** Every form submission requires a unique security token (`csrf_token`). This prevents malicious websites from performing actions on your behalf while you are logged in.
*   **SQL Injection Prevention:** All database queries use PDO Prepared Statements, making it impossible for attackers to manipulate data through input fields.
*   **Encrypted Passwords:** Passwords are never stored as plain text. They are hashed using the `BCRYPT` algorithm, which is highly resistant to cracking.

### Managing Superadmins
*   **Unique Superadmin (ID: 1):** The primary Superadmin account (usually ID 1) cannot be deleted or have its role changed by other users to prevent accidental lockout of the site owner.
*   **Permission Checks:** Every administrative page (like `users.php`) checks for `requireSuperAdmin()` or specific permissions before allowing access.

## 3. Automatically Implemented Security (System Managed)

The system is now configured to handle most security tasks automatically, without manual intervention:

1.  **Automatic Session Timeout:**
    *   Sessions are now programmed to expire automatically after **30 minutes** of inactivity. You no longer need to worry about leaving a session open indefinitely.
2.  **HTTPS Enforcement (Hostinger Required):**
    *   While the system supports it, you should ensure SSL/TLS is active on Hostinger. Once active, the system automatically uses secure cookie flags.
3.  **Automatic File Shielding:**
    *   The system uses an **Automatic Security Suite** in the `.htaccess` files. This automatically detects and blocks any attempt to access sensitive files like `.log`, `.sqlite` (databases), `.sql` exports, and `.md` documentation from a web browser.
4.  **Activity Logs:**
    *   The system automatically logs every login attempt, action, and IP address. You can review these in the **Activity Logs** section of the dashboard.
5.  **Automatic Logout:**
    *   While clicking "Logout" is still good practice, the server now automatically destroys the session upon timeout or browser closure.



http://localhost:8080/satvarth/ for local link open this url 