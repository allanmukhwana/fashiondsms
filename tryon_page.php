<?php
/**
 * ============================================================
 * Fashion DSMS — Virtual Try-On Page
 * ============================================================
 * Upload a model photo and a garment/outfit reference to
 * generate a virtual try-on using Perfect Corp AI Clothes API.
 * Standalone page — not tied to a specific sample.
 * ============================================================
 */
require_once __DIR__ . '/header.php';

$uid = current_user_id();
$result_url = null;
$error = '';
$processing = false;
$task_id_for_poll = '';

/* ── Handle POST: start try-on task ──────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['start_tryon'])) {

    /* Check API key */
    if (empty(PERFECTCORP_API_KEY)) {
        $error = 'Perfect Corp API key is not configured. Please set it in config.php.';
    } else {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];

        /* ── Validate model photo ────────────────────────── */
        if (empty($_FILES['model_photo']['name']) || $_FILES['model_photo']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Please upload a model photo.';
        } elseif (empty($_FILES['garment_photo']['name']) || $_FILES['garment_photo']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Please upload a garment / outfit image.';
        } else {
            $model = $_FILES['model_photo'];
            $garment = $_FILES['garment_photo'];

            $model_ext = strtolower(pathinfo($model['name'], PATHINFO_EXTENSION));
            $garment_ext = strtolower(pathinfo($garment['name'], PATHINFO_EXTENSION));

            if (!in_array($model_ext, $allowed) || !in_array($garment_ext, $allowed)) {
                $error = 'Both images must be JPG, PNG, or WebP.';
            } elseif ($model['size'] > 10 * 1024 * 1024 || $garment['size'] > 10 * 1024 * 1024) {
                $error = 'Each file must be under 10MB.';
            } else {
                /* Save files locally */
                $model_filename = 'tryon_model_' . short_id(12) . '.' . $model_ext;
                $garment_filename = 'tryon_garment_' . short_id(12) . '.' . $garment_ext;
                move_uploaded_file($model['tmp_name'], UPLOAD_DIR . $model_filename);
                move_uploaded_file($garment['tmp_name'], UPLOAD_DIR . $garment_filename);

                $model_path = UPLOAD_DIR . $model_filename;
                $garment_path = UPLOAD_DIR . $garment_filename;

                $mime_map = ['jpg' => 'image/jpg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

                /* ── Upload model photo to Perfect Corp ──── */
                require_once __DIR__ . '/api_helpers.php';

                $model_ct = $mime_map[$model_ext] ?? 'image/jpeg';
                $garment_ct = $mime_map[$garment_ext] ?? 'image/jpeg';

                /* Step 1: Register model file */
                $model_file_resp = perfectcorp_request_standalone('POST', '/s2s/v2.0/file/cloth', [
                    'files' => [[
                        'content_type' => $model_ct,
                        'file_name'    => $model_filename,
                        'file_size'    => filesize($model_path),
                    ]]
                ]);

                /* Step 2: Register garment file */
                $garment_file_resp = perfectcorp_request_standalone('POST', '/s2s/v2.0/file/cloth', [
                    'files' => [[
                        'content_type' => $garment_ct,
                        'file_name'    => $garment_filename,
                        'file_size'    => filesize($garment_path),
                    ]]
                ]);

                if (isset($model_file_resp['data']['files'][0]) && isset($garment_file_resp['data']['files'][0])) {
                    $model_file_id = $model_file_resp['data']['files'][0]['file_id'];
                    $model_upload_url = $model_file_resp['data']['files'][0]['requests'][0]['url'] ?? '';

                    $garment_file_id = $garment_file_resp['data']['files'][0]['file_id'];
                    $garment_upload_url = $garment_file_resp['data']['files'][0]['requests'][0]['url'] ?? '';

                    /* Step 3: Upload actual files to S3 */
                    $ok1 = upload_to_s3_standalone($model_upload_url, $model_path, $model_ct, filesize($model_path));
                    $ok2 = upload_to_s3_standalone($garment_upload_url, $garment_path, $garment_ct, filesize($garment_path));

                    if ($ok1 && $ok2) {
                        /* Step 4: Create AI Clothes task */
                        $category = $_POST['garment_category'] ?? 'full_body';
                        $task_resp = perfectcorp_request_standalone('POST', '/s2s/v2.0/task/cloth', [
                            'src_file_id'      => $model_file_id,
                            'ref_file_id'      => $garment_file_id,
                            'garment_category' => $category,
                        ]);

                        if (isset($task_resp['data']['task_id'])) {
                            $task_id_for_poll = $task_resp['data']['task_id'];
                            $processing = true;

                            /* Log activity */
                            $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details) VALUES (?, ?, ?, ?, ?)");
                            $stmt->execute([$uid, 'started virtual try-on', 'tryon', 0, 'Task: ' . substr($task_id_for_poll, 0, 30)]);
                        } else {
                            $error = 'Failed to create AI task. ' . json_encode($task_resp);
                        }
                    } else {
                        $error = 'Failed to upload images to cloud storage.';
                    }
                } else {
                    $error = 'Failed to register files with API. Check your API key.';
                }
            }
        }
    }
}
?>

