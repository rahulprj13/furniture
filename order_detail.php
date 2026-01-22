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
$orderDate = $_GET['date'] ?? '';

if (empty($orderDate)) {
    header('Location: orders.php');
    exit;
}

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $orderDate)) {
    header('Location: orders.php');
    exit;
}

// Get order summary
$orderSummary = null;
$stmt = mysqli_prepare($conn, "SELECT 
    DATE(order_date) as order_date,
    COUNT(*) as item_count,
    SUM(total_amount) as total_amount,
    MIN(order_status) as order_status,
    MIN(address) as address,
    MIN(pincode) as pincode,
    MIN(mobile) as mobile,
    MIN(payment_method) as payment_method,
    MIN(order_date) as first_order_time,
    MAX(order_date) as last_order_time
    FROM orders 
    WHERE user_id = ? AND DATE(order_date) = ? AND order_status != 'cancelled'
    GROUP BY DATE(order_date), user_id");
    
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "is", $userId, $orderDate);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $orderSummary = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
}

if (!$orderSummary) {
    header('Location: orders.php');
    exit;
}

// Get detailed order items
$orderItems = [];
$stmt = mysqli_prepare($conn, "SELECT 
    id,
    product_id,
    product_name,
    product_price,
    product_image,
    quantity,
    total_amount,
    order_status,
    order_date
    FROM orders 
    WHERE user_id = ? AND DATE(order_date) = ? AND order_status != 'cancelled'
    ORDER BY order_date ASC");
    
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "is", $userId, $orderDate);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    
    while ($row = mysqli_fetch_assoc($res)) {
        $orderItems[] = [
            'id' => (int)$row['id'],
            'product_id' => (int)$row['product_id'],
            'product_name' => $row['product_name'],
            'product_image' => $row['product_image'],
            'product_price' => (float)$row['product_price'],
            'quantity' => (int)$row['quantity'],
            'total_amount' => (float)$row['total_amount'],
            'order_status' => $row['order_status'],
            'order_date' => $row['order_date']
        ];
    }
    mysqli_stmt_close($stmt);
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

