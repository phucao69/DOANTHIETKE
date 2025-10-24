<?php
// Script to set up blog tables

// Include database configuration
require_once __DIR__ . '/../config/config.php';

// Create blog_posts table if it doesn't exist
$blog_posts_sql = "CREATE TABLE IF NOT EXISTS blog_posts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    excerpt TEXT,
    content LONGTEXT NOT NULL,
    thumbnail VARCHAR(255),
    author_id INT NOT NULL,
    category_id INT,
    tags VARCHAR(255),
    views INT DEFAULT 0,
    comments_count INT DEFAULT 0,
    status VARCHAR(20) DEFAULT 'published',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES user(id) ON DELETE CASCADE
)";

if (mysqli_query($conn, $blog_posts_sql)) {
    echo "Bảng blog_posts đã được tạo hoặc đã tồn tại.<br>";
} else {
    echo "Lỗi khi tạo bảng blog_posts: " . mysqli_error($conn) . "<br>";
}

// Create blog_categories table if it doesn't exist
$blog_categories_sql = "CREATE TABLE IF NOT EXISTS blog_categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    description TEXT,
    post_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $blog_categories_sql)) {
    echo "Bảng blog_categories đã được tạo hoặc đã tồn tại.<br>";
} else {
    echo "Lỗi khi tạo bảng blog_categories: " . mysqli_error($conn) . "<br>";
}

// Create blog_comments table if it doesn't exist
$blog_comments_sql = "CREATE TABLE IF NOT EXISTS blog_comments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    post_id INT NOT NULL,
    user_id INT,
    name VARCHAR(100),
    email VARCHAR(100),
    content TEXT NOT NULL,
    status VARCHAR(20) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES blog_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE SET NULL
)";

if (mysqli_query($conn, $blog_comments_sql)) {
    echo "Bảng blog_comments đã được tạo hoặc đã tồn tại.<br>";
} else {
    echo "Lỗi khi tạo bảng blog_comments: " . mysqli_error($conn) . "<br>";
}

// Create blog_tags table if it doesn't exist
$blog_tags_sql = "CREATE TABLE IF NOT EXISTS blog_tags (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    post_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $blog_tags_sql)) {
    echo "Bảng blog_tags đã được tạo hoặc đã tồn tại.<br>";
} else {
    echo "Lỗi khi tạo bảng blog_tags: " . mysqli_error($conn) . "<br>";
}

// Create blog_post_tags table if it doesn't exist (for many-to-many relationship)
$blog_post_tags_sql = "CREATE TABLE IF NOT EXISTS blog_post_tags (
    post_id INT NOT NULL,
    tag_id INT NOT NULL,
    PRIMARY KEY (post_id, tag_id),
    FOREIGN KEY (post_id) REFERENCES blog_posts(id) ON DELETE CASCADE,
    FOREIGN KEY (tag_id) REFERENCES blog_tags(id) ON DELETE CASCADE
)";

if (mysqli_query($conn, $blog_post_tags_sql)) {
    echo "Bảng blog_post_tags đã được tạo hoặc đã tồn tại.<br>";
} else {
    echo "Lỗi khi tạo bảng blog_post_tags: " . mysqli_error($conn) . "<br>";
}

// Insert default category if not exists
$check_default_category = "SELECT id FROM blog_categories WHERE slug = 'tin-tuc'";
$result = mysqli_query($conn, $check_default_category);

if (mysqli_num_rows($result) == 0) {
    $insert_default_category = "INSERT INTO blog_categories (name, slug, description) 
                               VALUES ('Tin tức', 'tin-tuc', 'Danh mục tin tức mặc định')";
    if (mysqli_query($conn, $insert_default_category)) {
        echo "Đã thêm danh mục mặc định.<br>";
    } else {
        echo "Lỗi khi thêm danh mục mặc định: " . mysqli_error($conn) . "<br>";
    }
}

echo "Thiết lập bảng blog hoàn tất.";
?> 