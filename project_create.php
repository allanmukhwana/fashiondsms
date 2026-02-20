<?php
/**
 * ============================================================
 * Fashion DSMS — Create New Project
 * ============================================================
 * Allows users to create a new project (collection / season)
 * to organize their digital samples.
 * ============================================================
 */
require_once __DIR__ . '/header.php';

$uid   = current_user_id();
$error = '';

/* ── Handle POST ─────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (empty($name)) {
        $error = 'Please enter a project name.';
    } else {
        /* Create project */
        $stmt = $pdo->prepare("INSERT INTO projects (name, description, owner_id) VALUES (?, ?, ?)");
        $stmt->execute([$name, $description, $uid]);
        $project_id = $pdo->lastInsertId();

        /* Add user as owner */
        $stmt = $pdo->prepare("INSERT INTO project_members (project_id, user_id, role) VALUES (?, ?, 'owner')");
        $stmt->execute([$project_id, $uid]);

        /* Log activity */
        $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$uid, 'created project', 'project', $project_id, $name]);

        set_flash('success', 'Project "' . $name . '" created successfully.');
        redirect('project_list.php');
    }
}
?>

<!-- ══════════════════════════════════════════════════════════
     CREATE PROJECT FORM
     ══════════════════════════════════════════════════════════ -->
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header d-flex align-items-center gap-2">
                <i class="fa-solid fa-folder-plus text-primary"></i>
                <span>Create New Project</span>
            </div>
            <div class="card-body">

                <?php if ($error): ?>
                <div class="alert alert-danger py-2 fs-sm"><?= sanitize($error) ?></div>
                <?php endif; ?>

                <form method="POST" novalidate>
                    <div class="mb-3">
                        <label for="name" class="form-label">Project Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name"
                               placeholder="e.g. Spring/Summer 2026 Collection"
                               value="<?= sanitize($_POST['name'] ?? '') ?>" required autofocus>
                    </div>

                    <div class="mb-4">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"
                                  placeholder="Describe this collection or season..."><?= sanitize($_POST['description'] ?? '') ?></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fa-solid fa-plus me-2"></i> Create Project
                        </button>
                        <a href="project_list.php" class="btn btn-light btn-lg">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
