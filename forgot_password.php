<?php
session_start();
include './includes/header.php';
include './config/database.php';

$error_message = "";
$success_message = "";

// Handle form submission
if (isset($_POST['reset_password'])) {
    $email = trim($_POST['email']);

    // Validation
    if ($email === "") {
        $error_message = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } else {
        // Check if user exists
        $sql = "SELECT user_id, username, email FROM user WHERE email = ?";
        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);

            if (mysqli_stmt_num_rows($stmt) === 1) {
                mysqli_stmt_bind_result($stmt, $uid, $uname, $db_email);
                mysqli_stmt_fetch($stmt);

                // Generate reset token
                $reset_token = bin2hex(random_bytes(32));
                $reset_expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

                // Save token in DB
                $update_sql = "UPDATE user SET reset_token = ?, reset_expires = ? WHERE user_id = ?";
                $update_stmt = mysqli_prepare($conn, $update_sql);

                if ($update_stmt) {
                    mysqli_stmt_bind_param($update_stmt, "ssi", $reset_token, $reset_expires, $uid);
                    if (mysqli_stmt_execute($update_stmt)) {
                        // Reset link (production)
                        $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=" . $reset_token;
                        $success_message = "Password reset link generated: <a href='" . $reset_link . "' target='_blank'>Reset Password</a>";
                    } else {
                        $error_message = "Failed to generate reset token.";
                    }
                    mysqli_stmt_close($update_stmt);
                } else {
                    $error_message = "Database error (update failed).";
                }
            } else {
                $error_message = "No account found with this email.";
            }
            mysqli_stmt_close($stmt);
        } else {
            $error_message = "Database error (query failed).";
        }
    }
}
?>


<!-- Forgot Password Section -->
<section class="forgot-password">
  <div class="container1">
    <h2>Forgot Password</h2>

    <?php if (!empty($error_message)): ?>
      <div style="background:#f8d7da;color:#721c24;padding:10px;border-radius:5px;margin-bottom:20px;text-align:center;">
        <?php echo $error_message; ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($success_message)): ?>
      <div style="background:#d4edda;color:#155724;padding:10px;border-radius:5px;margin-bottom:20px;text-align:center;">
        <?php echo $success_message; ?>
      </div>
    <?php endif; ?>

    <form class="forgot-form" action="" method="POST">
      <label for="email">Enter your email address</label>
      <input type="email" id="email" name="email" 
             value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" required />

      <button type="submit" name="reset_password" class="btn">Send Reset Link</button>
    </form>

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

/* Forgot Password Section */
.forgot-password h2 {
  text-align: center;
  margin-bottom: 20px;
  font-size: 28px;
  color: #444;
}

/* Form */
.forgot-form {
  display: flex;
  flex-direction: column;
}

.forgot-form label {
  display: block;
  text-align: center;
  margin: 10px 0 5px;
  font-weight: 600;
  color: #555;
}

.forgot-form input {
  padding: 10px 12px;
  border: 1px solid #ccc;
  border-radius: 8px;
  outline: none;
  font-size: 15px;
  transition: 0.3s;
}

.forgot-form input:focus {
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
.forgot-password p {
  margin-top: 15px;
  text-align: center;
  font-size: 14px;
}

.forgot-password a {
  color: #4cafef;
  text-decoration: none;
  font-weight: 600;
}

.forgot-password a:hover {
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
