<?php
/**
 * Email Configuration File
 *
 * This file contains all email-related configuration settings.
 * Update the values below according to your requirements.
 */

// Email Configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_ENCRYPTION', 'tls'); // 'tls' or 'ssl'
define('SMTP_USERNAME', 'satvarth@gmail.com');
define('SMTP_PASSWORD', ''); // ⚠️ REQUIRED: Set your 16-character Gmail App Password here (Google Account → Security → App Passwords)

// Recipient Configuration
define('RECIPIENT_EMAIL', 'satvarth@gmail.com');
define('RECIPIENT_NAME', 'Satvarth Admin');

// Form Configuration
define('FORM_SUBJECT_PREFIX', 'Contact Form: ');
define('ENABLE_CSRF_PROTECTION', true);
define('ENABLE_RATE_LIMITING', false); // Set to true to enable rate limiting

// Rate Limiting Configuration (if enabled)
define('MAX_SUBMISSIONS_PER_HOUR', 5);
define('RATE_LIMIT_IP_WHITELIST', array('127.0.0.1', '::1')); // Local IPs

// Validation Configuration
define('MIN_NAME_LENGTH', 2);
define('MIN_MESSAGE_LENGTH', 10);
define('MAX_MESSAGE_LENGTH', 5000);

// Security Configuration
define('ALLOWED_ORIGINS', array(
    'http://localhost',
    'https://localhost',
    'http://satvarth.com',
    'https://satvarth.com',
    'http://www.satvarth.com',
    'https://www.satvarth.com'
));

// Debug Configuration (set to false in production)
define('DEBUG_MODE', false); // Set to true only for troubleshooting

// Auto-response Configuration
define('SEND_AUTO_RESPONSE', false); // Set to true to send auto-response to user
define('AUTO_RESPONSE_SUBJECT', 'Thank you for contacting us');
define('AUTO_RESPONSE_MESSAGE', 'Thank you for your message. We have received your inquiry and will get back to you within 24 hours.');
