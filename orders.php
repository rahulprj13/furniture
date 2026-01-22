<?php
include './includes/header.php';
include './config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

// Check for success message
$showSuccessMessage = isset($_GET['success']) && $_GET['success'] == '1';

$showCancelledMessage = isset($_GET['success']) && $_GET['success'] == 'cancelled';
$cancelledItemName = isset($_GET['item']) ? $_GET['item'] : '';
$showErrorMessage = isset($_GET['error']) ? $_GET['error'] : '';

// Get all orders for the user, grouped by order_date
$orders = [];
$stmt = mysqli_prepare($conn, "SELECT 
    DATE(order_date) as order_date,
    COUNT(*) as item_count,
    SUM(total_amount) as total_amount,
    MIN(order_status) as order_status,
    MIN(address) as address,
    MIN(pincode) as pincode,
    MIN(mobile) as mobile,
    MIN(payment_method) as payment_method
    FROM orders 
    WHERE user_id = ? AND order_status != 'cancelled'
    GROUP BY DATE(order_date), user_id
    ORDER BY order_date DESC");
    
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    
    while ($row = mysqli_fetch_assoc($res)) {
        $orders[] = [
            'order_date' => $row['order_date'],
            'item_count' => (int)$row['item_count'],
            'total_amount' => (float)$row['total_amount'],
            'order_status' => $row['order_status'],
            'address' => $row['address'],
            'pincode' => $row['pincode'],
            'mobile' => $row['mobile'],
            'payment_method' => $row['payment_method']
        ];
    }
    mysqli_stmt_close($stmt);
}

// Get detailed order items for each order date
$orderDetails = [];
foreach ($orders as $order) {
    $stmt = mysqli_prepare($conn, "SELECT 
        id,
        product_id,
        product_name,
        product_price,
        product_image,
        quantity,
        total_amount,
        order_status
        FROM orders 
        WHERE user_id = ? AND DATE(order_date) = ? AND order_status != 'cancelled'
        ORDER BY order_date ASC");
        
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "is", $userId, $order['order_date']);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        
        $orderDetails[$order['order_date']] = [];
        while ($row = mysqli_fetch_assoc($res)) {
            $orderDetails[$order['order_date']][] = [
                'id' => (int)$row['id'],
                'product_id' => (int)$row['product_id'],
                'product_name' => $row['product_name'],
                'product_price' => (float)$row['product_price'],
                'product_image' => $row['product_image'],
                'quantity' => (int)$row['quantity'],
                'total_amount' => (float)$row['total_amount'],
                'order_status' => $row['order_status']
            ];
        }
        mysqli_stmt_close($stmt);
    }
}

// Get cancelled orders for the user
$cancelledOrders = [];
$stmt = mysqli_prepare($conn, "SELECT 
    DATE(order_date) as order_date,
    COUNT(*) as item_count,
    SUM(total_amount) as total_amount,
    MIN(address) as address,
    MIN(pincode) as pincode,
    MIN(mobile) as mobile,
    MIN(payment_method) as payment_method
    FROM orders 
    WHERE user_id = ? AND order_status = 'cancelled'
    GROUP BY DATE(order_date), user_id
    ORDER BY order_date DESC");
    
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    
    while ($row = mysqli_fetch_assoc($res)) {
        $cancelledOrders[] = [
            'order_date' => $row['order_date'],
            'item_count' => (int)$row['item_count'],
            'total_amount' => (float)$row['total_amount'],
            'address' => $row['address'],
            'pincode' => $row['pincode'],
            'mobile' => $row['mobile'],
            'payment_method' => $row['payment_method']
        ];
    }
    mysqli_stmt_close($stmt);
}

