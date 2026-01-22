<?php
include './config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$orderId = $_GET['id'] ?? '';

if (empty($orderId) || !is_numeric($orderId)) {
    header('Location: orders.php?error=invalid_order');
    exit;
}

$orderId = (int)$orderId;

// Check if order item exists and belongs to user
$checkOrder = mysqli_prepare($conn, "SELECT id, product_name FROM orders WHERE id = ? AND user_id = ? AND order_status != 'cancelled'");
if ($checkOrder) {
    mysqli_stmt_bind_param($checkOrder, "ii", $orderId, $userId);
    mysqli_stmt_execute($checkOrder);
    $result = mysqli_stmt_get_result($checkOrder);
    $orderItem = mysqli_fetch_assoc($result);
    mysqli_stmt_close($checkOrder);
} else {
    $orderItem = false;
}

if (!$orderItem) {
    header('Location: orders.php?error=order_not_found');
    exit;
}

// Cancel the specific order item
$cancelOrder = mysqli_prepare($conn, "UPDATE orders SET order_status = 'cancelled' WHERE id = ? AND user_id = ? AND order_status != 'cancelled'");
if ($cancelOrder) {
    mysqli_stmt_bind_param($cancelOrder, "ii", $orderId, $userId);
    if (mysqli_stmt_execute($cancelOrder)) {
        $affectedRows = mysqli_stmt_affected_rows($cancelOrder);
        mysqli_stmt_close($cancelOrder);
        
        if ($affectedRows > 0) {
            header('Location: orders.php?success=cancelled&item=' . urlencode($orderItem['product_name']));
            exit;
        } else {
            header('Location: orders.php?error=cancel_failed');
            exit;
        }
    } else {
        mysqli_stmt_close($cancelOrder);
        header('Location: orders.php?error=cancel_failed');
        exit;
    }
} else {
    header('Location: orders.php?error=cancel_failed');
    exit;
}
?>
