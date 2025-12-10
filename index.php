<?php
require_once "includes/auth.php";
require_once "includes/db.php";
include "includes/header.php";
?>

<main>
  <div class="hero-section">
    <h1>Welcome to ClassConnect</h1>
    <p class="lead">A modern portal for class officers to share announcements, modules, reminders, and files with their section.</p>
    <?php if (!is_logged_in()): ?>
      <div class="mt-4">
        <a class="btn btn-primary me-2" href="register.php">Register Now</a>
        <a class="btn btn-outline-primary" href="login.php">Already have an account?</a>
      </div>
    <?php else: ?>
      <a class="btn btn-primary" href="dashboard.php">Go to Dashboard</a>
    <?php endif; ?>
  </div>

  <?php if (!is_logged_in()): ?>
    <div class="row">
      <div class="col-md-4">
        <div class="card text-center">
          <div class="card-body">
            <h5 class="card-title">📢 Announcements</h5>
            <p class="card-text">Stay updated with important class announcements and news from your officers.</p>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card text-center">
          <div class="card-body">
            <h5 class="card-title">📚 Learning Materials</h5>
            <p class="card-text">Access course modules and learning materials shared by your class officers.</p>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card text-center">
          <div class="card-body">
            <h5 class="card-title">⏰ Reminders</h5>
            <p class="card-text">Never miss important deadlines and reminders for class activities.</p>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <!-- Class Schedules Section -->
  <div class="mt-5">
    <h2 class="mb-4" style="color: var(--primary-color); font-weight: bold;">📅 Class Schedules</h2>
    <div class="row">
      <?php
      if (is_logged_in()) {
        $section = $conn->real_escape_string($_SESSION['section']);

        // Fetch schedules for user's section
        $schedules_stmt = $conn->prepare("SELECT * FROM schedules WHERE section = ? ORDER BY day_of_week, start_time");
        if ($schedules_stmt === false) {
          echo '<div class="col-12"><div class="alert alert-info">No schedules available yet.</div></div>';
        } else {
          $schedules_stmt->bind_param("s", $section);
          $schedules_stmt->execute();
          $schedules_result = $schedules_stmt->get_result();

          if ($schedules_result->num_rows === 0) {
            echo '<div class="col-12"><div class="alert alert-info">No schedules available for your section yet.</div></div>';
          } else {
            $days_order = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
            $schedules_by_day = [];

            while ($schedule = $schedules_result->fetch_assoc()) {
              $day = $schedule['day_of_week'];
              if (!isset($schedules_by_day[$day])) {
                $schedules_by_day[$day] = [];
              }
              $schedules_by_day[$day][] = $schedule;
            }

            // Display schedules organized by day
            foreach ($days_order as $day) {
              if (isset($schedules_by_day[$day])) {
                echo '<div class="col-md-6 col-lg-4 mb-3">';
                echo '<div class="card schedule-card" style="border-left: 5px solid var(--primary-color);">';
                echo '<div class="card-header" style="background-color: var(--accent-color);">';
                echo '<h5 class="mb-0">' . htmlspecialchars($day) . '</h5>';
                echo '</div>';
                echo '<div class="card-body">';

                foreach ($schedules_by_day[$day] as $schedule) {
                  echo '<div class="mb-3">';
                  echo '<strong>' . htmlspecialchars($schedule['subject']) . '</strong><br>';
                  echo '<small class="text-muted">⏱️ ' . htmlspecialchars($schedule['start_time']) . ' - ' . htmlspecialchars($schedule['end_time']) . '</small><br>';
                  if (!empty($schedule['room'])) {
                    echo '<small class="text-muted">📍 ' . htmlspecialchars($schedule['room']) . '</small><br>';
                  }
                  if (!empty($schedule['instructor'])) {
                    echo '<small class="text-muted">👨‍🏫 ' . htmlspecialchars($schedule['instructor']) . '</small>';
                  }
                  echo '</div>';
                }

                echo '</div>';
                echo '</div>';
                echo '</div>';
              }
            }
          }
          $schedules_stmt->close();
        }
      } else {
        // Show sample schedules for non-logged-in users
        echo '<div class="col-12"><p class="text-muted">Login to view your class schedules</p></div>';
      }
      ?>
    </div>
  </div>


  <?php include "includes/footer.php"; ?>