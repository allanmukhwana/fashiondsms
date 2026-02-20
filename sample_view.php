<?php
/**
 * ============================================================
 * Fashion DSMS — Sample Detail View
 * ============================================================
 * Shows sample info, rendered image, version history,
 * annotations, and actions (submit for review, generate render).
 * ============================================================
 */
require_once __DIR__ . '/header.php';

$uid = current_user_id();

/* ── Get sample ID ───────────────────────────────────────── */
$sample_id = intval($_GET['id'] ?? 0);
if ($sample_id <= 0) {
    set_flash('warning', 'Invalid sample.');
    redirect('sample_list.php');
}

/* ── Fetch sample ────────────────────────────────────────── */
$stmt = $pdo->prepare("
    SELECT s.*, p.name AS project_name, u.full_name AS creator_name
    FROM samples s
    LEFT JOIN projects p ON s.project_id = p.id
    LEFT JOIN users u ON s.created_by = u.id
    WHERE s.id = ?
");
$stmt->execute([$sample_id]);
$sample = $stmt->fetch();

if (!$sample) {
    set_flash('warning', 'Sample not found.');
    redirect('sample_list.php');
}

/* ── Fetch all versions ──────────────────────────────────── */
$stmt = $pdo->prepare("SELECT * FROM sample_versions WHERE sample_id = ? ORDER BY version_number DESC");
$stmt->execute([$sample_id]);
$versions = $stmt->fetchAll();

/* ── Latest version ──────────────────────────────────────── */
$latest = $versions[0] ?? null;

/* ── Fetch annotations for latest version ────────────────── */
$annotations = [];
if ($latest) {
    $stmt = $pdo->prepare("
        SELECT a.*, u.full_name
        FROM annotations a
        LEFT JOIN users u ON a.user_id = u.id
        WHERE a.version_id = ?
        ORDER BY a.created_at ASC
    ");
    $stmt->execute([$latest['id']]);
    $annotations = $stmt->fetchAll();
}

/* ── Fetch reviews ───────────────────────────────────────── */
$stmt = $pdo->prepare("
    SELECT r.*, u.full_name AS reviewer_name
    FROM reviews r
    LEFT JOIN users u ON r.reviewer_id = u.id
    WHERE r.sample_id = ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$sample_id]);
$reviews = $stmt->fetchAll();

/* ── Handle annotation POST ──────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_annotation'])) {
    $content = trim($_POST['annotation_content'] ?? '');
    $pin_x   = floatval($_POST['annotation_pin_x'] ?? 0);
    $pin_y   = floatval($_POST['annotation_pin_y'] ?? 0);

    if (!empty($content) && $latest) {
        $stmt = $pdo->prepare("
            INSERT INTO annotations (sample_id, version_id, user_id, content, pin_x, pin_y)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$sample_id, $latest['id'], $uid, $content, $pin_x ?: null, $pin_y ?: null]);

        /* Log activity */
        $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$uid, 'added annotation', 'sample', $sample_id, substr($content, 0, 80)]);

        set_flash('success', 'Annotation added.');
        redirect('sample_view.php?id=' . $sample_id);
    }
}

