<?php
/**
 * ============================================================
 * Fashion DSMS — Review Action Page
 * ============================================================
 * Allows reviewers/admins to view a sample in detail and
 * approve, reject, or request revisions.
 * ============================================================
 */
require_once __DIR__ . '/header.php';

$uid  = current_user_id();
$role = $current_user['role'];

/* ── Only reviewers and admins can access ────────────────── */
if (!in_array($role, ['reviewer', 'admin'])) {
    set_flash('warning', 'You do not have permission to review samples.');
    redirect('review_list.php');
}

/* ── Get sample ──────────────────────────────────────────── */
$sample_id = intval($_GET['sample_id'] ?? 0);
if ($sample_id <= 0) {
    set_flash('warning', 'Invalid sample.');
    redirect('review_list.php');
}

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
    redirect('review_list.php');
}

/* ── Fetch latest version ────────────────────────────────── */
$stmt = $pdo->prepare("SELECT * FROM sample_versions WHERE sample_id = ? ORDER BY version_number DESC LIMIT 1");
$stmt->execute([$sample_id]);
$latest = $stmt->fetch();

/* ── Fetch annotations ───────────────────────────────────── */
$annotations = [];
if ($latest) {
    $stmt = $pdo->prepare("
        SELECT a.*, u.full_name FROM annotations a
        LEFT JOIN users u ON a.user_id = u.id
        WHERE a.version_id = ? ORDER BY a.created_at ASC
    ");
    $stmt->execute([$latest['id']]);
    $annotations = $stmt->fetchAll();
}

/* ── Handle review POST ──────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $decision = $_POST['decision'] ?? '';
    $comment  = trim($_POST['comment'] ?? '');
    $valid_decisions = ['approved', 'rejected', 'revision_requested'];

    if (!in_array($decision, $valid_decisions)) {
        set_flash('error', 'Invalid review decision.');
        redirect('review_action.php?sample_id=' . $sample_id);
    }

    /* Insert review record */
    $stmt = $pdo->prepare("
        INSERT INTO reviews (sample_id, version_id, reviewer_id, decision, comment)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$sample_id, $latest['id'] ?? 0, $uid, $decision, $comment]);

    /* Update sample status */
    $stmt = $pdo->prepare("UPDATE samples SET status = ? WHERE id = ?");
    $stmt->execute([$decision, $sample_id]);

    /* Log activity */
    $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$uid, $decision . ' sample', 'sample', $sample_id, $sample['title'] . ($comment ? ': ' . substr($comment, 0, 60) : '')]);

    $labels = ['approved' => 'approved', 'rejected' => 'rejected', 'revision_requested' => 'sent back for revision'];
    set_flash('success', 'Sample has been ' . $labels[$decision] . '.');
    redirect('review_list.php');
}
?>

<!-- ══════════════════════════════════════════════════════════
     REVIEW INTERFACE
     ══════════════════════════════════════════════════════════ -->
<div class="mb-3">
    <a href="review_list.php" class="fs-sm text-muted text-decoration-none">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Reviews
    </a>
</div>

