<?php
include './includes/header.php';
include './config/database.php';

$error_message = "";
$success_message = "";
$valid_token = false;
$user_id = null;

// Check if token exists
if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = $_GET['token'];

    // Verify token (check expiry in PHP to avoid timezone mismatches)
    $sql = "SELECT user_id, reset_expires FROM user WHERE reset_token = ?";
    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $token);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) === 1) {
            mysqli_stmt_bind_result($stmt, $uid, $expires);
            mysqli_stmt_fetch($stmt);
            if (!empty($expires) && strtotime($expires) > time()) {
                $valid_token = true;
                $user_id = $uid;
            } else {
                $error_message = "Invalid or expired reset token.";
            }
        } else {
            $error_message = "Invalid or expired reset token.";
        }
        mysqli_stmt_close($stmt);
    } else {
        $error_message = "Database error: failed to prepare query.";
    }
} else {
    $error_message = "Invalid or missing reset token.";
}

// Handle password update
if ($valid_token && isset($_POST['update_password'])) {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($new_password) || empty($confirm_password)) {
        $error_message = "All fields are required.";
    } elseif (strlen($new_password) < 8) {
        $error_message = "Password must be at least 8 characters long.";
    } elseif ($new_password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

        $update_sql = "UPDATE user SET password = ?, reset_token = NULL, reset_expires = NULL WHERE user_id = ?";
        $update_stmt = mysqli_prepare($conn, $update_sql);

        if ($update_stmt) {
            mysqli_stmt_bind_param($update_stmt, "si", $hashed_password, $user_id);
            if (mysqli_stmt_execute($update_stmt)) {
                $success_message = "✅ Password updated successfully! You can now login.";
                $valid_token = false; // hide the form
            } else {
                $error_message = "Failed to update password. Please try again.";
            }
            mysqli_stmt_close($update_stmt);
        } else {
            $error_message = "Database error: failed to prepare update query.";
        }
    }
}
?>


<!-- Reset Password Section -->
<section class="reset-password">
  <div class="container1">
    <h2>Reset Password</h2>

    <?php if (!empty($error_message)): ?>
      <div style="background:#f8d7da;color:#721c24;padding:10px;border-radius:5px;margin-bottom:20px;text-align:center;">
        <?php echo htmlspecialchars($error_message); ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($success_message)): ?>
      <div style="background:#d4edda;color:#155724;padding:10px;border-radius:5px;margin-bottom:20px;text-align:center;">
        <?php echo $success_message; ?>
      </div>
    <?php endif; ?>

    <?php if ($valid_token): ?>
      <form class="reset-form" action="" method="POST">
        <label for="new_password">New Password</label>
        <input type="password" id="new_password" name="new_password" required />

        <label for="confirm_password">Confirm New Password</label>
        <input type="password" id="confirm_password" name="confirm_password" required />

        <button type="submit" name="update_password" class="btn">Update Password</button>
      </form>
    <?php endif; ?>

    <div class="back-link">
      <a href="login.php">← Back to Login</a>
    </div>
  </div>
</section>


<style>
/* Reset some defaults */
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
  font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
}

body {
  background: #f4f6f9;
  color: #333;
  line-height: 1.6;
}

/* Container */
.container1 {
  width: 100%;
  max-width: 450px;
  margin: 50px auto;
  background: #fff;
  padding: 30px;
  border-radius: 12px;
  box-shadow: 0 6px 18px rgba(0, 0, 0, 0.1);
}

/* Reset Password Section */
.reset-password h2 {
  text-align: center;
  margin-bottom: 20px;
  font-size: 28px;
  color: #444;
}

/* Form */
.reset-form {
  display: flex;
  flex-direction: column;
}

.reset-form label {
  display: block;
  text-align: center;
  margin: 10px 0 5px;
  font-weight: 600;
  color: #555;
}

.reset-form input {
  padding: 10px 12px;
  border: 1px solid #ccc;
  border-radius: 8px;
  outline: none;
  font-size: 15px;
  transition: 0.3s;
}

.reset-form input:focus {
  border-color: #4cafef;
  box-shadow: 0 0 6px rgba(76, 175, 239, 0.3);
}

/* Button */
.btn {
  margin-top: 20px;
  padding: 12px;
  background: #4cafef;
  color: white;
  border: none;
  border-radius: 8px;
  font-size: 16px;
  cursor: pointer;
  transition: background 0.3s;
}

.btn:hover {
  background: #399cdd;
}

/* Link */
.reset-password p {
  margin-top: 15px;
  text-align: center;
  font-size: 14px;
}

.reset-password a {
  color: #4cafef;
  text-decoration: none;
  font-weight: 600;
}

.reset-password a:hover {
  text-decoration: underline;
}

.back-link {
  text-align: center;
  margin-top: 20px;
}
</style>

<?php
    include './includes/footer.php';
?>
