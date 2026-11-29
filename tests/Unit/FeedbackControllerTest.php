<?php

declare(strict_types=1);

namespace Tests\Unit;

use Akisolu\AnonymousFeedback\Controllers\FeedbackController;
use Akisolu\AnonymousFeedback\Repositories\FeedbackRepositoryInterface;
use Akisolu\AnonymousFeedback\Services\RateLimiter;
use Akisolu\AnonymousFeedback\Services\RateLimitKeyGenerator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class FeedbackControllerTest extends TestCase
{
    private const MAX_REQUESTS = 10;
    private const DECAY_SECONDS = 600;
    private const KEY_SALT = 'unit-test-salt';
    private const KEY_DAY = '2026-11-29';

    private function keyGenerator(): RateLimitKeyGenerator
    {
        return new RateLimitKeyGenerator(self::KEY_SALT, self::KEY_DAY);
    }

    private function keyFor(string $ip): string
    {
        return $this->keyGenerator()->generate($ip);
    }

public function testConstructorFallbackBehaviorWithEnvironmentVariables(): void
{
    $_ENV['RATE_LIMIT_MAX_REQUESTS'] = '';
    $_ENV['RATE_LIMIT_DECAY'] = '';

    $repositoryMock1 = $this->createMock(FeedbackRepositoryInterface::class);
    $limiterCase1 = $this->createMock(RateLimiter::class);
    $limiterCase1->expects($this->once())
        ->method('tooManyAttempts')
        ->with($this->keyFor('127.0.0.1'), 10)
        ->willReturn(false);

    $controller1 = new FeedbackController($repositoryMock1, $limiterCase1, $this->keyGenerator());
    $request1 = Request::create('/api/feedbacks', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode(['message' => 'Test']));
    $controller1->store($request1);


    unset($_ENV['RATE_LIMIT_MAX_REQUESTS'], $_ENV['RATE_LIMIT_DECAY']);

    $repositoryMock2 = $this->createMock(FeedbackRepositoryInterface::class);
    $limiterCase2 = $this->createMock(RateLimiter::class);
    $limiterCase2->expects($this->once())
        ->method('tooManyAttempts')
        ->with($this->keyFor('127.0.0.1'), 10)
        ->willReturn(false);

    $controller2 = new FeedbackController($repositoryMock2, $limiterCase2, $this->keyGenerator());
    $request2 = Request::create('/api/feedbacks', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode(['message' => 'Test']));
    $controller2->store($request2);

    $_ENV['RATE_LIMIT_MAX_REQUESTS'] = '15';
    $_ENV['RATE_LIMIT_DECAY'] = '300';

    $repositoryMock3 = $this->createMock(FeedbackRepositoryInterface::class);
    $limiterCase3 = $this->createMock(RateLimiter::class);
    $limiterCase3->expects($this->once())
        ->method('tooManyAttempts')
        ->with($this->keyFor('127.0.0.1'), 15)
        ->willReturn(false);

    $controller3 = new FeedbackController($repositoryMock3, $limiterCase3, $this->keyGenerator());
    $request3 = Request::create('/api/feedbacks', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode(['message' => 'Test']));
    $controller3->store($request3);
}

    public function testStoreCreatesFeedbackWhenRateLimitIsNotExceeded(): void
    {
        $ip = '127.0.0.1';
        $key = $this->keyFor($ip);

        $rateLimiterMock = $this->createMock(RateLimiter::class);
        $rateLimiterMock->expects($this->once())
            ->method('tooManyAttempts')
            ->with($key, self::MAX_REQUESTS)
            ->willReturn(false);

        $rateLimiterMock->expects($this->once())
            ->method('hit')
            ->with($key, self::DECAY_SECONDS);

        $repositoryMock = $this->createMock(FeedbackRepositoryInterface::class);
        $repositoryMock->expects($this->once())
            ->method('create')
            ->with('Message mocked in unit test')
            ->willReturn([
                'feedback_id' => 99,
                'message'     => 'Message mocked in unit test',
                'state_id'    => 1,
                'created_at'  => '2026-09-22 20:00:00',
            ]);

        $controller = new FeedbackController(
            $repositoryMock, 
            $rateLimiterMock, 
            $this->keyGenerator(), 
            self::MAX_REQUESTS, 
            self::DECAY_SECONDS
        );

        $payload = json_encode(['message' => 'Message mocked in unit test']);
        $request = Request::create(
            '/api/feedbacks',
            'POST',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'REMOTE_ADDR' => $ip],
            $payload
        );

        $response = $controller->store($request);

        $this->assertEquals(Response::HTTP_CREATED, $response->getStatusCode());
        $data = json_decode((string) $response->getContent(), true);
        $this->assertEquals('success', $data['status']);
        $this->assertEquals(99, $data['data']['feedback_id']);
    }

    public function testStoreReturns429WhenRateLimitIsExceeded(): void
    {
        $ip = '127.0.0.1';
        $key = $this->keyFor($ip);

        $rateLimiterMock = $this->createMock(RateLimiter::class);
        $rateLimiterMock->expects($this->once())
            ->method('tooManyAttempts')
            ->with($key, self::MAX_REQUESTS)
            ->willReturn(true);

        $rateLimiterMock->expects($this->never())->method('hit');

        $repositoryMock = $this->createMock(FeedbackRepositoryInterface::class);
        $repositoryMock->expects($this->never())->method('create');

        $controller = new FeedbackController(
            $repositoryMock, 
            $rateLimiterMock, 
            $this->keyGenerator(), 
            self::MAX_REQUESTS, 
            self::DECAY_SECONDS
        );

        $payload = json_encode(['message' => 'Blocked attempt']);
        $request = Request::create(
            '/api/feedbacks',
            'POST',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'REMOTE_ADDR' => $ip],
            $payload
        );

        $response = $controller->store($request);

        $this->assertEquals(Response::HTTP_TOO_MANY_REQUESTS, $response->getStatusCode());
        $data = json_decode((string) $response->getContent(), true);
        $this->assertEquals('Too many requests. Please try again later.', $data['error']);
    }

    public function testStoreReturns422WhenMessageIsEmpty(): void
    {
        $rateLimiterMock = $this->createMock(RateLimiter::class);
        $rateLimiterMock->method('tooManyAttempts')->willReturn(false);

        $repositoryMock = $this->createMock(FeedbackRepositoryInterface::class);
        $repositoryMock->expects($this->never())->method('create');

        $controller = new FeedbackController(
            $repositoryMock,
            $rateLimiterMock,
            $this->keyGenerator(),
            self::MAX_REQUESTS,
            self::DECAY_SECONDS
        );

        $payload = json_encode(['message' => '   ']);
        $request = Request::create('/api/feedbacks', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], $payload);

        $response = $controller->store($request);

        $this->assertEquals(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
    }

    public function testStoreReturns422WhenMessageExceedsMaxLength(): void
    {
        $rateLimiterMock = $this->createMock(RateLimiter::class);
        $rateLimiterMock->method('tooManyAttempts')->willReturn(false);

        $repositoryMock = $this->createMock(FeedbackRepositoryInterface::class);
        $repositoryMock->expects($this->never())->method('create');

        $controller = new FeedbackController(
            $repositoryMock,
            $rateLimiterMock,
            $this->keyGenerator(),
            self::MAX_REQUESTS,
            self::DECAY_SECONDS
        );

        $payload = json_encode(['message' => str_repeat('a', 1001)]);
        $request = Request::create('/api/feedbacks', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], $payload);

        $response = $controller->store($request);

        $this->assertEquals(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
    }
}