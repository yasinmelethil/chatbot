<?php
// api/faqs_json.php
@ini_set('display_errors', 0);
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');

$faqFile = __DIR__ . '/faqs.json';

// Ensure file exists
if (!file_exists($faqFile)) {
    @file_put_contents($faqFile, json_encode(['faqs' => []], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

$raw = @file_get_contents($faqFile);
$data = @json_decode($raw, true);

// Normalize: if older format (numeric keys) convert to faqs array
if (!is_array($data) || !isset($data['faqs']) || !is_array($data['faqs'])) {
    $faqs = [];
    if (is_array($data)) {
        foreach ($data as $k => $v) {
            if (is_numeric($k) && is_array($v) && isset($v['q'])) {
                $faqs[] = $v;
            }
        }
    }
    $data = ['faqs' => $faqs];
}

$faqs = $data['faqs'];

// Handle POST actions
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) $input = $_POST ?? [];
    $action = $input['action'] ?? '';

    $changed = false;
    $result = ['ok' => false];

    if ($action === 'add') {
        $q = trim($input['q'] ?? '');
        $a = trim($input['a'] ?? '');
        if ($q !== '' && $a !== '') {
            $id = uniqid('f_', true);
            $faqs[] = ['id' => $id, 'q' => $q, 'a' => $a];
            $changed = true;
            $result = ['ok' => true, 'faq' => ['id' => $id, 'q' => $q, 'a' => $a]];
        } else {
            $result = ['ok' => false, 'msg' => 'q and a required'];
        }
    } elseif ($action === 'update') {
        $id = $input['id'] ?? '';
        foreach ($faqs as &$f) {
            if (($f['id'] ?? '') === $id) {
                $f['q'] = trim($input['q'] ?? $f['q']);
                $f['a'] = trim($input['a'] ?? $f['a']);
                $changed = true;
                $result = ['ok' => true];
                break;
            }
        }
        unset($f);
    } elseif ($action === 'delete') {
        $id = $input['id'] ?? '';
        $before = count($faqs);
        $faqs = array_values(array_filter($faqs, function($f) use ($id){ return ($f['id'] ?? '') !== $id; }));
        if (count($faqs) < $before) { $changed = true; $result = ['ok' => true]; }
    } else {
        $result = ['ok' => false, 'msg' => 'unsupported action'];
    }

    if ($changed) {
        @file_put_contents($faqFile, json_encode(['faqs' => $faqs], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    $result['faqs'] = $faqs;
    echo json_encode($result);
    exit;
}

// Default GET
echo json_encode(['ok' => true, 'faqs' => $faqs]);
