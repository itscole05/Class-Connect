<?php
require_once "includes/auth.php";
require_login();
include "includes/header.php";
require_once "includes/db.php";

$section = $conn->real_escape_string($_SESSION['section']);
$typeFilter = isset($_GET['type']) ? $_GET['type'] : '';

// Fetch user profile picture
$stmt = $conn->prepare("SELECT profile_picture FROM users WHERE user_id=?");
if ($stmt === false) {
  die("Database error: " . $conn->error);
}
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();
$profile_pic = $user_data['profile_picture'] ?? null;
$stmt->close();

// Fetch posts based on filter
$sql = "SELECT p.*, u.full_name, u.role, u.officer_position FROM posts p
        JOIN users u ON p.user_id = u.user_id
        WHERE p.section = ?
        " . ($typeFilter ? " AND p.type = ?" : "") . "
        ORDER BY p.created_at DESC";

if ($typeFilter) {
  $stmt = $conn->prepare($sql);
  if ($stmt === false) {
    die("Database error: " . $conn->error);
  }
  $stmt->bind_param("ss", $section, $typeFilter);
} else {
  $stmt = $conn->prepare($sql);
  if ($stmt === false) {
    die("Database error: " . $conn->error);
  }
  $stmt->bind_param("s", $section);
}
$stmt->execute();
$result = $stmt->get_result();

