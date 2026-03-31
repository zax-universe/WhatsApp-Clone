<?php
define('APP_NAME',    'WA Skin 2026');
define('APP_URL',     getenv('APP_URL') ?: 'http://localhost');
define('NODE_URL',    getenv('NODE_URL') ?: 'http://localhost:3000');
define('API_KEY',     getenv('API_KEY') ?: 'wa-skin-secret-2026');
define('GEMINI_KEY',  getenv('GEMINI_KEY') ?: '');
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('UPLOAD_URL',  APP_URL . '/uploads/');

date_default_timezone_set('Asia/Jakarta');
if (session_status() === PHP_SESSION_NONE) session_start();

function node(string $path, string $method = 'GET', array $data = []): array {
    $ch = curl_init(NODE_URL . $path);
    $headers = ['Content-Type: application/json', 'X-Api-Key: ' . API_KEY];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_HTTPHEADER     => $headers,
    ]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    $res = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($err) return ['error' => $err];
    return json_decode($res, true) ?: ['error' => 'Invalid JSON'];
}

function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function sid(): string { return $_SESSION['sid'] ?? ''; }
function jzon(array $d, int $c = 200): void { http_response_code($c); header('Content-Type: application/json'); echo json_encode($d); exit; }
function upload(array $file, string $dir): ?string {
    if ($file['error'] !== 0) return null;
    $ext  = pathinfo($file['name'], PATHINFO_EXTENSION);
    $name = uniqid() . '.' . $ext;
    $dest = UPLOAD_PATH . $dir . '/' . $name;
    if (!is_dir(dirname($dest))) mkdir(dirname($dest), 0755, true);
    return move_uploaded_file($file['tmp_name'], $dest) ? UPLOAD_URL . $dir . '/' . $name : null;
}
