
<?php
// Admin Orders Management
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: index.php');
    exit;
}

// Include database connection
include '../config/database.php';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['status'];
    
    $stmt = mysqli_prepare($conn, "UPDATE orders SET order_status = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "si", $new_status, $order_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    header('Location: orders.php?updated=1');
    exit;
}
// $success="";
// $error="";
// Get orders with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Get total count
$count_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM orders");
$total_orders = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_orders / $limit);

// Get orders
$orders_query = "SELECT o.*, u.username FROM orders o LEFT JOIN user u ON o.user_id = id ORDER BY o.order_date DESC LIMIT $limit OFFSET $offset";
$orders_result = mysqli_query($conn, $orders_query);
$orders = [];
while ($row = mysqli_fetch_assoc($orders_result)) {
    $orders[] = $row;
}

function getEstimatedDeliveryDate($orderDate, $orderStatus) {
    $orderDateTime = new DateTime($orderDate);
    
    switch($orderStatus) {
        case 'confirmed':
            // Add 3-5 business days for processing + 2-3 days for shipping
            $orderDateTime->add(new DateInterval('P5D'));
            return $orderDateTime->format('M d, Y');
        case 'shipped':
            // Add 2-3 days for shipping
            $orderDateTime->add(new DateInterval('P5D'));
            return $orderDateTime->format('M d, Y');
        case 'delivered':
            return 'Delivered';
        case 'cancelled':
            return 'N/A';
        default:
            // Default processing time
            $orderDateTime->add(new DateInterval('P5D'));
            return $orderDateTime->format('M d, Y');
    }
}
?>
<?php include './include/header.php'; ?>


    
    <div class="container">
        <div class="page-header">
            <h2><i class="fas fa-shopping-cart"></i> Orders Management</h2>
            <p>Manage and track all customer orders</p>
        </div>
        
        <!-- <?php if (isset($_GET['updated']) && $_GET['updated'] == '1'): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i> Order status updated successfully!
            </div>
        <?php endif; ?> -->
        
        <?php if (isset($_GET['updated']) && $_GET['updated'] == '1'):  ?>
          <script>
            alert("order status updated successfully!");
          </script>
        <?php endif; ?>

        <div class="orders-table">
            <div class="table-header">
                <h3>All Orders (<?= number_format($total_orders) ?> total)</h3>
            </div>
            
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>User ID</th>
                            <th>Product</th>
                            <th>Image</th>
                            <th>Quantity</th>
                            <th>Amount</th>
                            <th>Order Date</th>
                            <th>Delivery Date</th>
                            <th>Delivery Address</th>
                            <th>Mobile</th>
                            <th>pincode</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 40px; color: #666;">
                                    <i class="fas fa-shopping-cart" style="font-size: 48px; margin-bottom: 15px; display: block;"></i>
                                    No orders found
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td><strong><?= $order['id'] ?></strong></td>
                                    <td><strong><?= $order['user_id'] ?></strong></td>
                                    <td><?= htmlspecialchars($order['product_name']) ?></td>
                                    <td>
                                        <img src="../<?= htmlspecialchars($order['product_image']) ?>" 
                                             alt="<?= htmlspecialchars($order['product_name']) ?>" 
                                             class="product-image">
                                    </td>
                                    <td><?= $order['quantity'] ?></td>
                                    <td><strong>₹<?= number_format($order['total_amount'], 2) ?></strong></td>
                                    <td><?= date('M d, Y', strtotime($order['order_date'])) ?></td>
                                    <td><?= getEstimatedDeliveryDate($order['order_date'], $order['order_status']) ?></td>
                                    <td><?= htmlspecialchars($order['address']) ?></td>
                                    <td><?= $order['mobile'] ?></td>
                                    <td><?= $order['pincode'] ?></td>

                                    
                                    <td>
                                        <span class="status-badge status-<?= $order['order_status'] ?>">
                                            <?= htmlspecialchars($order['order_status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" class="status-form">
                                            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                            <select name="status" class="status-select">
                                                <option value="confirmed" <?= $order['order_status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                                <option value="shipped" <?= $order['order_status'] === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                                                <option value="delivered" <?= $order['order_status'] === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                                                <option value="cancelled" <?= $order['order_status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                            </select>
                                            <button type="submit" name="update_status" class="update-btn">
                                                <i class="fas fa-save"></i> Update
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>"><i class="fas fa-chevron-left"></i> Previous</a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="current"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?page=<?= $i ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?= $page + 1 ?>">Next <i class="fas fa-chevron-right"></i></a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php
    include './include/footer.php';
?>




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
        
        .orders-table {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .table-header {
            background: #f8f9fa;
            padding: 20px;
            border-bottom: 1px solid #e9ecef;
        }
        
        .table-header h3 {
            color: #333;
            font-size: 18px;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }
        
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #555;
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-confirmed { background: #d4edda; color: #155724; }
        .status-shipped { background: #cce5ff; color: #004085; }
        .status-delivered { background: #d1ecf1; color: #0c5460; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        
        .status-form {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .status-select {
            padding: 6px 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 12px;
        }
        
        .update-btn {
            background: #007bff;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            transition: background-color 0.3s ease;
        }
        
        .update-btn:hover {
            background: #0056b3;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }
        
        .pagination a, .pagination span {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            text-decoration: none;
            color: #333;
            transition: all 0.3s ease;
        }
        
        .pagination a:hover {
            background: #007bff;
            color: white;
            border-color: #007bff;
        }
        
        .pagination .current {
            background: #007bff;
            color: white;
            border-color: #007bff;
        }
        
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }
        
        .product-image {
            width: 50px;
            height: 40px;
            object-fit: cover;
            border-radius: 6px;
        }
    </style>