// Get detailed cancelled order items for each order date
$cancelledOrderDetails = [];
foreach ($cancelledOrders as $order) {
    $stmt = mysqli_prepare($conn, "SELECT 
        id,
        product_id,
        product_name,
        product_price,
        product_image,
        quantity,
        total_amount,
        order_status
        FROM orders 
        WHERE user_id = ? AND DATE(order_date) = ? AND order_status = 'cancelled'
        ORDER BY order_date ASC");
        
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "is", $userId, $order['order_date']);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        
        $cancelledOrderDetails[$order['order_date']] = [];
        while ($row = mysqli_fetch_assoc($res)) {
            $cancelledOrderDetails[$order['order_date']][] = [
                'id' => (int)$row['id'],
                'product_id' => (int)$row['product_id'],
                'product_name' => $row['product_name'],
                'product_price' => (float)$row['product_price'],
                'product_image' => $row['product_image'],
                'quantity' => (int)$row['quantity'],
                'total_amount' => (float)$row['total_amount'],
                'order_status' => $row['order_status']
            ];
        }
        mysqli_stmt_close($stmt);
    }
}

// Function to calculate estimated delivery date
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

// Function to get delivery status message
function getDeliveryStatusMessage($orderStatus) {
    switch($orderStatus) {
        case 'confirmed':
            return 'Processing - Expected delivery in 3-5 days';
        case 'shipped':
            return 'Shipped - Expected delivery in 2-3 days';
        case 'delivered':
            return 'Delivered successfully';
        case 'cancelled':
            return 'Order cancelled';
        default:
            return 'Processing - Expected delivery in 5-7 days';
    }
}
?>

<section class="orders-page">
    <div class="container" style="max-width: 1000px; margin: 100px auto 40px;">
        <h2 class="section-title">My Orders</h2>
        
        <!-- Navigation Tabs -->
        <div class="order-tabs" style="display: flex; justify-content: center; margin-bottom: 30px; border-bottom: 2px solid #e9ecef;">
            <button id="activeOrdersTab" class="tab-button active" onclick="showTab('active')" style="
                background: none; 
                border: none; 
                padding: 15px 30px; 
                font-size: 16px; 
                font-weight: 600; 
                color: #007bff; 
                cursor: pointer; 
                border-bottom: 3px solid #007bff;
                transition: all 0.3s ease;
            ">
                Active Orders (<?= count($orders) ?>)
            </button>
            <button id="cancelledOrdersTab" class="tab-button active" onclick="showTab('cancelled')" style="
                background: none; 
                border: none; 
                padding: 15px 30px; 
                font-size: 16px; 
                font-weight: 600; 
                color:rgb(235, 23, 23); 
                cursor: pointer; 
                border-bottom: 3px solid transparent;
                transition: all 0.3s ease;
            ">
                Cancelled Orders (<?= count($cancelledOrders) ?>)
            </button>
        </div>
        
    <?php if ($showSuccessMessage): ?>
        <div id="successMessageBox" 
            style="background:rgb(232, 235, 238); color: #155724; padding: 15px 20px; border-radius: 8px; margin-bottom: 30px; text-align: center; border: 1px solid #c3e6cb; position: relative;">
            
            <!-- ❌ Close Button -->
            <span onclick="document.getElementById('successMessageBox').style.display='none'" 
                style="position: absolute; top: 8px; right: 12px; font-size: 18px; font-weight: bold; color: red; cursor: pointer;">
                X
            </span>

            <h3 style="margin: 0 0 5px; color:rgb(50, 213, 96); font-size:1.3rem; font-weight:bold;">
                Order Placed Successfully!
            </h3>
            <p style="margin: 0; font-size: 16px; color:rgb(21, 28, 23);">
                Your order has been confirmed and will be processed soon.
            </p>
        </div>
    <?php endif; ?>



       

       

        
    <?php if ($showCancelledMessage): ?>
    <div id="cancelMessageBox" 
        style="background: #f8d7da; color: #721c24; padding: 20px; border-radius: 8px; margin-bottom: 20px; text-align: center; border: 1px solid #f5c6cb; position: relative;">
        
        <!-- Close (X) button -->
        <span onclick="document.getElementById('cancelMessageBox').style.display='none'" 
            style="position: absolute; top: 8px; right: 12px; font-size: 18px; font-weight: bold; color: #721c24; cursor: pointer;">
            X
        </span>    

        <h3 style="margin: 0 0 10px; color: #721c24;">Item Cancelled</h3>
        <p style="margin: 0; font-size: 16px;">
            <?php if ($cancelledItemName): ?>
                "<?= htmlspecialchars($cancelledItemName) ?>" has been successfully cancelled.
            <?php else: ?>
                Your order item has been successfully cancelled.
            <?php endif; ?>
        </p>
    </div>
