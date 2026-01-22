<?php
// Database Setup for Furniture Store Admin Panel
// Run this file once to create all necessary tables

include '../config/database.php';

// Check if database exists, if not create it
$sql = "CREATE DATABASE IF NOT EXISTS furniture CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
if (mysqli_query($conn, $sql)) {
    echo "Database 'furniture' created successfully or already exists.<br>";
} else {
    echo "Error creating database: " . mysqli_error($conn) . "<br>";
}

// Select the database
mysqli_select_db($conn, "furniture");

// 1. Users Table
$sql = "CREATE TABLE IF NOT EXISTS user (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(15),
    address TEXT,
    pincode VARCHAR(10),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active TINYINT(1) DEFAULT 1
)";

if (mysqli_query($conn, $sql)) {
    echo "Users table created successfully.<br>";
} else {
    echo "Error creating users table: " . mysqli_error($conn) . "<br>";
}

// 2. Products Table
$sql = "CREATE TABLE IF NOT EXISTS products (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255),
    category VARCHAR(100),
    stock_quantity INT(11) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $sql)) {
    echo "Products table created successfully.<br>";
} else {
    echo "Error creating products table: " . mysqli_error($conn) . "<br>";
}

// 3. Orders Table
$sql = "CREATE TABLE IF NOT EXISTS orders (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    product_id INT(11) NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    product_price DECIMAL(10,2) NOT NULL,
    product_image VARCHAR(255),
    quantity INT(11) NOT NULL DEFAULT 1,
    total_amount DECIMAL(10,2) NOT NULL,
    order_status ENUM('confirmed', 'shipped', 'delivered', 'cancelled') DEFAULT 'confirmed',
    address TEXT NOT NULL,
    pincode VARCHAR(10) NOT NULL,
    mobile VARCHAR(15) NOT NULL,
    payment_method ENUM('cash_on_delivery', 'online_payment') DEFAULT 'cash_on_delivery',
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
)";

if (mysqli_query($conn, $sql)) {
    echo "Orders table created successfully.<br>";
} else {
    echo "Error creating orders table: " . mysqli_error($conn) . "<br>";
}

// 4. Admin Users Table
$sql = "CREATE TABLE IF NOT EXISTS admin_users (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    role ENUM('super_admin', 'admin', 'moderator') DEFAULT 'admin',
    is_active TINYINT(1) DEFAULT 1,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $sql)) {
    echo "Admin users table created successfully.<br>";
} else {
    echo "Error creating admin users table: " . mysqli_error($conn) . "<br>";
}

// 5. Categories Table
$sql = "CREATE TABLE IF NOT EXISTS categories (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    image VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $sql)) {
    echo "Categories table created successfully.<br>";
} else {
    echo "Error creating categories table: " . mysqli_error($conn) . "<br>";
}

// 6. Settings Table
$sql = "CREATE TABLE IF NOT EXISTS settings (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    setting_type ENUM('text', 'number', 'boolean', 'json') DEFAULT 'text',
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $sql)) {
    echo "Settings table created successfully.<br>";
} else {
    echo "Error creating settings table: " . mysqli_error($conn) . "<br>";
}

// 7. Order Status History Table
$sql = "CREATE TABLE IF NOT EXISTS order_status_history (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    order_id INT(11) NOT NULL,
    old_status VARCHAR(50),
    new_status VARCHAR(50) NOT NULL,
    changed_by INT(11),
    change_reason TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES admin_users(id) ON DELETE SET NULL
)";

if (mysqli_query($conn, $sql)) {
    echo "Order status history table created successfully.<br>";
} else {
    echo "Error creating order status history table: " . mysqli_error($conn) . "<br>";
}

// 8. Activity Logs Table
$sql = "CREATE TABLE IF NOT EXISTS activity_logs (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    admin_id INT(11),
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(50),
    record_id INT(11),
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admin_users(id) ON DELETE SET NULL
)";

echo "Activity logs table created successfully.<br>";


// 9. Cart Table
$sql = "CREATE TABLE IF NOT EXISTS cart (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11),
    product_id INT(11) NOT NULL,
    quantity INT(11) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
)";

if (mysqli_query($conn, $sql)) {
    echo "Cart table created successfully.<br>";
} else {
    echo "Error creating cart table: " . mysqli_error($conn) . "<br>";
}

