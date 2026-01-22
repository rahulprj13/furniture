<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$cartCount = 0;
$profile_pic = null;

if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] && isset($_SESSION['user_id'])) {
    require_once __DIR__ . '/../config/database.php';
    $uid = (int)$_SESSION['user_id'];

    // Cart count
    $stmt = mysqli_prepare($conn, "SELECT COALESCE(SUM(quantity),0) AS cnt FROM cart WHERE user_id = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $uid);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $cnt);
        mysqli_stmt_fetch($stmt);
        $cartCount = (int)$cnt;
        mysqli_stmt_close($stmt);
    }

    // Get profile picture
    $stmt = mysqli_prepare($conn, "SELECT profile_pic FROM profile WHERE user_id = ? LIMIT 1");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $uid);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $profile_pic);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);
    }

    if (!$profile_pic) $profile_pic = null; // fallback
} else {
    if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $cartItem) {
            $qty = isset($cartItem['qty']) ? (int)$cartItem['qty'] : 1;
            $cartCount += max(0, $qty);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Modern Furniture Store</title>
    <link rel="stylesheet" href="./assets/css/styl.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/>
    <!-- Swiper JS -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
</head>
<body>

<!-- Header -->
<header>
    <div class="nav-container">
        <h1 class="logo">FurnitureHub</h1>
        <nav class="navbar">
            <ul class="nav-links">
                <?php $currentPage = basename($_SERVER['PHP_SELF']); ?>
                <li><a href="index.php" class="<?= $currentPage == 'index.php' ? 'active' : '' ?>">Home</a></li>
                <li><a href="products.php" class="<?= $currentPage == 'products.php' ? 'active' : '' ?>">Products</a></li>
                <li><a href="about.php" class="<?= $currentPage == 'about.php' ? 'active' : '' ?>">About</a></li>
                <li><a href="contact.php" class="<?= $currentPage == 'contact.php' ? 'active' : '' ?>">Contact</a></li>
                <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']): ?>
                <li><a href="orders.php" class="<?= $currentPage == 'orders.php' ? 'active' : '' ?>">My Orders</a></li>
                <?php endif; ?>
                <li>
                    <a class="cart-link" href="cart.php" aria-label="Cart">
                        <span class="cart-icon"><i class="fa-solid fa-cart-shopping"></i></span>
                        <span class="cart-count"<?= $cartCount > 0 ? '' : ' style="display:none;"' ?>><?= $cartCount ?></span>
                    </a>
                </li>
            </ul>
        </nav>

        <ul class="login">
            <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']): ?>
                <?php $firstLetter = strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                <li>
                    <div class="profile-dropdown">
                        <button class="profile-icon" aria-label="Profile Menu">
                            <?php if (!empty($profile_pic)): ?>
                                <img src="<?= htmlspecialchars($profile_pic) ?>" alt="Profile Photo" style="width:35px;height:35px;border-radius:50%;object-fit:cover;">
                            <?php else: ?>
                                <span class="user-initial"><?= $firstLetter ?></span>
                            <?php endif; ?>
                            <span class="username-tooltip">Welcome, <?= htmlspecialchars($_SESSION['username']); ?></span>
                        </button>
                        <div class="dropdown-menu">
                            <a href="profile.php" class="dropdown-item"><i class="fas fa-user"></i> Profile</a>
                            <a href="orders.php" class="dropdown-item"><i class="fas fa-shopping-bag"></i> My Orders</a>
                            <a href="#" id="logout-link" class="dropdown-item"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </div>
                    </div>
                </li>
            <?php else: ?>
                <li><a href="login.php">Login</a></li>
                <li><a href="register.php">Register</a></li>
            <?php endif; ?>
        </ul>

        <button class="menu-toggle" aria-label="Toggle Menu">&#9776;</button>
    </div>
</header>

<!-- Internal CSS and JS (your existing code unchanged) -->
<style>
/* Copy your existing header, nav, dropdown, and responsive CSS here */
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Profile dropdown toggle
    const profileIcon = document.querySelector('.profile-icon');
    const dropdownMenu = document.querySelector('.dropdown-menu');
    if (profileIcon && dropdownMenu) {
        profileIcon.addEventListener('click', e => {
            e.stopPropagation();
            dropdownMenu.classList.toggle('show');
        });
        document.addEventListener('click', e => {
            if (!profileIcon.contains(e.target) && !dropdownMenu.contains(e.target)) {
                dropdownMenu.classList.remove('show');
            }
        });
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') dropdownMenu.classList.remove('show');
        });
    }

    // Logout
    const logoutLink = document.getElementById('logout-link');
    if (logoutLink) {
        logoutLink.addEventListener('click', e => {
            e.preventDefault();
            if (confirm('Are you sure you want to logout?')) window.location.href = 'logout.php';
        });
    }
});
</script>


  <style>
    /* Header Internal CSS */
    header {
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(10px);
      box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 1000;
    }

    .nav-container {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 15px 20px;
      max-width: 1200px;
      margin: 0 auto;
      font-weight: bold;
      color: #2c3e50;
      position: relative;
      text-shadow: 0 7px 10px rgba(73, 38, 38, 0.5);
    }

    .logo {
      font-size: 28px;
      font-weight: bold;
      color: #2c3e50;
      text-decoration: none;
    }

    .menu-toggle {
      display: none;
      background: none;
      border: none;
      font-size: 24px;
      cursor: pointer;
      color: #2c3e50;
    }

    .nav-links {
      display: flex;
      list-style: none;
      gap: 30px;
      align-items: center;
    }

    .nav-links li a {
      text-decoration: none;
      font-size: 1.1rem;
      color: #2c3e50;
      font-weight: 700;
      padding: 8px 15px;
      border-radius: 20px;
      transition: all 0.3s ease;
    }

    .nav-links li a:hover,
    .nav-links li a.active {
      background: #3498db;
      color: white;
    }

    .cart-link {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 10px 15px;
      background: #e74c3c;
      color: white;
      text-decoration: none;
      border-radius: 20px;
      font-weight: 500;
      transition: all 0.3s ease;
    }

    .cart-link:hover {
      background: #c0392b;
      transform: translateY(-2px);
    }

    .cart-count {
      background: #fff;
      color: #e74c3c;
      border-radius: 50%;
      width: 20px;
      height: 20px;
      font-size: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: bold;
    }

    .login {
      display: flex;
      list-style: none;
      gap: 15px;
      align-items: center;
    }

    .login a {
      text-decoration: none;
      color: #2c3e50;
      font-weight: 500;
      padding: 8px 16px;
      border-radius: 20px;
      transition: all 0.3s ease;
    }

    .login a:hover {
      background: #3498db;
      color: white;
    }

    .login span {
      color: #2c3e50;
      font-weight: 600;
    }

    .user-initial {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 35px;
      height: 35px;
      border-radius: 50%;
      background: #3498db;

      color: white;
      font-weight: bold;
      font-size: 18px;
      margin-right: 5px;
    }


    /* Profile Dropdown Styles */
    .profile-dropdown {
      position: relative;
      display: inline-block;
    }

    .profile-icon {
      background: none;
      border: none;
      font-size: 2rem;
      color: #2c3e50;
      cursor: pointer;
      padding: 5px;
      border-radius: 50%;
      transition: all 0.3s ease;
      position: relative;
    }

    .profile-icon:hover {
      color: #3498db;
      background: rgba(52, 152, 219, 0.1);
    }

    .username-tooltip {
      position: absolute;
      bottom: -30px;
      left: 50%;
      transform: translateX(-50%);
      background:rgb(217, 218, 219);
      color: white ;
      padding: 5px 10px;
      border-radius: 5px;
      font-size: 1rem;
      white-space: nowrap;
      opacity: 0;
      visibility: hidden;
      transition: all 0.3s ease;
      z-index: 1000;
    }

    .username-tooltip::before {
      content: '';
      position: absolute;
      top: -5px;
      left: 50%;
      transform: translateX(-50%);
      border-left: 5px solid transparent;
      border-right: 5px solid transparent;
      border-bottom: 5px solid #2c3e50;
    }

    .profile-icon:hover .username-tooltip {
      opacity: 1;
      visibility: visible;
    }

    .dropdown-menu {
      position: absolute;
      top: 100%;
      right: 0;
      background: white;
      border-radius: 10px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
      padding: 10px 0;
      min-width: 180px;
      opacity: 0;
      visibility: hidden;
      transform: translateY(-10px);
      transition: all 0.3s ease;
      z-index: 1000;
      border: 1px solid #e0e0e0;
    }

    .dropdown-menu.show {
      opacity: 1;
      visibility: visible;
      transform: translateY(0);
    }

    .dropdown-item {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 12px 20px;
      margin: 10px;
      color: #2c3e50;
      text-decoration: none;
      transition: all 0.3s ease;
      font-size: 0.9rem;
    }

    .dropdown-item:hover {
      background: #f8f9fa;
      color: #3498db;
    }

    .dropdown-item i {
      width: 16px;
      text-align: center;
    }

    .dropdown-item:last-child {
      border-top: 1px solid #e0e0e0;
      margin-top: 5px;
      padding-top: 15px;
    }

    @media (max-width: 768px) {
      .menu-toggle {
        display: block;
      }
      
      .nav-links {
        display: none;
        position: absolute;
        top: 100%;
        left: auto;
        right: 0;
        background: white;
        flex-direction: column;
        padding: 10px;
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
      }
      
      
      .nav-links.show {
        display: flex;
      }
    }
  </style>

  