<?php endif; ?>

        
        <?php if ($showErrorMessage): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 20px; border-radius: 8px; margin-bottom: 20px; text-align: center; border: 1px solid #f5c6cb;">
                <h3 style="margin: 0 0 10px; color: #721c24;"> Error</h3>
                <p style="margin: 0; font-size: 16px;">
                    <?php 
                    switch($showErrorMessage) {
                        case 'order_not_found': echo 'Order not found or you do not have permission to cancel this order.'; break;
                        case 'cancel_failed': echo 'Failed to cancel order. Please try again.'; break;
                        case 'invalid_order': echo 'Invalid order ID provided.'; break;
                        default: echo 'An error occurred. Please try again.'; break;
                    }
                    ?>
                </p>
            </div>
        <?php endif; ?>
        
        <!-- Active Orders Section -->
        <div id="activeOrdersSection" class="orders-section">
        <?php if (empty($orders)): ?>
            <div style="text-align: center; padding: 40px; background: #f8f9fa; border-radius: 8px;">
                <i class="fa-solid fa-box-open" style="font-size: 48px; color: #6c757d; margin-bottom: 20px;"></i>
                    <h3 style="color: #6c757d; margin-bottom: 10px;">No Active Orders</h3>
                    <p style="color: #6c757d; margin-bottom: 20px;">You don't have any active orders at the moment.</p>
                <a href="products.php" class="checkout-btn" style="background: #2591d4ff; color:white; font-size:1.1rem; font-weight:600; border-radius:8px;  padding:10px; text-decoration: none; display: inline-block;">Start Shopping</a>
            </div>
        <?php else: ?>
            <div class="orders-list">
                <?php foreach ($orders as $order): ?>
                    <div class="order-card" style="background: #fff; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); margin-bottom: 20px; overflow: hidden;">
                        <!-- Order Header -->
                        <div class="order-header" style="background: #f8f9fa; padding: 20px; border-bottom: 1px solid #e9ecef;">
                            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                                <div>
                                    <h3 style="margin: 0; color: #333; font-size: 18px;">
                                        Order Date: <?= date('M d, Y', strtotime($order['order_date'])) ?>
                                    </h3>
                                    <p style="margin: 5px 0 0; color: #666; font-size: 14px;">
                                        <?= $order['item_count'] ?> item<?= $order['item_count'] > 1 ? 's' : '' ?> • 
                                        Total: ₹<?= number_format($order['total_amount'], 2) ?>
                                    </p>
                                        <div style="margin-top: 8px; padding: 8px 12px; background: #e3f2fd; border-radius: 6px; border-left: 3px solid #2196f3;">
                                            <p style="margin: 0; color: #1976d2; font-size: 13px; font-weight: 500;">
                                                <i class="fa-solid fa-truck" style="margin-right: 5px;"></i>
                                                <?= getDeliveryStatusMessage($order['order_status']) ?>
                                            </p>
                                            <?php if ($order['order_status'] !== 'delivered' && $order['order_status'] !== 'cancelled'): ?>
                                            <p style="margin: 3px 0 0; color: #1565c0; font-size: 12px;">
                                                <i class="fa-solid fa-calendar-days" style="margin-right: 5px;"></i>
                                                Expected Delivery: <?= getEstimatedDeliveryDate($order['order_date'], $order['order_status']) ?>
                                            </p>
                                            <?php endif; ?>
                                        </div>
                                </div>
                                <div style="text-align: right;">
                                    <span class="order-status" style="
                                        padding: 6px 12px; 
                                        border-radius: 20px; 
                                        font-size: 12px; 
                                        font-weight: 600;
                                        text-transform: uppercase;
                                        <?php 
                                        $status = $order['order_status'];
                                        switch($status) {
                                            case 'confirmed': echo 'background: #d4edda; color: #155724;'; break;
                                            case 'shipped': echo 'background: #cce5ff; color: #004085;'; break;
                                            case 'delivered': echo 'background: #d1ecf1; color: #0c5460;'; break;
                                            case 'cancelled': echo 'background: #f8d7da; color: #721c24;'; break;
                                            default: echo 'background: #fff3cd; color: #856404;';
                                        }
                                        ?>
                                    ">
                                        <?= htmlspecialchars($status) ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Order Items -->
                        <div class="order-items" style="padding: 20px;">
                            <?php foreach ($orderDetails[$order['order_date']] as $item): ?>
                                <div class="order-item" style="display: flex; align-items: center; gap: 15px; padding: 15px 0; border-bottom: 1px solid #f0f0f0;">
                                    <div style="flex: 0 0 60px;">
                                        <a href="product_detail.php?id=<?= (int)$item['product_id'] ?>">
                                        <img src="<?= htmlspecialchars($item['product_image']) ?>" 
                                             alt="<?= htmlspecialchars($item['product_name']) ?>" 
                                             style="width: 80px; height: 60px; object-fit: cover; border-radius: 6px;">
                                        </a>
                                    </div>
                                    <div style="flex: 1;">
                                        <h4 style="margin: 0 0 5px; color: #333; font-size: 16px;">
                                            <?= htmlspecialchars($item['product_name']) ?>
                                        </h4>
                                        <p style="margin: 0; color: #666; font-size: 14px;">
                                            Price: ₹<?= number_format($item['product_price'], 2) ?> X 
                                            <?= $item['quantity'] ?> = 
                                            <strong>₹<?= number_format($item['total_amount'], 2) ?></strong>
                                        </p>
                                    </div>
                                    <div style="text-align: right; display: flex; flex-direction: column; gap: 5px;">
                                        <a href="product_detail.php?id=<?= $item['product_id'] ?>" 
                                           class="checkout-btn" 
                                           style="background: #6c757d; margin-right: 10px; padding:7px 16px; font-size: 1rem; border: none; border-radius: 6px; text-decoration: none; cursor: pointer; color: white;">
                                            View Product
                                        </a>
                                        <?php if ($item['order_status'] == 'confirmed' or $item['order_status'] == 'shipped'): ?>
                                        <button onclick="cancelOrderItem(<?= $item['id'] ?>, '<?= htmlspecialchars($item['product_name']) ?>')" 
                                                class="checkout-btn" 
                                                style="background: #dc3545; margin-right: 10px; padding:10px 16px; font-size: 1rem; border: none; border-radius: 6px; cursor: pointer; color: white;">
                                            Cancel Item
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Order Footer -->
                        <div class="order-footer" style="background: #f8f9fa; padding: 15px 20px; border-top: 1px solid #e9ecef;">
                            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                                <div style="font-size: 14px; color: #666;">
                                    <p style="margin: 0;"><strong>Delivery Address:</strong> <?= htmlspecialchars($order['address']) ?></p>
                                    <p style="margin: 5px 0 0;"><strong>Pincode:</strong> <?= htmlspecialchars($order['pincode']) ?> </p> 
                                    <p style="margin: 5px 0 0;"><strong>Mobile:</strong> <?= htmlspecialchars($order['mobile']) ?></p>
                                    <p style="margin: 5px 0 0;"><strong>Payment:</strong> <?= strtoupper($order['payment_method']) ?></p>
                                </div>
                                <div style="display: flex; gap: 10px;">
                                    <a href="order_detail.php?date=<?= urlencode($order['order_date']) ?>" 
                                       class="checkout-btn" 
                                       style="background: #007bff; margin-right: 10px; padding:10px 16px; font-size: 1rem; border: none; border-radius: 6px; text-decoration: none; display: inline-block; color: white;">
                                        View Details
                                    </a>
                                        <?php if ($order['order_status'] == 'confirmed' or $order['order_status'] == 'shipped'): ?>
                                        <button onclick="toggleAddressForm('<?= $order['order_date'] ?>')" 
                                                class="checkout-btn" 
                                                style="background: #28a745; margin-right: 10px; padding:10px 16px; font-size: 1rem; border: none; border-radius: 6px; cursor: pointer; color: white;">
                                            <i class="fa-solid fa-edit" style="margin-right: 5px;"></i>
                                            Update Address
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <!-- Address Update Form (Hidden by default) -->
                                <?php if ($order['order_status'] == 'confirmed' or $order['order_status'] == 'shipped'): ?>
                                <div id="addressUpdateForm_<?= str_replace('-', '_', $order['order_date']) ?>" style="display: none; margin-top: 15px; padding: 15px; background: white; border-radius: 8px; border: 1px solid #e9ecef;">
                                    <form onsubmit="updateOrderAddress(event, '<?= $order['order_date'] ?>')">
                                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px;">
                                            <div>
                                                <label style="display: block; margin-bottom: 5px; color: black; font-size: 1.2rem; font-weight: 500;">Address</label>
                                                <textarea name="address" required style="color: #454444; width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 1rem; resize: vertical; min-height: 60px;" placeholder="Enter address"><?= htmlspecialchars($order['address']) ?></textarea>
                                            </div>
                                            <div>
                                                <label style="display: block; margin-bottom: 5px; color: black; font-size: 1.2rem; font-weight: 500;">Pincode</label>
                                                <input type="text" name="pincode" required style="color: #454444; width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 1rem;" value="<?= htmlspecialchars($order['pincode']) ?>" placeholder="Pincode">
                                            </div>
                                            <div>
                                                <label style="display: block; margin-bottom: 5px; color: black; font-size: 1.2rem; font-weight: 500;">Mobile</label>
                                                <input type="tel" name="mobile" required style="color: #454444; width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 1rem;" value="<?= htmlspecialchars($order['mobile']) ?>" placeholder="Mobile">
                                            </div>
                                        </div>
                                        <div style="margin-top: 10px; display: flex; gap: 8px; justify-content: flex-end;">
                                            <button type="button" onclick="toggleAddressForm('<?= $order['order_date'] ?>')" style="padding: 6px 15px; border: 1px solid #6c757d; background: #dc3545; color: white; border-radius: 4px; cursor: pointer; font-size: 1.2rem;">
                                                Cancel
                                            </button>
                                            <button type="submit" style="padding: 6px 15px; border: none; background: #28a745; color: white; border-radius: 4px; cursor: pointer; font-size: 1.2rem;">
                                                Update
                                            </button>
                                        </div>
                                    </form>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Cancelled Orders Section -->
        <div id="cancelledOrdersSection" class="orders-section" style="display: none;">
            <?php if (empty($cancelledOrders)): ?>
                <div style="text-align: center; padding: 40px; background: #f8f9fa; border-radius: 8px;">
                    <i class="fa-solid fa-times-circle" style="font-size: 48px; color: #6c757d; margin-bottom: 20px;"></i>
                    <h3 style="color: #6c757d; margin-bottom: 10px;">No Cancelled Orders</h3>
                    <p style="color: #6c757d; margin-bottom: 20px;">You haven't cancelled any orders yet.</p>
                </div>
            <?php else: ?>
                <div class="orders-list">
                    <?php foreach ($cancelledOrders as $order): ?>
                        <div class="order-card" style="background: #fff; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); margin-bottom: 20px; overflow: hidden; border-left: 4px solid #dc3545;">
                            <!-- Order Header -->
                            <div class="order-header" style="background: #f8f9fa; padding: 20px; border-bottom: 1px solid #e9ecef;">
                                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                                    <div>
                                        <h3 style="margin: 0; color: #333; font-size: 18px;">
                                            Order Date: <?= date('M d, Y', strtotime($order['order_date'])) ?>
                                        </h3>
                                        <p style="margin: 5px 0 0; color: black; font-size: 14px;">
                                            <?= $order['item_count'] ?> item<?= $order['item_count'] > 1 ? 's' : '' ?> • 
                                            Total: ₹<?= number_format($order['total_amount'], 2) ?>
                                        </p>
                                        <div style="margin-top: 8px; padding: 8px 12px; background: #ffebee; border-radius: 6px; border-left: 3px solid #f44336;">
                                            <p style="margin: 0; color: #d32f2f; font-size: 13px; font-weight: 500;">
                                                <i class="fa-solid fa-times-circle" style="margin-right: 5px;"></i>
                                                Order Cancelled
                                            </p>
                                            <p style="margin: 3px 0 0; color: #c62828; font-size: 12px;">
                                                <i class="fa-solid fa-calendar-times" style="margin-right: 5px;"></i>
                                                Would have been delivered: <?= getEstimatedDeliveryDate($order['order_date'], 'confirmed') ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div style="text-align: right;">
                                        <span class="order-status" style="
                                            padding: 6px 12px; 
                                            border-radius: 20px; 
                                            font-size: 12px; 
                                            font-weight: 600;
                                            text-transform: uppercase;
                                            background: #f8d7da; 
                                            color: #721c24;
                                        ">
                                            Cancelled
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Order Items -->
                            <div class="order-items" style="padding: 20px;">
                                <?php foreach ($cancelledOrderDetails[$order['order_date']] as $item): ?>
                                    <div class="order-item" style="display: flex; align-items: center; gap: 15px; padding: 15px 0; border-bottom: 1px solid #f0f0f0;">
                                        <div style="flex: 0 0 60px;">
                                            <a href="product_detail.php?id=<?= (int)$item['product_id'] ?>">
                                            <img src="<?= htmlspecialchars($item['product_image']) ?>" 
                                                 alt="<?= htmlspecialchars($item['product_name']) ?>" 
                                                 style="width: 80px; height: 60px; object-fit: cover; border-radius: 6px; opacity: 0.7;">
                                            </a>
                                        </div>
                                        <div style="flex: 1;">
                                            <h4 style="margin: 0 0 5px; color: #666; font-size: 16px; text-decoration: line-through;">
                                                <?= htmlspecialchars($item['product_name']) ?>
                                            </h4>
                                            <p style="margin: 0; color: #999; font-size: 14px;">
                                                Price: ₹<?= number_format($item['product_price'], 2) ?> × 
                                                <?= $item['quantity'] ?> = 
                                                <strong>₹<?= number_format($item['total_amount'], 2) ?></strong>
                                            </p>
                                        </div>
                                        <div style="text-align: right; display: flex; flex-direction: column; gap: 5px;">
                                            <a href="product_detail.php?id=<?= $item['product_id'] ?>" 
                                               class="checkout-btn" 
                                               style="background: #6c757d; margin-right: 10px; padding: 8px 16px; border: none; border-radius:6px; text-decoration: none; cursor: pointer; color: white;">
                                                View Product
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <!-- Order Footer -->
                            <div class="order-footer" style="background: #f8f9fa; padding: 15px 20px; border-top: 1px solid #e9ecef;">
                                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                                    <div style="font-size: 14px; color: #666;">
                                        <p style="margin: 0;"><strong>Delivery Address:</strong> <?= htmlspecialchars($order['address']) ?></p>
                                        <p style="margin: 5px 0 0;"><strong>Pincode:</strong> <?= htmlspecialchars($order['pincode']) ?> </p> 
                                        <p style="margin: 5px 0 0;"><strong>Mobile:</strong> <?= htmlspecialchars($order['mobile']) ?></p>
                                        <p style="margin: 5px 0 0;"><strong>Payment:</strong> <?= strtoupper($order['payment_method']) ?></p>
                                    </div>
                                    <div style="display: flex; gap: 10px;">
                                        <a href="order_detail.php?date=<?= urlencode($order['order_date']) ?>" 
                                           class="checkout-btn" 
                                           style="background:rgb(21, 122, 230); color: white; margin-right: 10px; padding: 8px 16px; text-decoration: none; border-radius:6px; display: inline-block;">
                                            View Details
                                        </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        </div>
    </div>
