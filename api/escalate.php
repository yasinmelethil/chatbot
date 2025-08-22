<?php
// api/escalate.php - receive escalations and save to data/escalations.json
@ini_set('display_errors', 0);
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');

$dataDir = __DIR__ . '/../data';
@mkdir($dataDir, 0755, true);
$escalationFile = $dataDir . '/escalations.json';

// read old
$raw = @file_get_contents($escalationFile);
$list = @json_decode($raw, true);
if (!is_array($list)) $list = [];

// read input
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) $input = $_POST ?? [];

$name = trim($input['name'] ?? '');
$email = trim($input['email'] ?? '');
$details = trim($input['details'] ?? '');
$transcript = $input['transcript'] ?? [];
$ts = time();

$entry = [
    'id' => uniqid('e_', true),
    'name' => $name,
    'email' => $email,
    'details' => $details,
    'transcript' => $transcript,
    'timestamp' => $ts
];

$list[] = $entry;

// try store
$ok = @file_put_contents($escalationFile, json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

if ($ok === false) {
    echo json_encode(['ok' => false, 'msg' => 'Failed to save escalation']);
    exit;
}

// optional: attempt to email support (may not work locally)
$support = 'support@example.com';
$subject = "Chat escalation: " . ($name ?: 'anonymous');
$body = "Name: $name\nEmail: $email\nDetails: $details\n\nTranscript:\n";
foreach ($transcript as $m) { $body .= ($m['from']??'') . ": " . ($m['text']??'') . "\n"; }

@mail($support, $subject, $body); // ignore result

echo json_encode(['ok' => true, 'entry' => $entry]);
