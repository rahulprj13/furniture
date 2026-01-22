<?php
// Admin Settings
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: index.php');
    exit;
}

// Include database connection
include '../config/database.php';

$success_message = '';
$error_message = '';
$settings = [];

// ✅ Reusable sanitize function
function sanitize_input(string $value): string {
    $value = trim($value);                     // remove extra spaces
    $value = strip_tags($value);               // remove HTML tags <...>
    $value = preg_replace("/[<>]/", "", $value);
    $value = htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); // escape special chars
    return $value;
}


// ✅ Fetch current settings (first row only)
$result = mysqli_query($conn, "SELECT * FROM settings LIMIT 1");

if ($result && mysqli_num_rows($result) > 0) {
    $settings = mysqli_fetch_assoc($result);
} else {
    // If no row exists, create default one
    mysqli_query($conn, "INSERT INTO settings (site_name, site_email, site_phone, site_mo, site_address) 
                         VALUES ('Furniture Store','admin@furniturestore.com','+1 (555) 123-4567',
                                 '+91 9876543210','123 Furniture Street, Mumbai, Maharashtra 400001')");
    $settings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM settings LIMIT 1"));
}

// Handle settings update
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_settings'])) {
        $site_name    = sanitize_input($_POST['site_name']);
        $site_email   = sanitize_input($_POST['site_email']);
        $site_phone   = trim($_POST['site_phone']);
        $site_mo      = sanitize_input($_POST['site_mo']);
        $site_address = sanitize_input($_POST['site_address']);

        // 🔒 Validate site name (letters, numbers, and spaces only — no special characters)
        if (!preg_match("/^[A-Za-z0-9]+(?: [A-Za-z0-9]+)*$/", $site_name)) {
            $error_message = "Site name can only contain letters, numbers.";
        }
        elseif (!filter_var($site_email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Please enter a valid email address.";
        }
        elseif (!preg_match("/^[0-9()+\- ]+$/", $site_phone)) {
            $error_message = "Contact Phone can only contain digits, spaces, parentheses (), hyphen(-) and the plus (+) sign.";
        }
        // 🔒 Validate mobile number — must be exactly 10 digits
        // elseif (!preg_match("/^[0-9]{10}$/", $site_mo)) {
        //     $error_message = "Mobile number must be exactly 10 digits.";
        // }
        else {
            // ✅ All validations passed — proceed to update
            $stmt = mysqli_prepare($conn, "UPDATE settings SET site_name=?, site_email=?, site_phone=?, site_mo=?, site_address=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, "sssssi", 
                $site_name, $site_email, $site_phone, $site_mo, $site_address, $settings['id']
            );

            if (mysqli_stmt_execute($stmt)) {
                $success_message = "Settings updated successfully!";
                // refresh settings from DB
                $settings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM settings LIMIT 1"));
            } else {
                $error_message = "Failed to update settings. Please try again.";
            }
            mysqli_stmt_close($stmt);
        }
    }



    // Handle password change    
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Simple password validation (in production, use proper authentication)
        if ($current_password === 'admin123') {
            if ($new_password === $confirm_password) {
                $success_message = 'Password changed successfully!';
            } else {
                $error_message = 'New passwords do not match.';
            }
        } else {
            $error_message = 'Current password is incorrect.';
        }
    }
}

// Get some basic statistics for the settings page
$stats = [];

// Total orders today
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM orders WHERE DATE(order_date) = CURDATE()");
$stats['orders_today'] = mysqli_fetch_assoc($result)['count'];

// Total revenue today
$result = mysqli_query($conn, "SELECT SUM(total_amount) as total FROM orders WHERE DATE(order_date) = CURDATE() AND order_status != 'cancelled'");
$stats['revenue_today'] = mysqli_fetch_assoc($result)['total'] ?? 0;

// Pending orders
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM orders WHERE order_status = 'confirmed'");
$stats['pending_orders'] = mysqli_fetch_assoc($result)['count'];
?>

