<?php
require_once "includes/auth.php";
require_login();
require_once "includes/db.php";
include "includes/header.php";

$section = $conn->real_escape_string($_SESSION['section']);

$tasks = [];
$tstmt = $conn->prepare("SELECT * FROM tasks WHERE section = ? ORDER BY due_date ASC, created_at DESC");
if ($tstmt !== false) {
    $tstmt->bind_param('s', $section);
    $tstmt->execute();
    $tres = $tstmt->get_result();
    while ($r = $tres->fetch_assoc()) $tasks[] = $r;
    $tstmt->close();
}
?>
<main class="container mt-4">
    <h2>Tasks — <?= htmlspecialchars($section) ?></h2>
    <p class="text-muted">All tasks assigned to your section.</p>

    <?php if (empty($tasks)): ?>
        <div class="card">
            <div class="card-body text-muted">No tasks found.</div>
        </div>
    <?php else: ?>
        <div class="list-group">
            <?php foreach ($tasks as $t): ?>
                <div class="list-group-item">
                    <div class="d-flex w-100 justify-content-between">
                        <h5 class="mb-1"><?= htmlspecialchars($t['title']) ?></h5>
                        <small class="text-muted"><?= htmlspecialchars($t['due_date']) ?: 'No due date' ?></small>
                    </div>
                    <?php if (!empty($t['description'])): ?>
                        <p class="mb-1"><?= nl2br(htmlspecialchars($t['description'])) ?></p>
                    <?php endif; ?>
                    <small class="text-muted">Assigned by: <?= htmlspecialchars($t['assigned_by'] ?? '—') ?> • Created: <?= date('M d, Y', strtotime($t['created_at'])) ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($_SESSION['role'] === 'officer'): ?>
        <div class="mt-3">
            <a href="officer/manage_class.php" class="btn btn-primary">Manage Tasks & Schedules</a>
        </div>
    <?php endif; ?>

</main>

<?php include "includes/footer.php"; ?>