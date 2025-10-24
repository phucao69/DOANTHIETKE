<?php
/**
 * API Endpoint để tự động đăng bài blog từ n8n
 * Endpoint URL: http://localhost/IS207-hoomseeker/backend/api/post_blog.php
 */

// Cho phép truy cập từ bất kỳ nguồn nào (CORS)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-TOKEN, X-Requested-With, Authorization');

// Xử lý OPTIONS request (pre-flight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../helpers/datetime_helper.php';

// Bật hiển thị lỗi để debug
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Tạo thư mục logs nếu chưa tồn tại
$log_dir = __DIR__ . '/../../logs';
if (!file_exists($log_dir)) {
    mkdir($log_dir, 0755, true);
}

// Ghi log tất cả các request để debug
$log_file = $log_dir . '/api_log_' . date('Y-m-d') . '.txt';
$raw_input = file_get_contents('php://input');
$request_log = [
    'time' => getCurrentDateTime(),
    'method' => $_SERVER['REQUEST_METHOD'],
    'url' => $_SERVER['REQUEST_URI'],
    'get' => $_GET,
    'post' => $_POST,
    'raw' => $raw_input,
    'server' => [
        'HTTP_X_API_TOKEN' => $_SERVER['HTTP_X_API_TOKEN'] ?? 'không có',
        'HTTP_AUTHORIZATION' => $_SERVER['HTTP_AUTHORIZATION'] ?? 'không có',
        'CONTENT_TYPE' => $_SERVER['CONTENT_TYPE'] ?? 'không có',
        'REMOTE_ADDR' => $_SERVER['REMOTE_ADDR'] ?? 'không có'
    ]
];

// Ghi log vào file
file_put_contents($log_file, print_r($request_log, true) . "\n\n", FILE_APPEND);

// Kiểm tra và ghi log headers để debug
$all_headers = [];
foreach ($_SERVER as $key => $value) {
    if (substr($key, 0, 5) === 'HTTP_') {
        $header = str_replace(' ', '-', ucwords(str_replace('_', ' ', strtolower(substr($key, 5)))));
        $all_headers[$header] = $value;
    }
}

$debug_mode = isset($_GET['debug']) && $_GET['debug'] == 1;
$no_auth = isset($_GET['no_auth']) && $_GET['no_auth'] == 1;
$auto_mode = isset($_GET['auto']) && $_GET['auto'] == 1;

// Xác thực API token - Bảo mật API endpoint
$api_token = '';

// Kiểm tra token từ nhiều nguồn khác nhau
if (isset($all_headers['X-Api-Token'])) {
    $api_token = $all_headers['X-Api-Token'];
} elseif (isset($_SERVER['HTTP_X_API_TOKEN'])) {
    $api_token = $_SERVER['HTTP_X_API_TOKEN'];
} elseif (isset($_GET['token'])) {
    $api_token = $_GET['token'];
} elseif (isset($_POST['token'])) {
    $api_token = $_POST['token'];
} elseif ($raw_input) {
    // Thử lấy token từ JSON body
    $json_data = json_decode($raw_input, true);
    if (isset($json_data['token'])) {
        $api_token = $json_data['token'];
    }
} elseif (isset($all_headers['Authorization'])) {
    // Hỗ trợ Bearer token
    $auth_header = $all_headers['Authorization'];
    if (strpos($auth_header, 'Bearer ') === 0) {
        $api_token = substr($auth_header, 7);
    }
}

$expected_token = 'hs_7f3a12b8e4c56d9_blog_api_2024'; // Token bảo mật đã được thay đổi

