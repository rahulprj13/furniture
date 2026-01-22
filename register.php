<?php
include './includes/header.php';
include './config/database.php';  // ensure this creates $conn (mysqli)

// Messages
$error_message = "";
$success_message = "";

// ✅ Reusable sanitize function
function sanitize_input(string $value): string {
    $value = trim($value);
    $value = strip_tags($value);
    $value = htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return $value;
}

// Handle form submission
if (isset($_POST['register'])) {
    $username = sanitize_input($_POST['username'] ?? '');
    $email    = sanitize_input($_POST['email'] ?? '');
    $password = $_POST['pass'] ?? '';
    $confirm_password = $_POST['cpass'] ?? '';

    // Validation
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error_message = "All fields are required.";
    } elseif (strlen($username) < 3) {
        $error_message = "Username must be at least 3 characters long.";
    } elseif (!preg_match("/^[a-zA-Z0-9]+$/", $username)) {
        $error_message = "Username must only contain letters and Numbers(A–Z, a–z,0-9). special characters are not allowed.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } elseif (strlen($password) < 8) {
        $error_message = "Password must be at least 8 characters long.";
    } elseif ($password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } else {
        // ✅ Check if username already exists
        $check_username_sql = "SELECT user_id FROM user WHERE username = ?";
        $stmt = mysqli_prepare($conn, $check_username_sql);
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $error_message = "Username already exists. Please choose another.";
        } else {
            // ✅ Check if email already exists
            $check_email_sql = "SELECT user_id FROM user WHERE email = ?";
            $stmt = mysqli_prepare($conn, $check_email_sql);
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);

            if (mysqli_stmt_num_rows($stmt) > 0) {
                $error_message = "Email already exists. Please use another.";
            } else {
                // ✅ All good → insert new user
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $insert_sql = "INSERT INTO user (username, email, password) VALUES (?, ?, ?)";
                $stmt = mysqli_prepare($conn, $insert_sql);
                mysqli_stmt_bind_param($stmt, "sss", $username, $email, $hashed_password);

                if (mysqli_stmt_execute($stmt)) {
                    $success_message = "Registration successful! You can now login.";
                    $username = $email = "";
                } else {
                    $error_message = "Registration failed. Please try again.";
                }
            }
        }
        mysqli_stmt_close($stmt);
    }
}
?>



<!-- Register Section -->
<section class="register">
  <div class="container1">
    <h2>Create an Account</h2>
    
    <?php if (!empty($error_message)): ?>
        <div style="background:#f8d7da;color:#721c24;padding:10px;border-radius:5px;margin-bottom:20px;text-align:center;">
            <?php echo htmlspecialchars($error_message); ?>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($success_message)): ?>
        <div style="background:#d4edda;color:#155724;padding:10px;border-radius:5px;margin-bottom:20px;text-align:center;">
            <?php echo htmlspecialchars($success_message); ?>
        </div>
    <?php endif; ?>
    
    <form class="register-form" action="" method="POST">
      <label for="username">Username</label>
      <input type="text" id="username" name="username" 
             value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>" required />

      <label for="email">Email</label>
      <input type="email" id="email" name="email" 
             value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" required />

      <label for="pass">Password</label>
      <input type="password" id="pass" name="pass" required />

      <label for="cpass">Confirm Password</label>
      <input type="password" id="cpass" name="cpass" required />

      <button type="submit" name="register" class="btn">Register</button> 
    </form>
    <p>Already have an account? <a href="login.php">Login here</a></p>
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

/* Register Section */
.register h2 {
  text-align: center;
  margin-bottom: 20px;
  font-size: 28px;
  color: #444;
}

/* Form */
.register-form {
  display: flex;
  flex-direction: column;
}

.register-form label {
  display: block;
  text-align:center;  
  margin: 10px 0 5px;
  font-weight: 600;
  color: #555;
}

.register-form input {
  padding: 10px 12px;
  border: 1px solid #ccc;
  border-radius: 8px;
  outline: none;
  font-size: 15px;
  transition: 0.3s;
}

.register-form input:focus {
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
.register p {
  margin-top: 15px;
  text-align: center;
  font-size: 14px;
}

.register a {
  color: #4cafef;
  text-decoration: none;
  font-weight: 600;
}

.register a:hover {
  text-decoration: underline;
}
</style>


<?php
    include './includes/footer.php';
?>
