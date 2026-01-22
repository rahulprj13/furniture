<?php
// Admin Dashboard
// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: index.php');
    exit;
}

// Include database connection
include '../config/database.php';

// Determine current page filename for active link highlighting
// e.g., "dashboard.php"
$currentPage = basename(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Furniture Store</title>
    <link rel="stylesheet" href="./assets/css/style.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
         * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f6fa;
            color: #333;
        }
        
        /* Header */
.admin-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    position: sticky;
    top: 0;
    z-index: 1000;
}

.admin-header .container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 15px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    color:rgb(29, 36, 47);
}

.admin-header h1 {
    font-size: 24px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.admin-nav {
    display: flex;
    align-items: center;
    gap: 20px;
}

.admin-nav a {
    color: white;
    font-weight: 600;
    text-decoration: none;
    padding: 8px 12px;
    border-radius: 6px;
    transition: 0.3s;
}

.admin-nav a:hover,
.admin-nav a.active {
    background: rgba(255, 255, 255, 0.2);
}

.logout-btn {
    background: rgba(255, 255, 255, 0.3);
    border: none;
    color: #fff;
    font-weight: bold;
    padding: 8px 16px;
    border-radius: 6px;
    cursor: pointer;
    transition: 0.3s;
}

.logout-btn:hover {
    background: rgba(255, 255, 255, 0.5);
}

/* Toggle Button */
.menu-toggle {
    display: none;
    background: none;
    border: none;
    font-size: 26px;
    color: white;
    cursor: pointer;
}

/* ===== Responsive Styles ===== */
@media (max-width: 992px) {
    .menu-toggle {
        display: block;
    }

    .admin-nav {
        display: none;
        flex-direction: column;
        position: absolute;
        top: 70px;
        right: 20px;
        width: 220px;
        background: white;
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        border-radius: 10px;
        padding: 15px;
    }

    .admin-nav.show {
        display: flex;
    }

    .admin-nav a {
        color: #333;
        text-align: center;
        padding: 10px;
        background: rgba(102,126,234,0.1);
        border-radius: 6px;
    }

    .logout-btn {
        width: 100%;
        background: #764ba2;
        color: white;
        margin-top: 10px;
    }
}


    </style>
</head>
<body>
    <header class="admin-header">
        <div class="container">
            <h1><i class="fas fa-tachometer-alt"></i> FurnitureHub</h1>

            <button class="menu-toggle" aria-label="Toggle Menu">
                <i class="fas fa-bars"></i>
            </button>

            <nav class="admin-nav">
                <a href="dashboard.php" class="<?php echo ($currentPage == 'dashboard.php') ? 'active' : ''; ?>"><i class="fas fa-home"></i> Dashboard</a>
                <a href="orders.php" class="<?php echo ($currentPage == 'orders.php') ? 'active' : ''; ?>"><i class="fas fa-shopping-cart"></i> Orders</a>
                <a href="products.php" class="<?php echo ($currentPage == 'products.php') ? 'active' : ''; ?>"><i class="fas fa-box"></i> Products</a>
                <a href="users.php" class="<?php echo ($currentPage == 'users.php') ? 'active' : ''; ?>"><i class="fas fa-users"></i> Users</a>
                <a href="feedback.php" class="<?php echo ($currentPage == 'feedback.php') ? 'active' : ''; ?>"><i class="fa-solid fa-comment"></i> Feedback</a>
                <a href="settings.php" class="<?php echo ($currentPage == 'settings.php') ? 'active' : ''; ?>"><i class="fas fa-cog"></i> Settings</a>

                <form method="POST" action="logout.php" id="logout-form">
                    <button type="submit" class="logout-btn" id="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </button>
                </form>
            </nav>
        </div>
    </header>

<script>
const menuToggle = document.querySelector('.menu-toggle');
const navLinks = document.querySelector('.admin-nav');

menuToggle.addEventListener('click', () => {
    navLinks.classList.toggle('show');
});

document.getElementById('logout-btn').addEventListener('click', function(event) {
    if (!confirm('Are you sure you want to logout?')) {
        event.preventDefault();
    }
});
</script>

