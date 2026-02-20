<?php
/**
 * ============================================================
 * Fashion DSMS — Project List
 * ============================================================
 * Displays all projects the current user belongs to.
 * Projects group samples into collections / seasons.
 * ============================================================
 */
require_once __DIR__ . '/header.php';

$uid = current_user_id();

/* ── Fetch user's projects with sample counts ────────────── */
$stmt = $pdo->prepare("
    SELECT p.*, pm.role AS member_role, u.full_name AS owner_name,
           (SELECT COUNT(*) FROM samples s WHERE s.project_id = p.id) AS sample_count,
           (SELECT COUNT(*) FROM project_members pm2 WHERE pm2.project_id = p.id) AS member_count
    FROM projects p
    INNER JOIN project_members pm ON pm.project_id = p.id AND pm.user_id = ?
    LEFT JOIN users u ON p.owner_id = u.id
    ORDER BY p.updated_at DESC
");
$stmt->execute([$uid]);
$projects = $stmt->fetchAll();
?>

<!-- ══════════════════════════════════════════════════════════
     HEADER BAR
     ══════════════════════════════════════════════════════════ -->
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <p class="text-muted fs-sm mb-0"><?= count($projects) ?> project(s)</p>
    </div>
    <a href="project_create.php" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-plus me-1"></i> New Project
    </a>
</div>

<!-- ══════════════════════════════════════════════════════════
     PROJECT GRID
     ══════════════════════════════════════════════════════════ -->
<?php if (empty($projects)): ?>
<div class="card">
    <div class="empty-state">
        <i class="fa-solid fa-folder-open"></i>
        <h5>No projects yet</h5>
        <p>Create a project to organize your digital samples into collections or seasons.</p>
        <a href="project_create.php" class="btn btn-primary">
            <i class="fa-solid fa-plus me-1"></i> New Project
        </a>
    </div>
</div>
<?php else: ?>
<div class="row g-3">
    <?php foreach ($projects as $proj): ?>
    <div class="col-12 col-md-6 col-lg-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <div>
                        <h6 class="fw-700 mb-1"><?= sanitize($proj['name']) ?></h6>
                        <span class="badge-status badge-<?= $proj['status'] === 'active' ? 'success' : 'draft' ?>"><?= $proj['status'] ?></span>
                    </div>
                    <div class="text-muted fs-xs text-capitalize"><?= $proj['member_role'] ?></div>
                </div>

                <?php if ($proj['description']): ?>
                <p class="fs-sm text-muted mb-3" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                    <?= sanitize($proj['description']) ?>
                </p>
                <?php endif; ?>

                <div class="d-flex gap-3 fs-xs text-muted mb-3">
                    <span><i class="fa-solid fa-shirt me-1"></i><?= $proj['sample_count'] ?> samples</span>
                    <span><i class="fa-solid fa-users me-1"></i><?= $proj['member_count'] ?> members</span>
                </div>

                <div class="d-flex align-items-center justify-content-between">
                    <span class="fs-xs text-muted"><?= fmt_date($proj['created_at']) ?></span>
                    <a href="sample_list.php?project=<?= $proj['id'] ?>" class="btn btn-outline-primary btn-sm">
                        View Samples <i class="fa-solid fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
