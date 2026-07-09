<?php declare(strict_types=1);

/**
 * iXludaTech Twilio SMS - Quick Start Example
 *
 * This is a minimal example. For full features, use the CLI tool:
 *   php send.php --help
 *
 * Or launch the web UI:
 *   composer web
 */

require_once __DIR__ . '/vendor/autoload.php';

use Dotenv\Dotenv;
use Twilio\Rest\Client;
use App\SmsSender;

// Load environment variables from .env (if present)
if (file_exists(__DIR__ . '/.env')) {
    $dotenv = Dotenv::createImmutable(__DIR__);
    $dotenv->load();
}

$sid          = $_ENV['TWILIO_SID']       ?? 'your_twilio_sid';
$token        = $_ENV['TWILIO_TOKEN']     ?? 'your_twilio_token';
$twilioNumber = $_ENV['TWILIO_FROM']      ?? '';

if (str_starts_with($sid, 'your_')) {
    die("Please configure your Twilio credentials in the .env file. Copy .env.example to .env and fill in your details.\n");
}

$twilioClient = new Client($sid, $token);
$sender       = new SmsSender($twilioClient, null, $twilioNumber);

// ─── Single SMS ─────────────────────────────────────────────────────
$to      = '+1234567890';  // Replace with the recipient's number
$message = 'Thank you for registering! Your code is: ' . uniqid('hsjs', true);

try {
    $result = $sender->send($to, $message);
    echo 'SMS sent successfully.' . PHP_EOL;
    echo 'SID: ' . $result['sid'] . PHP_EOL;
    echo 'Status: ' . $result['status'] . PHP_EOL;
} catch (\App\Exceptions\SmsException $e) {
    echo 'Failed to send SMS: ' . $e->getMessage() . PHP_EOL;
    exit(1);
}
