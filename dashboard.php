<?php
/**
 * ============================================================
 * Fashion DSMS — Dashboard
 * ============================================================
 * Main dashboard showing stats, recent samples, and activity.
 * ============================================================
 */
require_once __DIR__ . '/header.php';

$uid = current_user_id();

/* ── Fetch Stats ─────────────────────────────────────────── */
// Total samples by this user
$stmt = $pdo->prepare("SELECT COUNT(*) FROM samples WHERE created_by = ?");
$stmt->execute([$uid]);
$total_samples = $stmt->fetchColumn();

// Samples in review
$stmt = $pdo->prepare("SELECT COUNT(*) FROM samples WHERE created_by = ? AND status = 'in_review'");
$stmt->execute([$uid]);
$in_review = $stmt->fetchColumn();

// Approved samples
$stmt = $pdo->prepare("SELECT COUNT(*) FROM samples WHERE created_by = ? AND status = 'approved'");
$stmt->execute([$uid]);
$approved = $stmt->fetchColumn();

// Total projects
$stmt = $pdo->prepare("SELECT COUNT(*) FROM project_members WHERE user_id = ?");
$stmt->execute([$uid]);
$total_projects = $stmt->fetchColumn();

// Pending reviews (for reviewers/admins)
$pending_reviews = 0;
if (in_array($current_user['role'], ['reviewer', 'admin'])) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM samples WHERE status = 'in_review'");
    $pending_reviews = $stmt->fetchColumn();
}

/* ── Recent Samples ──────────────────────────────────────── */
$stmt = $pdo->prepare("
    SELECT s.*, p.name AS project_name,
           (SELECT sv.render_url FROM sample_versions sv WHERE sv.sample_id = s.id ORDER BY sv.version_number DESC LIMIT 1) AS latest_render
    FROM samples s
    LEFT JOIN projects p ON s.project_id = p.id
    WHERE s.created_by = ?
    ORDER BY s.updated_at DESC
    LIMIT 6
");
$stmt->execute([$uid]);
$recent_samples = $stmt->fetchAll();

/* ── Recent Activity ─────────────────────────────────────── */
$stmt = $pdo->prepare("
    SELECT al.*, u.full_name
    FROM activity_log al
    LEFT JOIN users u ON al.user_id = u.id
    WHERE al.user_id = ?
    ORDER BY al.created_at DESC
    LIMIT 8
");
$stmt->execute([$uid]);
$activities = $stmt->fetchAll();
?>

<!-- ══════════════════════════════════════════════════════════
     STAT CARDS
     ══════════════════════════════════════════════════════════ -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon primary"><i class="fa-solid fa-shirt"></i></div>
            <div>
                <div class="stat-value"><?= $total_samples ?></div>
                <div class="stat-label">Total Samples</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon info"><i class="fa-solid fa-clock"></i></div>
            <div>
                <div class="stat-value"><?= $in_review ?></div>
                <div class="stat-label">In Review</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon success"><i class="fa-solid fa-circle-check"></i></div>
            <div>
                <div class="stat-value"><?= $approved ?></div>
                <div class="stat-label">Approved</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon warning"><i class="fa-solid fa-folder-open"></i></div>
            <div>
                <div class="stat-value"><?= $total_projects ?></div>
                <div class="stat-label">Projects</div>
            </div>
        </div>
    </div>
</div>

<?php if (in_array($current_user['role'], ['reviewer', 'admin']) && $pending_reviews > 0): ?>
<!-- ── Reviewer Banner ───────────────────────────────────── -->
<div class="alert alert-info d-flex align-items-center gap-3 mb-4" style="border-radius:var(--radius);">
    <i class="fa-solid fa-bell fa-lg"></i>
    <div>
        <strong><?= $pending_reviews ?> sample(s)</strong> awaiting your review.
        <a href="review_list.php" class="fw-600">View now &rarr;</a>
    </div>
</div>
<?php endif; ?>

<div class="row g-4">

    <!-- ══════════════════════════════════════════════════════
         RECENT SAMPLES
         ══════════════════════════════════════════════════════ -->
    <div class="col-lg-8">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h5 class="fw-700 mb-0">Recent Samples</h5>
            <a href="sample_list.php" class="fs-sm fw-600">View all &rarr;</a>
        </div>

        <?php if (empty($recent_samples)): ?>
        <div class="card">
            <div class="empty-state">
                <i class="fa-solid fa-shirt"></i>
                <h5>No samples yet</h5>
                <p>Create your first digital sample to get started.</p>
                <a href="sample_create.php" class="btn btn-primary">
                    <i class="fa-solid fa-plus me-1"></i> New Sample
                </a>
            </div>
        </div>
        <?php else: ?>
        <div class="row g-3">
            <?php foreach ($recent_samples as $sample): ?>
            <div class="col-6 col-md-4">
                <a href="sample_view.php?id=<?= $sample['id'] ?>" class="text-decoration-none">
                    <div class="sample-card">
                        <div class="sample-img">
                            <?php if ($sample['latest_render']): ?>
                                <img src="<?= sanitize($sample['latest_render']) ?>" alt="<?= sanitize($sample['title']) ?>">
                            <?php elseif ($sample['techpack_url']): ?>
                                <img src="<?= sanitize($sample['techpack_url']) ?>" alt="<?= sanitize($sample['title']) ?>">
                            <?php else: ?>
                                <i class="fa-solid fa-shirt"></i>
                            <?php endif; ?>
                        </div>
                        <div class="sample-body">
                            <div class="sample-title"><?= sanitize($sample['title']) ?></div>
                            <div class="sample-meta">
                                <span class="badge-status badge-<?= $sample['status'] ?>"><?= str_replace('_', ' ', $sample['status']) ?></span>
                                <span>v<?= $sample['current_version'] ?></span>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- ══════════════════════════════════════════════════════
         ACTIVITY FEED
         ══════════════════════════════════════════════════════ -->
    <div class="col-lg-4">
        <h5 class="fw-700 mb-3">Recent Activity</h5>
        <div class="card">
            <div class="card-body p-0">
                <?php if (empty($activities)): ?>
                <div class="text-center py-4">
                    <p class="text-muted fs-sm mb-0">No activity yet.</p>
                </div>
                <?php else: ?>
                <div class="px-3 py-2">
                    <?php foreach ($activities as $act): ?>
                    <div class="activity-item">
                        <div class="activity-icon bg-primary-light text-primary">
                            <?php
                            /* Pick icon based on action */
                            $icon = 'fa-solid fa-circle-info';
                            if (str_contains($act['action'], 'created'))  $icon = 'fa-solid fa-plus';
                            if (str_contains($act['action'], 'approved')) $icon = 'fa-solid fa-check';
                            if (str_contains($act['action'], 'rejected')) $icon = 'fa-solid fa-xmark';
                            if (str_contains($act['action'], 'review'))   $icon = 'fa-solid fa-eye';
                            if (str_contains($act['action'], 'render'))   $icon = 'fa-solid fa-wand-magic-sparkles';
                            if (str_contains($act['action'], 'register')) $icon = 'fa-solid fa-user-plus';
                            ?>
                            <i class="<?= $icon ?>"></i>
                        </div>
                        <div>
                            <div class="activity-text">
                                <strong><?= sanitize($act['full_name']) ?></strong>
                                <?= sanitize($act['action']) ?>
                                <?php if ($act['details']): ?>
                                    — <?= sanitize($act['details']) ?>
                                <?php endif; ?>
                            </div>
                            <div class="activity-time"><?= fmt_datetime($act['created_at']) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
