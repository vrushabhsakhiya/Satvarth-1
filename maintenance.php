<?php
require_once 'admin/config.php'; // NOSONAR

// Fetch settings to check maintenance mode (extra safety)
$stmt = $pdo->query("SELECT maintenance_mode FROM settings WHERE id = 1");
$m_mode = $stmt->fetchColumn();

// If maintenance mode is OFF, send them back to index
if (!$m_mode) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance Mode - Satvarth</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-color: #050505;
            --accent-color: #0dcaf0;
            --text-color: #ffffff;
            --secondary-text: #888888;
        }

        body {
            background-color: var(--bg-color);
            color: var(--text-color);
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            overflow: hidden;
        }

        .maintenance-container {
            text-align: center;
            padding: 40px;
            max-width: 600px;
            position: relative;
            z-index: 10;
        }

        .logo-glow {
            font-size: 80px;
            color: var(--accent-color);
            margin-bottom: 30px;
            filter: drop-shadow(0 0 20px rgba(13, 202, 240, 0.4));
            animation: pulse 3s infinite ease-in-out;
        }

        h1 {
            font-weight: 800;
            letter-spacing: -1px;
            margin-bottom: 20px;
            background: linear-gradient(to right, #fff, var(--secondary-text));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        p {
            color: var(--secondary-text);
            font-size: 1.1rem;
            line-height: 1.6;
            margin-bottom: 40px;
        }

        .progress-bar-container {
            width: 100%;
            height: 4px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 40px;
        }

        .progress-bar-active {
            width: 40%;
            height: 100%;
            background: var(--accent-color);
            box-shadow: 0 0 10px var(--accent-color);
            animation: slide 2s infinite ease-in-out;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.8; }
            50% { transform: scale(1.05); opacity: 1; }
        }

        @keyframes slide {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(300%); }
        }

        /* Abstract Background Elements */
        .glow-circle {
            position: absolute;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(13, 202, 240, 0.1) 0%, transparent 70%);
            border-radius: 50%;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 1;
        }

        .admin-login-btn {
            color: var(--secondary-text);
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.3s;
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 8px 20px;
            border-radius: 30px;
        }

        .admin-login-btn:hover {
            color: var(--accent-color);
            border-color: var(--accent-color);
        }
    </style>
</head>
<body>
    <div class="glow-circle"></div>
    <div class="maintenance-container">
        <i class="fas fa-tools logo-glow"></i>
        <h1>System Evolving</h1>
        <p>We're currently performing some scheduled maintenance to improve your experience. Our team of digital architects is working hard behind the scenes to bring you something better.</p>
        
        <div class="progress-bar-container">
            <div class="progress-bar-active"></div>
        </div>

        <div class="mt-4">
            <a href="admin/login.php" class="admin-login-btn">
                <i class="fas fa-lock me-2"></i> Administrative Access
            </a>
        </div>
    </div>
</body>
</html>
