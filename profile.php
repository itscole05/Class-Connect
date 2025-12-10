<?php
require_once "includes/auth.php";
require_login();
require_once "includes/db.php";
include "includes/header.php";

$user_id = $_SESSION['user_id'];
$errors = [];
$success = "";

// Fetch current user data
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id=?");
if ($stmt === false) {
    die("Database error: " . $conn->error);
}
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    die("User not found");
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])) {
        $errors[] = "Invalid CSRF token.";
    } else {

        $full_name = trim($_POST["full_name"]);
        $section = trim($_POST["section"]);
        $role = $user["role"]; // cannot change role directly

        // Student-specific fields
        $student_id = $role === "student" ? trim($_POST["student_id"] ?? "") : "";
        $phone = $role === "student" ? trim($_POST["phone"] ?? "") : "";
        $bio = $role === "student" ? trim($_POST["bio"] ?? "") : "";

        // Officer position (if officer)
        $officer_position = ($role === "officer")
            ? $_POST["officer_position"]
            : "None";

        // Validate student fields
        if ($role === "student") {
            if (strlen($student_id) > 0 && !preg_match('/^[A-Za-z0-9\-]+$/', $student_id)) {
                $errors[] = "Student ID must contain only letters, numbers, and dashes.";
            }
            if (strlen($phone) > 0 && !preg_match('/^[0-9\+\-\(\)\s]+$/', $phone)) {
                $errors[] = "Phone number format is invalid.";
            }
            if (strlen($bio) > 500) {
                $errors[] = "Bio must be 500 characters or less.";
            }
        }

        // Handle profile picture upload
        $profile_pic = $user["profile_picture"]; // Keep existing by default
        if (isset($_FILES["profile_picture"]) && $_FILES["profile_picture"]["error"] == 0) {
            $file_type = mime_content_type($_FILES["profile_picture"]["tmp_name"]);
            $allowed_types = ["image/jpeg", "image/png", "image/gif", "image/webp"];

            if (!in_array($file_type, $allowed_types)) {
                $errors[] = "Invalid file type. Please upload an image (JPG, PNG, GIF, WebP).";
            } elseif ($_FILES["profile_picture"]["size"] > 5 * 1024 * 1024) { // 5MB limit
                $errors[] = "File is too large. Maximum size is 5MB.";
            } else {
                // Create uploads directory if it doesn't exist
                if (!is_dir("uploads/profiles")) {
                    mkdir("uploads/profiles", 0755, true);
                }

                $file_ext = pathinfo($_FILES["profile_picture"]["name"], PATHINFO_EXTENSION);
                $file_name = "profile_" . $user_id . "_" . time() . "." . $file_ext;
                $file_path = "uploads/profiles/" . $file_name;

                if (move_uploaded_file($_FILES["profile_picture"]["tmp_name"], $file_path)) {
                    // Delete old profile picture if it exists
                    if ($user["profile_picture"] && file_exists($user["profile_picture"])) {
                        unlink($user["profile_picture"]);
                    }
                    $profile_pic = $file_path;
                } else {
                    $errors[] = "Failed to upload file.";
                }
            }
        }

        // Change password if provided
        $new_pass = $_POST["new_password"];
        $confirm_pass = $_POST["confirm_password"];
        $password_sql = "";
        $password_param = "";

        if (!empty($new_pass)) {
            if (strlen($new_pass) < 6) {
                $errors[] = "New password must be at least 6 characters.";
            }
            if ($new_pass !== $confirm_pass) {
                $errors[] = "Passwords do not match.";
            }

            if (empty($errors)) {
                $password_hash = password_hash($new_pass, PASSWORD_DEFAULT);
                $password_sql = ", password=? ";
            }
        }

        if (empty($errors)) {
            // Prepare update query based on role
            if ($role === "student") {
                if ($password_sql) {
                    $stmt = $conn->prepare("UPDATE users SET full_name=?, section=?, profile_picture=?, student_id=?, phone=?, bio=? $password_sql WHERE user_id=?");
                    if ($stmt === false) {
                        $errors[] = "Database error: " . $conn->error;
                    } else {
                        $stmt->bind_param("ssssssssi", $full_name, $section, $profile_pic, $student_id, $phone, $bio, $password_hash, $user_id);
                    }
                } else {
                    $stmt = $conn->prepare("UPDATE users SET full_name=?, section=?, profile_picture=?, student_id=?, phone=?, bio=? WHERE user_id=?");
                    if ($stmt === false) {
                        $errors[] = "Database error: " . $conn->error;
                    } else {
                        $stmt->bind_param("ssssssi", $full_name, $section, $profile_pic, $student_id, $phone, $bio, $user_id);
                    }
                }
            } else {
                if ($password_sql) {
                    $stmt = $conn->prepare("UPDATE users SET full_name=?, section=?, officer_position=?, profile_picture=? $password_sql WHERE user_id=?");
                    if ($stmt === false) {
                        $errors[] = "Database error: " . $conn->error;
                    } else {
                        $stmt->bind_param("ssssssi", $full_name, $section, $officer_position, $profile_pic, $password_hash, $user_id);
                    }
                } else {
                    $stmt = $conn->prepare("UPDATE users SET full_name=?, section=?, officer_position=?, profile_picture=? WHERE user_id=?");
                    if ($stmt === false) {
                        $errors[] = "Database error: " . $conn->error;
                    } else {
                        $stmt->bind_param("ssssi", $full_name, $section, $officer_position, $profile_pic, $user_id);
                    }
                }
            }

            if (!empty($errors)) {
                // Errors were set, skip execution
            } elseif ($stmt->execute()) {
                $success = "Profile updated successfully.";

                // Update session values
                $_SESSION["full_name"] = $full_name;
                $_SESSION["section"] = $section;
                $_SESSION["officer_position"] = $officer_position;
                $user["profile_picture"] = $profile_pic; // Update local copy

                // Refresh user data
                $refresh_stmt = $conn->prepare("SELECT * FROM users WHERE user_id=?");
                if ($refresh_stmt !== false) {
                    $refresh_stmt->bind_param("i", $user_id);
                    $refresh_stmt->execute();
                    $user = $refresh_stmt->get_result()->fetch_assoc();
                    $refresh_stmt->close();
                }
            }
            if (isset($stmt)) {
                $stmt->close();
            }
        }
    }
}
?>

