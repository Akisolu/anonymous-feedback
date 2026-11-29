<?php

declare(strict_types=1);

use Psr\Container\ContainerInterface;

require __DIR__ . '/../vendor/autoload.php';

/** @var ContainerInterface $container */
$container = require __DIR__ . '/../config/container.php';

header('Content-Type: application/json');

$uri = $_SERVER['REQUEST_URI'] ?? '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Test route to verify API status
if ($uri === '/ping' && $method === 'GET') {
    echo json_encode(['status' => 'ok', 'message' => 'Prototype active in Docker']);
    exit;
}

// Prototype endpoint for storing anonymous feedback
if ($uri === '/api/feedbacks' && $method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if (empty($input['message'])) {
        http_response_code(400);
        echo json_encode(['error' => 'The message field is required']);
        exit;
    }

    /** @var PDO $pdo */
    $pdo = $container->get(PDO::class);

    $stmt = $pdo->prepare("INSERT INTO feedbacks (message) VALUES (:msg) RETURNING feedback_id, created_at");
    $stmt->execute(['msg' => $input['message']]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    http_response_code(201);
    echo json_encode([
        'message' => 'Feedback registered successfully',
        'data' => [
            'feedback_id' => (int) $result['feedback_id'],
            'content' => $input['message'],
            'created_at' => $result['created_at'],
        ]
    ]);
    exit;
}

// Route not found
http_response_code(404);
echo json_encode(['error' => 'Route not found']);