/* ── Handle status change POST ───────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_status'])) {
    $new_status = $_POST['new_status'] ?? '';
    $valid = ['in_review', 'draft'];
    if (in_array($new_status, $valid) && $sample['created_by'] == $uid) {
        $stmt = $pdo->prepare("UPDATE samples SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $sample_id]);

        $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$uid, 'changed status to ' . $new_status, 'sample', $sample_id, $sample['title']]);

        set_flash('success', 'Sample status updated to ' . str_replace('_', ' ', $new_status) . '.');
        redirect('sample_view.php?id=' . $sample_id);
    }
}
?>

<!-- ══════════════════════════════════════════════════════════
     SAMPLE HEADER
     ══════════════════════════════════════════════════════════ -->
<div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
    <div>
        <a href="sample_list.php" class="fs-sm text-muted text-decoration-none">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Samples
        </a>
        <h3 class="fw-700 mt-2 mb-1"><?= sanitize($sample['title']) ?></h3>
        <div class="d-flex flex-wrap align-items-center gap-2 fs-sm text-muted">
            <span class="badge-status badge-<?= $sample['status'] ?>"><?= str_replace('_', ' ', $sample['status']) ?></span>
            <span><i class="fa-solid fa-folder me-1"></i><?= sanitize($sample['project_name']) ?></span>
            <span><i class="fa-solid fa-user me-1"></i><?= sanitize($sample['creator_name']) ?></span>
            <span><i class="fa-regular fa-clock me-1"></i><?= fmt_date($sample['created_at']) ?></span>
            <span>v<?= $sample['current_version'] ?></span>
        </div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <!-- Generate Render Button -->
        <a href="sample_api.php?action=generate&sample_id=<?= $sample_id ?>" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Generate Render
        </a>

        <!-- Submit for Review -->
        <?php if ($sample['status'] === 'draft' && $sample['created_by'] == $uid): ?>
        <form method="POST" class="d-inline">
            <input type="hidden" name="change_status" value="1">
            <input type="hidden" name="new_status" value="in_review">
            <button type="submit" class="btn btn-outline-primary btn-sm" data-confirm="Submit this sample for review?">
                <i class="fa-solid fa-paper-plane me-1"></i> Submit for Review
            </button>
        </form>
        <?php endif; ?>

        <!-- Pull Back from Review -->
        <?php if ($sample['status'] === 'in_review' && $sample['created_by'] == $uid): ?>
        <form method="POST" class="d-inline">
            <input type="hidden" name="change_status" value="1">
            <input type="hidden" name="new_status" value="draft">
            <button type="submit" class="btn btn-outline-secondary btn-sm" data-confirm="Pull this sample back to draft?">
                <i class="fa-solid fa-rotate-left me-1"></i> Back to Draft
            </button>
        </form>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">

    <!-- ══════════════════════════════════════════════════════
         LEFT: RENDER IMAGE + ANNOTATIONS
         ══════════════════════════════════════════════════════ -->
    <div class="col-lg-7">

        <!-- Render Viewer -->
        <div class="card mb-4">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="fa-solid fa-image me-2 text-primary"></i>Render Preview</span>
                <?php if ($latest && $latest['task_status'] === 'processing'): ?>
                <span class="badge-status badge-processing animate-pulse">
                    <i class="fa-solid fa-spinner fa-spin me-1"></i> Processing...
                </span>
                <?php endif; ?>
            </div>
            <div class="card-body p-2">
                <?php if ($latest && $latest['render_url'] && $latest['task_status'] === 'success'): ?>
                    <!-- Rendered image with annotation pins -->
                    <div class="render-viewer">
                        <img src="<?= sanitize($latest['render_url']) ?>" alt="Render v<?= $latest['version_number'] ?>"
                             title="Click to add an annotation pin">
                        <?php foreach ($annotations as $i => $ann): ?>
                            <?php if ($ann['pin_x'] && $ann['pin_y']): ?>
                            <div class="annotation-pin" style="left:<?= $ann['pin_x'] ?>%;top:<?= $ann['pin_y'] ?>%;"
                                 title="<?= sanitize($ann['full_name'] . ': ' . $ann['content']) ?>">
                                <?= $i + 1 ?>
                            </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php elseif ($latest && $latest['task_status'] === 'processing'): ?>
                    <!-- Polling for result -->
                    <div class="text-center py-5" data-poll-task="<?= sanitize($latest['task_id']) ?>" data-version-id="<?= $latest['id'] ?>">
                        <div class="spinner-border spinner-pink mb-3" role="status"></div>
                        <p class="text-muted fs-sm">Generating your digital sample render...<br>This may take 30–60 seconds.</p>
                    </div>
                <?php elseif ($sample['techpack_url']): ?>
                    <!-- Show tech pack as fallback -->
                    <div class="render-viewer">
                        <img src="<?= sanitize($sample['techpack_url']) ?>" alt="Tech Pack">
                    </div>
                    <p class="text-center text-muted fs-xs mt-2">Showing uploaded tech pack. Click "Generate Render" to create a digital sample.</p>
                <?php else: ?>
                    <div class="empty-state py-4">
                        <i class="fa-solid fa-image"></i>
                        <h5>No render yet</h5>
                        <p>Upload a tech pack and generate a render to see your digital sample here.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Annotation Form -->
        <?php if ($latest && $latest['render_url']): ?>
        <div class="card mb-4">
            <div class="card-header">
                <i class="fa-solid fa-comment-dots me-2 text-primary"></i>Add Annotation
            </div>
            <div class="card-body">
                <p class="fs-xs text-muted mb-3">Click on the image above to place a pin, then type your comment below.</p>
                <form method="POST">
                    <input type="hidden" name="add_annotation" value="1">
                    <input type="hidden" name="annotation_pin_x" id="annotation_pin_x" value="">
                    <input type="hidden" name="annotation_pin_y" id="annotation_pin_y" value="">
                    <div class="input-group">
                        <input type="text" class="form-control" name="annotation_content" id="annotation_content"
                               placeholder="Type your annotation..." required>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-paper-plane"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- Annotation List -->
        <?php if (!empty($annotations)): ?>
        <div class="card">
            <div class="card-header">
                <i class="fa-solid fa-comments me-2 text-primary"></i>Annotations (<?= count($annotations) ?>)
            </div>
            <div class="card-body p-0">
                <div class="px-3 py-2">
                    <?php foreach ($annotations as $i => $ann): ?>
                    <div class="activity-item">
                        <div class="activity-icon bg-primary-light text-primary fw-700 fs-xs">
                            <?= $ann['pin_x'] ? ($i + 1) : '#' ?>
                        </div>
                        <div>
                            <div class="activity-text">
                                <strong><?= sanitize($ann['full_name']) ?></strong>:
                                <?= sanitize($ann['content']) ?>
                            </div>
                            <div class="activity-time"><?= fmt_datetime($ann['created_at']) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div>

    <!-- ══════════════════════════════════════════════════════
         RIGHT: DETAILS + VERSIONS + REVIEWS
         ══════════════════════════════════════════════════════ -->
    <div class="col-lg-5">

        <!-- Sample Details -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fa-solid fa-circle-info me-2 text-primary"></i>Details
            </div>
            <div class="card-body">
                <table class="table table-borderless table-sm mb-0">
                    <tr>
                        <td class="text-muted fw-600 fs-sm" style="width:40%;">Garment Type</td>
                        <td class="fs-sm text-capitalize"><?= str_replace('_', ' ', $sample['garment_type']) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted fw-600 fs-sm">Status</td>
                        <td><span class="badge-status badge-<?= $sample['status'] ?>"><?= str_replace('_', ' ', $sample['status']) ?></span></td>
                    </tr>
                    <tr>
                        <td class="text-muted fw-600 fs-sm">Version</td>
                        <td class="fs-sm">v<?= $sample['current_version'] ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted fw-600 fs-sm">Created</td>
                        <td class="fs-sm"><?= fmt_datetime($sample['created_at']) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted fw-600 fs-sm">Updated</td>
                        <td class="fs-sm"><?= fmt_datetime($sample['updated_at']) ?></td>
                    </tr>
                </table>
                <?php if ($sample['description']): ?>
                <hr>
                <p class="fs-sm text-muted mb-0"><?= nl2br(sanitize($sample['description'])) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Version History -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fa-solid fa-clock-rotate-left me-2 text-primary"></i>Version History
            </div>
            <div class="card-body">
                <?php if (empty($versions)): ?>
                <p class="text-muted fs-sm mb-0">No versions yet.</p>
                <?php else: ?>
                <div class="version-timeline">
                    <?php foreach ($versions as $i => $ver): ?>
                    <div class="version-item <?= $i > 0 ? 'inactive' : '' ?>">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <strong class="fs-sm">Version <?= $ver['version_number'] ?></strong>
                            <span class="badge-status badge-<?= $ver['task_status'] ?>"><?= $ver['task_status'] ?></span>
                        </div>
                        <?php if ($ver['notes']): ?>
                        <p class="fs-xs text-muted mb-1"><?= sanitize($ver['notes']) ?></p>
                        <?php endif; ?>
                        <div class="fs-xs text-muted"><?= fmt_datetime($ver['created_at']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Reviews -->
        <?php if (!empty($reviews)): ?>
        <div class="card">
            <div class="card-header">
                <i class="fa-solid fa-clipboard-check me-2 text-primary"></i>Reviews
            </div>
            <div class="card-body p-0">
                <div class="px-3 py-2">
                    <?php foreach ($reviews as $rev): ?>
                    <div class="activity-item">
                        <div class="activity-icon <?php
                            echo $rev['decision'] === 'approved' ? 'bg-success bg-opacity-10 text-success' :
                                ($rev['decision'] === 'rejected' ? 'bg-danger bg-opacity-10 text-danger' : 'bg-warning bg-opacity-10 text-warning');
                        ?>">
                            <i class="fa-solid <?php
                                echo $rev['decision'] === 'approved' ? 'fa-check' :
                                    ($rev['decision'] === 'rejected' ? 'fa-xmark' : 'fa-rotate-left');
                            ?>"></i>
                        </div>
                        <div>
                            <div class="activity-text">
                                <strong><?= sanitize($rev['reviewer_name']) ?></strong>
                                <?= str_replace('_', ' ', $rev['decision']) ?>
                            </div>
                            <?php if ($rev['comment']): ?>
                            <p class="fs-xs text-muted mb-0 mt-1"><?= sanitize($rev['comment']) ?></p>
                            <?php endif; ?>
                            <div class="activity-time"><?= fmt_datetime($rev['created_at']) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
