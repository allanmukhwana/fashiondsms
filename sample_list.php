<?php
/**
 * ============================================================
 * Fashion DSMS — Sample List
 * ============================================================
 * Displays all digital samples for the current user.
 * Supports filtering by status and search.
 * ============================================================
 */
require_once __DIR__ . '/header.php';

$uid = current_user_id();

/* ── Filters ─────────────────────────────────────────────── */
$filter_status  = $_GET['status'] ?? '';
$filter_search  = trim($_GET['q'] ?? '');
$filter_project = intval($_GET['project'] ?? 0);

/* ── Build Query ─────────────────────────────────────────── */
$where  = "WHERE s.created_by = ?";
$params = [$uid];

if ($filter_status && in_array($filter_status, ['draft','in_review','revision_requested','approved','rejected'])) {
    $where .= " AND s.status = ?";
    $params[] = $filter_status;
}

if ($filter_search) {
    $where .= " AND (s.title LIKE ? OR s.description LIKE ?)";
    $params[] = "%$filter_search%";
    $params[] = "%$filter_search%";
}

if ($filter_project > 0) {
    $where .= " AND s.project_id = ?";
    $params[] = $filter_project;
}

$stmt = $pdo->prepare("
    SELECT s.*, p.name AS project_name,
           (SELECT sv.render_url FROM sample_versions sv WHERE sv.sample_id = s.id ORDER BY sv.version_number DESC LIMIT 1) AS latest_render
    FROM samples s
    LEFT JOIN projects p ON s.project_id = p.id
    $where
    ORDER BY s.updated_at DESC
");
$stmt->execute($params);
$samples = $stmt->fetchAll();

/* ── Fetch user's projects for filter dropdown ───────────── */
$stmt = $pdo->prepare("
    SELECT p.id, p.name FROM projects p
    INNER JOIN project_members pm ON pm.project_id = p.id
    WHERE pm.user_id = ?
    ORDER BY p.name
");
$stmt->execute([$uid]);
$projects = $stmt->fetchAll();

/* ── Status counts ───────────────────────────────────────── */
$stmt = $pdo->prepare("SELECT status, COUNT(*) as cnt FROM samples WHERE created_by = ? GROUP BY status");
$stmt->execute([$uid]);
$status_counts = [];
foreach ($stmt->fetchAll() as $row) {
    $status_counts[$row['status']] = $row['cnt'];
}
$total_count = array_sum($status_counts);
?>

<!-- ══════════════════════════════════════════════════════════
     FILTERS BAR
     ══════════════════════════════════════════════════════════ -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <!-- Search -->
            <div class="col-12 col-md-4">
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" class="form-control" name="q" placeholder="Search samples..."
                           value="<?= sanitize($filter_search) ?>">
                </div>
            </div>

            <!-- Status Filter -->
            <div class="col-6 col-md-3">
                <select class="form-select" name="status">
                    <option value="">All Statuses (<?= $total_count ?>)</option>
                    <option value="draft" <?= $filter_status === 'draft' ? 'selected' : '' ?>>Draft (<?= $status_counts['draft'] ?? 0 ?>)</option>
                    <option value="in_review" <?= $filter_status === 'in_review' ? 'selected' : '' ?>>In Review (<?= $status_counts['in_review'] ?? 0 ?>)</option>
                    <option value="approved" <?= $filter_status === 'approved' ? 'selected' : '' ?>>Approved (<?= $status_counts['approved'] ?? 0 ?>)</option>
                    <option value="revision_requested" <?= $filter_status === 'revision_requested' ? 'selected' : '' ?>>Revision (<?= $status_counts['revision_requested'] ?? 0 ?>)</option>
                    <option value="rejected" <?= $filter_status === 'rejected' ? 'selected' : '' ?>>Rejected (<?= $status_counts['rejected'] ?? 0 ?>)</option>
                </select>
            </div>

            <!-- Project Filter -->
            <div class="col-6 col-md-3">
                <select class="form-select" name="project">
                    <option value="0">All Projects</option>
                    <?php foreach ($projects as $proj): ?>
                    <option value="<?= $proj['id'] ?>" <?= $filter_project == $proj['id'] ? 'selected' : '' ?>>
                        <?= sanitize($proj['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Filter Button -->
            <div class="col-12 col-md-2">
                <button type="submit" class="btn btn-outline-primary w-100">
                    <i class="fa-solid fa-filter me-1"></i> Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════
     SAMPLE GRID
     ══════════════════════════════════════════════════════════ -->
<?php if (empty($samples)): ?>
<div class="card">
    <div class="empty-state">
        <i class="fa-solid fa-shirt"></i>
        <h5>No samples found</h5>
        <p>
            <?php if ($filter_status || $filter_search): ?>
                Try adjusting your filters or search query.
            <?php else: ?>
                Create your first digital sample to get started.
            <?php endif; ?>
        </p>
        <a href="sample_create.php" class="btn btn-primary">
            <i class="fa-solid fa-plus me-1"></i> New Sample
        </a>
    </div>
</div>
<?php else: ?>
<div class="row g-3">
    <?php foreach ($samples as $sample): ?>
    <div class="col-6 col-md-4 col-lg-3">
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
                    <div class="mt-1 fs-xs text-muted"><?= sanitize($sample['project_name'] ?? 'No project') ?></div>
                </div>
            </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
