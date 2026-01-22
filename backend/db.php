<?php
// Admin Dashboard
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: index.php');
    exit;
}

// Include database connection
include '../frontend/config/database.php';

// Get statistics
$stats = [];

// Total orders
$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM orders");
$stats['total_orders'] = mysqli_fetch_assoc($result)['total'];

// Total users
$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM user");
$stats['total_users'] = mysqli_fetch_assoc($result)['total'];

// Total products
$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM products");
$stats['total_products'] = mysqli_fetch_assoc($result)['total'];

// Total revenue
$result = mysqli_query($conn, "SELECT SUM(total_amount) as total FROM orders WHERE order_status != 'cancelled'");
$stats['total_revenue'] = mysqli_fetch_assoc($result)['total'] ?? 0;

// Recent orders
$recent_orders = [];
$result = mysqli_query($conn, "SELECT o.*, u.username FROM orders o LEFT JOIN user u ON o.user_id = id ORDER BY o.order_date DESC LIMIT 10");
while ($row = mysqli_fetch_assoc($result)) {
    $recent_orders[] = $row;
}

// Order status counts
$status_counts = [];
$result = mysqli_query($conn, "SELECT order_status, COUNT(*) as count FROM orders GROUP BY order_status");
while ($row = mysqli_fetch_assoc($result)) {
    $status_counts[$row['order_status']] = $row['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Furniture Store</title>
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
        
        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .admin-header .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .admin-header h1 {
            font-size: 24px;
            font-weight: 600;
        }
        
        .admin-nav {
            display: flex;
            gap: 20px;
        }
        
        .admin-nav a {
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 6px;
            transition: background-color 0.3s ease;
        }
        
        .admin-nav a:hover {
            background: rgba(255,255,255,0.2);
        }
        
        .logout-btn {
            background: rgba(255,255,255,0.2);
            border: none;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        
        .logout-btn:hover {
            background: rgba(255,255,255,0.3);
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }
        
        .stat-icon.orders { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .stat-icon.users { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .stat-icon.products { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        .stat-icon.revenue { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }
        
        .stat-content h3 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .stat-content p {
            color: #666;
            font-size: 14px;
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }
        
        .dashboard-card {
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
            padding: 20px;
        }
        
        .order-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .order-item:last-child {
            border-bottom: none;
        }
        
        .order-info h4 {
            color: #333;
            font-size: 14px;
            margin-bottom: 5px;
        }
        
        .order-info p {
            color: #666;
            font-size: 12px;
        }
        
        .order-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-confirmed { background: #d4edda; color: #155724; }
        .status-shipped { background: #cce5ff; color: #004085; }
        .status-delivered { background: #d1ecf1; color: #0c5460; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        
        .status-chart {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .status-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .status-bar {
            flex: 1;
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            margin: 0 15px;
            overflow: hidden;
        }
        
        .status-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 0.3s ease;
        }
        
        .status-fill.confirmed { background: #28a745; }
        .status-fill.shipped { background: #007bff; }
        .status-fill.delivered { background: #17a2b8; }
        .status-fill.cancelled { background: #dc3545; }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 30px;
        }
        
        .action-btn {
            background: white;
            border: 2px solid #e9ecef;
            padding: 20px;
            border-radius: 12px;
            text-decoration: none;
            color: #333;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .action-btn:hover {
            border-color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .action-btn i {
            font-size: 32px;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .action-btn h4 {
            font-size: 16px;
            margin-bottom: 5px;
        }
        
        .action-btn p {
            color: #666;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="admin-header">
        <div class="container">
            <h1><i class="fas fa-tachometer-alt"></i> Admin Dashboard</h1>
            <div class="admin-nav">
                <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
                <a href="orders.php"><i class="fas fa-shopping-cart"></i> Orders</a>
                <a href="products.php"><i class="fas fa-box"></i> Products</a>
                <a href="users.php"><i class="fas fa-users"></i> Users</a>
                <a href="settings.php"><i class="fas fa-cog"></i> Settings</a>
            </div>
            <form method="POST" action="logout.php" style="display: inline;">
                <button type="submit" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </button>
            </form>
        </div>
    </div>
    
    <div class="container">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon orders">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-content">
                    <h3><?= number_format($stats['total_orders']) ?></h3>
                    <p>Total Orders</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon users">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?= number_format($stats['total_users']) ?></h3>
                    <p>Total Users</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon products">
                    <i class="fas fa-box"></i>
                </div>
                <div class="stat-content">
                    <h3><?= number_format($stats['total_products']) ?></h3>
                    <p>Total Products</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon revenue">
                    <i class="fas fa-rupee-sign"></i>
                </div>
                <div class="stat-content">
                    <h3>₹<?= number_format($stats['total_revenue'], 2) ?></h3>
                    <p>Total Revenue</p>
                </div>
            </div>
        </div>
        
        <div class="dashboard-grid">
            <div class="dashboard-card">
                <div class="card-header">
                    <h3><i class="fas fa-clock"></i> Recent Orders</h3>
                </div>
                <div class="card-content">
                    <?php if (empty($recent_orders)): ?>
                        <p style="text-align: center; color: #666; padding: 20px;">No orders found</p>
                    <?php else: ?>
                        <?php foreach ($recent_orders as $order): ?>
                            <div class="order-item">
                                <div class="order-info">
                                    <h4>Order ID: <?= $order['id'] ?></h4>
                                    <p><?= htmlspecialchars($order['product_name']) ?> - <?= date('M d, Y', strtotime($order['order_date'])) ?></p>
                                </div>
                                <div>
                                    <span class="order-status status-<?= $order['order_status'] ?>">
                                        <?= htmlspecialchars($order['order_status']) ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="dashboard-card">
                <div class="card-header">
                    <h3><i class="fas fa-chart-pie"></i> Order Status</h3>
                </div>
                <div class="card-content">
                    <div class="status-chart">
                        <?php 
                        $total_orders = array_sum($status_counts);
                        $statuses = ['confirmed', 'shipped', 'delivered', 'cancelled'];
                        $status_labels = ['Confirmed', 'Shipped', 'Delivered', 'Cancelled'];
                        
                        for ($i = 0; $i < count($statuses); $i++): 
                            $status = $statuses[$i];
                            $count = $status_counts[$status] ?? 0;
                            $percentage = $total_orders > 0 ? ($count / $total_orders) * 100 : 0;
                        ?>
                            <div class="status-item">
                                <span><?= $status_labels[$i] ?></span>
                                <div class="status-bar">
                                    <div class="status-fill <?= $status ?>" style="width: <?= $percentage ?>%"></div>
                                </div>
                                <span><?= $count ?></span>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="quick-actions">
            <a href="orders.php" class="action-btn">
                <i class="fas fa-shopping-cart"></i>
                <h4>Manage Orders</h4>
                <p>View and update order status</p>
            </a>
            
            <a href="products.php" class="action-btn">
                <i class="fas fa-box"></i>
                <h4>Manage Products</h4>
                <p>Add, edit, or remove products</p>
            </a>
            
            <a href="users.php" class="action-btn">
                <i class="fas fa-users"></i>
                <h4>Manage Users</h4>
                <p>View and manage user accounts</p>
            </a>
            
            <a href="feedback.php" class="action-btn">
                <i class="fas fa-chart-bar"></i>
                <h4>Reports</h4>
                <p>Generate sales and analytics reports</p>
            </a>
        </div>
    </div>
</body>
</html>
