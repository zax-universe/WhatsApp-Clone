<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');
$sid  = sid();
if (!$sid) jzon(['error' => 'Not authenticated'], 401);

$body   = json_decode(file_get_contents('php://input'), true) ?: [];
$action = $body['action'] ?? $_GET['action'] ?? '';

switch ($action) {
  // ── DATA ──────────────────────────────────────────────────────────────────
  case 'chats':
    jzon(node("/session/{$sid}/chats"));

  case 'messages':
    $jid = urlencode($body['jid'] ?? $_GET['jid'] ?? '');
    jzon(node("/session/{$sid}/messages/{$jid}"));

  case 'contacts':
    jzon(node("/session/{$sid}/contacts"));

  case 'group_info':
    $jid = urlencode($body['jid'] ?? '');
    jzon(node("/session/{$sid}/group/{$jid}"));

  case 'profile_pic':
    $jid = urlencode($body['jid'] ?? '');
    jzon(node("/session/{$sid}/pp/{$jid}"));

  // ── SEND ──────────────────────────────────────────────────────────────────
  case 'send_text':
    jzon(node("/session/{$sid}/send/text", 'POST', [
      'jid'    => $body['jid'],
      'text'   => $body['text'],
      'quoted' => $body['quoted'] ?? null,
    ]));

  case 'send_media':
    // Handle file upload first
    $url = null;
    if (!empty($_FILES['file'])) {
      $url = upload($_FILES['file'], 'media');
      if (!$url) jzon(['error' => 'Upload failed'], 500);
    } else {
      $url = $body['url'] ?? null;
    }
    jzon(node("/session/{$sid}/send/media", 'POST', [
      'jid'      => $body['jid'] ?? $_POST['jid'] ?? '',
      'type'     => $body['type'] ?? $_POST['type'] ?? 'image',
      'url'      => APP_URL . str_replace(APP_URL, '', $url),
      'caption'  => $body['caption'] ?? $_POST['caption'] ?? '',
      'fileName' => $body['fileName'] ?? $_POST['fileName'] ?? '',
      'mimetype' => $body['mimetype'] ?? $_POST['mimetype'] ?? '',
      'ptt'      => ($body['ptt'] ?? $_POST['ptt'] ?? false) === true,
    ]));

  case 'send_poll':
    jzon(node("/session/{$sid}/send/poll", 'POST', [
      'jid'             => $body['jid'],
      'name'            => $body['name'],
      'options'         => $body['options'],
      'selectableCount' => $body['selectableCount'] ?? 1,
    ]));

  case 'react':
    jzon(node("/session/{$sid}/send/reaction", 'POST', [
      'jid'    => $body['jid'],
      'msgKey' => $body['msgKey'],
      'emoji'  => $body['emoji'],
    ]));

  case 'edit':
    jzon(node("/session/{$sid}/edit", 'POST', [
      'jid'    => $body['jid'],
      'msgKey' => $body['msgKey'],
      'text'   => $body['text'],
    ]));

  case 'delete':
    jzon(node("/session/{$sid}/delete", 'POST', [
      'jid'      => $body['jid'],
      'msgKey'   => $body['msgKey'],
      'everyone' => $body['everyone'] ?? true,
    ]));

  case 'read':
    jzon(node("/session/{$sid}/read", 'POST', ['keys' => $body['keys']]));

  // ── AI ─────────────────────────────────────────────────────────────────────
  case 'ai_chat':
    $key = GEMINI_KEY;
    if (!$key) jzon(['error' => 'Gemini API key not configured']);
    $messages = $body['messages'] ?? [];
    $prompt   = end($messages)['content'] ?? '';
    $history  = array_slice($messages, 0, -1);
    $histTxt  = implode("\n", array_map(fn($m) => ($m['role']==='user'?'User':'AI').': '.$m['content'], $history));
    $full     = "Kamu adalah Meta AI di WhatsApp. Jawab ramah dan natural.\n\n{$histTxt}\nUser: {$prompt}\nAI:";
    $ch = curl_init("https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key={$key}");
    curl_setopt_array($ch, [CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>30,CURLOPT_HTTPHEADER=>['Content-Type: application/json'],CURLOPT_POSTFIELDS=>json_encode(['contents'=>[['parts'=>[['text'=>$full]]]]])]);
    $res = json_decode(curl_exec($ch), true);
    curl_close($ch);
    $text = $res['candidates'][0]['content']['parts'][0]['text'] ?? 'Maaf, tidak bisa merespons saat ini.';
    jzon(['ok'=>true,'text'=>$text]);

  case 'ai_translate':
    $key  = GEMINI_KEY;
    $text = $body['text'] ?? '';
    $lang = $body['lang'] ?? 'Indonesia';
    if (!$key || !$text) jzon(['error'=>'Missing params']);
    $ch = curl_init("https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key={$key}");
    curl_setopt_array($ch, [CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>15,CURLOPT_HTTPHEADER=>['Content-Type: application/json'],CURLOPT_POSTFIELDS=>json_encode(['contents'=>[['parts'=>[['text'=>"Terjemahkan ke bahasa {$lang}, hanya terjemahan tanpa penjelasan:\n\n{$text}"]]]]])]);
    $res = json_decode(curl_exec($ch), true);
    curl_close($ch);
    $out = $res['candidates'][0]['content']['parts'][0]['text'] ?? '';
    jzon(['ok'=>true,'text'=>$out]);

  default:
    jzon(['error' => 'Unknown action'], 400);
}