// Hiển thị thông tin debug nếu cần
if ($debug_mode) {
    echo json_encode([
        'debug' => [
            'all_headers' => $all_headers,
            'server_vars' => $_SERVER,
            'received_token' => $api_token,
            'expected_token' => $expected_token,
            'token_match' => ($api_token === $expected_token),
            'request_data' => [
                'get' => $_GET,
                'post' => $_POST,
                'raw' => $raw_input ? json_decode($raw_input, true) : null
            ]
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit();
}

// Chế độ tự động - Tạo dữ liệu mẫu và chạy API
if ($auto_mode) {
    // Tạo dữ liệu mẫu
    $data = [
        'title' => 'Bài viết tự động: ' . getCurrentDateTimeFormat('d/m/Y H:i:s'),
        'excerpt' => 'Đây là bài viết được tạo tự động từ API vào ' . getCurrentDateTimeFormat('d/m/Y H:i:s'),
        'content' => '<p>Nội dung bài viết tự động được tạo bởi API.</p><p>Thời gian: ' . getCurrentDateTimeFormat('d/m/Y H:i:s') . '</p><p>Đây là một bài viết mẫu với nội dung phong phú để minh họa chức năng tự động đăng bài từ API. Bài viết này có thể chứa các thông tin hữu ích về phòng trọ, kinh nghiệm thuê nhà, hoặc các mẹo vặt liên quan đến cuộc sống sinh viên.</p><p>Nội dung được tạo tự động nhưng vẫn đảm bảo chất lượng và hữu ích cho người đọc.</p>',
        'author' => 'API Auto',
        'category_id' => 1, // Giả sử danh mục 1 tồn tại
        'image_url' => 'https://source.unsplash.com/random/800x600/?apartment'
    ];
    
    // Ghi đè các biến để xử lý dữ liệu
    $_POST = $data;
    $raw_input = json_encode($data);
    $no_auth = true; // Bỏ qua xác thực trong chế độ tự động
}

// Bỏ qua xác thực nếu có tham số no_auth=1
if (!$no_auth) {
    // Kiểm tra token có hợp lệ không
    if ($api_token !== $expected_token && !isset($_GET['skip_auth'])) {
        // Kiểm tra API key trong cơ sở dữ liệu
        $valid = false;
        if (!empty($api_token)) {
            $sql = "SELECT id FROM blog_api_keys WHERE api_key = ? AND active = 1";
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param("s", $api_token);
                $stmt->execute();
                $result = $stmt->get_result();
                $valid = $result->num_rows > 0;
                $stmt->close();
            }
        }
        
        if (!$valid) {
            http_response_code(403); // Forbidden - Truy cập bị từ chối
            echo json_encode([
                'error' => 'Không có quyền truy cập API', 
                'status' => 'error',
                'help' => 'Vui lòng thêm header X-API-TOKEN với giá trị token hợp lệ',
                'received_token' => $api_token ? substr($api_token, 0, 5) . '...' : 'không có',
                'headers_received' => array_keys($all_headers)
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }
    }
}

// Kiểm tra phương thức yêu cầu - Chấp nhận cả GET (để test) và POST
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_GET['test']) && !$auto_mode) {
    // Nếu là GET request thông thường, hiển thị hướng dẫn sử dụng API
    echo json_encode([
        'message' => 'API đăng bài blog hoạt động bình thường',
        'status' => 'success',
        'usage' => [
            'method' => 'POST',
            'headers' => [
                'Content-Type' => 'application/json',
                'X-API-TOKEN' => $expected_token
            ],
            'body' => [
                'title' => 'Tiêu đề bài viết (bắt buộc)',
                'excerpt' => 'Đoạn trích ngắn (bắt buộc)',
                'content' => 'Nội dung bài viết (bắt buộc)',
                'author' => 'Tên tác giả (bắt buộc)',
                'category_id' => 'ID danh mục (bắt buộc)',
                'image_url' => 'URL hình ảnh (tùy chọn)'
            ],
            'test_mode' => 'Thêm ?test=1 vào URL để test API mà không thêm dữ liệu vào CSDL',
            'debug_mode' => 'Thêm ?debug=1 để xem thông tin debug',
            'no_auth' => 'Thêm ?no_auth=1 để bỏ qua xác thực token (chỉ dùng để test)',
            'auto_mode' => 'Thêm ?auto=1 để tự động tạo bài viết mẫu'
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit();
}

// Lấy dữ liệu từ request - Hỗ trợ cả JSON và form data
$data = json_decode($raw_input, true);

// Nếu không có JSON data, thử lấy từ $_POST (form data)
if (empty($data) && !empty($_POST)) {
    $data = $_POST;
}

// Nếu là chế độ test, trả về thông báo thành công mà không thêm vào CSDL
if (isset($_GET['test']) && !$auto_mode) {
    http_response_code(200);
    echo json_encode([
        'message' => 'API hoạt động bình thường (chế độ test)',
        'status' => 'success',
        'received_data' => $data
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit();
}

// Kiểm tra dữ liệu bắt buộc
$required_fields = ['title', 'excerpt', 'content', 'author', 'category_id'];
$missing_fields = [];

foreach ($required_fields as $field) {
    if (empty($data[$field])) {
        $missing_fields[] = $field;
    }
}

if (!empty($missing_fields)) {
    http_response_code(400); // Bad Request
    echo json_encode([
        'error' => 'Thiếu các trường bắt buộc: ' . implode(', ', $missing_fields),
        'status' => 'error',
        'received_data' => $data
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

// Lấy và làm sạch dữ liệu để tránh SQL injection
$title = trim($data['title']);
$excerpt = trim($data['excerpt']);
$content = trim($data['content']);
$author = trim($data['author']);
$category_id = intval($data['category_id']);
$image_url = isset($data['image_url']) ? trim($data['image_url']) : '';
$created_at = getCurrentDateTime();

// Xử lý upload ảnh nếu có (từ URL) - Hỗ trợ nhận ảnh từ URL bên ngoài
if (!empty($data['image_url']) && filter_var($data['image_url'], FILTER_VALIDATE_URL)) {
    $upload_dir = __DIR__ . '/../../frontend/assets/images/uploads/';
    
    // Tạo thư mục nếu chưa tồn tại
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    // Tạo tên file duy nhất dựa trên timestamp
    $image_filename = time() . '-' . basename(parse_url($data['image_url'], PHP_URL_PATH));
    $upload_path = $upload_dir . $image_filename;
    
    // Tải ảnh từ URL và lưu vào thư mục uploads
    $image_content = @file_get_contents($data['image_url']);
    if ($image_content !== false && file_put_contents($upload_path, $image_content)) {
        $image_url = '/frontend/assets/images/uploads/' . $image_filename;
    } else {
        // Log lỗi nếu không tải được ảnh (tùy chọn)
        error_log("Không thể tải ảnh từ URL: " . $data['image_url']);
    }
}

try {
    // Kiểm tra xem danh mục có tồn tại không
    $check_category_sql = "SELECT id FROM blog_categories WHERE id = ?";
    $check_stmt = $conn->prepare($check_category_sql);
    
    if (!$check_stmt) {
        throw new Exception('Lỗi khi kiểm tra danh mục: ' . $conn->error);
    }
    
    $check_stmt->bind_param("i", $category_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows === 0) {
        // Danh mục không tồn tại, tạo danh mục mới
        $new_category_name = "Danh mục tự động " . $category_id;
        $insert_category_sql = "INSERT INTO blog_categories (id, name, post_count) VALUES (?, ?, 0)";
        $cat_stmt = $conn->prepare($insert_category_sql);
        
        if (!$cat_stmt) {
            throw new Exception('Lỗi khi tạo danh mục mới: ' . $conn->error);
        }
        
        $cat_stmt->bind_param("is", $category_id, $new_category_name);
        $cat_stmt->execute();
        $cat_stmt->close();
    }
    
    $check_stmt->close();
    
    // Thêm bài viết vào cơ sở dữ liệu sử dụng Prepared Statement để tránh SQL injection
    $sql = "INSERT INTO blog_posts (title, excerpt, content, image_url, author, category_id, created_at, comments_count)
            VALUES (?, ?, ?, ?, ?, ?, ?, 0)";
    $stmt = $conn->prepare($sql);
    
    // Kiểm tra lỗi prepared statement
    if (!$stmt) {
        throw new Exception('Lỗi chuẩn bị truy vấn: ' . $conn->error);
    }
    
    $stmt->bind_param("sssssis", $title, $excerpt, $content, $image_url, $author, $category_id, $created_at);
    
    if ($stmt->execute()) {
        // Lấy ID của bài viết vừa thêm
        $post_id = $stmt->insert_id;
        
        // Cập nhật số lượng bài viết trong danh mục
        $update_sql = "UPDATE blog_categories SET post_count = post_count + 1 WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        
        if ($update_stmt) {
            $update_stmt->bind_param("i", $category_id);
            $update_stmt->execute();
            $update_stmt->close();
        }
    
        // Trả về thành công với mã 201 (Created)
        http_response_code(201);
        echo json_encode([
            'message' => 'Thêm bài viết thành công!',
            'post_id' => $post_id,
            'status' => 'success',
            'post_url' => '/frontend/pages/blog_detail.php?id=' . $post_id
        ], JSON_UNESCAPED_UNICODE);
    } else {
        throw new Exception('Lỗi khi thêm bài viết: ' . $stmt->error);
    }
} catch (Exception $e) {
    // Trả về lỗi nếu có ngoại lệ xảy ra
    http_response_code(500); // Internal Server Error
    echo json_encode([
        'error' => $e->getMessage(),
        'status' => 'error'
    ], JSON_UNESCAPED_UNICODE);
} finally {
    // Đóng kết nối và giải phóng tài nguyên
    if (isset($stmt)) {
        $stmt->close();
    }
    if (isset($conn)) {
        $conn->close();
    }
}
?> 