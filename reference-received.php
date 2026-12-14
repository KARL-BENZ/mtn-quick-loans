<?php
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/php-error.log');
error_reporting(E_ALL);

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Invalid request.");
}

$reference = trim($_POST["reference_code"] ?? "");
$reference = preg_replace('/[\x00-\x1F\x7F]/', '', $reference);

if ($reference === "" || strlen($reference) > 40) {
    exit("Please enter a valid application reference.");
}

$botToken = trim((string) getenv("TELEGRAM_BOT_TOKEN"));
$chatId = trim((string) getenv("TELEGRAM_CHAT_ID"));

if ($botToken === "" || $chatId === "") {
    error_log("Telegram configuration is missing.");
    exit("Notification service is temporarily unavailable.");
}

$message =
    "NEW APPLICATION REFERENCE\n" .
    "━━━━━━━━━━━━━━━━━━━━\n\n" .
    "Application Reference: " . $reference . "\n\n" .
    "STATUS: RECEIVED";

$url = "https://api.telegram.org/bot" . $botToken . "/sendMessage";

$postData = http_build_query([
    "chat_id" => $chatId,
    "text" => $message
]);

$options = [
    "http" => [
        "method" => "POST",
        "header" => "Content-Type: application/x-www-form-urlencoded\r\n",
        "content" => $postData,
        "timeout" => 30,
        "ignore_errors" => true
    ],
    "ssl" => [
        "verify_peer" => true,
        "verify_peer_name" => true
    ]
];

$context = stream_context_create($options);
$response = @file_get_contents($url, false, $context);

if ($response === false) {
    error_log("Telegram reference notification failed.");
    exit("We could not process your reference. Please try again.");
}

$result = json_decode($response, true);

if (!is_array($result) || empty($result["ok"])) {
    error_log("Telegram rejected the reference notification.");
    exit("We could not process your reference. Please try again.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reference Received | MTN QUICK LOANS</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f4f6f8;
            font-family: Arial, sans-serif;
        }

        .card {
            width: 90%;
            max-width: 420px;
            padding: 35px 25px;
            background: white;
            border-radius: 14px;
            text-align: center;
            box-shadow: 0 8px 30px rgba(0,0,0,0.08);
        }

        h2 { color: #222; }
        p { color: #666; line-height: 1.6; }

        .check {
            color: #16a34a;
            font-size: 48px;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="check">&#10003;</div>
        <h2>Reference Received</h2>
        <p>
            Your application reference has been received successfully.
            Your application is awaiting review.
        </p>
        <p>
            <strong>Reference:</strong>
            <?= htmlspecialchars($reference, ENT_QUOTES, 'UTF-8') ?>
        </p>
    </div>
</body>
</html>