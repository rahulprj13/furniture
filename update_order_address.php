<?php
include './config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set content type to JSON
header('Content-Type: application/json');

// Check if user is logged in
if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please log in to update address']);
    exit;
}

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$userId = (int)$_SESSION['user_id'];
$orderDate = $_POST['order_date'] ?? '';
$address = trim($_POST['address'] ?? '');
$pincode = trim($_POST['pincode'] ?? '');
$mobile = trim($_POST['mobile'] ?? '');

// Validate input
if (empty($orderDate) || empty($address) || empty($pincode) || empty($mobile)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
}

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $orderDate)) {
    echo json_encode(['success' => false, 'message' => 'Invalid order date format']);
    exit;
}

// Validate pincode (6 digits)
if (!preg_match('/^\d{6}$/', $pincode)) {
    echo json_encode(['success' => false, 'message' => 'Pincode must be 6 digits']);
    exit;
}

// Validate mobile number (10 digits)
if (!preg_match('/^\d{10}$/', $mobile)) {
    echo json_encode(['success' => false, 'message' => 'Mobile number must be 10 digits']);
    exit;
}

// Check if order exists and belongs to user
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as count FROM orders WHERE user_id = ? AND DATE(order_date) = ? AND order_status IN ('confirmed','shipped')");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

mysqli_stmt_bind_param($stmt, "is", $userId, $orderDate);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if ($row['count'] == 0) {
    echo json_encode(['success' => false, 'message' => 'Order not found or cannot be updated']);
    exit;
}

// Update address for all items in the order
$stmt = mysqli_prepare($conn, "UPDATE orders SET address = ?, pincode = ?, mobile = ? WHERE user_id = ? AND DATE(order_date) = ? AND order_status IN ('confirmed','shipped')");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

mysqli_stmt_bind_param($stmt, "sssis", $address, $pincode, $mobile, $userId, $orderDate);
$success = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

if ($success) {
    echo json_encode(['success' => true, 'message' => 'Address updated successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update address']);
}
?>