<section class="order-detail-page">
    <div class="container" style="max-width: 1000px; margin: 100px auto 40px;">
        <!-- Back Button -->
        <!-- <div style="margin-bottom: 20px;">
            <a href="orders.php" style="color: #007bff; text-decoration: none; display: inline-flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-arrow-left"></i>
                Back to Orders
            </a>
        </div> -->
        
        <h2 style="text-align: center; margin-bottom: 30px; color: #333;">Order Details</h2>
        
        <!-- Order Summary Card -->
        <div class="order-summary-card" style="background: #fff; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); margin-bottom: 30px; overflow: hidden;">
            <div class="order-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 25px;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div>
                        <h3 style="margin: 0; font-size: 24px; font-weight: 600;">
                            Order 
                            <!-- <?= date('Ymd', strtotime($orderDate)) ?> -->
                        </h3>
                        <p style="margin: 8px 0 0; opacity: 0.9; font-size: 16px;">
                            Placed on <?= date('F d, Y', strtotime($orderDate)) ?>
                        </p>
                        <p style="margin: 5px 0 0; opacity: 0.8; font-size: 14px;">
                            Order Time: <?= date('h:i A', strtotime($orderSummary['first_order_time'])) ?>
                        </p>
                    </div>
                    <div style="text-align: right;">
                        <span class="order-status" style="
                            padding: 10px 20px; 
                            border-radius: 25px; 
                            font-size: 14px; 
                            font-weight: 600;
                            text-transform: uppercase;
                            background: rgba(255,255,255,0.2);
                            backdrop-filter: blur(10px);
                        ">
                            <?= htmlspecialchars($orderSummary['order_status']) ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Order Stats -->
            <div style="padding: 25px; background: #f8f9fa;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                    <div style="text-align: center;">
                        <div style="font-size: 24px; font-weight: bold; color: #333;">
                            <?= $orderSummary['item_count'] ?>
                        </div>
                        <div style="color: #666; font-size: 14px;">Items</div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 24px; font-weight: bold; color: #28a745;">
                            ₹<?= number_format($orderSummary['total_amount'], 2) ?>
                        </div>
                        <div style="color: #666; font-size: 14px;">Total Amount</div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 24px; font-weight: bold; color: #007bff;">
                            <?= strtoupper($orderSummary['payment_method']) ?>
                        </div>
                        <div style="color: #666; font-size: 14px;">Payment Method</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Delivery Information -->
        <div class="delivery-info" style="background: #fff; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); margin-bottom: 30px; padding: 25px;">
            
             <h3 style="margin: 0 0 20px; color: #333; display: flex; align-items: center; gap: 10px;">
                <i class="fa-solid fa-truck" style="color: #007bff;"></i>
                Delivery Information
            </h3>
          
            <!-- Single consolidated delivery status -->
            <div style="margin-bottom: 20px; padding: 15px; background: #e3f2fd; border-radius: 8px; border-left: 4px solid #2196f3;">
                <p style="margin: 0 0 8px; color: #1976d2; font-size: 16px; font-weight: 600;">
                    <i class="fa-solid fa-truck" style="margin-right: 8px;"></i>
                    <?= getDeliveryStatusMessage($orderSummary['order_status']) ?>
                </p>
                <?php if ($orderSummary['order_status'] !== 'delivered' && $orderSummary['order_status'] !== 'cancelled'): ?>
                <p style="margin: 0; color: #1565c0; font-size: 14px;">
                    <i class="fa-solid fa-calendar-days" style="margin-right: 8px;"></i>
                    Expected Delivery: <?= getEstimatedDeliveryDate($orderSummary['order_date'], $orderSummary['order_status']) ?>
                </p>
                <?php endif; ?>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                <div>
                    <h4 style="margin: 0 0 8px; color: #666; font-size: 14px; text-transform: uppercase;">Delivery Address</h4>
                    <p style="margin: 0; color: #333; font-size: 16px; line-height: 1.5;">
                        <?= htmlspecialchars($orderSummary['address']) ?>
                    </p>
                </div>
                <div>
                    <h4 style="margin: 0 0 8px; color: #666; font-size: 14px; text-transform: uppercase;">Pincode</h4>
                    <p style="margin: 0; color: #333; font-size: 16px;">
                        <?= htmlspecialchars($orderSummary['pincode']) ?>
                    </p>
                </div>
                <div>
                    <h4 style="margin: 0 0 8px; color: #666; font-size: 14px; text-transform: uppercase;">Contact Number</h4>
                    <p style="margin: 0; color: #333; font-size: 16px;">
                        <?= htmlspecialchars($orderSummary['mobile']) ?>
                    </p>
                </div>
            </div>
            
            <!-- Update Address Section -->
            <?php if ($orderSummary['order_status'] == 'confirmed' or $orderSummary['order_status'] == 'shipped'): ?>
            <div style="margin-top: 25px; padding-top: 20px; border-top: 1px solid #e9ecef;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <h4 style="margin: 0; color: #333; font-size: 16px; display: flex; align-items: center; gap: 8px;">
                        <i class="fa-solid fa-edit" style="color: #007bff;"></i>
                        Update Delivery Address
                    </h4>
                    <button onclick="toggleAddressForm()" class="checkout-btn" style="background: #007bff; padding:10px 16px; font-size: 1rem; border: none; border-radius: 6px; cursor: pointer; color: white; font-size: 14px;">
                        <i class="fa-solid fa-pen-to-square" style="margin-right: 5px;"></i>
                        Edit Address
                    </button>
                </div>
                
                <!-- Address Update Form (Hidden by default) -->
                <div id="addressUpdateForm" style="display: none; background: #f8f9fa; padding: 20px; border-radius: 8px; border: 1px solid #e9ecef;">
                    <form id="updateAddressForm" onsubmit="updateOrderAddress(event)">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; color: #666; font-size: 14px; font-weight: 500;">Delivery Address</label>
                                <textarea name="address" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; resize: vertical; min-height: 80px;" placeholder="Enter complete delivery address"><?= htmlspecialchars($orderSummary['address']) ?></textarea>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; color: #666; font-size: 14px; font-weight: 500;">Pincode</label>
                                <input type="text" name="pincode" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px;" value="<?= htmlspecialchars($orderSummary['pincode']) ?>" placeholder="Enter pincode">
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; color: #666; font-size: 14px; font-weight: 500;">Contact Number</label>
                                <input type="tel" name="mobile" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px;" value="<?= htmlspecialchars($orderSummary['mobile']) ?>" placeholder="Enter contact number">
                            </div>
                        </div>
                        <div style="margin-top: 15px; display: flex; gap: 10px; justify-content: flex-end;">
                            <button type="button" onclick="toggleAddressForm()" style="padding: 10px 20px; border: 1px solid #6c757d; background: #dc3545; color: white; border-radius: 6px; cursor: pointer; font-size: 14px;">
                                Cancel
                            </button>
                            <button type="submit" style="padding: 10px 20px; border: none; background: #28a745; color: white; border-radius: 6px; cursor: pointer; font-size: 14px;">
                                <i class="fa-solid fa-save" style="margin-right: 5px;"></i>
                                Update Address
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Order Items -->
        <div class="order-items" style="background: #fff; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); overflow: hidden;">
            <div style="background: #f8f9fa; padding: 20px; border-bottom: 1px solid #e9ecef;">
                <h3 style="margin: 0; color: #333; display: flex; align-items: center; gap: 10px;">
                    <i class="fa-solid fa-box" style="color: #007bff;"></i>
                    Order Items (<?= count($orderItems) ?>)
                </h3>
            </div>
            
            <div style="padding: 0;">
                <?php foreach ($orderItems as $index => $item): ?>
                    <div class="order-item" style="
                        display: flex; 
                        align-items: center; 
                        gap: 20px; 
                        padding: 25px; 
                        border-bottom: <?= $index < count($orderItems) - 1 ? '1px solid #f0f0f0' : 'none' ?>;
                    ">
                        <!-- <div style="
                            width: 80px; 
                            height: 80px; 
                            background: #f8f9fa; 
                            border-radius: 8px; 
                            display: flex; 
                            align-items: center; 
                            justify-content: center;
                            color: #6c757d;
                            font-size: 24px;
                        ">
                            <i class="fa-solid fa-box"></i>
                        </div> -->
                        <a href="product_detail.php?id=<?= (int)$item['product_id'] ?>">

                            <img src="<?= htmlspecialchars($item['product_image']) ?>" 
                            alt="<?= htmlspecialchars($item['product_name']) ?>" 
                            style="width: 80px; height: 60px; object-fit: cover; border-radius: 6px;">
                        </a>
                       
                        <div style="flex: 1;">
                            <h4 style="margin: 0 0 8px; color: #333; font-size: 18px; font-weight: 600;">
                                <?= htmlspecialchars($item['product_name']) ?>
                            </h4>
                            <!-- <div style="display: flex; gap: 20px; color: #666; font-size: 14px; margin-bottom: 8px;">
                                <span><strong>Product Name:</strong> <?= $item['product_name'] ?></span>
                                <span><strong>Order ID:</strong> #<?= $item['id'] ?></span>
                            </div> -->
                            <div style="color: #666; font-size: 14px;">
                                <strong>Price:</strong> ₹<?= number_format($item['product_price'], 2) ?> X 
                                <strong>Quantity:</strong> <?= $item['quantity'] ?> = 
                                <strong style="color: #28a745; font-size: 16px;">₹<?= number_format($item['total_amount'], 2) ?></strong>
                            </div>
                        </div>
                        
                        <div style="text-align: right; display: flex; flex-direction: column; gap: 8px;">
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
            
            <!-- Order Total -->
            <div style="background: #f8f9fa; padding: 20px; border-top: 2px solid #e9ecef;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 18px;  font-weight: 600; color: #333;">Order Total:</span>
                    <span style="margin: 0px 20px; font-size: 24px; font-weight: bold; color: #28a745;">
                        ₹<?= number_format($orderSummary['total_amount'], 2) ?>
                    </span>
                </div>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div style="text-align: center; margin-top: 30px;">
            <a href="orders.php" class="checkout-btn" style="background-color:orange; margin: 10px; text-decoration: none; padding: 9px 16px; font-size: 1.2rem; border: none; border-radius: 6px; display: inline-block; color:white;">
                <- Back to Orders 
            </a>
           
            <a href="products.php" class="checkout-btn" style="background:#3498db; margin: 10px; text-decoration: none; padding:9px 16px; font-size: 1.2rem; border: none; border-radius: 6px; display: inline-block; color: white;">
                Continue Shopping
            </a>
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

function toggleAddressForm() {
    const form = document.getElementById('addressUpdateForm');
    if (form.style.display === 'none') {
        form.style.display = 'block';
    } else {
        form.style.display = 'none';
    }
}

function updateOrderAddress(event) {
    event.preventDefault();
    
    const form = event.target;
    const formData = new FormData(form);
    
    // Add order date to form data
    formData.append('order_date', '<?= $orderDate ?>');
    
    // Show loading state
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin" style="margin-right: 5px;"></i>Updating...';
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
            toggleAddressForm();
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
        top: 20px;
        right: 20px;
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
