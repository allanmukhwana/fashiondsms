<?php
/**
 * ============================================================
 * Fashion DSMS — Review List
 * ============================================================
 * Shows samples awaiting review. Reviewers and admins can
 * approve, reject, or request revisions from here.
 * Designers see the review status of their own samples.
 * ============================================================
 */
require_once __DIR__ . '/header.php';

$uid  = current_user_id();
$role = $current_user['role'];

/* ── Fetch samples based on role ─────────────────────────── */
if (in_array($role, ['reviewer', 'admin'])) {
    /* Reviewers/admins see all samples in review */
    $stmt = $pdo->prepare("
        SELECT s.*, p.name AS project_name, u.full_name AS creator_name,
               (SELECT sv.render_url FROM sample_versions sv WHERE sv.sample_id = s.id ORDER BY sv.version_number DESC LIMIT 1) AS latest_render
        FROM samples s
        LEFT JOIN projects p ON s.project_id = p.id
        LEFT JOIN users u ON s.created_by = u.id
        WHERE s.status = 'in_review'
        ORDER BY s.updated_at DESC
    ");
    $stmt->execute();
} else {
    /* Designers see their own samples that are in review or reviewed */
    $stmt = $pdo->prepare("
        SELECT s.*, p.name AS project_name, u.full_name AS creator_name,
               (SELECT sv.render_url FROM sample_versions sv WHERE sv.sample_id = s.id ORDER BY sv.version_number DESC LIMIT 1) AS latest_render
        FROM samples s
        LEFT JOIN projects p ON s.project_id = p.id
        LEFT JOIN users u ON s.created_by = u.id
        WHERE s.created_by = ? AND s.status IN ('in_review','approved','rejected','revision_requested')
        ORDER BY s.updated_at DESC
    ");
    $stmt->execute([$uid]);
}
$samples = $stmt->fetchAll();
?>

<!-- ══════════════════════════════════════════════════════════
     REVIEW QUEUE
     ══════════════════════════════════════════════════════════ -->
<?php if (in_array($role, ['reviewer', 'admin'])): ?>
<div class="alert alert-info d-flex align-items-center gap-2 mb-4" style="border-radius:var(--radius);">
    <i class="fa-solid fa-info-circle"></i>
    <span class="fs-sm">You are viewing samples submitted for review. Click on a sample to review and take action.</span>
</div>
<?php endif; ?>

<?php if (empty($samples)): ?>
<div class="card">
    <div class="empty-state">
        <i class="fa-solid fa-clipboard-check"></i>
        <h5>No samples to review</h5>
        <p>
            <?php if (in_array($role, ['reviewer', 'admin'])): ?>
                No samples have been submitted for review yet.
            <?php else: ?>
                Submit a sample for review to see it here.
            <?php endif; ?>
        </p>
    </div>
</div>
<?php else: ?>

<!-- Desktop Table View -->
<div class="card d-none d-md-block">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Sample</th>
                    <th>Project</th>
                    <th>Creator</th>
                    <th>Status</th>
                    <th>Version</th>
                    <th>Updated</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($samples as $s): ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <?php if ($s['latest_render']): ?>
                            <img src="<?= sanitize($s['latest_render']) ?>" class="img-preview-thumb" alt="" style="width:44px;height:44px;">
                            <?php else: ?>
                            <div class="img-preview-thumb d-flex align-items-center justify-content-center bg-light text-muted" style="width:44px;height:44px;">
                                <i class="fa-solid fa-shirt"></i>
                            </div>
                            <?php endif; ?>
                            <div>
                                <div class="fw-600 fs-sm"><?= sanitize($s['title']) ?></div>
                                <div class="fs-xs text-muted text-capitalize"><?= str_replace('_', ' ', $s['garment_type']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td class="fs-sm"><?= sanitize($s['project_name']) ?></td>
                    <td class="fs-sm"><?= sanitize($s['creator_name']) ?></td>
                    <td><span class="badge-status badge-<?= $s['status'] ?>"><?= str_replace('_', ' ', $s['status']) ?></span></td>
                    <td class="fs-sm">v<?= $s['current_version'] ?></td>
                    <td class="fs-sm text-muted"><?= fmt_date($s['updated_at']) ?></td>
                    <td>
                        <?php if (in_array($role, ['reviewer', 'admin']) && $s['status'] === 'in_review'): ?>
                        <a href="review_action.php?sample_id=<?= $s['id'] ?>" class="btn btn-primary btn-sm">
                            <i class="fa-solid fa-eye me-1"></i> Review
                        </a>
                        <?php else: ?>
                        <a href="sample_view.php?id=<?= $s['id'] ?>" class="btn btn-outline-primary btn-sm">View</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Mobile Card View -->
<div class="d-md-none">
    <div class="row g-3">
        <?php foreach ($samples as $s): ?>
        <div class="col-12">
            <a href="<?= in_array($role, ['reviewer','admin']) && $s['status'] === 'in_review' ? 'review_action.php?sample_id=' . $s['id'] : 'sample_view.php?id=' . $s['id'] ?>" class="text-decoration-none">
                <div class="card">
                    <div class="card-body py-3 d-flex align-items-center gap-3">
                        <?php if ($s['latest_render']): ?>
                        <img src="<?= sanitize($s['latest_render']) ?>" class="img-preview-thumb" alt="" style="width:50px;height:50px;">
                        <?php else: ?>
                        <div class="img-preview-thumb d-flex align-items-center justify-content-center bg-light text-muted" style="width:50px;height:50px;">
                            <i class="fa-solid fa-shirt"></i>
                        </div>
                        <?php endif; ?>
                        <div class="flex-grow-1 min-width-0">
                            <div class="fw-600 fs-sm text-dark"><?= sanitize($s['title']) ?></div>
                            <div class="fs-xs text-muted"><?= sanitize($s['creator_name']) ?> &middot; <?= sanitize($s['project_name']) ?></div>
                            <div class="mt-1">
                                <span class="badge-status badge-<?= $s['status'] ?>"><?= str_replace('_', ' ', $s['status']) ?></span>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-muted"></i>
                    </div>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