</section>

<?php include './includes/footer.php'; ?>

<script>
function cancelOrderItem(orderId, productName) {
    if (confirm('Are you sure you want to cancel "' + productName + '"? This action cannot be undone.')) {
        window.location.href = 'cancel_order.php?id=' + orderId;
    }
}

function showTab(tabType) {
    const activeTab = document.getElementById('activeOrdersTab');
    const cancelledTab = document.getElementById('cancelledOrdersTab');
    const activeSection = document.getElementById('activeOrdersSection');
    const cancelledSection = document.getElementById('cancelledOrdersSection');
    
    if (tabType === 'active') {
        // Show active orders tab
        activeTab.style.color = '#007bff';
        activeTab.style.borderBottom = '3px solid #007bff';
        activeTab.style.color = '#6c757d';
        cancelledTab.style.borderBottom = '3px solid transparent';
        activeTab.style.color = '#007bff';
        
        // Show active orders section
        activeSection.style.display = 'block';
        cancelledSection.style.display = 'none';
    } else if (tabType === 'cancelled') {
        // Show cancelled orders tab
        cancelledTab.style.color = '#dc3545';
        cancelledTab.style.borderBottom = '3px solid #dc3545';
        // document.body.style.background = '#ffe5e5';
        cancelledTab.style.color = '#dc3545';
        activeTab.style.borderBottom = '3px solid transparent';
        
        // Show cancelled orders section
        cancelledSection.style.display = 'block';
        // Add red background to cancelled orders list cards for emphasis
        // document.querySelectorAll('#cancelledOrdersSection .order-card').forEach(function(card){
        //     card.style.background = '#ffecec';
        // });
        activeSection.style.display = 'none';
    }
}

