<?php
include './config/database.php';

echo "<h2>Database Fix Script</h2>";

// Check if columns exist
$check_columns = "SHOW COLUMNS FROM user LIKE 'reset_token'";
$result = mysqli_query($conn, $check_columns);

if (mysqli_num_rows($result) == 0) {
    echo "<p>Adding reset_token column...</p>";
    $add_token = "ALTER TABLE user ADD COLUMN reset_token VARCHAR(255) NULL";
    if (mysqli_query($conn, $add_token)) {
        echo "<p style='color: green;'>✅ reset_token column added successfully!</p>";
    } else {
        echo "<p style='color: red;'>❌ Error adding reset_token column: " . mysqli_error($conn) . "</p>";
    }
} else {
    echo "<p style='color: green;'>✅ reset_token column already exists</p>";
}

$check_expires = "SHOW COLUMNS FROM user LIKE 'reset_expires'";
$result2 = mysqli_query($conn, $check_expires);

if (mysqli_num_rows($result2) == 0) {
    echo "<p>Adding reset_expires column...</p>";
    $add_expires = "ALTER TABLE user ADD COLUMN reset_expires TIMESTAMP NULL";
    if (mysqli_query($conn, $add_expires)) {
        echo "<p style='color: green;'>✅ reset_expires column added successfully!</p>";
    } else {
        echo "<p style='color: red;'>❌ Error adding reset_expires column: " . mysqli_error($conn) . "</p>";
    }
} else {
    echo "<p style='color: green;'>✅ reset_expires column already exists</p>";
}

// Show current table structure
echo "<h3>Current user table structure:</h3>";
$show_table = "DESCRIBE user";
$result3 = mysqli_query($conn, $show_table);

echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";

while ($row = mysqli_fetch_assoc($result3)) {
    echo "<tr>";
    echo "<td>" . $row['Field'] . "</td>";
    echo "<td>" . $row['Type'] . "</td>";
    echo "<td>" . $row['Null'] . "</td>";
    echo "<td>" . $row['Key'] . "</td>";
    echo "<td>" . $row['Default'] . "</td>";
    echo "<td>" . $row['Extra'] . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<p><a href='login.php'>← Back to Login</a></p>";
?>
