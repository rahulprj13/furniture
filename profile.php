<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include './config/database.php';

// Redirect if not logged in
if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$success = '';
$error = '';

function sanitize_input(string $value): string {
    return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ---------------------------
// Handle Profile Update (POST)
// ---------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_username = sanitize_input($_POST['username'] ?? '');
    $new_bio = sanitize_input($_POST['bio'] ?? '');
    $new_mobile = sanitize_input($_POST['mobile'] ?? '');
    $new_address = sanitize_input($_POST['address'] ?? '');
    $new_pincode = sanitize_input($_POST['pincode'] ?? '');
    $new_profile_pic_db = null;

    // ✅ Handle Profile Picture Upload
    if (!empty($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['profile_pic']['tmp_name'];
            $fileName = basename($_FILES['profile_pic']['name']);
            $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];

            if ($_FILES['profile_pic']['size'] > 2 * 1024 * 1024) {
                $error = "Image too large (max 2MB).";
            } elseif (!in_array($fileExt, $allowed)) {
                $error = "Invalid file type. Only JPG, PNG, GIF allowed.";
            } else {
                $uploadsDir = __DIR__ . '/uploads';
                if (!is_dir($uploadsDir)) mkdir($uploadsDir, 0755, true);
                $newFileName = 'profile_' . $user_id . '_' . time() . '.' . $fileExt;
                $destPath = $uploadsDir . '/' . $newFileName;
                if (move_uploaded_file($fileTmpPath, $destPath)) {
                    $new_profile_pic_db = 'uploads/' . $newFileName;
                } else {
                    $error = "Failed to upload image.";
                }
            }
        } else {
            $error = "File upload error (code " . intval($_FILES['profile_pic']['error']) . ").";
        }
    }

    // ✅ Validate username
    if (!$error && !$new_username) {
        $error = "Username is required.";
    } elseif (!$error && !preg_match("/^[a-zA-Z0-9]+$/", $new_username)) {
        $error = "Username must only contain letters and numbers.";
    }

    // ✅ Check if username already exists
    if (!$error) {
        $stmt = mysqli_prepare($conn, "SELECT user_id FROM user WHERE username = ? AND user_id != ?");
        mysqli_stmt_bind_param($stmt, "si", $new_username, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        if (mysqli_stmt_num_rows($stmt) > 0) $error = "Username already exists.";
        mysqli_stmt_close($stmt);
    }

    // ✅ Update username
    if (!$error) {
        $stmt = mysqli_prepare($conn, "UPDATE user SET username = ? WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, "si", $new_username, $user_id);
        if (!mysqli_stmt_execute($stmt)) $error = "Failed to update username.";
        mysqli_stmt_close($stmt);
    }

    // ✅ Update or insert profile info
    if (!$error) {
        $stmt = mysqli_prepare($conn, "SELECT profile_pic FROM profile WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $existing_pic);
        $exists = mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);

        $profile_pic_to_save = $new_profile_pic_db ?: ($existing_pic ?: null);

        if ($exists) {
            $stmt = mysqli_prepare($conn, "UPDATE profile SET bio = ?, mobile = ?, address = ?, pincode = ?, profile_pic = ? WHERE user_id = ?");
            mysqli_stmt_bind_param($stmt, "sssssi", $new_bio, $new_mobile, $new_address, $new_pincode, $profile_pic_to_save, $user_id);
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO profile (user_id, bio, mobile, address, pincode, profile_pic) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "isssss", $user_id, $new_bio, $new_mobile, $new_address, $new_pincode, $profile_pic_to_save);
        }
        if (!mysqli_stmt_execute($stmt)) $error = "Failed to update profile.";
        mysqli_stmt_close($stmt);
    }

    // ✅ Update latest order info
    if (!$error) {
        $stmt = mysqli_prepare($conn, "UPDATE orders SET mobile = ?, address = ?, pincode = ? WHERE user_id = ? ORDER BY id DESC LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "sssi", $new_mobile, $new_address, $new_pincode, $user_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }

    // ✅ Final success redirect
    if (!$error) {
        $_SESSION['username'] = $new_username;
        header("Location: profile.php?success=1");
        exit;
    }
}

// ---------------------------
// Fetch current profile data
// ---------------------------

// Fetch username & email
$stmt = mysqli_prepare($conn, "SELECT username, email FROM user WHERE user_id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $username, $email);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// Fetch profile (bio, mobile, address, pic, pincode)
$stmt = mysqli_prepare($conn, "SELECT bio, profile_pic, mobile, address, pincode FROM profile WHERE user_id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $bio, $profile_pic, $mobile, $address, $pincode);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// Fallbacks
if (!$profile_pic) $profile_pic = 'uploads/default.png';
if (!$bio) $bio = 'No bio provided.';

if (isset($_GET['success']) && $_GET['success'] == 1) {
    $success = "Profile updated successfully.";
}

include 'includes/header.php';
?>

<div style="margin-top:100px;display:flex;justify-content:center;align-items:center;min-height:60vh;">
  <div class="profile-container" style="background:#fff;padding:30px;border-radius:15px;box-shadow:0 6px 20px rgba(0,0,0,0.08);max-width:600px;width:100%;">

    <?php if ($error): ?>
      <script>alert("<?= htmlspecialchars($error) ?>");</script>
    <?php elseif ($success): ?>
      <script>alert("<?= htmlspecialchars($success) ?>");</script>
    <?php endif; ?>

    <div style="text-align:center;margin-bottom:25px;">
      <img id="profile-pic" src="<?= htmlspecialchars($profile_pic) ?>" alt="Profile Picture" style="width:120px;height:120px;border-radius:50%;border:3px solid #667eea;object-fit:cover;margin-bottom:10px;">
      <h2 style="margin:5px 0;color:#333;"><?= htmlspecialchars($username) ?></h2>
    </div>

    <!-- Profile Info -->
    <table style="width:100%;border-collapse:collapse;">
      <tr><td style="padding:8px 5px;width:35%;font-weight:bold;color:#555;">Email:</td><td style="padding:8px 5px;"><?= htmlspecialchars($email) ?></td></tr>
      <tr><td style="padding:8px 5px;font-weight:bold;color:#555;">Bio:</td><td style="padding:8px 5px;"><?= nl2br(htmlspecialchars($bio)) ?></td></tr>
      <tr><td style="padding:8px 5px;font-weight:bold;color:#555;">Mobile:</td><td style="padding:8px 5px;"><?= htmlspecialchars($mobile ?: 'Not provided') ?></td></tr>
      <tr><td style="padding:8px 5px;font-weight:bold;color:#555;">Address:</td><td style="padding:8px 5px;"><?= htmlspecialchars($address ?: 'Not provided') ?></td></tr>
      <tr><td style="padding:8px 5px;font-weight:bold;color:#555;">Pincode:</td><td style="padding:8px 5px;"><?= htmlspecialchars($pincode ?: 'Not provided') ?></td></tr>
    </table>

    <div style="text-align:center;margin-top:25px;">
      <button id="editBtn" class="btn" onclick="toggleEdit()">Edit Profile</button>
    </div>

    <!-- Edit Form -->
    <form id="editForm" method="post" enctype="multipart/form-data" style="display:none;margin-top:20px;text-align:left;">
      <label>Username:</label>
      <input type="text" name="username" value="<?= htmlspecialchars($username) ?>" required>

      <label>Email (not editable):</label>
      <input type="email" value="<?= htmlspecialchars($email) ?>" readonly style="background:#f4f4f4;cursor:not-allowed;">

      <label>Bio:</label>
      <textarea name="bio"><?= htmlspecialchars($bio) ?></textarea>

      <label>Mobile:</label>
      <input type="text" name="mobile" pattern="\d{10}" title="Enter 10 digit mobile number" value="<?= htmlspecialchars($mobile) ?>" maxlength="15">

      <label>Address:</label>
      <textarea name="address"><?= htmlspecialchars($address) ?></textarea>

      <label>Pincode:</label>
      <input type="text" name="pincode" pattern="\d{6}" title="Enter 6 digit pincode" value="<?= htmlspecialchars($pincode) ?>">

      <label>Profile Photo:</label>
      <input type="file" name="profile_pic" accept="image/*">

      <div style="text-align:center;margin-top:10px;">
        <button class="btn" type="submit" style="background:#28a745;">Save Changes</button>
        <button type="button" class="btn" style="background:#e74c3c;margin-top:8px;" onclick="hideEdit()">Cancel</button>
      </div>
    </form>
  </div>
</div>



<script>
function toggleEdit() {
  document.getElementById('editForm').style.display = 'block';
  document.getElementById('editBtn').style.display = 'none';
}
function hideEdit() {
  document.getElementById('editForm').style.display = 'none';
  document.getElementById('editBtn').style.display = 'inline-block';
}
</script>

<?php include 'includes/footer.php'; ?>


<style>
  body {
    font-family: Arial, sans-serif;
    margin: 0;
    background: #f3f4f6;
  }

  .profile-container {
    background: #fff;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 6px 20px rgba(0,0,0,0.1);
    max-width: 400px;
    width: 100%;
    text-align: center;
  }

  .profile-container img {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    border: 3px solid #667eea;
    margin-bottom: 15px;
  }

  .btn {
    display: inline-block;
    margin-top: 15px;
    padding: 10px 20px;
    border: none;
    border-radius: 8px;
    background: #667eea;
    color: #fff;
    font-size: 1.1rem;
    cursor: pointer;
    transition: 0.3s;
  }

  .btn:hover {
    background: #4c51bf;
  }

  #editForm input, #editForm textarea {
    width: 100%;
    padding: 10px;
    margin: 8px 0;
    border: 1px solid #ccc;
    border-radius: 6px;
  }

  #editForm button {
    width: 100%;
  }
</style>




  <script>
    function toggleEdit() {
      const form = document.getElementById("editForm");
      form.style.display = form.style.display === "block" ? "none" : "block";
    }

    function updateProfile(event) {
      event.preventDefault();

      // Get values
      const name = document.getElementById("nameInput").value;
      const email = document.getElementById("emailInput").value;
      const bio = document.getElementById("bioInput").value;
      const pic = document.getElementById("picInput").value;

      // Update profile display
      document.getElementById("profile-name").textContent = name;
      document.getElementById("profile-email").textContent = email;
      document.getElementById("profile-bio").textContent = bio;
      document.getElementById("profile-pic").src = pic;

      // Hide form after saving
      document.getElementById("editForm").style.display = "none";
    }
  </script>

