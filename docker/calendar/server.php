<?php

// Local stand-in for the campus calendar API: accepts POST /events, stores nothing, answers slowly.
usleep((int) (getenv('CALENDAR_LATENCY_MS') ?: 2500) * 1000);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'ok']);

    return;
}

$body = json_decode(file_get_contents('php://input') ?: '[]', true) ?: [];
file_put_contents('php://stderr', sprintf("[calendar] %s %s\n", date('c'), $body['reference'] ?? '-'));

http_response_code(201);
echo json_encode(['id' => bin2hex(random_bytes(8)), 'reference' => $body['reference'] ?? null]);