<div class="row g-4">

    <!-- LEFT: Render Image -->
    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="fa-solid fa-image me-2 text-primary"></i>Sample Preview — v<?= $latest['version_number'] ?? 1 ?></span>
                <span class="badge-status badge-<?= $sample['status'] ?>"><?= str_replace('_', ' ', $sample['status']) ?></span>
            </div>
            <div class="card-body p-2">
                <?php if ($latest && $latest['render_url'] && $latest['task_status'] === 'success'): ?>
                <div class="render-viewer">
                    <img src="<?= sanitize($latest['render_url']) ?>" alt="Render">
                    <?php foreach ($annotations as $i => $ann): ?>
                        <?php if ($ann['pin_x'] && $ann['pin_y']): ?>
                        <div class="annotation-pin" style="left:<?= $ann['pin_x'] ?>%;top:<?= $ann['pin_y'] ?>%;"
                             title="<?= sanitize($ann['full_name'] . ': ' . $ann['content']) ?>">
                            <?= $i + 1 ?>
                        </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php elseif ($sample['techpack_url']): ?>
                <div class="render-viewer">
                    <img src="<?= sanitize($sample['techpack_url']) ?>" alt="Tech Pack">
                </div>
                <p class="text-center text-muted fs-xs mt-2">Showing uploaded tech pack (no AI render available).</p>
                <?php else: ?>
                <div class="empty-state py-4">
                    <i class="fa-solid fa-image"></i>
                    <h5>No image available</h5>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Annotations -->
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

    <!-- RIGHT: Details + Review Form -->
    <div class="col-lg-5">

        <!-- Sample Details -->
        <div class="card mb-4">
            <div class="card-header"><i class="fa-solid fa-circle-info me-2 text-primary"></i>Sample Details</div>
            <div class="card-body">
                <table class="table table-borderless table-sm mb-0">
                    <tr><td class="text-muted fw-600 fs-sm" style="width:40%;">Title</td><td class="fs-sm"><?= sanitize($sample['title']) ?></td></tr>
                    <tr><td class="text-muted fw-600 fs-sm">Project</td><td class="fs-sm"><?= sanitize($sample['project_name']) ?></td></tr>
                    <tr><td class="text-muted fw-600 fs-sm">Creator</td><td class="fs-sm"><?= sanitize($sample['creator_name']) ?></td></tr>
                    <tr><td class="text-muted fw-600 fs-sm">Type</td><td class="fs-sm text-capitalize"><?= str_replace('_', ' ', $sample['garment_type']) ?></td></tr>
                    <tr><td class="text-muted fw-600 fs-sm">Version</td><td class="fs-sm">v<?= $sample['current_version'] ?></td></tr>
                    <tr><td class="text-muted fw-600 fs-sm">Created</td><td class="fs-sm"><?= fmt_date($sample['created_at']) ?></td></tr>
                </table>
                <?php if ($sample['description']): ?>
                <hr>
                <p class="fs-sm text-muted mb-0"><?= nl2br(sanitize($sample['description'])) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Review Form -->
        <?php if ($sample['status'] === 'in_review'): ?>
        <div class="card">
            <div class="card-header"><i class="fa-solid fa-gavel me-2 text-primary"></i>Submit Review</div>
            <div class="card-body">
                <form method="POST" novalidate>
                    <input type="hidden" name="submit_review" value="1">

                    <div class="mb-3">
                        <label class="form-label">Decision <span class="text-danger">*</span></label>
                        <div class="d-flex flex-wrap gap-2">
                            <label class="btn btn-outline-success flex-fill text-center">
                                <input type="radio" name="decision" value="approved" class="d-none" required>
                                <i class="fa-solid fa-check me-1"></i> Approve
                            </label>
                            <label class="btn btn-outline-warning flex-fill text-center">
                                <input type="radio" name="decision" value="revision_requested" class="d-none">
                                <i class="fa-solid fa-rotate-left me-1"></i> Revise
                            </label>
                            <label class="btn btn-outline-danger flex-fill text-center">
                                <input type="radio" name="decision" value="rejected" class="d-none">
                                <i class="fa-solid fa-xmark me-1"></i> Reject
                            </label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="comment" class="form-label">Comment</label>
                        <textarea class="form-control" id="comment" name="comment" rows="4"
                                  placeholder="Add feedback or notes for the designer..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary w-100" data-confirm="Submit this review?">
                        <i class="fa-solid fa-paper-plane me-2"></i> Submit Review
                    </button>
                </form>
            </div>
        </div>

        <!-- Radio button styling script -->
        <script>
        $(document).ready(function() {
            /* Highlight selected decision button */
            $('input[name="decision"]').on('change', function() {
                $('input[name="decision"]').each(function() {
                    var $label = $(this).closest('label');
                    if (this.checked) {
                        $label.addClass('active');
                    } else {
                        $label.removeClass('active');
                    }
                });
            });
        });
        </script>
        <?php else: ?>
        <div class="card">
            <div class="card-body text-center py-4">
                <p class="text-muted fs-sm mb-0">This sample is not currently in review.</p>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
