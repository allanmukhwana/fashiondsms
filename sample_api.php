<?php
/**
 * ============================================================
 * Fashion DSMS — Sample API Handler
 * ============================================================
 * Handles all Perfect Corp YouCam API interactions:
 *   - generate: Upload images & create AI Clothes task
 *   - check_task: Poll task status and save result
 *
 * Called via:
 *   GET  ?action=generate&sample_id=X   (redirect-based)
 *   POST action=check_task              (AJAX from app.js)
 * ============================================================
 */
require_once __DIR__ . '/config.php';

/* ── Ensure user is logged in ────────────────────────────── */
if (!is_logged_in()) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
        exit;
    }
    redirect('auth_login.php');
}

$uid = current_user_id();

/* ── Helper: Make a cURL request to Perfect Corp API ─────── */
function perfectcorp_request($method, $endpoint, $data = null, $is_json = true) {
    $url = PERFECTCORP_API_BASE . $endpoint;
    $ch  = curl_init();

    $headers = [
        'Authorization: Bearer ' . PERFECTCORP_API_KEY,
    ];

    if ($is_json && $data !== null) {
        $headers[] = 'Content-Type: application/json';
        $payload = json_encode($data);
    }

    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if (isset($payload)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        }
    } elseif ($method === 'GET') {
        /* GET is default */
    } elseif ($method === 'PUT') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
        if (isset($payload)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        }
    }

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        return ['status' => 0, 'error' => $error];
    }

    $decoded = json_decode($response, true);
    return $decoded ?: ['status' => $http_code, 'raw' => $response];
}

