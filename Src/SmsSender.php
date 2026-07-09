<?php declare(strict_types=1);

namespace App;

use Twilio\Rest\Client;
use Twilio\Exceptions\TwilioException as BaseTwilioException;
use App\Exceptions\SmsException;
use App\Exceptions\ValidationException;
use App\Exceptions\TwilioApiException;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class SmsSender
{
    private Client $client;
    private LoggerInterface $logger;
    private string $fromNumber;
    private int $rateLimit;
    private int $lastSendTime = 0;

    private const E164_PATTERN = '/^\+[1-9]\d{1,14}$/';
    private const MAX_BATCH_SIZE = 100;

    public function __construct(
        Client $client,
        ?LoggerInterface $logger = null,
        string $fromNumber = '',
        int $rateLimit = 1
    ) {
        $this->client = $client;
        $this->logger = $logger ?? new NullLogger();
        $this->fromNumber = $fromNumber;
        $this->rateLimit = $rateLimit;
    }

    public function setFromNumber(string $fromNumber): self
    {
        $this->validatePhoneNumber($fromNumber);
        $this->fromNumber = $fromNumber;
        return $this;
    }

    public function getFromNumber(): string
    {
        return $this->fromNumber;
    }

    public function send(string $to, string $message, ?string $from = null): array
    {
        $from ??= $this->fromNumber;

        $this->validatePhoneNumber($to);
        $this->validatePhoneNumber($from);

        if (trim($message) === '') {
            throw new ValidationException('Message body cannot be empty.');
        }

        $this->throttle();

        try {
            $result = $this->client->messages->create($to, [
                'from' => $from,
                'body' => $message,
            ]);

            $this->logger->info('SMS sent successfully', [
                'to' => $to,
                'from' => $from,
                'sid' => $result->sid,
                'status' => $result->status,
            ]);

            return [
                'success' => true,
                'sid' => $result->sid,
                'status' => $result->status,
                'to' => $to,
                'from' => $from,
            ];
        } catch (BaseTwilioException $e) {
            $this->logger->error('Twilio API error', [
                'to' => $to,
                'error' => $e->getMessage(),
            ]);
            throw new TwilioApiException(
                'Failed to send SMS: ' . $e->getMessage(),
                $e->getCode(),
                $e
            );
        }
    }

    public function sendBatch(array $recipients, string $message, ?string $from = null): array
    {
        if (count($recipients) > self::MAX_BATCH_SIZE) {
            throw new ValidationException(sprintf(
                'Batch size exceeds maximum of %d recipients. Got %d.',
                self::MAX_BATCH_SIZE,
                count($recipients)
            ));
        }

        if ($recipients === []) {
            throw new ValidationException('Recipients list cannot be empty.');
        }

        $results = [];
        $errors = [];

        foreach ($recipients as $recipient) {
            try {
                $results[] = $this->send($recipient, $message, $from);
            } catch (SmsException $e) {
                $errors[] = [
                    'to' => $recipient,
                    'error' => $e->getMessage(),
                ];
                $this->logger->warning('Batch send failed for recipient', [
                    'to' => $recipient,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [
            'total' => count($recipients),
            'sent' => count($results),
            'failed' => count($errors),
            'results' => $results,
            'errors' => $errors,
        ];
    }

    public function sendTemplate(string $to, string $template, array $data = [], ?string $from = null): array
    {
        $message = $this->renderTemplate($template, $data);
        return $this->send($to, $message, $from);
    }

    public function getMessageStatus(string $sid): array
    {
        try {
            $message = $this->client->messages($sid)->fetch();

            return [
                'sid' => $message->sid,
                'to' => $message->to,
                'from' => $message->from,
                'body' => $message->body,
                'status' => $message->status,
                'error_code' => $message->errorCode,
                'error_message' => $message->errorMessage,
                'date_sent' => $message->dateSent?->format('Y-m-d H:i:s'),
                'price' => $message->price,
                'price_unit' => $message->priceUnit,
                'num_segments' => $message->numSegments,
            ];
        } catch (BaseTwilioException $e) {
            throw new TwilioApiException(
                'Failed to retrieve message status: ' . $e->getMessage(),
                $e->getCode(),
                $e
            );
        }
    }

    public function validatePhoneNumber(string $number): void
    {
        if (!preg_match(self::E164_PATTERN, $number)) {
            throw new ValidationException(sprintf(
                'Invalid phone number format: "%s". Must be in E.164 format (e.g., +1234567890).',
                $number
            ));
        }
    }

    public function __invoke(string $toNumber, array $payload): void
    {
        $message = $payload['body'] ?? '';
        $from = $payload['from'] ?? $this->fromNumber;
        $this->send($toNumber, $message, $from);
    }

    private function renderTemplate(string $template, array $data = []): string
    {
        $templatePath = dirname(__DIR__) . '/templates/' . $template . '.txt';

        if (!file_exists($templatePath)) {
            throw new SmsException(sprintf(
                'Template "%s" not found at: %s',
                $template,
                $templatePath
            ));
        }

        $content = file_get_contents($templatePath);

        foreach ($data as $key => $value) {
            $content = str_replace('{{' . $key . '}}', (string) $value, $content);
        }

        return $content;
    }

    private function throttle(): void
    {
        if ($this->rateLimit <= 0) {
            return;
        }

        $interval = 1000000 / $this->rateLimit;
        $now = (int) (microtime(true) * 1000000);
        $wait = $interval - ($now - $this->lastSendTime);

        if ($wait > 0) {
            usleep($wait);
        }

        $this->lastSendTime = (int) (microtime(true) * 1000000);
    }
}
