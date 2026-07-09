# iXludaTech Twilio SMS

A modern, feature-rich PHP application for sending and managing SMS messages via the **Twilio API**. Built and maintained by **[iXluda-Tech](https://github.com/iXludaTech)**.

## Features

- **Send SMS** - Send messages to any phone number via Twilio
- **Batch Sending** - Send to hundreds of recipients from a CSV file
- **Template Engine** - Use `{{variable}}` templates for dynamic messages
- **Delivery Status** - Look up real-time message status, price, and delivery info
- **Rate Limiting** - Built-in throttling to respect Twilio API limits
- **Input Validation** - E.164 phone number format validation
- **PSR-3 Logging** - Pluggable logging (Monolog, etc.)
- **Web UI** - Browser-based interface for quick sends
- **CLI Tool** - Full-featured command-line interface
- **Environment Config** - Secure credential management via `.env`

## Requirements

- PHP **8.0** or higher
- [Composer](https://getcomposer.org/)
- A [Twilio account](https://www.twilio.com/try-twilio) (free trial available)
- A Twilio phone number (with SMS capabilities)

## Installation

### 1. Clone the repository

```bash
git clone https://github.com/iXludaTech/twilio-sms.git
cd twilio-sms
```

### 2. Install dependencies

```bash
composer install
```

### 3. Configure credentials

Copy the environment file and add your Twilio credentials:

```bash
cp .env.example .env
```

Edit `.env` with your Twilio details:

```ini
TWILIO_SID=ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
TWILIO_TOKEN=your_auth_token_here
TWILIO_FROM=+1234567890
SMS_RATE_LIMIT=1
LOG_LEVEL=info
```

> **Where to find your credentials:**
> 1. Log in to [Twilio Console](https://console.twilio.com)
> 2. Your **Account SID** and **Auth Token** are on the dashboard
> 3. Get a phone number under **Phone Numbers > Manage > Buy a Number**

## Usage

### CLI Tool

```bash
# Send a single SMS
php send.php send --to=+1234567890 --message="Hello from iXluda-Tech!"

# Send to multiple recipients (one number per line in file)
php send.php batch --file=recipients.csv --message="Mass notification"

# Send using a template
php send.php template --to=+1234567890 --template=welcome --data='{"name":"Alice"}'

# Check delivery status
php send.php status --sid=SMabc123def456

# Validate phone number format
php send.php verify --number=+1234567890

# Get help
php send.php --help
```

### Web UI

Start the development server:

```bash
composer web
# or: php -S localhost:8000 -t web
```

Open `http://localhost:8000` in your browser.

### PHP Library (programmatic)

```php
require_once 'vendor/autoload.php';

use Twilio\Rest\Client;
use App\SmsSender;

$twilioClient = new Client($_ENV['TWILIO_SID'], $_ENV['TWILIO_TOKEN']);
$sender       = new SmsSender($twilioClient, null, $_ENV['TWILIO_FROM']);

// Send a message
$result = $sender->send('+1234567890', 'Hello World!');
echo $result['sid']; // => "SMabc123..."
```

## Advanced Features

### Batch Sending

```php
$recipients = ['+1111111111', '+2222222222', '+3333333333'];
$result = $sender->sendBatch($recipients, 'Same message to all');

echo "Sent: {$result['sent']}, Failed: {$result['failed']}";
```

### Template Messages

Create a template file in `templates/` (e.g., `templates/welcome.txt`):

```
Welcome {{name}} to {{app_name}}!
Your code is: {{code}}
```

Send it:

```php
$result = $sender->sendTemplate('+1234567890', 'welcome', [
    'name' => 'Alice',
    'app_name' => 'MyApp',
    'code' => 'ABC123',
]);
```

Or via CLI:

```bash
php send.php template --to=+1234567890 --template=welcome --data='{"name":"Alice","app_name":"MyApp","code":"ABC123"}'
```

### Delivery Status

```php
$status = $sender->getMessageStatus('SMabc123def456');
echo $status['status'];  // "delivered", "failed", "sent", etc.
echo $status['price'];   // "0.0075"
```

### Rate Limiting

Throttle requests to avoid hitting Twilio rate limits:

```php
// Allow max 5 messages per second
$sender = new SmsSender($client, null, '+1234567890', rateLimit: 5);
```

### Logging with Monolog

```php
use Monolog\Logger;
use Monolog\Handler\StreamHandler;

$logger = new Logger('sms');
$logger->pushHandler(new StreamHandler(__DIR__ . '/sms.log', Logger::INFO));

$sender = new SmsSender($client, $logger, '+1234567890');
```

## Project Structure

```
twilio-sms/
  .env.example        Environment variable template
  composer.json       Composer dependencies & metadata
  index.php           Quick start example
  send.php            CLI tool (all commands)
  Src/
    SmsSender.php         Core SMS sender class
    Exceptions/
      SmsException.php        Base exception
      ValidationException.php Input validation errors
      TwilioApiException.php  Twilio API errors
  templates/
    welcome.txt       Example SMS template
    verification.txt  Example verification code template
  web/
    index.php         Web UI (browser-based SMS sender)
  vendor/             Composer dependencies
```

## Error Handling

The library uses typed exceptions:

| Exception | When it's thrown |
|---|---|
| `ValidationException` | Invalid phone number, empty message, etc. |
| `TwilioApiException` | Twilio API returns an error (auth, insufficient funds, invalid number) |
| `SmsException` | Generic SMS error (template not found, etc.) |

```php
use App\Exceptions\ValidationException;
use App\Exceptions\TwilioApiException;
use App\Exceptions\SmsException;

try {
    $sender->send('invalid', 'Hello');
} catch (ValidationException $e) {
    echo "Invalid input: " . $e->getMessage();
} catch (TwilioApiException $e) {
    echo "Twilio error: " . $e->getMessage();
} catch (SmsException $e) {
    echo "SMS error: " . $e->getMessage();
}
```

## License

This project is licensed under the MIT License. See the `LICENSE` file for details.

---

<p align="center">Built with &#x2764;&#xFE0F; by <a href="https://github.com/iXludaTech">iXluda-Tech</a></p>
