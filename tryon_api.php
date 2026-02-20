<?php
/**
 * ============================================================
 * Fashion DSMS — Try-On API Handler (AJAX)
 * ============================================================
 * Polls Perfect Corp for virtual try-on task status.
 * Called via AJAX from tryon_page.php.
 * ============================================================
 */
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

/* ── Auth check ──────────────────────────────────────────── */
if (!is_logged_in()) {
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
    exit;
}

$action  = $_POST['action'] ?? '';
$task_id = $_POST['task_id'] ?? '';

if ($action !== 'check' || empty($task_id)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
    exit;
}

if (empty(PERFECTCORP_API_KEY)) {
    echo json_encode(['status' => 'error', 'message' => 'API key not configured']);
    exit;
}

/* ── Poll Perfect Corp ───────────────────────────────────── */
$url = PERFECTCORP_API_BASE . '/s2s/v2.0/task/cloth/' . urlencode($task_id);
$ch  = curl_init();

curl_setopt_array($ch, [
    CURLOPT_URL            => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 30,
    CURLOPT_HTTPHEADER     => [
        'Authorization: Bearer ' . PERFECTCORP_API_KEY,
        'Content-Type: application/json',
    ],
    CURLOPT_SSL_VERIFYPEER => true,
]);

$response  = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error     = curl_error($ch);
curl_close($ch);

if ($error) {
    echo json_encode(['status' => 'error', 'message' => 'cURL error: ' . $error]);
    exit;
}

$result = json_decode($response, true);
$task_status = $result['data']['task_status'] ?? 'unknown';

if ($task_status === 'success') {
    $render_url = $result['data']['results']['url'] ?? '';
    echo json_encode(['status' => 'success', 'render_url' => $render_url]);
} elseif ($task_status === 'error' || $task_status === 'failed') {
    $err_msg = $result['data']['error'] ?? 'Unknown error';
    echo json_encode(['status' => 'error', 'message' => $err_msg]);
} else {
    echo json_encode(['status' => 'processing']);
}
