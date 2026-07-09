<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>iXludaTech SMS Sender</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #0f172a; color: #e2e8f0; min-height: 100vh;
            display: flex; align-items: center; justify-content: center; padding: 2rem;
        }
        .card {
            background: #1e293b; border-radius: 1rem; padding: 2.5rem;
            width: 100%; max-width: 520px; box-shadow: 0 25px 50px -12px rgba(0,0,0,.5);
        }
        h1 {
            font-size: 1.5rem; margin-bottom: .25rem;
            background: linear-gradient(135deg, #60a5fa, #a78bfa);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        .subtitle { color: #94a3b8; font-size: .875rem; margin-bottom: 1.5rem; }
        .form-group { margin-bottom: 1.25rem; }
        label { display: block; font-size: .875rem; font-weight: 500; margin-bottom: .375rem; color: #cbd5e1; }
        input, textarea {
            width: 100%; padding: .75rem 1rem; border-radius: .5rem; border: 1px solid #334155;
            background: #0f172a; color: #e2e8f0; font-size: .875rem; transition: border-color .15s;
            font-family: inherit;
        }
        input:focus, textarea:focus { outline: none; border-color: #60a5fa; }
        textarea { resize: vertical; min-height: 100px; }
        button {
            width: 100%; padding: .75rem; border: none; border-radius: .5rem;
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            color: #fff; font-size: 1rem; font-weight: 600; cursor: pointer; transition: opacity .15s;
        }
        button:hover { opacity: .9; }
        button:disabled { opacity: .5; cursor: not-allowed; }
        .result {
            margin-top: 1.25rem; padding: 1rem; border-radius: .5rem;
            font-size: .875rem; font-family: 'SF Mono', 'Fira Code', monospace;
        }
        .result.success { background: #064e3b; border: 1px solid #059669; color: #6ee7b7; }
        .result.error { background: #450a0a; border: 1px solid #dc2626; color: #fca5a5; }
        .footer { margin-top: 1.5rem; text-align: center; font-size: .75rem; color: #475569; }
        .footer a { color: #60a5fa; text-decoration: none; }
    </style>
</head>
<body>
    <div class="card">
        <h1>&#x2709; SMS Sender</h1>
        <p class="subtitle">Powered by Twilio &middot; Built by iXludaTech</p>

        <?php
        require_once __DIR__ . '/../vendor/autoload.php';

        use Dotenv\Dotenv;
        use Twilio\Rest\Client;
        use App\SmsSender;

        if (file_exists(__DIR__ . '/../.env')) {
            $dotenv = Dotenv::createImmutable(__DIR__ . '/..');
            $dotenv->load();
        }

        $result = null;
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $to = trim($_POST['to'] ?? '');
            $message = trim($_POST['message'] ?? '');

            if ($to === '' || $message === '') {
                $error = 'Both phone number and message are required.';
            } else {
                try {
                    $sid = $_ENV['TWILIO_SID'] ?? '';
                    $token = $_ENV['TWILIO_TOKEN'] ?? '';
                    $from = $_ENV['TWILIO_FROM'] ?? '';
                    $rateLimit = (int) ($_ENV['SMS_RATE_LIMIT'] ?? 1);

                    if (str_starts_with($sid, 'your_')) {
                        throw new \RuntimeException('Please configure your Twilio credentials in .env file.');
                    }

                    $twilioClient = new Client($sid, $token);
                    $sender = new SmsSender($twilioClient, null, $from, $rateLimit);
                    $response = $sender->send($to, $message);
                    $result = $response;
                } catch (\Exception $e) {
                    $error = $e->getMessage();
                }
            }
        }
        ?>

        <form method="post">
            <div class="form-group">
                <label for="to">Phone Number (E.164 format)</label>
                <input type="text" id="to" name="to" placeholder="+1234567890" required
                       value="<?= htmlspecialchars($_POST['to'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="message">Message</label>
                <textarea id="message" name="message" placeholder="Type your SMS message..." required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
            </div>
            <button type="submit">Send SMS</button>
        </form>

        <?php if ($result): ?>
            <div class="result success">
                &#x2713; SMS sent!<br>
                SID: <?= htmlspecialchars($result['sid']) ?><br>
                To: <?= htmlspecialchars($result['to']) ?><br>
                Status: <?= htmlspecialchars($result['status']) ?>
            </div>
        <?php elseif ($error): ?>
            <div class="result error">&#x2717; <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="footer">
            <a href="https://github.com/iXludaTech" target="_blank">iXludaTech</a>
            &bull; Use responsibly &amp; comply with all applicable laws
        </div>
    </div>
</body>
</html>
