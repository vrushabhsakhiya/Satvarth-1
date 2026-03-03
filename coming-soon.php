<?php
// Connect to database to get maintenance timer
$maintenance_end = '';
try {
    $db_path = __DIR__ . '/admin/database.sqlite';
    if (file_exists($db_path)) {
        $pdo_cs = new PDO("sqlite:" . $db_path);
        $pdo_cs->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $stmt_cs = $pdo_cs->query("SELECT maintenance_mode, maintenance_end FROM settings WHERE id = 1");
        $cs_data = $stmt_cs->fetch(PDO::FETCH_ASSOC);
        
        // If maintenance mode is OFF, redirect back to index
        if (!($cs_data['maintenance_mode'] ?? 0)) {
            header("Location: index.php");
            exit;
        }
        $maintenance_end = $cs_data['maintenance_end'] ?? '';
    }
} catch (Exception $e) { /* ignored */ }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Coming Soon - Satvarth Solutions</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="shortcut icon" href="images/favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600;700&family=Russo+One&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/font-awesome/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            background: #050505;
            color: #fff;
            font-family: 'Jost', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        /* Animated background */
        .bg-grid {
            position: fixed;
            inset: 0;
            background-image: 
                linear-gradient(rgba(13,202,240,0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(13,202,240,0.03) 1px, transparent 1px);
            background-size: 60px 60px;
            animation: gridMove 20s linear infinite;
        }
        @keyframes gridMove {
            0% { transform: translate(0,0); }
            100% { transform: translate(60px,60px); }
        }

        .glow-orb {
            position: fixed;
            width: 500px;
            height: 500px;
            border-radius: 50%;
            filter: blur(120px);
            opacity: 0.15;
            animation: orbFloat 8s ease-in-out infinite;
        }
        .glow-orb-1 { background: #0dcaf0; top: -100px; right: -100px; }
        .glow-orb-2 { background: #6f42c1; bottom: -100px; left: -100px; animation-delay: -4s; }

        @keyframes orbFloat {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(30px, -30px) scale(1.1); }
        }

        .container {
            text-align: center;
            padding: 40px 20px;
            max-width: 700px;
            position: relative;
            z-index: 10;
        }

        .logo-wrapper {
            margin-bottom: 40px;
        }
        .logo-wrapper img {
            max-height: 50px;
            opacity: 0.9;
        }

        .badge-text {
            display: inline-block;
            background: rgba(13,202,240,0.1);
            border: 1px solid rgba(13,202,240,0.3);
            color: #0dcaf0;
            padding: 6px 20px;
            border-radius: 30px;
            font-size: 0.85rem;
            font-weight: 500;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 30px;
        }

        h1 {
            font-family: 'Russo One', sans-serif;
            font-size: clamp(2rem, 5vw, 3.5rem);
            letter-spacing: -1px;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #ffffff 0%, #0dcaf0 50%, #6f42c1 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .description {
            color: #888;
            font-size: 1.1rem;
            line-height: 1.7;
            margin-bottom: 50px;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }

        /* Countdown Timer */
        .countdown-grid {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-bottom: 50px;
            flex-wrap: wrap;
        }

        .countdown-box {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 16px;
            padding: 25px 15px;
            min-width: 100px;
            backdrop-filter: blur(10px);
            transition: border-color 0.3s, transform 0.3s;
        }
        .countdown-box:hover {
            border-color: rgba(13,202,240,0.3);
            transform: translateY(-3px);
        }

        .countdown-value {
            font-family: 'Russo One', sans-serif;
            font-size: 2.8rem;
            color: #fff;
            line-height: 1;
            margin-bottom: 8px;
        }

        .countdown-label {
            font-size: 0.75rem;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-weight: 500;
        }

        /* Progress bar */
        .progress-track {
            width: 100%;
            max-width: 400px;
            height: 3px;
            background: rgba(255,255,255,0.05);
            border-radius: 10px;
            overflow: hidden;
            margin: 0 auto 40px;
        }
        .progress-fill {
            width: 35%;
            height: 100%;
            background: linear-gradient(90deg, #0dcaf0, #6f42c1);
            border-radius: 10px;
            animation: progressSlide 2.5s ease-in-out infinite;
        }
        @keyframes progressSlide {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(400%); }
        }

        .admin-link {
            display: inline-block;
            color: #555;
            text-decoration: none;
            font-size: 0.85rem;
            padding: 10px 25px;
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 30px;
            transition: all 0.3s;
        }
        .admin-link:hover {
            color: #0dcaf0;
            border-color: rgba(13,202,240,0.4);
            background: rgba(13,202,240,0.05);
        }

        .no-timer-msg {
            color: #555;
            font-size: 0.9rem;
            margin-bottom: 50px;
        }
    </style>
</head>
<body>
    <div class="bg-grid"></div>
    <div class="glow-orb glow-orb-1"></div>
    <div class="glow-orb glow-orb-2"></div>

    <div class="container">
        <div class="logo-wrapper">
            <img src="images/logo6.svg" alt="Satvarth Solutions">
        </div>

        <div class="badge-text"><i class="fas fa-tools me-2"></i> Under Maintenance</div>

        <h1>Something Amazing Is Coming</h1>

        <p class="description">We're working behind the scenes to bring you a better experience. Our team is making important updates and improvements. We'll be back shortly!</p>

        <?php if (!empty($maintenance_end)): ?>
        <div class="countdown-grid" id="countdown">
            <div class="countdown-box">
                <div class="countdown-value" id="cd-days">00</div>
                <div class="countdown-label">Days</div>
            </div>
            <div class="countdown-box">
                <div class="countdown-value" id="cd-hours">00</div>
                <div class="countdown-label">Hours</div>
            </div>
            <div class="countdown-box">
                <div class="countdown-value" id="cd-mins">00</div>
                <div class="countdown-label">Minutes</div>
            </div>
            <div class="countdown-box">
                <div class="countdown-value" id="cd-secs">00</div>
                <div class="countdown-label">Seconds</div>
            </div>
        </div>
        <?php else: ?>
        <p class="no-timer-msg"><i class="fas fa-clock me-1"></i> We'll be back as soon as possible.</p>
        <?php endif; ?>

        <div class="progress-track">
            <div class="progress-fill"></div>
        </div>

        <a href="admin/login.php" class="admin-link">
            <i class="fas fa-lock me-2"></i> Admin Access
        </a>
    </div>

    <?php if (!empty($maintenance_end)): ?>
    <script>
        const endDate = new Date("<?= htmlspecialchars($maintenance_end) ?>").getTime();

        function updateCountdown() {
            const now = new Date().getTime();
            const diff = endDate - now;

            if (diff <= 0) {
                document.getElementById('cd-days').textContent = '00';
                document.getElementById('cd-hours').textContent = '00';
                document.getElementById('cd-mins').textContent = '00';
                document.getElementById('cd-secs').textContent = '00';
                // Auto-refresh when timer ends
                setTimeout(function() { location.reload(); }, 2000);
                return;
            }

            const days = Math.floor(diff / (1000 * 60 * 60 * 24));
            const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const mins = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            const secs = Math.floor((diff % (1000 * 60)) / 1000);

            document.getElementById('cd-days').textContent = String(days).padStart(2, '0');
            document.getElementById('cd-hours').textContent = String(hours).padStart(2, '0');
            document.getElementById('cd-mins').textContent = String(mins).padStart(2, '0');
            document.getElementById('cd-secs').textContent = String(secs).padStart(2, '0');
        }

        updateCountdown();
        setInterval(updateCountdown, 1000);
    </script>
    <?php endif; ?>
</body>
</html>
