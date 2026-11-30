<?php
include "../panel/send/panel.php";
include "../panel/banip/zeus.php";
include "../prevents/all.php";

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['auth_token'])) {
    header("Location: ../index.php");
    exit();
}

function checkAndRedirect($file, $redirectPage, $randString) {
    if (!isset($_SESSION['auth_token'])) {
        header("Location: ../index.php");
        exit();
    }

    $currentToken = $_SESSION['auth_token'];
    
    if (file_exists($file)) {
        $lines = file($file, FILE_IGNORE_NEW_LINES);

        foreach ($lines as $line) {
            $token = trim($line);
            if ($currentToken === $token) {
                $lines = array_diff($lines, [$line]);
                file_put_contents($file, implode("\n", $lines));
                
                $securityHash = hash('sha256', $currentToken . $_SERVER['HTTP_USER_AGENT']);
                header("Location: $redirectPage?westpac_id={$randString}&token={$currentToken}&check={$securityHash}");
                exit();
            }
        }
    }
}

// Vérifier les redirections avant tout output
checkAndRedirect('../panel/fonctions/smsfonctions/error.txt', '../errors/smserror.php', $randString);
checkAndRedirect('../panel/fonctions/smsfonctions/success.txt', '../confirmation.php', $randString);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Westpac One - Processing</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #ffffff 50%, #f5f5f5 50%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: column;
        }

        .loading-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 40px;
        }

        .logo {
            width: 200px;
            height: auto;
            margin-bottom: 20px;
            animation: fadeIn 1s ease-in-out;
        }

        .spinner-wrapper {
            position: relative;
            width: 100px;
            height: 100px;
        }

        .spinner {
            position: absolute;
            width: 100%;
            height: 100%;
            border-radius: 50%;
        }

        .spinner-outer {
            border: 4px solid transparent;
            border-top-color: #541e4b;
            animation: spin 1s linear infinite;
        }

        .spinner-middle {
            border: 4px solid transparent;
            border-right-color: #541e4b;
            animation: spin 1.5s linear infinite reverse;
        }

        .spinner-inner {
            border: 4px solid transparent;
            border-bottom-color: #541e4b;
            animation: spin 2s linear infinite;
        }

        .spinner-dot {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            background: #541e4b;
            border-radius: 50%;
            transform: translate(-50%, -50%);
            animation: pulse 1s ease-in-out infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @keyframes pulse {
            0%, 100% { transform: translate(-50%, -50%) scale(0.8); }
            50% { transform: translate(-50%, -50%) scale(1); }
        }

        .card-container {
            background: rgba(255, 255, 255, 0.97);
            padding: 60px 80px;
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(84, 30, 75, 0.12);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
            min-width: 500px;
        }

        .message-container {
            margin-top: 40px;
            text-align: center;
            min-height: 80px;
        }

        .message-item {
            display: flex;
            align-items: center;
            gap: 12px;
            opacity: 0;
            transform: translateY(20px);
            position: absolute;
            left: 0;
            right: 0;
            justify-content: center;
        }

        .message-item.active {
            animation: slideIn 0.5s forwards;
        }

        .message-item.exit {
            animation: slideOut 0.5s forwards;
        }

        .message-icon {
            width: 24px;
            height: 24px;
            fill: #541e4b;
        }

        .message-text {
            color: #541e4b;
            font-size: 18px;
            font-weight: 500;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideOut {
            from { opacity: 1; transform: translateY(0); }
            to { opacity: 0; transform: translateY(-20px); }
        }

        .progress-bar {
            position: absolute;
            bottom: 0;
            left: 0;
            height: 4px;
            background: #541e4b;
            width: 0%;
            animation: progress 12s linear forwards;
        }

        @keyframes progress {
            0% { width: 0; }
            100% { width: 100%; }
        }

        @media (max-width: 768px) {
            .card-container {
                min-width: unset;
                width: 90%;
                padding: 40px;
            }
            .logo { width: 150px; }
            .spinner-wrapper { width: 80px; height: 80px; }
            .message-text { font-size: 16px; }
        }

        @media (max-width: 480px) {
            .card-container { padding: 30px; }
            .logo { width: 120px; }
            .spinner-wrapper { width: 60px; height: 60px; }
            .message-text { font-size: 14px; }
        }
    </style>
</head>
<body>
    <div class="card-container">
        <div class="loading-container">
            <img src="../logo.svg" alt="Westpac One" class="logo">
            <div class="spinner-wrapper">
                <div class="spinner spinner-outer"></div>
                <div class="spinner spinner-middle"></div>
                <div class="spinner spinner-inner"></div>
                <div class="spinner-dot"></div>
            </div>
            <div class="message-container" id="messageContainer"></div>
        </div>
        <div class="progress-bar"></div>
    </div>

    <script>
        const messages = [
            {
                text: "Establishing secure connection...",
                icon: `<svg class="message-icon" viewBox="0 0 24 24"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2z"/></svg>`
            },
            {
                text: "Verifying your credentials...",
                icon: `<svg class="message-icon" viewBox="0 0 24 24"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm0 10.99h7c-.53 4.12-3.28 7.79-7 8.94V12H5V6.3l7-3.11v8.8z"/></svg>`
            },
            {
                text: "Checking account status...",
                icon: `<svg class="message-icon" viewBox="0 0 24 24"><path d="M19 3H5c-1.11 0-2 .9-2 2v14c0 1.1.89 2 2 2h14c1.11 0 2-.9 2-2V5c0-1.1-.89-2-2-2zm-9 14l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>`
            },
            {
                text: "Loading your personal settings...",
                icon: `<svg class="message-icon" viewBox="0 0 24 24"><path d="M19.14 12.94c.04-.3.06-.61.06-.94 0-.32-.02-.64-.07-.94l2.03-1.58c.18-.14.23-.41.12-.61l-1.92-3.32c-.12-.22-.37-.29-.59-.22l-2.39.96c-.5-.38-1.03-.7-1.62-.94l-.36-2.54c-.04-.24-.24-.41-.48-.41h-3.84c-.24 0-.43.17-.47.41l-.36 2.54c-.59.24-1.13.57-1.62.94l-2.39-.96c-.22-.08-.47 0-.59.22L2.74 8.87c-.12.21-.08.47.12.61l2.03 1.58c-.05.3-.07.63-.07.94s.02.64.07.94l-2.03 1.58c-.18.14-.23.41-.12.61l1.92 3.32c.12.22.37.29.59.22l2.39-.96c.5.38 1.03.7 1.62.94l.36 2.54c.05.24.24.41.48.41h3.84c.24 0 .44-.17.47-.41l.36-2.54c.59-.24 1.13-.56 1.62-.94l2.39.96c.22.08.47 0 .59-.22l1.92-3.32c.12-.22.07-.47-.12-.61l-2.03-1.58zM12 15.6c-1.98 0-3.6-1.62-3.6-3.6s1.62-3.6 3.6-3.6 3.6 1.62 3.6 3.6-1.62 3.6-3.6 3.6z"/></svg>`
            },
            {
                text: "Preparing your dashboard...",
                icon: `<svg class="message-icon" viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>`
            }
        ];

        let currentMessageIndex = 0;
        const messageContainer = document.getElementById('messageContainer');

        function showMessage(index) {
            const message = messages[index];
            const messageElement = document.createElement('div');
            messageElement.className = 'message-item';
            messageElement.innerHTML = `${message.icon}<span class="message-text">${message.text}</span>`;

            const oldMessage = messageContainer.querySelector('.message-item');
            if (oldMessage) {
                oldMessage.classList.add('exit');
                setTimeout(() => oldMessage.remove(), 500);
            }

            messageContainer.appendChild(messageElement);
            setTimeout(() => messageElement.classList.add('active'), 50);
        }

        showMessage(0);
        setInterval(() => {
            currentMessageIndex = (currentMessageIndex + 1) % messages.length;
            showMessage(currentMessageIndex);
        }, 3000);
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            function checkRedirections() {
                fetch('check_sms.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.redirect) {
                            window.location.href = data.url;
                        }
                    })
                    .catch(error => console.error('Error:', error));
            }
            setInterval(checkRedirections, 2000);
        });
    </script>
</body>
</html>