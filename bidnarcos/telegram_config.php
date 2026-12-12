<?php


// Your bot token from BotFather
$TELEGRAM_BOT_TOKEN = "1303586783:AAGTo6GyEmQ4VU8Tmv0qspv3vGL8rEQ00Tc";      // Replace with your bot token

// Your chat ID (can be user ID or group ID)
$TELEGRAM_CHAT_ID = "-5377597939";          // Replace with your chat ID

// ============================================
// DO NOT EDIT BELOW THIS LINE
// ============================================

// Function to send message to Telegram (can be used by any script)
function sendToTelegram($message, $parseMode = null) {
    global $TELEGRAM_BOT_TOKEN, $TELEGRAM_CHAT_ID;
    
    // Check if configuration is set
    if ($TELEGRAM_BOT_TOKEN == "YOUR_BOT_TOKEN_HERE" || $TELEGRAM_CHAT_ID == "YOUR_CHAT_ID_HERE") {
        return ['success' => false, 'message' => 'Please configure bot token and chat ID in telegram_config.php'];
    }
    
    $url = "https://api.telegram.org/bot{$TELEGRAM_BOT_TOKEN}/sendMessage";
    
    $postData = [
        'chat_id' => $TELEGRAM_CHAT_ID,
        'text' => $message,
        'disable_web_page_preview' => true
    ];
    
    if ($parseMode) {
        $postData['parse_mode'] = $parseMode;
    }
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        return ['success' => false, 'message' => 'CURL Error: ' . $curlError];
    }
    
    if ($httpCode == 200) {
        $result = json_decode($response, true);
        if (isset($result['ok']) && $result['ok'] === true) {
            return ['success' => true, 'message' => 'Message sent to Telegram successfully'];
        } else {
            return ['success' => false, 'message' => 'Telegram API error: ' . ($result['description'] ?? 'Unknown error')];
        }
    } else {
        return ['success' => false, 'message' => 'HTTP Error: ' . $httpCode];
    }
}

// Function to test if configuration is working
function testTelegramConnection() {
    $testMessage = "✅ Telegram connection test successful!\n";
    $testMessage .= "Time: " . date('Y-m-d H:i:s');
    return sendToTelegram($testMessage);
}
?>