// Add hover effects for tabs
document.addEventListener('DOMContentLoaded', function() {
    const tabs = document.querySelectorAll('.tab-button');
    
    tabs.forEach(tab => {
        tab.addEventListener('mouseenter', function() {
            if (!this.classList.contains('active')) {
                this.style.color = '#007bff';
                this.style.borderBottom = '3px solid #007bff';
            }
        });
        
        tab.addEventListener('mouseleave', function() {
            if (!this.classList.contains('active')) {
                this.style.color = '#6c757d';
                this.style.borderBottom = '3px solid transparent';
            }
        });
    });
});

function toggleAddressForm(orderDate) {
    const formId = 'addressUpdateForm_' + orderDate.replace(/-/g, '_');
    const form = document.getElementById(formId);
    if (form.style.display === 'none') {
        form.style.display = 'block';
    } else {
        form.style.display = 'none';
    }
}

function updateOrderAddress(event, orderDate) {
    event.preventDefault();
    
    const form = event.target;
    const formData = new FormData(form);
    
    // Add order date to form data
    formData.append('order_date', orderDate);
    
    // Show loading state
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = 'Updating...';
    submitBtn.disabled = true;
    
    // Send AJAX request
    fetch('update_order_address.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message
            showMessage('Address updated successfully!', 'success');
            // Hide form
            toggleAddressForm(orderDate);
            // Reload page to show updated address
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            // Show error message
            showMessage(data.message || 'Failed to update address. Please try again.', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showMessage('An error occurred. Please try again.', 'error');
    })
    .finally(() => {
        // Reset button state
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
}

function showMessage(message, type) {
    // Remove existing messages
    const existingMessage = document.querySelector('.address-update-message');
    if (existingMessage) {
        existingMessage.remove();
    }
    
    // Create new message
    const messageDiv = document.createElement('div');
    messageDiv.className = 'address-update-message';
    messageDiv.style.cssText = `
        position: fixed;
        top: 80px;
        right: 0;
        left: 0;
        margin: 0 auto;
        padding: 15px 20px;
        border-radius: 8px;
        color: white;
        font-weight: 500;
        z-index: 1000;
        max-width: 300px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        ${type === 'success' ? 'background: #28a745;' : 'background: #dc3545;'}
    `;
    messageDiv.textContent = message;
    
    document.body.appendChild(messageDiv);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        if (messageDiv.parentNode) {
            messageDiv.remove();
        }
    }, 3000);
}
</script>