<?php include './include/header.php'; ?>



    
    <div class="container">
        <div class="page-header">
            <h2><i class="fas fa-cog"></i> Admin Settings</h2>
            <p>Manage system settings and configuration</p>
        </div>
        
        <?php if ($success_message): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success_message) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error_message) ?>
            </div>
        <?php endif; ?>
        
        <div class="settings-grid">
            <div class="settings-card">
                <div class="card-header">
                    <h3><i class="fas fa-store"></i> Site Settings</h3>
                </div>
                <div class="card-content">
                    <form method="POST">
                        <div class="form-group">
                            <label for="site_name">Site Name</label>
                            <input type="text" id="site_name" name="site_name" value="<?= htmlspecialchars($settings['site_name']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="site_email">Contact Email</label>
                            <input type="email" id="site_email" name="site_email" value="<?= htmlspecialchars($settings['site_email']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="site_phone">Contact Phone</label>
                            <input type="tel" id="site_phone" name="site_phone" value="<?= htmlspecialchars($settings['site_phone']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="site_mo">Contact Mobile</label>
                            <input type="tel" id="site_mo" name="site_mo" value="<?= htmlspecialchars($settings['site_mo']) ?>" required pattern="\d{10}" title="Enter 10 digit mobile number">
                        </div>

                        <div class="form-group">
                            <label for="site_address">Store Address</label>
                            <textarea id="site_address" name="site_address" required><?= htmlspecialchars($settings['site_address']) ?></textarea>
                        </div>

                        <button type="submit" name="update_settings" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Settings
                        </button>
                    </form>

                    
                    <!-- <div class="section-divider"></div>
                    
                    <h4 style="margin-bottom: 20px; color: #333;"><i class="fas fa-key"></i> Change Password</h4>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input type="password" id="current_password" name="current_password" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                        </div>
                        
                        <button type="submit" name="change_password" class="btn btn-success">
                            <i class="fas fa-key"></i> Change Password
                        </button>
                    </form> -->
                </div>
            </div>
            
            <div class="stats-card">
                <div class="stats-header">
                    <h3><i class="fas fa-chart-line"></i> Today's Stats</h3>
                </div>
                
                <div class="stat-item">
                    <span class="stat-label">Orders Today</span>
                    <span class="stat-value"><?= $stats['orders_today'] ?></span>
                </div>
                
                <div class="stat-item">
                    <span class="stat-label">Revenue Today</span>
                    <span class="stat-value">₹<?= number_format($stats['revenue_today'], 2) ?></span>
                </div>
                
                <div class="stat-item">
                    <span class="stat-label">Pending Orders</span>
                    <span class="stat-value"><?= $stats['pending_orders'] ?></span>
                </div>
                
                <!-- <div class="system-info">
                    <h4><i class="fas fa-info-circle"></i> System Information</h4>
                    <p><strong>PHP Version:</strong> <?= PHP_VERSION ?></p>
                    <p><strong>Server:</strong> <?= $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown' ?></p>
                    <p><strong>Database:</strong> MySQL</p>
                    <p><strong>Admin Panel:</strong> v1.0.0</p>
                </div> -->
            </div>
        </div>
    </div>


    <?php include './include/footer.php'; ?>




    <style>
        
     .container {
          max-width: 1200px;
          margin: 0 auto;
          padding: 20px;
      }
      
      .page-header {
          background: white;
          padding: 20px;
          border-radius: 12px;
          box-shadow: 0 4px 12px rgba(0,0,0,0.1);
          margin-bottom: 20px;
      }
      
      .page-header h2 {
          color: #333;
          margin-bottom: 10px;
      }
      
      .page-header p {
          color: #666;
      }
      
      .settings-grid {
          display: grid;
          grid-template-columns: 2fr 1fr;
          gap: 30px;
      }
      
      .settings-card {
          background: white;
          border-radius: 12px;
          box-shadow: 0 4px 12px rgba(0,0,0,0.1);
          overflow: hidden;
      }
      
      .card-header {
          background: #f8f9fa;
          padding: 20px;
          border-bottom: 1px solid #e9ecef;
      }
      
      .card-header h3 {
          color: #333;
          font-size: 18px;
          font-weight: 600;
      }
      
      .card-content {
          padding: 30px;
      }
      
      .form-group {
          margin-bottom: 25px;
      }
      
      .form-group label {
          display: block;
          margin-bottom: 8px;
          color: #555;
          font-weight: 500;
      }
      
      .form-group input, .form-group textarea {
          width: 100%;
          padding: 12px 15px;
          border: 2px solid #e1e5e9;
          border-radius: 8px;
          font-size: 14px;
          transition: border-color 0.3s ease;
      }
      
      .form-group input:focus, .form-group textarea:focus {
          outline: none;
          border-color: #667eea;
      }
      
      .form-group textarea {
          resize: vertical;
          min-height: 100px;
      }
      
      .btn {
          padding: 12px 24px;
          border: none;
          border-radius: 8px;
          cursor: pointer;
          font-size: 14px;
          font-weight: 600;
          transition: background-color 0.3s ease;
      }
      
      .btn-primary {
          background: #007bff;
          color: white;
      }
      
      .btn-primary:hover {
          background: #0056b3;
      }
      
      .btn-success {
          background: #28a745;
          color: white;
      }
      
      .btn-success:hover {
          background: #218838;
      }
      
      .success-message {
          background: #d4edda;
          color: #155724;
          padding: 15px;
          border-radius: 8px;
          margin-bottom: 20px;
          border: 1px solid #c3e6cb;
      }
      
      .error-message {
          background: #f8d7da;
          color: #721c24;
          padding: 15px;
          border-radius: 8px;
          margin-bottom: 20px;
          border: 1px solid #f5c6cb;
      }
      
      .stats-card {
        height: 50%;
          background: white;
          border-radius: 12px;
          box-shadow: 0 4px 12px rgba(0,0,0,0.1);
          padding: 25px;
      }
      
      .stats-header {
          margin-bottom: 20px;
      }
      
      .stats-header h3 {
          color: #333;
          font-size: 18px;
          font-weight: 600;
      }
      
      .stat-item {
          display: flex;
          justify-content: space-between;
          align-items: center;
          padding: 15px 0;
          border-bottom: 1px solid #f0f0f0;
      }
      
      .stat-item:last-child {
          border-bottom: none;
      }
      
      .stat-label {
          color: #666;
          font-size: 14px;
      }
      
      .stat-value {
          color: #333;
          font-weight: 600;
          font-size: 16px;
      }
      
      .system-info {
          background: #e3f2fd;
          padding: 20px;
          border-radius: 8px;
          margin-top: 20px;
      }
      
      .system-info h4 {
          color: #1976d2;
          margin-bottom: 10px;
      }
      
      .system-info p {
          color: #1565c0;
          font-size: 14px;
          margin: 5px 0;
      }
      
      .section-divider {
          height: 2px;
          background: #e9ecef;
          margin: 30px 0;
      }
  </style>