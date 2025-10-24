                                            <?php
                                            session_start();
                                            error_reporting(E_ALL);
                                            ini_set('display_errors', 1);

                                            // Require datetime helper
                                            require_once '../../backend/helpers/datetime_helper.php';

                                            // Kiểm tra đăng nhập
                                            if (!isset($_SESSION['user_id'])) {
                                                header("Location: ../../frontend/auth/login.php");
                                                exit();
                                            }

                                            // Kiểm tra form submit
                                            function geocodeAddress($address) {
                                                $accessToken = 'pk.eyJ1IjoiaGVsbG90aGFuaDJrMyIsImEiOiJjbWF0aGRkeTUwMjJiMmxzNTFiNGdscXJmIn0.3WnATbNXHfKjjkbviTZhUQ'; // API key đúng từ file dang_phong.php
                                                $encodedAddress = urlencode($address);
                                                $url = "https://api.mapbox.com/geocoding/v5/mapbox.places/$encodedAddress.json?access_token=$accessToken&limit=1";

                                                $response = file_get_contents($url);
                                                $data = json_decode($response, true);

                                                if (!empty($data['features']) && isset($data['features'][0]['center'])) {
                                                    $lng = $data['features'][0]['center'][0]; // ⚠ Mapbox trả về [lng, lat]
                                                    $lat = $data['features'][0]['center'][1];
                                                    return [$lat, $lng];
                                                }

                                                return [null, null];
                                            }


                                            if ($_SERVER["REQUEST_METHOD"] == "POST") {
                                                require_once '../../backend/config/config.php';

                                                // Validate và lọc dữ liệu đầu vào
                                                $title = trim(mysqli_real_escape_string($conn, $_POST['title']));
                                                $type = trim(mysqli_real_escape_string($conn, $_POST['type']));
                                                $price = filter_var($_POST['price'], FILTER_VALIDATE_FLOAT);
                                                $area = filter_var($_POST['area'], FILTER_VALIDATE_FLOAT);
                                                $address = trim(mysqli_real_escape_string($conn, $_POST['address']));
                                                $district_id = !empty($_POST['district_id']) ? (int)$_POST['district_id'] : null;
                                                $city_id = !empty($_POST['city_id']) ? (int)$_POST['city_id'] : null;

                                                // Lấy tên quận/huyện và tỉnh/thành phố
                                                $district = '';
                                                $city = '';
                                                if ($district_id && $city_id) {
                                                    $sql_loc = "SELECT d.name AS district_name, c.name AS city_name 
                                                            FROM districts d 
                                                            JOIN cities c ON d.city_id = c.id 
                                                            WHERE d.id = ?";
                                                    $stmt_loc = $conn->prepare($sql_loc);
                                                    $stmt_loc->bind_param("i", $district_id);
                                                    $stmt_loc->execute();
                                                    $result_loc = $stmt_loc->get_result();
                                                    $loc_data = $result_loc->fetch_assoc();
                                                    if ($loc_data) {
                                                        $district = $loc_data['district_name'];
                                                        $city = $loc_data['city_name'];
                                                    }
                                                    $stmt_loc->close();
                                                }

                                                // Xử lý đúng dữ liệu mô tả để tránh hiển thị "\r\n" trong văn bản
                                                $description = $_POST['description'] ?? '';
                                                // Không cần escape các ký tự xuống dòng vì mysqli_real_escape_string sẽ xử lý đúng
                                                $description = mysqli_real_escape_string($conn, $description);
                                                
                                                $amenities = isset($_POST['amenities']) ? mysqli_real_escape_string($conn, $_POST['amenities']) : '';
                                                $facilities = isset($_POST['facilities']) ? mysqli_real_escape_string($conn, $_POST['facilities']) : '';
                                                $max_occupants = filter_var($_POST['max_occupants'] ?? 1, FILTER_VALIDATE_INT);
                                                $contact_name = trim(mysqli_real_escape_string($conn, $_POST['contact_name']));
                                                $contact_phone = trim(mysqli_real_escape_string($conn, $_POST['contact_phone']));

                                                // Validate các trường bắt buộc
                                                $errors = [];
                                                if (empty($title)) $errors[] = "Tiêu đề không được để trống";
                                                if (empty($price) || $price <= 0) $errors[] = "Giá phải là số dương";
                                                if (empty($area) || $area <= 0) $errors[] = "Diện tích phải là số dương";
                                                if (empty($address)) $errors[] = "Địa chỉ không được để trống";
                                                if (!preg_match('/^[0-9]{10,11}$/', $contact_phone)) $errors[] = "Số điện thoại không hợp lệ";

                                                if (!empty($errors)) {
                                                    $_SESSION['form_errors'] = $errors;
                                                    $_SESSION['old_inputs'] = $_POST;
                                                    header("Location: dang_phong.php");
                                                    exit();
                                                }

                                                // Các trường mặc định
                                                $is_verified = 0;
                                                $status = 'pending';
                                                $is_premium = 0;
                                                $is_featured = 0;
                                                // Xử lý timestamp với múi giờ Việt Nam (GMT+7)
                                                $created_at = getCurrentDateTime();
                                                $updated_at = getCurrentDateTime();

                                                // Lấy lat/lng từ POST (ưu tiên client-side)
                                                $lat = isset($_POST['lat']) && $_POST['lat'] !== '' ? floatval($_POST['lat']) : null;
                                                $lng = isset($_POST['lng']) && $_POST['lng'] !== '' ? floatval($_POST['lng']) : null;

                                                // Nếu client không gửi lat/lng, fallback sang geocode server-side (không khuyến khích)
                                                if ($lat === null || $lng === null) {
                                                    $full_address = "$address, $district, $city";
                                                    list($lat, $lng) = geocodeAddress($full_address);
                                                }

                                                // Đếm và in ra số ký tự thực tế
                                                $types_string = "issddsiisssssissiissdd"; // Lưu chuỗi vào biến riêng để kiểm tra
                                                $actual_length = strlen($types_string);
                                                
                                                echo "<!-- DEBUG: Độ dài chuỗi types = " . $actual_length . " -->";
                                                echo "<!-- DEBUG: Các ký tự trong chuỗi types: ";
                                                for ($i = 0; $i < $actual_length; $i++) {
                                                    echo ($i+1) . ":" . $types_string[$i] . " ";
                                                }
                                                echo " -->";
                                                
                                                // Kiểm tra từng ký tự riêng lẻ
                                                echo "<!-- DEBUG: Chi tiết từng ký tự: ";
                                                echo "1:" . substr($types_string, 0, 1) . ", ";
                                                echo "2:" . substr($types_string, 1, 1) . ", ";
                                                echo "3:" . substr($types_string, 2, 1) . ", ";
                                                echo "4:" . substr($types_string, 3, 1) . ", ";
                                                echo "5:" . substr($types_string, 4, 1) . ", ";
                                                echo "6:" . substr($types_string, 5, 1) . ", ";
                                                echo "7:" . substr($types_string, 6, 1) . ", ";
                                                echo "8:" . substr($types_string, 7, 1) . ", ";
                                                echo "9:" . substr($types_string, 8, 1) . ", ";
                                                echo "10:" . substr($types_string, 9, 1) . ", ";
                                                echo "11:" . substr($types_string, 10, 1) . ", ";
                                                echo "12:" . substr($types_string, 11, 1) . ", ";
                                                echo "13:" . substr($types_string, 12, 1) . ", ";
                                                echo "14:" . substr($types_string, 13, 1) . ", ";
                                                echo "15:" . substr($types_string, 14, 1) . ", ";
                                                echo "16:" . substr($types_string, 15, 1) . ", ";
                                                echo "17:" . substr($types_string, 16, 1) . ", ";
                                                echo "18:" . substr($types_string, 17, 1) . ", ";
                                                echo "19:" . substr($types_string, 18, 1) . ", ";
                                                echo "20:" . substr($types_string, 19, 1) . ", ";
                                                echo "21:" . substr($types_string, 20, 1) . ", ";
                                                echo "22:" . substr($types_string, 21, 1) . ", ";
                                                echo "23:" . substr($types_string, 22, 1) . ", ";
                                                echo "24:" . substr($types_string, 23, 1);
                                                echo " -->";
                                                
                                                // Debug giá trị của các tham số
                                                echo "<!-- DEBUG: Các tham số: ";
                                                echo "1:" . $_SESSION['user_id'] . ", ";
                                                echo "2:" . $title . ", ";
                                                echo "3:" . $type . ", ";
                                                echo "4:" . $price . ", ";
                                                echo "5:" . $area . ", ";
                                                echo "6:" . $address . ", ";
                                                echo "7:" . $district_id . ", ";
                                                echo "8:" . $city_id . ", ";
                                                echo "9:" . $district . ", ";
                                                echo "10:" . $city . ", ";
                                                echo "11:" . substr($description, 0, 30) . "..., ";
                                                echo "12:" . substr($amenities, 0, 30) . "..., ";
                                                echo "13:" . substr($facilities, 0, 30) . "..., ";
                                                echo "14:" . $max_occupants . ", ";
                                                echo "15:" . $contact_name . ", ";
                                                echo "16:" . $contact_phone . ", ";
                                                echo "17:" . $is_verified . ", ";
                                                echo "18:" . $status . ", ";
                                                echo "19:" . $created_at . ", ";
                                                echo "20:" . $updated_at . ", ";
                                                echo "21:" . $is_premium . ", ";
                                                echo "22:" . $is_featured . ", ";
                                                echo "23:" . $lat . ", ";
                                                echo "24:" . $lng;
                                                echo " -->";
                                                
                                                // Bỏ qua phương pháp prepare/bind_param và sử dụng trực tiếp câu lệnh SQL
                                                // Escape các giá trị thủ công
                                                $title_esc = mysqli_real_escape_string($conn, $title);
                                                $type_esc = mysqli_real_escape_string($conn, $type);
                                                $address_esc = mysqli_real_escape_string($conn, $address);
                                                $district_esc = mysqli_real_escape_string($conn, $district);
                                                $city_esc = mysqli_real_escape_string($conn, $city);
                                                $description_esc = mysqli_real_escape_string($conn, $description);
                                                $amenities_esc = mysqli_real_escape_string($conn, $amenities);
                                                $facilities_esc = mysqli_real_escape_string($conn, $facilities);
                                                $contact_name_esc = mysqli_real_escape_string($conn, $contact_name);
                                                $contact_phone_esc = mysqli_real_escape_string($conn, $contact_phone);
                                                $status_esc = mysqli_real_escape_string($conn, $status);
                                                $created_at_esc = mysqli_real_escape_string($conn, $created_at);
                                                $updated_at_esc = mysqli_real_escape_string($conn, $updated_at);
                                                
                                                // Đảm bảo lat và lng không null
                                                $lat = $lat ?: 0;
                                                $lng = $lng ?: 0;
                                                
                                                $sql = "INSERT INTO rooms (
                                                    user_id, title, type, price, area, address, district_id, city_id, 
                                                    district, city, description, amenities, facilities, max_occupants, 
                                                    contact_name, contact_phone, is_verified, status, created_at, updated_at, 
                                                    is_premium, is_featured, lat, lng
                                                ) VALUES (
                                                    {$_SESSION['user_id']}, '{$title_esc}', '{$type_esc}', {$price}, {$area}, 
                                                    '{$address_esc}', {$district_id}, {$city_id}, '{$district_esc}', '{$city_esc}', 
                                                    '{$description_esc}', '{$amenities_esc}', '{$facilities_esc}', {$max_occupants}, 
                                                    '{$contact_name_esc}', '{$contact_phone_esc}', {$is_verified}, '{$status_esc}', 
                                                    '{$created_at_esc}', '{$updated_at_esc}', {$is_premium}, {$is_featured}, 
                                                    {$lat}, {$lng}
                                                )";
                                                
                                                // Debug câu lệnh SQL cuối cùng
                                                echo "<!-- DEBUG: SQL = " . htmlspecialchars($sql) . " -->";
                                                
                                                if ($conn->query($sql)) {
                                                    $room_id = $conn->insert_id;
                                                    
                                                    // Xử lý upload hình ảnh
                                                    if (!empty($_FILES['images']['name'][0])) {
                                                        $upload_dir = "../../frontend/assets/uploads/rooms/";
                                                        if (!file_exists($upload_dir)) {
                                                            mkdir($upload_dir, 0777, true);
                                                        }
                                                        $max_files = 5;
                                                        $file_count = count($_FILES['images']['name']);
                                                        $files_to_upload = min($file_count, $max_files);

                                                        for ($i = 0; $i < $files_to_upload; $i++) {
                                                            if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
                                                                $tmp_name = $_FILES['images']['tmp_name'][$i];
                                                                $name = basename($_FILES['images']['name'][$i]);
                                                                $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                                                                $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
                                                                if (!in_array($extension, $allowed_types)) continue;
                                                                if ($_FILES['images']['size'][$i] > 2 * 1024 * 1024) continue;

                                                                $new_filename = $room_id . '_' . uniqid() . '.' . $extension;
                                                                $destination = $upload_dir . $new_filename;

                                                                if (move_uploaded_file($tmp_name, $destination)) {
                                                                    // Lưu đường dẫn tương đối để frontend dễ truy cập
                                                                    $relative_path = 'uploads/rooms/' . $new_filename;
                                                                    $sql_image = "INSERT INTO room_images (
                                                                        room_id, image_path, is_primary, display_order, created_at
                                                                    ) VALUES (?, ?, ?, ?, NOW())";
                                                                    $stmt_image = $conn->prepare($sql_image);
                                                                    $is_primary = ($i === 0) ? 1 : 0;
                                                                    $display_order = $i + 1;
                                                                    $stmt_image->bind_param(
                                                                        "isii",
                                                                        $room_id, $relative_path, $is_primary, $display_order
                                                                    );
                                                                    $stmt_image->execute();
                                                                    $stmt_image->close();
                                                                }
                                                            }
                                                        }
                                                    }
                                                    
                                                    $_SESSION['success_message'] = "Đăng tin thành công! Tin của bạn đang chờ xét duyệt.";
                                                    header("Location: ../../frontend/room/my_rooms.php");
                                                    exit();
                                                } else {
                                                    $_SESSION['error_message'] = "Có lỗi xảy ra: " . $conn->error;
                                                    header("Location: dang_phong.php");
                                                    exit();
                                                }
                                            } else {
                                                header("Location: dang_phong.php");
                                                exit();
                                            }

                                            $lat = isset($_POST['lat']) ? floatval($_POST['lat']) : null;
                                            $lng = isset($_POST['lng']) ? floatval($_POST['lng']) : null;
                                            ?>