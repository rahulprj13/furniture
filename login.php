<?php
session_start();
include './config/database.php'; // must create $conn = mysqli_connect(...)

$error_message = "";
$success_message = "";

// Handle form submission
if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['pass'];

    // Basic validation
    if ($email === "" || $password === "") {
        $error_message = "Email and password are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } else {
        // Check if this is admin login (admin@gmail.com)
        if ($email === 'admin@gmail.com' && $password === 'admin123') {
            // Admin login - redirect to admin panel
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username'] = 'admin';
            session_regenerate_id(true);
            header("Location: ./backend/dashboard.php");
            exit();
        }
        
        // Regular user login - check user table
        $sql = "SELECT user_id, username, email, password FROM user WHERE email = ?";
        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);

            // Get the single row safely without mysqlnd
            mysqli_stmt_store_result($stmt);
            if (mysqli_stmt_num_rows($stmt) === 1) {
                mysqli_stmt_bind_result($stmt, $uid, $uname, $db_email, $stored_hash);
                mysqli_stmt_fetch($stmt);

                $valid = false;

                // 1) Normal case: verify hash
                if (password_verify($password, $stored_hash)) {
                    $valid = true;

                    // Optional: keep hashes up-to-date if algo changes
                    if (password_needs_rehash($stored_hash, PASSWORD_DEFAULT)) {
                        $new_hash = password_hash($password, PASSWORD_DEFAULT);
                        $up = mysqli_prepare($conn, "UPDATE user SET password = ? WHERE user_id = ?");
                        if ($up) {
                            mysqli_stmt_bind_param($up, "si", $new_hash, $uid);
                            mysqli_stmt_execute($up);
                            mysqli_stmt_close($up);
                        }
                    }
                }
                // 2) Legacy fallback: if DB contained plaintext (short length), accept once and upgrade
                elseif (strlen($stored_hash) < 50 && $stored_hash === $password) {
                    $valid = true;
                    $new_hash = password_hash($password, PASSWORD_DEFAULT);
                    $up = mysqli_prepare($conn, "UPDATE user SET password = ? WHERE user_id = ?");
                    if ($up) {
                        mysqli_stmt_bind_param($up, "si", $new_hash, $uid);
                        mysqli_stmt_execute($up);
                        mysqli_stmt_close($up);
                    }
                }

                if ($valid) {
                    // Successful login
                    $_SESSION['user_id']   = (int)$uid;
                    $_SESSION['username']  = $uname;
                    $_SESSION['email']     = $db_email;
                    $_SESSION['logged_in'] = true;
                    session_regenerate_id(true); // security

                    header("Location: index.php");
                    exit();
                } else {
                    $error_message = "Invalid password.";
                }
            } else {
                $error_message = "No account found with this email address.";
            }
            mysqli_stmt_close($stmt);
        } else {
            $error_message = "Database error: failed to prepare query.";
        }
    }
}

// Include header only after processing login logic
include './includes/header.php';
?>

<!-- signin Section -->
<section class="signin">
  <div class="container1">
    <h2>Login</h2>

    <?php if (!empty($error_message)): ?>
      <div style="background-color:#f8d7da;color:#721c24;padding:10px;border-radius:5px;margin-bottom:20px;text-align:center;">
        <?php echo htmlspecialchars($error_message); ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($success_message)): ?>
      <div style="background-color:#d4edda;color:#155724;padding:10px;border-radius:5px;margin-bottom:20px;text-align:center;">
        <?php echo htmlspecialchars($success_message); ?>
      </div>
    <?php endif; ?>

         <form class="login-form" action="" method="POST">
       <label for="email">Email</label>
       <input type="email" id="email" name="email"
              value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" required />

       <label for="pass">Password</label>
       <input type="password" id="pass" name="pass" required />

       <button type="submit" name="login" class="btn">Login</button>
     </form>
     
     <div style="text-align: center; margin: 15px 0;">
       <a href="forgot_password.php" style="color: #4cafef; text-decoration: none; font-size: 14px;">
         Forgot your password?
       </a>
     </div>
     
     <p>Don't have an account? <a href="register.php">Register here</a></p>
     
     <!-- <div style="margin-top: 20px; padding: 15px; background: #e3f2fd; border-radius: 8px; border-left: 4px solid #2196f3;">
       <h4 style="color: #1976d2; margin-bottom: 8px; font-size: 16px;">
         <i class="fas fa-info-circle"></i> Admin Access
       </h4>
       <p style="color: #1565c0; font-size: 14px; margin: 2px 0;">
         <strong>Email:</strong> admin@furniturestore.com<br>
         <strong>Password:</strong> admin123
       </p>
     </div> -->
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

/* Login Section */
.signin h2 {
  text-align: center;
  margin-bottom: 20px;
  font-size: 28px;
  color: #444;
}

/* Form */
.login-form {
  display: flex;
  flex-direction: column;
}

.login-form label {
    display: block;
  text-align:center;  
  margin: 10px 0 5px;
  font-weight: 600;
  color: #555;
}

.login-form input {
  padding: 10px 12px;
  border: 1px solid #ccc;
  border-radius: 8px;
  outline: none;
  font-size: 15px;
  transition: 0.3s;
}

.signin-form input:focus {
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
.signin p {
  margin-top: 15px;
  text-align: center;
  font-size: 14px;
}

.signin a {
  color: #4cafef;
  text-decoration: none;
  font-weight: 600;
}

.signin a:hover {
  text-decoration: underline;
}
</style>
<?php
    include './includes/footer.php';
?>