<!-- ══════════════════════════════════════════════════════════
     VIRTUAL TRY-ON INTERFACE
     ══════════════════════════════════════════════════════════ -->
<div class="row justify-content-center">
    <div class="col-lg-10">

        <!-- Intro -->
        <div class="card mb-4">
            <div class="card-body text-center py-4">
                <i class="fa-solid fa-wand-magic-sparkles fa-2x text-primary mb-3"></i>
                <h4 class="fw-700">AI Virtual Try-On</h4>
                <p class="text-muted fs-sm mb-0" style="max-width:500px;margin:0 auto;">
                    Upload a model photo and a garment image to see how the outfit looks — powered by Perfect Corp AI Clothes.
                </p>
            </div>
        </div>

        <!-- Error -->
        <?php if ($error): ?>
        <div class="alert alert-danger py-2 fs-sm"><?= sanitize($error) ?></div>
        <?php endif; ?>

        <?php if ($processing): ?>
        <!-- ── Processing State ──────────────────────────── -->
        <div class="card">
            <div class="card-body text-center py-5" id="tryonPollArea" data-tryon-task="<?= sanitize($task_id_for_poll) ?>">
                <div class="spinner-border spinner-pink mb-3" role="status"></div>
                <h5 class="fw-600">Generating Try-On...</h5>
                <p class="text-muted fs-sm">This may take 30–60 seconds. Please wait.</p>
                <div id="tryonResult"></div>
            </div>
        </div>

        <script>
        /* Poll for try-on result */
        $(document).ready(function() {
            var taskId = $('#tryonPollArea').data('tryon-task');
            function pollTryon() {
                $.post('tryon_api.php', { action: 'check', task_id: taskId }, function(res) {
                    if (res.status === 'success' && res.render_url) {
                        $('#tryonPollArea').html(
                            '<h5 class="fw-600 mb-3"><i class="fa-solid fa-check-circle text-success me-2"></i>Try-On Complete!</h5>' +
                            '<img src="' + res.render_url + '" class="img-fluid rounded" style="max-height:600px;" alt="Try-On Result">' +
                            '<div class="mt-3"><a href="' + res.render_url + '" target="_blank" class="btn btn-primary btn-sm"><i class="fa-solid fa-download me-1"></i> Download</a>' +
                            ' <a href="tryon_page.php" class="btn btn-outline-primary btn-sm"><i class="fa-solid fa-rotate-left me-1"></i> Try Another</a></div>'
                        );
                    } else if (res.status === 'error') {
                        $('#tryonPollArea').html(
                            '<i class="fa-solid fa-circle-exclamation text-danger fa-2x mb-2"></i>' +
                            '<p class="text-muted fs-sm">Try-on failed: ' + (res.message || 'Unknown error') + '</p>' +
                            '<a href="tryon_page.php" class="btn btn-primary btn-sm">Try Again</a>'
                        );
                    } else {
                        setTimeout(pollTryon, 3000);
                    }
                }, 'json').fail(function() { setTimeout(pollTryon, 5000); });
            }
            pollTryon();
        });
        </script>

        <?php else: ?>
        <!-- ── Upload Form ───────────────────────────────── -->
        <form method="POST" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="start_tryon" value="1">

            <div class="row g-4">
                <!-- Model Photo -->
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header">
                            <i class="fa-solid fa-user me-2 text-primary"></i>Model Photo
                        </div>
                        <div class="card-body">
                            <div class="dropzone">
                                <i class="fa-solid fa-user-large d-block"></i>
                                <p>Upload a full-body model photo</p>
                                <div class="dropzone-hint">Clear, well-lit, single person</div>
                                <input type="file" name="model_photo" accept="image/jpeg,image/png,image/webp" class="d-none" required>
                            </div>
                            <div class="file-preview"></div>
                        </div>
                    </div>
                </div>

                <!-- Garment Photo -->
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header">
                            <i class="fa-solid fa-shirt me-2 text-primary"></i>Garment / Outfit
                        </div>
                        <div class="card-body">
                            <div class="dropzone">
                                <i class="fa-solid fa-shirt d-block"></i>
                                <p>Upload a garment or outfit image</p>
                                <div class="dropzone-hint">Product photo or full-body outfit reference</div>
                                <input type="file" name="garment_photo" accept="image/jpeg,image/png,image/webp" class="d-none" required>
                            </div>
                            <div class="file-preview"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Options -->
            <div class="card mt-4">
                <div class="card-body">
                    <div class="row align-items-end g-3">
                        <div class="col-md-4">
                            <label for="garment_category" class="form-label">Garment Category</label>
                            <select class="form-select" id="garment_category" name="garment_category">
                                <option value="auto">Auto Detect</option>
                                <option value="full_body">Full Body</option>
                                <option value="upper_body">Upper Body</option>
                                <option value="lower_body">Lower Body</option>
                            </select>
                        </div>
                        <div class="col-md-8 text-md-end">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fa-solid fa-wand-magic-sparkles me-2"></i> Generate Try-On
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        </form>
        <?php endif; ?>

    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
