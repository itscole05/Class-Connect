<?php
require_once "includes/auth.php";
include "includes/header.php";
require_once "includes/db.php";

$errors = [];
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
    $errors[] = "Invalid CSRF token.";
  } else {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    $section = trim($_POST['section']);
    $role = $_POST["role"] === "officer" ? "officer" : "student";
    $officer_position = ($role === "officer") ? $_POST["officer_position"] : "None";


    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/@cca\.edu\.ph$/i', $email)) {
      $errors[] = "Please use a valid CCA email address (ending with @cca.edu.ph).";
    }
    if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters.";
    if ($password !== $confirm) $errors[] = "Passwords do not match.";
    if (empty($name) || empty($section)) $errors[] = "Name and section required.";

    if (empty($errors)) {
      $hash = password_hash($password, PASSWORD_DEFAULT);
      $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, section, role, officer_position)
                        VALUES (?, ?, ?, ?, ?, ?)");
      $stmt->bind_param("ssssss", $name, $email, $hash, $section, $role, $officer_position);

      if ($stmt->execute()) {
        $success = "Account created successfully! You can now log in.";
      } else {
        if ($conn->errno === 1062) {
          $errors[] = "Email already registered.";
        } else {
          $errors[] = "DB error: " . $conn->error;
        }
      }
      $stmt->close();
    }
  }
}
?>

<main>
  <div class="row justify-content-center">
    <div class="col-md-6">
      <div class="card">
        <div class="card-header">
          <h3 class="mb-0">Create Your Account</h3>
        </div>
        <div class="card-body">
          <?php if ($errors): ?>
            <div class="alert alert-danger">
              <strong>Please fix the following errors:</strong>
              <ul class="mb-0 mt-2">
                <?php foreach ($errors as $e) echo "<li>{$e}</li>"; ?>
              </ul>
            </div>
          <?php endif; ?>
          <?php if ($success): ?>
            <div class="alert alert-success">
              <strong>✓ Success!</strong><br>
              <?= htmlspecialchars($success) ?>
            </div>
          <?php endif; ?>

          <form method="post" onsubmit="return validateRegister();" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <div class="mb-3">
              <label class="form-label">Full Name</label>
              <input class="form-control" name="name" placeholder="John Doe" required>
            </div>

            <div class="mb-3">
              <label class="form-label">CCA Email</label>
              <input class="form-control" name="email" type="email" placeholder="your.email@cca.edu.ph" required>
              <small class="form-text">Must end with <code>@cca.edu.ph</code></small>
            </div>

            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Password</label>
                <input class="form-control" name="password" type="password" placeholder="At least 6 characters" required>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Confirm Password</label>
                <input class="form-control" name="confirm_password" type="password" placeholder="Re-enter password" required>
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label">Section</label>
              <input class="form-control" name="section" placeholder="e.g., BSCS-7A" required>
            </div>

            <div class="mb-3">
              <label class="form-label">Role</label>
              <select class="form-select" name="role" id="roleSelect" onchange="toggleOfficerPosition()">
                <option value="student">Student</option>
                <option value="officer">Class Officer</option>
              </select>
            </div>

            <div class="mb-3" id="officerPositionDiv" style="display:none;">
              <label class="form-label">Officer Position</label>
              <select class="form-select" name="officer_position">
                <option value="President">Class President</option>
                <option value="Vice President">Vice President</option>
                <option value="Secretary">Secretary</option>
                <option value="Treasurer">Treasurer</option>
              </select>
            </div>

            <button class="btn btn-primary w-100" type="submit">Create Account</button>
          </form>

          <hr class="my-4">

          <p class="text-center mb-0">
            Already have an account?
            <a href="login.php" class="fw-bold">Login here</a>
          </p>
        </div>
      </div>
    </div>
  </div>
</main>

<script>
  function toggleOfficerPosition() {
    const role = document.getElementById('roleSelect').value;
    document.getElementById('officerPositionDiv').style.display =
      (role === 'officer') ? 'block' : 'none';
  }
</script>

<?php include "includes/footer.php"; ?>

<?php include "includes/footer.php"; ?>