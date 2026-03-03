# Security Guidelines for Satvarth

This document outlines the security policies, practices, and features implemented in the Satvarth application to protect user data and maintain system integrity. A strong security posture requires combining secure coding practices, server configuration, and continuous monitoring.

## 1. Authentication & Authorization

### Password Security
*   **Hashing:** Passwords must never be stored in plain text. Satvarth uses PHP's built-in `password_hash()` function utilizing strong, modern hashing algorithms (e.g., bcrypt) with a salt to encrypt passwords before storing them in the database.
*   **Verification:** Passwords provided during login are verified against the stored hash using `password_verify()`.

### Session Management
*   **Authentication State:** A secure session using PHP's `$_SESSION` is established upon successful login, associating the user's ID and role with the current session.
*   **Session Security:** 
    *   Ensure `session.cookie_httponly = 1` is set in `php.ini` to prevent JavaScript from accessing the session cookie (mitigates XSS).
    *   Ensure `session.cookie_secure = 1` is set (requires HTTPS) to transmit cookies only over encrypted connections.
    *   Regenerate session IDs frequently (e.g., using `session_regenerate_id(true)`) after login to prevent session fixation attacks.

### Access Control (Authorization)
*   **Role-Based Access Control (RBAC):** Access to different sections of the application, especially the admin panel, is strictly controlled based on user roles.
*   **Protected Routes:** Critical files (e.g., `users.php`) begin with a check, such as `requireLogin()`, and verify specific permissions (`if (!hasPermission('manage_users')) { header("Location: unauthorized.php"); exit; }`) before rendering any sensitive content or executing administrative actions.

## 2. Data Protection & Input Validation

### Preventing SQL Injection (SQLi)
*   **Prepared Statements:** All database interactions *must* utilize PDO Prepared Statements with parameterized queries. 
*   **No Direct Input in Queries:** User input (from `$_POST`, `$_GET`, etc.) is never concatenated directly into SQL query strings. 
*   **Example (Secure):**
    ```php
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    ```

### Preventing Cross-Site Scripting (XSS)
*   **Output escaping:** Whenever user-generated content or data from the database is displayed in the browser, it must be escaped to neutralize any potentially malicious scripts.
*   **Usage:** Use the `htmlspecialchars($string, ENT_QUOTES, 'UTF-8')` function before outputting variables in HTML templates.
*   **Example (Secure):**
    ```html
    <div><?= htmlspecialchars($user['full_name']) ?></div>
    ```

### Preventing Cross-Site Request Forgery (CSRF)
*   **CSRF Tokens:** All state-changing operations (e.g., POST requests for creating, updating, or deleting records) are protected by a unique, unpredictable CSRF token.
*   **Implementation:**
    1.  A token is generated and stored in the user's session when an action begins or a form is rendered.
    2.  The token is included as a hidden field in the HTML form: `<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">`.
    3.  When the form is submitted, the server verifies `hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])`. If they don't match or are missing, the request is rejected.

## 3. Safe File Handling 

### Secure Uploads
*   **Directory Permissions:** Upload directories (e.g., `images/profiles/`) must have strict permissions so that uploaded files cannot execute as scripts on the server.
*   **File Type Validation:** When a user uploads a file, the application does not solely rely on the file extension or the MIME type sent by the browser. 
*   **Validation Steps:**
    1.  Verify the file using functions like `getimagesize()` to ensure it is actually a valid image.
    2.  Enforce a strict whitelist of allowed extensions (e.g., `.jpg`, `.png`, `.webp`).
    3.  Generate a new unique, unpredictable filename (e.g., `time() . '_' . uniqid()`) rather than keeping the original filename provided by the user.

## 4. Environment & Deployment Security

### Protecting Configuration Files
*   **No Public Access:** Ensure files containing sensitive credentials (like database passwords in `config.php`) cannot be read by users requesting them directly in a web browser.
*   **Restriction:** Place config files outside the web document root if possible, or use server-level access controls (e.g., `.htaccess` "Require all denied") to protect them.

### HTTPS Everywhere
*   **Encryption in Transit:** The application must be served over HTTPS. An SSL/TLS certificate ensures that all data transferred between the client's browser and the server (including passwords and session cookies) is encrypted and protected from interception.

### Error Handling
*   **Quiet Failures in Production:** In a production environment, disable verbose error reporting to the user to avoid inadvertently revealing system structure or database schema details. Display generic error messages to the user while logging detailed errors securely on the server for an administrator to review.