/* ── Helper: Upload a local file to Perfect Corp S3 URL ──── */
function upload_to_s3($upload_url, $file_path, $content_type, $content_length) {
    $ch = curl_init();
    $fp = fopen($file_path, 'r');

    curl_setopt_array($ch, [
        CURLOPT_URL            => $upload_url,
        CURLOPT_CUSTOMREQUEST  => 'PUT',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 120,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: ' . $content_type,
            'Content-Length: ' . $content_length,
        ],
        CURLOPT_INFILE         => $fp,
        CURLOPT_INFILESIZE     => $content_length,
        CURLOPT_PUT            => true,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    fclose($fp);

    return $http_code >= 200 && $http_code < 300;
}

/* ── Determine action ────────────────────────────────────── */
$action = $_REQUEST['action'] ?? '';

/* ══════════════════════════════════════════════════════════
   ACTION: generate
   ══════════════════════════════════════════════════════════
   Uploads the tech pack to Perfect Corp and creates an
   AI Clothes virtual try-on task. Updates the sample version
   with the task_id and sets status to 'processing'.
   ══════════════════════════════════════════════════════════ */
if ($action === 'generate') {
    $sample_id = intval($_GET['sample_id'] ?? 0);

    if ($sample_id <= 0) {
        set_flash('error', 'Invalid sample ID.');
        redirect('sample_list.php');
    }

    /* Fetch the sample */
    $stmt = $pdo->prepare("SELECT * FROM samples WHERE id = ? AND created_by = ?");
    $stmt->execute([$sample_id, $uid]);
    $sample = $stmt->fetch();

    if (!$sample) {
        set_flash('error', 'Sample not found.');
        redirect('sample_list.php');
    }

    /* Check API key is configured */
    if (empty(PERFECTCORP_API_KEY)) {
        set_flash('warning', 'Perfect Corp API key is not configured. Please set it in config.php to enable AI rendering.');
        redirect('sample_view.php?id=' . $sample_id);
    }

    /* Get the tech pack file path */
    $techpack_path = __DIR__ . '/' . $sample['techpack_url'];
    if (!$sample['techpack_url'] || !file_exists($techpack_path)) {
        set_flash('error', 'Tech pack image not found. Please re-upload.');
        redirect('sample_view.php?id=' . $sample_id);
    }

    $file_size = filesize($techpack_path);
    $file_ext  = strtolower(pathinfo($techpack_path, PATHINFO_EXTENSION));
    $mime_map  = ['jpg' => 'image/jpg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
    $content_type = $mime_map[$file_ext] ?? 'image/jpeg';
    $file_name = basename($techpack_path);

    /* ── Step 1: Create file on Perfect Corp ─────────────── */
    $file_response = perfectcorp_request('POST', '/s2s/v2.0/file/cloth', [
        'files' => [[
            'content_type' => $content_type,
            'file_name'    => $file_name,
            'file_size'    => $file_size,
        ]]
    ]);

    if (!isset($file_response['data']['files'][0])) {
        set_flash('error', 'Failed to register file with Perfect Corp API. Response: ' . json_encode($file_response));
        redirect('sample_view.php?id=' . $sample_id);
    }

    $file_data  = $file_response['data']['files'][0];
    $file_id    = $file_data['file_id'];
    $upload_url = $file_data['requests'][0]['url'] ?? '';

    /* ── Step 2: Upload actual image to S3 ───────────────── */
    if ($upload_url) {
        $uploaded = upload_to_s3($upload_url, $techpack_path, $content_type, $file_size);
        if (!$uploaded) {
            set_flash('error', 'Failed to upload image to storage.');
            redirect('sample_view.php?id=' . $sample_id);
        }
    }

    /* ── Step 3: Create AI Clothes task ──────────────────── */
    /* Map garment_type to Perfect Corp garment_category */
    $category_map = [
        'full_body'  => 'full_body',
        'top'        => 'upper_body',
        'bottom'     => 'lower_body',
        'outerwear'  => 'upper_body',
        'dress'      => 'full_body',
        'accessory'  => 'full_body',
    ];
    $garment_category = $category_map[$sample['garment_type']] ?? 'full_body';

    $task_data = [
        'src_file_id'      => $file_id,
        'garment_category' => $garment_category,
    ];

    /* If there's a reference image, use it as ref_file_url */
    /* (For now we use the tech pack as the reference outfit) */
    $task_data['ref_file_id'] = $file_id;

    $task_response = perfectcorp_request('POST', '/s2s/v2.0/task/cloth', $task_data);

    if (!isset($task_response['data']['task_id'])) {
        set_flash('error', 'Failed to create AI task. Response: ' . json_encode($task_response));
        redirect('sample_view.php?id=' . $sample_id);
    }

    $task_id = $task_response['data']['task_id'];

    /* ── Step 4: Update or create sample version ─────────── */
    /* Check if there's a pending version we can update */
    $stmt = $pdo->prepare("
        SELECT id FROM sample_versions
        WHERE sample_id = ? AND task_status IN ('pending','error')
        ORDER BY version_number DESC LIMIT 1
    ");
    $stmt->execute([$sample_id]);
    $existing_version = $stmt->fetch();

    if ($existing_version) {
        /* Update existing pending version */
        $stmt = $pdo->prepare("
            UPDATE sample_versions SET task_id = ?, task_status = 'processing', src_file_id = ?, notes = ?
            WHERE id = ?
        ");
        $stmt->execute([$task_id, $file_id, 'Render in progress...', $existing_version['id']]);
    } else {
        /* Create new version */
        $new_version = $sample['current_version'] + 1;
        $stmt = $pdo->prepare("
            INSERT INTO sample_versions (sample_id, version_number, task_id, task_status, src_file_id, notes)
            VALUES (?, ?, ?, 'processing', ?, ?)
        ");
        $stmt->execute([$sample_id, $new_version, $task_id, $file_id, 'Render in progress...']);

        /* Update sample current_version */
        $stmt = $pdo->prepare("UPDATE samples SET current_version = ? WHERE id = ?");
        $stmt->execute([$new_version, $sample_id]);
    }

    /* Log activity */
    $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$uid, 'started render', 'sample', $sample_id, 'Task: ' . substr($task_id, 0, 30) . '...']);

    set_flash('info', 'Render started! The AI is generating your digital sample. This may take 30–60 seconds.');
    redirect('sample_view.php?id=' . $sample_id);
}

/* ══════════════════════════════════════════════════════════
   ACTION: check_task (AJAX)
   ══════════════════════════════════════════════════════════
   Polls Perfect Corp for task status. If complete, saves
   the render URL to the sample version.
   ══════════════════════════════════════════════════════════ */
if ($action === 'check_task') {
    header('Content-Type: application/json');

    $task_id    = $_POST['task_id'] ?? '';
    $version_id = intval($_POST['version_id'] ?? 0);

    if (empty($task_id) || $version_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Missing parameters']);
        exit;
    }

    /* Check API key */
    if (empty(PERFECTCORP_API_KEY)) {
        echo json_encode(['status' => 'error', 'message' => 'API key not configured']);
        exit;
    }

    /* Poll Perfect Corp */
    $result = perfectcorp_request('GET', '/s2s/v2.0/task/cloth/' . urlencode($task_id));

    $task_status = $result['data']['task_status'] ?? 'unknown';

    if ($task_status === 'success') {
        $render_url = $result['data']['results']['url'] ?? '';

        /* Save render URL to version */
        $stmt = $pdo->prepare("UPDATE sample_versions SET render_url = ?, task_status = 'success', notes = 'Render completed' WHERE id = ?");
        $stmt->execute([$render_url, $version_id]);

        echo json_encode(['status' => 'success', 'render_url' => $render_url]);
        exit;

    } elseif ($task_status === 'error' || $task_status === 'failed') {
        $error_msg = $result['data']['error'] ?? 'Unknown error';

        $stmt = $pdo->prepare("UPDATE sample_versions SET task_status = 'error', notes = ? WHERE id = ?");
        $stmt->execute(['Render failed: ' . $error_msg, $version_id]);

        echo json_encode(['status' => 'error', 'message' => $error_msg]);
        exit;

    } else {
        /* Still processing */
        echo json_encode(['status' => 'processing']);
        exit;
    }
}

/* ── Unknown action ──────────────────────────────────────── */
set_flash('warning', 'Unknown action.');
redirect('dashboard.php');
