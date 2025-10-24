<?php
// Script to update the user table structure

// Include database configuration
require_once __DIR__ . '/../config/config.php';

// Check if the columns already exist
$check_columns_sql = "SHOW COLUMNS FROM user LIKE 'can_post'";
$result = mysqli_query($conn, $check_columns_sql);
$column_exists = mysqli_num_rows($result) > 0;

if (!$column_exists) {
    // Add the can_post column
    $alter_sql = "ALTER TABLE user 
                  ADD COLUMN can_post TINYINT(1) NOT NULL DEFAULT 0,
                  ADD COLUMN is_verified TINYINT(1) NOT NULL DEFAULT 0";
    
    if (mysqli_query($conn, $alter_sql)) {
        echo "Thêm cột can_post và is_verified thành công.<br>";
        
        // Update existing users to have posting permission
        $update_sql = "UPDATE user SET can_post = 1 WHERE is_admin = 1";
        if (mysqli_query($conn, $update_sql)) {
            echo "Đã cấp quyền đăng tin cho tất cả admin.<br>";
        } else {
            echo "Lỗi khi cập nhật quyền đăng tin: " . mysqli_error($conn) . "<br>";
        }
    } else {
        echo "Lỗi khi thêm cột: " . mysqli_error($conn) . "<br>";
    }
} else {
    echo "Cột can_post đã tồn tại trong bảng user.<br>";
}

// Check if the status column exists
$check_status_sql = "SHOW COLUMNS FROM user LIKE 'status'";
$status_result = mysqli_query($conn, $check_status_sql);
$status_exists = mysqli_num_rows($status_result) > 0;

if ($status_exists) {
    // Check if status is VARCHAR
    $status_column = mysqli_fetch_assoc($status_result);
    if (strpos(strtolower($status_column['Type']), 'varchar') === false) {
        // Convert status from INT to VARCHAR
        $alter_status_sql = "ALTER TABLE user 
                            MODIFY COLUMN status VARCHAR(20) NOT NULL DEFAULT 'active'";
        
        if (mysqli_query($conn, $alter_status_sql)) {
            echo "Đã chuyển đổi cột status thành VARCHAR.<br>";
            
            // Update status values
            $update_status_sql = "UPDATE user SET status = 'active' WHERE status = '1'";
            mysqli_query($conn, $update_status_sql);
            
            $update_status_sql = "UPDATE user SET status = 'inactive' WHERE status = '0'";
            mysqli_query($conn, $update_status_sql);
            
            echo "Đã cập nhật giá trị status.<br>";
        } else {
            echo "Lỗi khi chuyển đổi cột status: " . mysqli_error($conn) . "<br>";
        }
    } else {
        echo "Cột status đã là VARCHAR.<br>";
    }
} else {
    // Add status column as VARCHAR
    $add_status_sql = "ALTER TABLE user 
                      ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'active'";
    
    if (mysqli_query($conn, $add_status_sql)) {
        echo "Đã thêm cột status.<br>";
    } else {
        echo "Lỗi khi thêm cột status: " . mysqli_error($conn) . "<br>";
    }
}

echo "Cập nhật cấu trúc bảng user hoàn tất.";
?> 