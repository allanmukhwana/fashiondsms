<?php
/**
 * ============================================================
 * Fashion DSMS — Create New Sample
 * ============================================================
 * Upload a tech pack image and optionally a reference outfit
 * image. Creates a sample record and kicks off a Perfect Corp
 * AI Clothes render task via sample_api.php.
 * ============================================================
 */
require_once __DIR__ . '/header.php';

$uid = current_user_id();

/* ── Fetch user's projects ───────────────────────────────── */
$stmt = $pdo->prepare("
    SELECT p.id, p.name FROM projects p
    INNER JOIN project_members pm ON pm.project_id = p.id
    WHERE pm.user_id = ?
    ORDER BY p.name
");
$stmt->execute([$uid]);
$projects = $stmt->fetchAll();

/* ── If no projects, create a default one ────────────────── */
if (empty($projects)) {
    $stmt = $pdo->prepare("INSERT INTO projects (name, description, owner_id) VALUES (?, ?, ?)");
    $stmt->execute(['My First Collection', 'Default project', $uid]);
    $pid = $pdo->lastInsertId();
    $stmt = $pdo->prepare("INSERT INTO project_members (project_id, user_id, role) VALUES (?, ?, 'owner')");
    $stmt->execute([$pid, $uid]);
    $projects = [['id' => $pid, 'name' => 'My First Collection']];
}

$error = '';

/* ── Handle POST ─────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title        = trim($_POST['title'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $project_id   = intval($_POST['project_id'] ?? 0);
    $garment_type = $_POST['garment_type'] ?? 'full_body';

    /* Validate required fields */
    if (empty($title)) {
        $error = 'Please enter a sample title.';
    } elseif ($project_id <= 0) {
        $error = 'Please select a project.';
    } elseif (empty($_FILES['techpack']['name']) || $_FILES['techpack']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Please upload a tech pack / garment image.';
    } else {
        /* ── Upload tech pack image to server ────────────── */
        $techpack = $_FILES['techpack'];
        $ext = strtolower(pathinfo($techpack['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];

        if (!in_array($ext, $allowed)) {
            $error = 'Tech pack must be JPG, PNG, or WebP.';
        } elseif ($techpack['size'] > 10 * 1024 * 1024) {
            $error = 'File size must be under 10MB.';
        } else {
            $filename = 'techpack_' . short_id(12) . '.' . $ext;
            $filepath = UPLOAD_DIR . $filename;
            move_uploaded_file($techpack['tmp_name'], $filepath);
            $techpack_url = 'uploads/' . $filename;

            /* ── Upload reference outfit image (optional) ── */
            $ref_url = '';
            if (!empty($_FILES['reference']['name']) && $_FILES['reference']['error'] === UPLOAD_ERR_OK) {
                $ref = $_FILES['reference'];
                $ref_ext = strtolower(pathinfo($ref['name'], PATHINFO_EXTENSION));
                if (in_array($ref_ext, $allowed) && $ref['size'] <= 10 * 1024 * 1024) {
                    $ref_filename = 'ref_' . short_id(12) . '.' . $ref_ext;
                    move_uploaded_file($ref['tmp_name'], UPLOAD_DIR . $ref_filename);
                    $ref_url = 'uploads/' . $ref_filename;
                }
            }

            /* ── Insert sample record ────────────────────── */
            $stmt = $pdo->prepare("
                INSERT INTO samples (project_id, created_by, title, description, garment_type, status, techpack_url)
                VALUES (?, ?, ?, ?, ?, 'draft', ?)
            ");
            $stmt->execute([$project_id, $uid, $title, $description, $garment_type, $techpack_url]);
            $sample_id = $pdo->lastInsertId();

            /* ── Create version 1 record ─────────────────── */
            $stmt = $pdo->prepare("
                INSERT INTO sample_versions (sample_id, version_number, task_status, notes)
                VALUES (?, 1, 'pending', ?)
            ");
            $stmt->execute([$sample_id, 'Initial version — awaiting render']);

            /* ── Log activity ────────────────────────────── */
            $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$uid, 'created sample', 'sample', $sample_id, $title]);

            set_flash('success', 'Sample created! You can now generate a render on the sample page.');
            redirect('sample_view.php?id=' . $sample_id);
        }
    }
}
?>

<!-- ══════════════════════════════════════════════════════════
     CREATE SAMPLE FORM
     ══════════════════════════════════════════════════════════ -->
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex align-items-center gap-2">
                <i class="fa-solid fa-plus text-primary"></i>
                <span>Create New Digital Sample</span>
            </div>
            <div class="card-body">

                <!-- Error -->
                <?php if ($error): ?>
                <div class="alert alert-danger py-2 fs-sm"><?= sanitize($error) ?></div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" novalidate>

                    <!-- Title -->
                    <div class="mb-3">
                        <label for="title" class="form-label">Sample Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="title" name="title"
                               placeholder="e.g. Summer Linen Jacket v1"
                               value="<?= sanitize($_POST['title'] ?? '') ?>" required>
                    </div>

                    <!-- Description -->
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"
                                  placeholder="Describe the garment, materials, colorway..."><?= sanitize($_POST['description'] ?? '') ?></textarea>
                    </div>

                    <div class="row g-3 mb-3">
                        <!-- Project -->
                        <div class="col-md-6">
                            <label for="project_id" class="form-label">Project <span class="text-danger">*</span></label>
                            <select class="form-select" id="project_id" name="project_id" required>
                                <?php foreach ($projects as $proj): ?>
                                <option value="<?= $proj['id'] ?>" <?= (intval($_POST['project_id'] ?? 0) === $proj['id']) ? 'selected' : '' ?>>
                                    <?= sanitize($proj['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Garment Type -->
                        <div class="col-md-6">
                            <label for="garment_type" class="form-label">Garment Category</label>
                            <select class="form-select" id="garment_type" name="garment_type">
                                <option value="full_body">Full Body / Outfit</option>
                                <option value="top">Top (Shirt, Jacket, etc.)</option>
                                <option value="bottom">Bottom (Pants, Skirt, etc.)</option>
                                <option value="outerwear">Outerwear</option>
                                <option value="dress">Dress</option>
                                <option value="accessory">Accessory</option>
                            </select>
                        </div>
                    </div>

                    <!-- Tech Pack Upload -->
                    <div class="mb-3">
                        <label class="form-label">Tech Pack / Garment Image <span class="text-danger">*</span></label>
                        <div class="dropzone">
                            <i class="fa-solid fa-cloud-arrow-up d-block"></i>
                            <p>Drag & drop an image here, or click to browse</p>
                            <div class="dropzone-hint">JPG, PNG, or WebP — Max 10MB</div>
                            <input type="file" name="techpack" accept="image/jpeg,image/png,image/webp" class="d-none">
                        </div>
                        <div class="file-preview"></div>
                    </div>

                    <!-- Reference Outfit (optional) -->
                    <div class="mb-4">
                        <label class="form-label">Reference Outfit Image <span class="text-muted fw-normal">(optional)</span></label>
                        <p class="fs-xs text-muted mt-n1 mb-2">Upload a reference photo of the outfit to use for virtual try-on rendering.</p>
                        <div class="dropzone">
                            <i class="fa-solid fa-image d-block"></i>
                            <p>Drag & drop a reference image, or click to browse</p>
                            <div class="dropzone-hint">JPG, PNG, or WebP — Max 10MB</div>
                            <input type="file" name="reference" accept="image/jpeg,image/png,image/webp" class="d-none">
                        </div>
                        <div class="file-preview"></div>
                    </div>

                    <!-- Submit -->
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fa-solid fa-plus me-2"></i> Create Sample
                        </button>
                        <a href="sample_list.php" class="btn btn-light btn-lg">Cancel</a>
                    </div>

                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
