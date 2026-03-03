<?php
require_once 'config.php'; // NOSONAR
requireLogin();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Access Denied - Satvarth</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600;700&family=Russo+One&display=swap');

        body {
            font-family: 'Jost', sans-serif;
            background: #040404;
            color: #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
        }

        .error-container {
            text-align: center;
            max-width: 600px;
            padding: 40px;
            background: #0a0a0a;
            border: 1px solid #1f1f1f;
            border-radius: 12px;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.8);
        }

        .error-container h1 {
            font-family: 'Russo One', sans-serif;
            font-size: 80px;
            color: #dc3545;
            margin-bottom: 0;
        }

        .error-container h3 {
            color: #fff;
            margin-bottom: 20px;
        }

        .error-container p {
            color: #aaa;
            margin-bottom: 30px;
        }

        .btn-custom {
            background: #0d6efd;
            color: #fff;
            padding: 10px 25px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-custom:hover {
            background: #0b5ed7;
            color: #fff;
        }
    </style>
</head>

<body>
    <div class="error-container">
        <h1>403</h1>
        <h3>Access Denied</h3>
        <p>Sorry, you do not have the required permissions to view this page. If you believe this is a mistake, please
            contact the Superadmin.</p>
        <a href="../index.php" class="btn-custom"><i class="fas fa-home me-2"></i> Return to Home Page</a>
    </div>
</body>

</html>
