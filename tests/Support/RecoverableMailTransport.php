<?php

namespace Tests\Support;

use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

class RecoverableMailTransport extends AbstractTransport
{
    public static bool $fail = false;

    /**
     * @var array<int, SentMessage>
     */
    public static array $sentMessages = [];

    public static function reset(bool $fail = false): void
    {
        self::$fail = $fail;
        self::$sentMessages = [];
    }

    protected function doSend(SentMessage $message): void
    {
        if (self::$fail) {
            throw new RuntimeException('Simulated mail transport failure.');
        }

        self::$sentMessages[] = $message;
    }

    public function __toString(): string
    {
        return 'recoverable-test';
    }
}
