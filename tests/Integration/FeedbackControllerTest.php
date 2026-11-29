<?php

declare(strict_types=1);

namespace Tests\Integration;

use Akisolu\AnonymousFeedback\Controllers\FeedbackController;
use Akisolu\AnonymousFeedback\Repositories\FeedbackRepositoryInterface;
use Akisolu\AnonymousFeedback\Services\RateLimiter;
use Akisolu\AnonymousFeedback\Services\RateLimitKeyGenerator;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class FeedbackControllerTest extends TestCase
{
    private ContainerInterface $container;
    private RateLimiter $rateLimiter;
    private RateLimitKeyGenerator $keyGenerator;

    protected function setUp(): void
    {
        parent::setUp();

        /** @var ContainerInterface $container */
        $this->container = require __DIR__ . '/../../config/container.php';
        $this->rateLimiter = $this->container->get(RateLimiter::class);

        /** @var array<string,mixed> $config */
        $config = $this->container->get('config');
        $this->keyGenerator = new RateLimitKeyGenerator((string) $config['rate_limit']['salt'], '2026-11-29');
    }

    private function controller(): FeedbackController
    {
        return new FeedbackController(
            $this->container->get(FeedbackRepositoryInterface::class),
            $this->rateLimiter,
            $this->keyGenerator
        );
    }

    public function testStoreCreatesFeedbackAndReturns201Created(): void
    {
        $ip = '10.0.0.1';
        $this->rateLimiter->resetAttempts($this->keyGenerator->generate($ip));

        $controller = $this->controller();

        $payload = json_encode(['message' => 'Integration test feedback.']);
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
        $this->assertEquals('Integration test feedback.', $data['data']['message']);
    }

   public function testStoreReturns429WhenRateLimitIsExceeded(): void
{
    $ip = '10.0.0.2';
    $key = $this->keyGenerator->generate($ip);
    $this->rateLimiter->resetAttempts($key);

    $maxRequests = (isset($_ENV['RATE_LIMIT_MAX_REQUESTS']) && $_ENV['RATE_LIMIT_MAX_REQUESTS'] !== '')
        ? max(1, (int) $_ENV['RATE_LIMIT_MAX_REQUESTS'])
        : 10;

    for ($i = 0; $i < $maxRequests; $i++) {
        $this->rateLimiter->hit($key);
    }

    $controller = $this->controller();

    $payload = json_encode(['message' => 'Should be rejected by rate limit.']);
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
}

    public function testStoreReturns422WhenMessageIsEmpty(): void
    {
        $controller = $this->controller();

        $payload = json_encode(['message' => '']);
        $request = Request::create('/api/feedbacks', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], $payload);

        $response = $controller->store($request);

        $this->assertEquals(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
    }

    public function testStoreReturns422WhenMessageExceedsMaxLength(): void
    {
        $controller = $this->controller();

        $payload = json_encode(['message' => str_repeat('b', 1001)]);
        $request = Request::create('/api/feedbacks', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], $payload);

        $response = $controller->store($request);

        $this->assertEquals(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
    }

    public function testStoreSavesHashedRateLimitKey(): void
    {
        $ip = '10.0.0.3';
        $key = $this->keyGenerator->generate($ip);
        $rawKey = "feedback_rate_limit:{$ip}";

        $this->rateLimiter->resetAttempts($key);
        $this->rateLimiter->resetAttempts($rawKey);

        $controller = $this->controller();

        $payload = json_encode(['message' => 'Hashed key verification.']);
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
        $this->assertSame(1, $this->rateLimiter->attempts($key));
        $this->assertSame(0, $this->rateLimiter->attempts($rawKey));
    }
}