<main>
    <div class="row justify-content-center">
        <div class="col-md-9">
            <!-- Profile Header -->
            <div class="card mb-4">
                <div class="card-header" style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));">
                    <div class="row align-items-center">
                        <div class="col-md-3 text-center">
                            <?php if ($user['profile_picture'] && file_exists($user['profile_picture'])): ?>
                                <img src="<?= htmlspecialchars($user['profile_picture']) ?>" alt="Profile Picture" class="profile-picture" style="width: 120px; height: 120px;">
                            <?php else: ?>
                                <div class="profile-picture placeholder" style="width: 120px; height: 120px; margin-left: auto; margin-right: auto;">
                                    <span>No Photo</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-9" style="color: white;">
                            <h2 style="color: white; margin-bottom: 0.5rem;"><?= htmlspecialchars($user['full_name']) ?></h2>
                            <p style="margin-bottom: 0.5rem; opacity: 0.95;">
                                <strong>Email:</strong> <?= htmlspecialchars($user['email']) ?>
                            </p>
                            <p style="margin-bottom: 0.5rem; opacity: 0.95;">
                                <strong>Section:</strong> <?= htmlspecialchars($user['section']) ?>
                            </p>
                            <p style="margin-bottom: 0;">
                                <span class="badge" style="background-color: rgba(255,255,255,0.3); color: white;">
                                    <?= ucfirst(htmlspecialchars($user['role'])) ?>
                                </span>
                                <?php if ($user['role'] === 'officer'): ?>
                                    <span class="badge" style="background-color: rgba(255,255,255,0.3); color: white; margin-left: 0.5rem;">
                                        <?= htmlspecialchars($user['officer_position']) ?>
                                    </span>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Edit Profile Form -->
            <div class="card">
                <div class="card-header">
                    <h3 class="mb-0">✏️ Edit Profile & Account</h3>
                </div>
                <div class="card-body">
                    <?php if ($errors): ?>
                        <div class="alert alert-danger">
                            <strong>Please fix the following errors:</strong>
                            <ul class="mb-0 mt-2">
                                <?php foreach ($errors as $e) echo "<li>$e</li>"; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <strong>✓ Success!</strong><br>
                            <?= $success ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                        <!-- Profile Picture Section -->
                        <div class="mb-4">
                            <h5 class="mb-3">📷 Profile Picture</h5>
                            <div class="card bg-light p-3 mb-3">
                                <div class="text-center">
                                    <?php if ($user['profile_picture'] && file_exists($user['profile_picture'])): ?>
                                        <img src="<?= htmlspecialchars($user['profile_picture']) ?>" alt="Profile Picture" class="profile-picture" style="width: 150px; height: 150px;">
                                    <?php else: ?>
                                        <div class="profile-picture placeholder" style="width: 150px; height: 150px; margin-left: auto; margin-right: auto;">
                                            <span>No Photo</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Upload New Picture</label>
                                <input class="form-control" type="file" name="profile_picture" accept="image/*">
                                <small class="form-text">JPG, PNG, GIF, or WebP (Max 5MB)</small>
                            </div>
                        </div>

                        <hr>

                        <!-- Basic Information Section -->
                        <div class="mb-4">
                            <h5 class="mb-3">📋 Basic Information</h5>

                            <div class="mb-3">
                                <label class="form-label">Full Name</label>
                                <input class="form-control" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <input class="form-control" value="<?= htmlspecialchars($user['email']) ?>" disabled>
                                <small class="form-text">Email cannot be changed</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Section</label>
                                <input class="form-control" name="section" value="<?= htmlspecialchars($user['section']) ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Role</label>
                                <input class="form-control" value="<?= ucfirst(htmlspecialchars($user['role'])) ?>" disabled>
                                <small class="form-text">Role cannot be changed</small>
                            </div>
                        </div>

                        <!-- Officer-Specific Fields -->
                        <?php if ($user["role"] === "officer"): ?>
                            <div class="mb-4">
                                <h5 class="mb-3">⭐ Officer Information</h5>
                                <div class="mb-3">
                                    <label class="form-label">Officer Position</label>
                                    <select class="form-select" name="officer_position">
                                        <option value="President" <?= $user['officer_position'] == "President" ? "selected" : "" ?>>President</option>
                                        <option value="Vice President" <?= $user['officer_position'] == "Vice President" ? "selected" : "" ?>>Vice President</option>
                                        <option value="Secretary" <?= $user['officer_position'] == "Secretary" ? "selected" : "" ?>>Secretary</option>
                                        <option value="Treasurer" <?= $user['officer_position'] == "Treasurer" ? "selected" : "" ?>>Treasurer</option>
                                    </select>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Student-Specific Fields -->
                        <?php if ($user["role"] === "student"): ?>
                            <div class="mb-4">
                                <h5 class="mb-3">👨‍🎓 Student Information</h5>

                                <div class="mb-3">
                                    <label class="form-label">Student ID</label>
                                    <input class="form-control" name="student_id" value="<?= htmlspecialchars($user['student_id'] ?? '') ?>" placeholder="e.g., 2024-12345">
                                    <small class="form-text">Optional - used for identification</small>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Phone Number</label>
                                    <input class="form-control" name="phone" type="tel" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="+63 9XX XXX XXXX">
                                    <small class="form-text">Optional - for contact purposes</small>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Bio</label>
                                    <textarea class="form-control" name="bio" rows="4" placeholder="Tell us about yourself..." maxlength="500"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                                    <small class="form-text">Optional - up to 500 characters</small>
                                </div>
                            </div>
                        <?php endif; ?>

                        <hr>

                        <!-- Account Security Section -->
                        <div class="mb-4">
                            <h5 class="mb-3">🔒 Account Security</h5>

                            <div class="alert alert-info">
                                <strong>Change Password</strong><br>
                                Leave the password fields blank if you don't want to change your password.
                            </div>

                            <div class="mb-3">
                                <label class="form-label">New Password</label>
                                <input class="form-control" name="new_password" type="password" placeholder="Leave blank to keep current password">
                                <small class="form-text">Minimum 6 characters</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Confirm New Password</label>
                                <input class="form-control" name="confirm_password" type="password" placeholder="Re-enter new password">
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-flex gap-2">
                            <button class="btn btn-primary btn-lg" type="submit">
                                💾 Save Changes
                            </button>
                            <a href="dashboard.php" class="btn btn-outline-secondary btn-lg">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include "includes/footer.php"; ?>