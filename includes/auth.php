<?php

function start_app_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_set_cookie_params([
            'httponly' => true,
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function require_admin(bool $json = false): void
{
    start_app_session();
    if (!empty($_SESSION['admin_authenticated'])) {
        return;
    }

    if ($json) {
        send_json(401, ['error' => 'Administrator authentication is required.']);
    }
    header('Location: login.php');
    exit;
}

function send_json(int $status, array $payload): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw, true);
    if (!is_array($payload)) {
        send_json(400, ['error' => 'The request body must be a JSON object.']);
    }
    return $payload;
}
