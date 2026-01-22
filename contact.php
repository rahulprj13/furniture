<?php   
// Process first, include header later to avoid headers-sent on redirect
include './config/database.php'; 
if (session_status() === PHP_SESSION_NONE) { session_start(); }


$contact = [];
if (isset($conn)) {
    $query = "SELECT site_name, site_email, site_phone, site_mo, site_address FROM settings";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $contact[] = $row;
        }
    }
}


$success = "";
$error = "";

function sanitize_input(string $value): string {
    $value = trim($value);                     // remove extra spaces
    $value = strip_tags($value);               // remove HTML tags <...>
    $value = htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); // escape special chars
    return $value;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    $name    = sanitize_input($_POST['name']);
    $email   = sanitize_input($_POST['email']);
    $message = sanitize_input($_POST['message']);
    $user_id = $_SESSION['user_id'] ?? null; // ✅ fetch logged-in user id if available

    if (!$user_id) {
        $error = "⚠️ You must be logged in to send feedback.";
    } elseif ($name === "" || $email === "" || $message === "") {
        $error = "All fields are required.";
    } elseif (!preg_match("/^[a-zA-Z]+$/", $name)) {
        $error = "name must only contain letters (A–Z, a–z). Numbers and special characters are not allowed.";
    }elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } 
    // elseif (!preg_match("/^[a-zA-Z0-9@#\$%\^\&\*\(\)\-\_\.\,\!\?]+$/", $message)) {
    //     $error = "message must only contain letters (A–Z, a–z). Numbers and special characters are not allowed.";
    // }
    else {
        $stmt = mysqli_prepare($conn, "INSERT INTO feedback (user_id, name, email, message) VALUES (?, ?, ?, ?)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "isss", $user_id, $name, $email, $message);
            if (mysqli_stmt_execute($stmt)) {
                // ✅ Redirect with success message
                header("Location: contact.php?success=1");
                exit;
            } else {
                $error = "Failed to save feedback. Please try again.";
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = "Something went wrong. Please try later.";
        }
    }
}

// ✅ Capture success message from redirect
if (isset($_GET['success']) && $_GET['success'] == 1) {
  $success = "Thank you for your feedback!";
}
?>

<?php include './includes/header.php'; ?>

<!-- Contact Section -->
<section class="contact">
  <div class="container">
    <h2 class="section-title">Contact Us</h2>
    <h4>Have a question, comment, or custom order request? We'd love to hear from you!</h4>

    <div class="contact-wrapper">
      <!-- Contact Form -->
      <form class="contact-form" action="contact.php" method="POST">
        <h3 class="section-title">Give us Your Feedback</h3>

        <!-- Show Error or Success -->
        <?php if (!empty($error)): ?>
            <div style="background:#f8d7da;color:#721c24;padding:10px;border-radius:5px;margin-bottom:20px;text-align:center;">
              <?php echo htmlspecialchars($error); ?>
            </div>
            <script>
              alert("<?= htmlspecialchars($error) ?>");
            </script>

        <?php elseif (!empty($success)): ?>
            <script>
              alert("<?= htmlspecialchars($success) ?>");
            </script>
        <?php endif; ?>

        <!-- Always show form (even if guest) -->
        <label for="name">Name</label>
        <input type="text" id="name" name="name" required />

        <label for="email">Email</label>
        <input type="email" id="email" name="email" required placeholder="e.g: example@gmail.com" />

        <label for="message">Message</label>
        <textarea id="message" name="message" rows="5" required></textarea>

        <button type="submit" name="submit" class="btn">Send Message</button>

        <!-- Show hint if not logged in -->
        <!-- <?php if (!isset($_SESSION['user_id'])): ?>
          <p style="margin-top:10px; color:red; font-weight:bold;">⚠️ You must <a href="login.php">login</a> before feedback will be saved.</p>
        <?php endif; ?> -->
      </form>

      <!-- Contact Info -->
      <div class="contact-info">
        <h3 class="section-title">Get in Touch</h3>

        <?php if (!empty($contact)): ?>
          <?php foreach ($contact as $info): ?>
              <p><strong>Site Name:</strong> <?= htmlspecialchars($info['site_name']) ?></p>
              <p><strong>Email:</strong>  <?= htmlspecialchars($info['site_email']) ?></p>
              <p><strong>Phone:</strong>  <?= htmlspecialchars($info['site_phone']) ?></p>
              <p><strong>Mobile:</strong>  <?= htmlspecialchars($info['site_mo']) ?></p>
              <p><strong>Address:</strong>  <?= htmlspecialchars($info['site_address']) ?></p>
          <?php endforeach; ?>

          <?php else: ?>
            <p>No contact information found.</p>
          <?php endif; ?>

      </div>
    </div>
  </div>
</section>

<?php include './includes/footer.php'; ?>


<style>


</style>