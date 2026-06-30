<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BMS - Offline</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .offline-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f0f2f5;
        }
        .offline-box {
            background: white;
            padding: 50px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            max-width: 400px;
        }
        .offline-icon { font-size: 64px; margin-bottom: 20px; }
        .offline-box h1 { color: #1a237e; margin-bottom: 10px; }
        .offline-box p { color: #888; margin-bottom: 20px; }
        .retry-btn {
            padding: 12px 24px;
            background: #1a237e;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="offline-container">
        <div class="offline-box">
            <div class="offline-icon">📡</div>
            <h1>You're Offline</h1>
            <p>No internet connection detected. Your data is safe and will sync automatically when you're back online.</p>
            <button class="retry-btn" onclick="window.location.reload()">
                🔄 Try Again
            </button>
        </div>
    </div>
</body>
</html>