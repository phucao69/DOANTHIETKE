<?php
// Script để cập nhật menu trong tất cả các trang admin

// Đường dẫn đến thư mục admin
$admin_dir = __DIR__ . '/frontend/admin/';

// Danh sách các file cần cập nhật
$files = glob($admin_dir . '*.php');

// Chuỗi cần tìm và thay thế
$search = '            <li>
                <a href="chatbot_management.php" class="<?php echo $current_page == \'chatbot\' ? \'active\' : \'\'; ?>">
                    <i class="fas fa-comments"></i> <span class="menu-text">Quản lý Chatbot</span>
                </a>
            </li>';

$replace = '            <li>
                <a href="blog_management.php" class="<?php echo $current_page == \'blog\' ? \'active\' : \'\'; ?>">
                    <i class="fas fa-newspaper"></i> <span class="menu-text">Quản lý Blog</span>
                </a>
            </li>
            <li>
                <a href="chatbot_management.php" class="<?php echo $current_page == \'chatbot\' ? \'active\' : \'\'; ?>">
                    <i class="fas fa-comments"></i> <span class="menu-text">Quản lý Chatbot</span>
                </a>
            </li>';

// Đếm số file đã cập nhật
$updated_files = 0;

// Xử lý từng file
foreach ($files as $file) {
    // Đọc nội dung file
    $content = file_get_contents($file);
    
    // Kiểm tra xem menu blog đã tồn tại chưa
    if (strpos($content, 'blog_management.php') === false && strpos($content, $search) !== false) {
        // Thay thế chuỗi
        $new_content = str_replace($search, $replace, $content);
        
        // Ghi nội dung mới vào file
        file_put_contents($file, $new_content);
        
        // Tăng số file đã cập nhật
        $updated_files++;
        
        echo "Đã cập nhật file: " . basename($file) . "<br>";
    }
}

echo "Đã cập nhật menu trong $updated_files file.";
?> 