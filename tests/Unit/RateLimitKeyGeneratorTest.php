<?php

declare(strict_types=1);

namespace Tests\Unit;

use Akisolu\AnonymousFeedback\Services\RateLimitKeyGenerator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class RateLimitKeyGeneratorTest extends TestCase
{
    private const SALT = 'unit-test-salt';
    private const DAY = '2026-11-29';
    private const IP = '203.0.113.5';

    public function testGeneratesHashedKeyWithoutRawIp(): void
    {
        $generator = new RateLimitKeyGenerator(self::SALT, self::DAY);
        $key = $generator->generate(self::IP);

        $expected = 'feedback_rate_limit:' . hash('sha256', self::IP . '|' . self::DAY . '|' . self::SALT);

        $this->assertSame($expected, $key);
        $this->assertStringNotContainsString(self::IP, $key);
    }

    public function testDifferentDaysProduceDifferentKeys(): void
    {
        $first = (new RateLimitKeyGenerator(self::SALT, '2026-11-29'))->generate(self::IP);
        $second = (new RateLimitKeyGenerator(self::SALT, '2026-11-30'))->generate(self::IP);

        $this->assertNotSame($first, $second);
    }

    public function testDifferentSaltsProduceDifferentKeys(): void
    {
        $first = (new RateLimitKeyGenerator('salt-a', self::DAY))->generate(self::IP);
        $second = (new RateLimitKeyGenerator('salt-b', self::DAY))->generate(self::IP);

        $this->assertNotSame($first, $second);
    }

    public function testRejectsEmptySalt(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new RateLimitKeyGenerator('');
    }
}