// Fetch modules separately for dedicated display
$modules_stmt = $conn->prepare("SELECT p.*, u.full_name FROM posts p
                               JOIN users u ON p.user_id = u.user_id
                               WHERE p.section = ? AND p.type = 'module'
                               ORDER BY p.created_at DESC
                               LIMIT 5");
if ($modules_stmt === false) {
  die("Database error: " . $conn->error);
}
$modules_stmt->bind_param("s", $section);
$modules_stmt->execute();
$modules_result = $modules_stmt->get_result();

// Fetch tasks for user's section (show latest 5)
$tasks_stmt = $conn->prepare("SELECT * FROM tasks WHERE section = ? ORDER BY due_date ASC LIMIT 5");
if ($tasks_stmt === false) {
  $tasks_result = null;
} else {
  $tasks_stmt->bind_param("s", $section);
  $tasks_stmt->execute();
  $tasks_result = $tasks_stmt->get_result();
}
?>

<main>
  <div class="row">
    <div class="col-md-8">
      <div class="mb-4">
        <h2>Section <?= htmlspecialchars($_SESSION['section']) ?> Feed</h2>
        <p class="text-muted">Stay updated with all class announcements, modules, and reminders</p>
      </div>

      <div class="card mb-4">
        <div class="card-body">
          <form class="d-flex gap-2" method="get">
            <select class="form-select" name="type">
              <option value="">📋 All Posts</option>
              <option value="announcement" <?= $typeFilter === 'announcement' ? 'selected' : '' ?>>📢 Announcements</option>
              <option value="module" <?= $typeFilter === 'module' ? 'selected' : '' ?>>📚 Modules</option>
              <option value="reminder" <?= $typeFilter === 'reminder' ? 'selected' : '' ?>>⏰ Reminders</option>
            </select>
            <button class="btn btn-primary" type="submit">Filter</button>
          </form>
        </div>
      </div>

      <?php if ($result->num_rows === 0): ?>
        <div class="card text-center py-5">
          <div class="card-body">
            <h5 class="text-muted">No posts yet</h5>
            <p class="text-muted mb-0">Check back later for new announcements and updates from your class officers.</p>
          </div>
        </div>
      <?php else: ?>
        <?php while ($post = $result->fetch_assoc()): ?>
          <div class="post-card">
            <div class="post-meta">
              <div>
                <span class="post-author"><?= htmlspecialchars($post['full_name']) ?></span>
                <?php if ($post['role'] === 'officer'): ?>
                  <span class="badge" style="background-color: var(--secondary-color);">
                    <?= htmlspecialchars($post['officer_position']) ?>
                  </span>
                <?php endif; ?>
              </div>
              <small><?= date('M d, Y • H:i', strtotime($post['created_at'])) ?></small>
            </div>

            <h5 class="card-title"><?= htmlspecialchars($post['title']) ?></h5>
            <span class="post-type"><?= ucfirst($post['type']) ?></span>

            <div class="post-content mt-2">
              <?= nl2br(htmlspecialchars($post['content'])) ?>
            </div>

            <?php if (!empty($post['file_path'])): ?>
              <a class="btn btn-sm btn-outline-primary" href="<?= htmlspecialchars($post['file_path']) ?>" download>
                📥 Download File
              </a>
            <?php endif; ?>

            <?php if (is_officer() && $_SESSION['user_id'] == $post['user_id']): ?>
              <div class="post-actions">
                <a href="officer/edit_post.php?id=<?= $post['post_id'] ?>" class="btn btn-sm btn-secondary">✏️ Edit</a>
                <a href="officer/delete_post.php?id=<?= $post['post_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this post?')">🗑️ Delete</a>
              </div>
            <?php endif; ?>
          </div>
        <?php endwhile; ?>
      <?php endif; ?>
    </div>

    <div class="col-md-4">
      <!-- Profile Card -->
      <div class="sidebar">
        <!-- Profile Picture -->
        <?php if ($profile_pic && file_exists($profile_pic)): ?>
          <img src="<?= htmlspecialchars($profile_pic) ?>" alt="Profile Picture" class="sidebar-profile-picture">
        <?php else: ?>
          <div class="sidebar-profile-placeholder">
            <span>No Photo</span>
          </div>
        <?php endif; ?>

        <h5>👤 Your Profile</h5>
        <div class="sidebar-item">
          <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong>
        </div>
        <div class="sidebar-item">
          <strong>Section:</strong> <?= htmlspecialchars($_SESSION['section']) ?>
        </div>
        <div class="sidebar-item">
          <strong>Role:</strong>
          <span class="badge" style="background-color: var(--primary-color);">
            <?= ucfirst(htmlspecialchars($_SESSION['role'])) ?>
          </span>
        </div>
        <?php if ($_SESSION['role'] === 'officer'): ?>
          <div class="sidebar-item">
            <strong>Position:</strong> <?= htmlspecialchars($_SESSION['officer_position']) ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Quick Actions -->
      <?php if ($_SESSION['role'] === 'officer'): ?>
        <div class="sidebar mt-3">
          <h5>⚡ Quick Actions</h5>
          <a href="officer/create_post.php" class="btn btn-primary w-100 mb-2">
            ➕ Create Post
          </a>
          <a href="edit_profile.php" class="btn btn-outline-primary w-100">
            ✏️ Edit Profile
          </a>
        </div>
      <?php else: ?>
        <div class="sidebar mt-3">
          <a href="edit_profile.php" class="btn btn-primary w-100">
            ✏️ Edit Profile
          </a>
        </div>
      <?php endif; ?>

      <!-- Learning Materials Section -->
      <div class="sidebar mt-3">
        <h5>📚 Learning Materials</h5>
        <?php if ($modules_result->num_rows === 0): ?>
          <p class="text-muted mb-0"><small>No modules available yet.</small></p>
        <?php else: ?>
          <div class="modules-list">
            <?php while ($module = $modules_result->fetch_assoc()): ?>
              <div class="module-item">
                <div class="module-header">
                  <h6 class="mb-1"><?= htmlspecialchars($module['title']) ?></h6>
                  <small class="text-muted"><?= htmlspecialchars($module['full_name']) ?></small>
                </div>
                <p class="module-excerpt mb-2"><?= substr(htmlspecialchars($module['content']), 0, 80) ?>...</p>
                <?php if (!empty($module['file_path'])): ?>
                  <a href="<?= htmlspecialchars($module['file_path']) ?>" class="btn btn-sm btn-outline-primary" download>
                    📥 Download
                  </a>
                <?php endif; ?>

                <!-- Tasks Section -->
                <div class="sidebar mt-3">
                  <h5>📝 Tasks</h5>
                  <?php if (!$tasks_result || $tasks_result->num_rows === 0): ?>
                    <p class="text-muted mb-0"><small>No tasks for your section.</small></p>
                  <?php else: ?>
                    <ul class="list-group">
                      <?php while ($task = $tasks_result->fetch_assoc()): ?>
                        <li class="list-group-item">
                          <div class="d-flex justify-content-between">
                            <div>
                              <strong><?= htmlspecialchars($task['title']) ?></strong>
                              <div class="small text-muted"><?= nl2br(htmlspecialchars($task['description'])) ?></div>
                              <?php if (!empty($task['due_date'])): ?>
                                <div class="small text-muted">Due: <?= htmlspecialchars($task['due_date']) ?></div>
                              <?php endif; ?>
                              <?php if (!empty($task['assigned_by'])): ?>
                                <div class="small text-muted">Assigned by: <?= htmlspecialchars($task['assigned_by']) ?></div>
                              <?php endif; ?>
                            </div>
                          </div>
                        </li>
                      <?php endwhile; ?>
                    </ul>
                    <?php if ($_SESSION['role'] === 'officer'): ?>
                      <a href="officer/manage_class.php" class="btn btn-sm btn-outline-primary w-100 mt-2">Manage Tasks & Schedules</a>
                    <?php endif; ?>
                    <a href="tasks.php" class="btn btn-sm btn-outline-secondary w-100 mt-2">View All Tasks</a>
                  <?php endif; ?>
                </div>
              </div>
            <?php endwhile; ?>
          </div>
          <a href="dashboard.php?type=module" class="btn btn-sm btn-outline-primary w-100 mt-2">
            View All Modules
          </a>
        <?php endif; ?>
      </div>

      <!-- Statistics Card -->
      <div class="sidebar mt-3">
        <h5>📊 Stats</h5>
        <?php
        // Count total posts
        $count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM posts WHERE section = ?");
        if ($count_stmt === false) {
          echo "<p class='text-danger'>Error loading statistics</p>";
        } else {
          $count_stmt->bind_param("s", $section);
          $count_stmt->execute();
          $count_result = $count_stmt->get_result();
          $count_row = $count_result->fetch_assoc();
          $total_posts = $count_row['total'] ?? 0;
          $count_stmt->close();

          // Count modules
          $modules_count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM posts WHERE section = ? AND type = 'module'");
          if ($modules_count_stmt === false) {
            $total_modules = 0;
          } else {
            $modules_count_stmt->bind_param("s", $section);
            $modules_count_stmt->execute();
            $modules_count_result = $modules_count_stmt->get_result();
            $modules_count_row = $modules_count_result->fetch_assoc();
            $total_modules = $modules_count_row['total'] ?? 0;
            $modules_count_stmt->close();
          }

          // Count tasks
          $tasks_count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM tasks WHERE section = ?");
          if ($tasks_count_stmt === false) {
            $total_tasks = 0;
          } else {
            $tasks_count_stmt->bind_param("s", $section);
            $tasks_count_stmt->execute();
            $tasks_count_result = $tasks_count_stmt->get_result();
            $tasks_count_row = $tasks_count_result->fetch_assoc();
            $total_tasks = $tasks_count_row['total'] ?? 0;
            $tasks_count_stmt->close();
          }
        ?>
          <div class="stat-item">
            <span class="stat-label">Total Posts</span>
            <span class="stat-value"><?= $total_posts ?></span>
          </div>
          <div class="stat-item">
            <span class="stat-label">Learning Materials</span>
            <span class="stat-value"><?= $total_modules ?></span>
          </div>
          <div class="stat-item">
            <span class="stat-label">Tasks</span>
            <span class="stat-value"><?= $total_tasks ?? 0 ?></span>
          </div>
        <?php } ?>
      </div>
    </div>
  </div>
</main>

<?php include "includes/footer.php"; ?>