<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verification Success - Westpac</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #ffffff 50%, #f5f5f5 50%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .page-wrapper {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            width: 100%;
            position: relative;
            overflow: hidden;
        }

        .header {
            padding: 20px 40px;
            position: relative;
            z-index: 2;
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo img {
            height: 40px;
        }

        .main-content {
            flex: 1;
            display: flex;
            padding: 40px;
            align-items: center;
            justify-content: center;
        }

        .success-container {
            width: 100%;
            max-width: 600px;
            background: rgba(255, 255, 255, 0.98);
            padding: 40px;
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            text-align: center;
            position: relative;
        }

        .success-icon {
            width: 120px;
            height: 120px;
            margin-bottom: 30px;
            animation: scaleIn 0.5s ease-out;
        }

        @keyframes scaleIn {
            0% { transform: scale(0); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }

        .success-title {
            color: #541e4b;
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 20px;
            letter-spacing: -0.5px;
        }

        .success-message {
            color: #666;
            font-size: 18px;
            line-height: 1.6;
            margin-bottom: 30px;
        }

        .timeline {
            background: rgba(84, 30, 75, 0.05);
            padding: 25px;
            border-radius: 16px;
            margin: 30px 0;
            text-align: left;
        }

        .timeline-item {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 20px;
        }

        .timeline-item:last-child {
            margin-bottom: 0;
        }

        .timeline-icon {
            width: 32px;
            height: 32px;
            background: #541e4b;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .timeline-icon svg {
            width: 18px;
            height: 18px;
            fill: white;
        }

        .timeline-content {
            flex: 1;
        }

        .timeline-title {
            color: #541e4b;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .timeline-text {
            color: #666;
            font-size: 14px;
            line-height: 1.5;
        }

        .contact-info {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            margin-top: 30px;
        }

        .contact-title {
            color: #541e4b;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .contact-text {
            color: #666;
            font-size: 14px;
            line-height: 1.5;
        }

        .security-note {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid rgba(84, 30, 75, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            color: #666;
            font-size: 14px;
        }

        .security-note svg {
            width: 20px;
            height: 20px;
            fill: #541e4b;
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 20px;
            }

            .success-container {
                padding: 30px;
            }

            .success-icon {
                width: 100px;
                height: 100px;
            }

            .success-title {
                font-size: 28px;
            }

            .success-message {
                font-size: 16px;
            }
        }
    </style>
</head>
<body>
    <div class="page-wrapper">
        <header class="header">
            <div class="logo">
                <img src="logo.svg" alt="Westpac One">
            </div>
        </header>

        <main class="main-content">
            <div class="success-container">
                <svg class="success-icon" viewBox="0 0 24 24">
                    <path fill="#541e4b" d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                </svg>

                <h1 class="success-title">Verification Successful!</h1>
                <p class="success-message">
                    Thank you for completing the verification process. Your security is our top priority.
                </p>

                <div class="timeline">
                    <div class="timeline-item">
                        <div class="timeline-icon">
                            <svg viewBox="0 0 24 24">
                                <path fill="currentColor" d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67z"/>
                            </svg>
                        </div>
                        <div class="timeline-content">
                            <h3 class="timeline-title">24-Hour Review Period</h3>
                            <p class="timeline-text">Our security team will review your verification within the next 24 hours.</p>
                        </div>
                    </div>
                    <div class="timeline-item">
                        <div class="timeline-icon">
                            <svg viewBox="0 0 24 24">
                                <path fill="currentColor" d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 14H4V8l8 5 8-5v10zm-8-7L4 6h16l-8 5z"/>
                            </svg>
                        </div>
                        <div class="timeline-content">
                            <h3 class="timeline-title">Email Confirmation</h3>
                            <p class="timeline-text">You will receive a confirmation email once the review is complete.</p>
                        </div>
                    </div>
                    <div class="timeline-item">
                        <div class="timeline-icon">
                            <svg viewBox="0 0 24 24">
                                <path fill="currentColor" d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm0 10.99h7c-.53 4.12-3.28 7.79-7 8.94V12H5V6.3l7-3.11v8.8z"/>
                            </svg>
                        </div>
                        <div class="timeline-content">
                            <h3 class="timeline-title">Enhanced Security</h3>
                            <p class="timeline-text">Your account security has been strengthened with this verification.</p>
                        </div>
                    </div>
                </div>

                <div class="contact-info">
                    <h3 class="contact-title">Need Assistance?</h3>
                    <p class="contact-text">
                        If you have any questions, please contact our 24/7 support team at <strong>0800 400 600</strong> or email us at <strong>support@westpac.co.nz</strong>
                    </p>
                </div>

                <div class="security-note">
                    <svg viewBox="0 0 24 24">
                        <path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-1 6h2v2h-2V7zm0 4h2v6h-2v-6z"/>
                    </svg>
                    Protected by Westpac Advanced Security
                </div>
            </div>
        </main>
    </div>
</body>
</html>