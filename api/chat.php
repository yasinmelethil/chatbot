<?php
// api/chat.php
@ini_set('display_errors', 0);
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');

$baseDir = __DIR__ . '/../data';
$chatsDir = $baseDir . '/chats';
@mkdir($chatsDir, 0755, true);

// helper to filename for session
function sessionFile($sid) {
    global $chatsDir;
    $safe = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $sid);
    return $chatsDir . '/' . $safe . '.json';
}

// read messages
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $session = $_GET['session'] ?? null;
    if ($session) {
        $file = sessionFile($session);
        if (!file_exists($file)) {
            echo json_encode(['ok'=>true, 'messages'=>[]]);
            exit;
        }
        $raw = @file_get_contents($file);
        $msgs = @json_decode($raw, true) ?: [];
        echo json_encode(['ok'=>true, 'messages'=>$msgs]);
        exit;
    }
    // return list of sessions if list=1
    if (isset($_GET['list'])) {
        $files = glob($chatsDir . '/*.json');
        $sessions = [];
        foreach ($files as $f) {
            $raw = @file_get_contents($f);
            $msgs = @json_decode($raw, true) ?: [];
            $last = end($msgs);
            $sessions[] = [
                'session' => basename($f, '.json'),
                'last_message' => $last['message'] ?? '',
                'last_sender' => $last['sender'] ?? '',
                'last_time' => $last['time'] ?? filemtime($f)
            ];
        }
        // sort by last_time desc
        usort($sessions, function($a,$b){ return ($b['last_time'] <=> $a['last_time']); });
        echo json_encode(['ok'=>true, 'sessions'=>$sessions]);
        exit;
    }
}

// parse input for POST
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$action = $body['action'] ?? '';

// Post a message
if ($action === 'post') {
    $session = $body['session'] ?? '';
    $sender = $body['sender'] ?? 'user';
    $message = $body['message'] ?? '';
    if (!$session || !$message) {
        echo json_encode(['ok'=>false,'msg'=>'session and message required']);
        exit;
    }
    $file = sessionFile($session);
    $msgs = [];
    if (file_exists($file)) {
        $msgs = json_decode(file_get_contents($file), true) ?: [];
    }
    $entry = [
        'id' => uniqid('m_', true),
        'session' => $session,
        'sender' => $sender,
        'message' => $message,
        'time' => time()
    ];
    $msgs[] = $entry;
    // write with lock
    $fp = fopen($file, 'c+');
    if ($fp) {
        flock($fp, LOCK_EX);
        ftruncate($fp, 0);
        fwrite($fp, json_encode($msgs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
    } else {
        // fallback
        file_put_contents($file, json_encode($msgs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    echo json_encode(['ok'=>true, 'message' => $entry]);
    exit;
}

// unsupported
echo json_encode(['ok'=>false,'msg'=>'unsupported']);
