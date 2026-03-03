<?php
/**
 * Email Configuration File
 * Update these settings according to your email provider
 */

define('MAIL_SENDER_EMAIL', 'satvarth@gmail.com');

return [
    // SMTP Server Settings
    'smtp' => [
        'host' => 'smtp.gmail.com',           // SMTP server hostname
        'port' => 587,                        // SMTP port (587 for TLS, 465 for SSL)
        'encryption' => 'tls',                // Encryption type (tls or ssl)
        'username' => MAIL_SENDER_EMAIL,      // Your SMTP username
        'password' => '',                     // ⚠️ Set your Gmail App Password here
    ],

    // Email Addresses
    'from' => [
        'email' => MAIL_SENDER_EMAIL,         // From email address
        'name' => 'Satvarth Admin',           // From name
    ],

    'to' => [
        'email' => MAIL_SENDER_EMAIL,         // Recipient email
        'name' => 'Satvarth Admin',           // Recipient name
    ],

    // Email Settings
    'subject_prefix' => 'Contact Form: ',     // Subject prefix
    'enable_logging' => true,                 // Enable email logging
    'log_file' => 'contact_log.txt',         // Log file name
    'error_log_file' => 'mail_errors.log',   // Error log file name
];
