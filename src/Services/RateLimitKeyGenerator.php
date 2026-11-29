<?php

declare(strict_types=1);

namespace Akisolu\AnonymousFeedback\Services;

use InvalidArgumentException;

final class RateLimitKeyGenerator
{
    public function __construct(
        private readonly string $salt,
        private readonly ?string $day = null,
    ) {
        if ($salt === '') {
            throw new InvalidArgumentException('RATE_LIMIT_SALT must not be empty.');
        }
    }

    public function generate(string $identifier): string
    {
        $day = $this->day ?? gmdate('Y-m-d');

        return 'feedback_rate_limit:' . hash('sha256', $identifier . '|' . $day . '|' . $this->salt);
    }
}
