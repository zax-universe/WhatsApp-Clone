<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');
$body = json_decode(file_get_contents('php://input'), true) ?: [];
$action = $body['action'] ?? $_GET['action'] ?? '';

switch ($action) {
  case 'save':
    $_SESSION['sid']  = $body['sessionId'] ?? '';
    $_SESSION['user'] = $body['user'] ?? [];
    jzon(['ok' => true]);

  case 'status':
    $sid = sid();
    if (!$sid) jzon(['connected' => false]);
    $r = node("/session/{$sid}/status");
    jzon($r);

  case 'logout':
    $sid = sid();
    if ($sid) node("/session/{$sid}/logout", 'POST');
    session_destroy();
    jzon(['ok' => true]);

  default:
    jzon(['error' => 'unknown action'], 400);
}
