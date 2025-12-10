<?php
require_once "includes/auth.php";
include "includes/header.php";
require_once "includes/db.php";

$err = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
    $err = "Invalid CSRF token.";
  } else {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT user_id, password, role, section, full_name, officer_position FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res && $res->num_rows === 1) {
      $u = $res->fetch_assoc();
      if (password_verify($password, $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $u['user_id'];
        $_SESSION['role'] = $u['role'];
        $_SESSION["officer_position"] = $u["officer_position"];
        $_SESSION['section'] = $u['section'];
        $_SESSION['full_name'] = $u['full_name'];
        header("Location: dashboard.php");
        exit;
      } else {
        $err = "Invalid credentials.";
      }
    } else {
      $err = "Invalid credentials.";
    }
    $stmt->close();
  }
}
?>

<main>
  <div class="row justify-content-center">
    <div class="col-md-5">
      <div class="card">
        <div class="card-header">
          <h3 class="mb-0">Login to ClassConnect</h3>
        </div>
        <div class="card-body">
          <?php if ($err): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
          <?php endif; ?>

          <form method="post" onsubmit="return validateLogin();">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <div class="mb-3">
              <label class="form-label">CCA Email</label>
              <input class="form-control" name="email" type="email" placeholder="your.email@cca.edu.ph" required>
            </div>

            <div class="mb-3">
              <label class="form-label">Password</label>
              <input class="form-control" name="password" type="password" placeholder="Enter your password" required>
            </div>

            <button class="btn btn-primary w-100" type="submit">Login</button>
          </form>

          <hr class="my-4">

          <p class="text-center mb-0">
            Don't have an account?
            <a href="register.php" class="fw-bold">Register here</a>
          </p>
        </div>
      </div>
    </div>
  </div>
</main>

<?php include "includes/footer.php"; ?>