// 10. Feedback Table
$sql = "CREATE TABLE IF NOT EXISTS feedback (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE SET NULL
)";

if (mysqli_query($conn, $sql)) {
    echo "Feedback table created successfully.<br>";
} else {
    echo "Error creating feedback table: " . mysqli_error($conn) . "<br>";
}

// Insert default admin user
$admin_password = password_hash('admin123', PASSWORD_DEFAULT);
$sql = "INSERT IGNORE INTO admin_users (username, email, password, full_name, role) VALUES 
        ('admin', 'admin@furniturestore.com', '$admin_password', 'System Administrator', 'super_admin')";

if (mysqli_query($conn, $sql)) {
    echo "Default admin user created successfully.<br>";
} else {
    echo "Error creating default admin user: " . mysqli_error($conn) . "<br>";
}

// Insert default categories
$categories = [
    ['Sofas', 'Comfortable seating furniture for living rooms'],
    ['Chairs', 'Various types of chairs for different purposes'],
    ['Tables', 'Dining tables, coffee tables, and work tables'],
    ['Beds', 'Bedroom furniture including beds and mattresses'],
    ['Storage', 'Cabinets, wardrobes, and storage solutions'],
    ['Decor', 'Decorative items and accessories']
];

foreach ($categories as $category) {
    $sql = "INSERT IGNORE INTO categories (name, description) VALUES ('{$category[0]}', '{$category[1]}')";
    mysqli_query($conn, $sql);
}
echo "Default categories inserted successfully.<br>";

// Insert default settings
$settings = [
    ['site_name', 'Furniture Store', 'text', 'Website name'],
    ['site_email', 'admin@furniturestore.com', 'text', 'Contact email'],
    ['site_phone', '+91 9876543210', 'text', 'Contact phone'],
    ['site_address', '123 Furniture Street, Mumbai, Maharashtra 400001', 'text', 'Store address'],
    ['currency', 'INR', 'text', 'Default currency'],
    ['tax_rate', '18', 'number', 'Tax rate percentage'],
    ['shipping_cost', '100', 'number', 'Default shipping cost'],
    ['min_order_amount', '500', 'number', 'Minimum order amount for free shipping']
];

foreach ($settings as $setting) {
    $sql = "INSERT IGNORE INTO settings (setting_key, setting_value, setting_type, description) VALUES 
            ('{$setting[0]}', '{$setting[1]}', '{$setting[2]}', '{$setting[3]}')";
    mysqli_query($conn, $sql);
}
echo "Default settings inserted successfully.<br>";

// Insert sample products
$products = [
    ['Modern Sofa Set', 'Comfortable 3-seater sofa with modern design', 25000.00, 'assets/images/sofa1.jpg', 'Sofas', 10],
    ['Wooden Dining Table', 'Solid wood dining table for 6 people', 15000.00, 'assets/images/table1.jpg', 'Tables', 5],
    ['Office Chair', 'Ergonomic office chair with lumbar support', 8000.00, 'assets/images/chair1.jpg', 'Chairs', 15],
    ['King Size Bed', 'Premium king size bed with storage', 30000.00, 'assets/images/bed1.jpg', 'Beds', 8],
    ['Storage Cabinet', 'Multi-purpose storage cabinet', 12000.00, 'assets/images/cabinet1.jpg', 'Storage', 12],
    ['Coffee Table', 'Modern glass top coffee table', 6000.00, 'assets/images/coffee_table1.jpg', 'Tables', 7]
];

foreach ($products as $product) {
    $sql = "INSERT IGNORE INTO products (name, description, price, image, category, stock_quantity) VALUES 
            ('{$product[0]}', '{$product[1]}', {$product[2]}, '{$product[3]}', '{$product[4]}', {$product[5]})";
    mysqli_query($conn, $sql);
}
echo "Sample products inserted successfully.<br>";

echo "<br><strong>Database setup completed successfully!</strong><br>";
echo "<br><strong>Default Admin Credentials:</strong><br>";
echo "Username: admin<br>";
echo "Password: admin123<br>";
echo "<br><strong>Next Steps:</strong><br>";
echo "1. Access the admin panel at: http://localhost/php/furniture/backend/<br>";
echo "2. Login with the default credentials<br>";
echo "3. Change the default password in Settings<br>";
echo "4. Add your products and manage the store<br>";

mysqli_close($conn);
?>
