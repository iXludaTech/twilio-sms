<?php declare(strict_types=1);

/**
 * iXludaTech Twilio SMS CLI Tool
 *
 * Usage:
 *   php send.php send --to=+1234567890 --message="Hello World"
 *   php send.php batch --file=recipients.csv --message="Hello"
 *   php send.php template --to=+1234567890 --template=welcome --data='{"name":"John"}'
 *   php send.php status --sid=SMxxxxxxxxxx
 */

require_once __DIR__ . '/vendor/autoload.php';

use Dotenv\Dotenv;
use Twilio\Rest\Client;
use App\SmsSender;
use App\Exceptions\SmsException;

// Load environment
if (file_exists(__DIR__ . '/.env')) {
    $dotenv = Dotenv::createImmutable(__DIR__);
    $dotenv->load();
}

// Get config from environment or defaults
$sid = $_ENV['TWILIO_SID'] ?? 'your_twilio_sid';
$token = $_ENV['TWILIO_TOKEN'] ?? 'your_twilio_token';
$from = $_ENV['TWILIO_FROM'] ?? '';
$rateLimit = (int) ($_ENV['SMS_RATE_LIMIT'] ?? 1);

// Help
if ($argc < 2 || in_array($argv[1] ?? '', ['-h', '--help', 'help'])) {
    echo "iXludaTech Twilio SMS CLI\n";
    echo "========================\n\n";
    echo "Usage:\n";
    echo "  php send.php <command> [options]\n\n";
    echo "Commands:\n";
    echo "  send      Send an SMS to a single recipient\n";
    echo "  batch     Send SMS to multiple recipients from a file\n";
    echo "  template  Send an SMS using a template\n";
    echo "  status    Check delivery status of a message\n";
    echo "  verify    Validate a phone number format\n\n";
    echo "Options:\n";
    echo "  --to=<number>       Recipient phone number (E.164 format)\n";
    echo "  --message=<text>    SMS message body\n";
    echo "  --from=<number>     Sender phone number (optional, uses .env by default)\n";
    echo "  --file=<path>       Path to CSV file with phone numbers (one per line or CSV)\n";
    echo "  --template=<name>   Template name (file in templates/ directory)\n";
    echo "  --data=<json>       JSON data for template variables\n";
    echo "  --sid=<sid>         Message SID to look up\n";
    echo "  --number=<number>   Phone number to validate\n\n";
    echo "Examples:\n";
    echo "  php send.php send --to=+1234567890 --message=\"Hello from iXludaTech!\"\n";
    echo "  php send.php batch --file=recipients.csv --message=\"Mass notification\"\n";
    echo "  php send.php template --to=+1234567890 --template=welcome --data='{\"name\":\"Alice\"}'\n";
    echo "  php send.php status --sid=SMabc123def456\n";
    echo "  php send.php verify --number=+1234567890\n";
    exit(0);
}

// Parse arguments
$args = [];
foreach (array_slice($argv, 2) as $arg) {
    if (str_starts_with($arg, '--')) {
        $parts = explode('=', substr($arg, 2), 2);
        $args[$parts[0]] = $parts[1] ?? true;
    }
}

$command = $argv[1];

try {
    $twilioClient = new Client($sid, $token);
    $sender = new SmsSender($twilioClient, null, $from, $rateLimit);

    match ($command) {
        'send' => cmdSend($sender, $args),
        'batch' => cmdBatch($sender, $args),
        'template' => cmdTemplate($sender, $args),
        'status' => cmdStatus($twilioClient, $args),
        'verify' => cmdVerify($args),
        default => throw new \InvalidArgumentException("Unknown command: $command"),
    };
} catch (SmsException $e) {
    echo "Error: {$e->getMessage()}\n";
    exit(1);
} catch (\Exception $e) {
    echo "Error: {$e->getMessage()}\n";
    exit(1);
}

// ─── Command Implementations ─────────────────────────────────────────

function cmdSend(SmsSender $sender, array $args): void
{
    $to = $args['to'] ?? null;
    $message = $args['message'] ?? null;
    $from = $args['from'] ?? null;

    if (!$to || !$message) {
        throw new \InvalidArgumentException('Both --to and --message are required.');
    }

    echo "Sending SMS to $to...\n";
    $result = $sender->send($to, $message, $from);
    echo "Sent! SID: {$result['sid']}, Status: {$result['status']}\n";
}

function cmdBatch(SmsSender $sender, array $args): void
{
    $file = $args['file'] ?? null;
    $message = $args['message'] ?? null;
    $from = $args['from'] ?? null;

    if (!$file || !$message) {
        throw new \InvalidArgumentException('Both --file and --message are required.');
    }

    if (!file_exists($file)) {
        throw new \InvalidArgumentException("File not found: $file");
    }

    $recipients = array_filter(array_map('trim', file($file)));
    $recipients = array_values($recipients);

    if ($recipients === []) {
        throw new \InvalidArgumentException('No recipients found in file.');
    }

    echo "Sending batch SMS to " . count($recipients) . " recipients...\n";
    $result = $sender->sendBatch($recipients, $message, $from);

    echo "Done. Sent: {$result['sent']}, Failed: {$result['failed']}\n";
    foreach ($result['errors'] as $error) {
        echo "  FAILED: {$error['to']} - {$error['error']}\n";
    }
}

function cmdTemplate(SmsSender $sender, array $args): void
{
    $to = $args['to'] ?? null;
    $template = $args['template'] ?? null;
    $data = isset($args['data']) ? json_decode($args['data'], true) : [];

    if (!$to || !$template) {
        throw new \InvalidArgumentException('Both --to and --template are required.');
    }

    $from = $args['from'] ?? null;

    echo "Sending template '$template' to $to...\n";
    $result = $sender->sendTemplate($to, $template, $data ?: [], $from);
    echo "Sent! SID: {$result['sid']}, Status: {$result['status']}\n";
}

function cmdStatus(\Twilio\Rest\Client $client, array $args): void
{
    $sid = $args['sid'] ?? null;

    if (!$sid) {
        throw new \InvalidArgumentException('--sid is required.');
    }

    echo "Fetching status for SID: $sid...\n";
    $message = $client->messages($sid)->fetch();
    echo "\n";
    echo "SID:       {$message->sid}\n";
    echo "To:        {$message->to}\n";
    echo "From:      {$message->from}\n";
    echo "Body:      {$message->body}\n";
    echo "Status:    {$message->status}\n";
    echo "Price:     {$message->price} {$message->priceUnit}\n";
    echo "Segments:  {$message->numSegments}\n";
    echo "Sent:      {$message->dateSent?->format('Y-m-d H:i:s')}\n";
    if ($message->errorCode) {
        echo "Error:     [{$message->errorCode}] {$message->errorMessage}\n";
    }
}

function cmdVerify(array $args): void
{
    $number = $args['number'] ?? null;

    if (!$number) {
        throw new \InvalidArgumentException('--number is required.');
    }

    if (preg_match('/^\+[1-9]\d{1,14}$/', $number)) {
        echo "Valid E.164 phone number: $number\n";
    } else {
        echo "Invalid phone number format: $number\n";
        echo "Expected format: + followed by country code and number (e.g., +1234567890)\n";
        exit(1);
    }
}
