<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../helpers/datetime_helper.php';

// Kiểm tra đăng nhập admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: ../../frontend/auth/login.php");
    exit();
}

$page_title = "Thêm bài viết blog";

// Lấy danh sách danh mục
$categories_query = "SELECT id, name FROM blog_categories ORDER BY name";
$categories_result = mysqli_query($conn, $categories_query);

// Kiểm tra xem danh mục "Kinh nghiệm thuê phòng" đã tồn tại chưa
$check_category_sql = "SELECT id FROM blog_categories WHERE name = 'Kinh nghiệm thuê phòng'";
$check_result = $conn->query($check_category_sql);

if ($check_result->num_rows == 0) {
    // Tạo danh mục mới
    $create_category_sql = "INSERT INTO blog_categories (name, description, post_count) VALUES ('Kinh nghiệm thuê phòng', 'Chia sẻ kinh nghiệm tìm và thuê phòng trọ', 0)";
    $conn->query($create_category_sql);
    $category_id = $conn->insert_id;
} else {
    $category_id = $check_result->fetch_assoc()['id'];
}

// Nội dung bài viết
$title = "Cách Tìm Phòng Trọ Lý Tưởng Cho Sinh Viên và Người Đi Làm Năm 2024";
$excerpt = "Tìm một căn phòng trọ phù hợp luôn là bài toán khó đối với sinh viên và người đi làm. Bài viết này chia sẻ những kinh nghiệm quý báu giúp bạn tìm được phòng trọ lý tưởng, tiết kiệm thời gian và tránh những rủi ro không đáng có.";

$content = '
<h2>Giới thiệu</h2>

<p>Tìm một căn phòng trọ phù hợp luôn là bài toán khó đối với sinh viên và người đi làm, đặc biệt tại các thành phố lớn như Hà Nội và TP.HCM. Với chi phí thuê nhà ngày càng tăng và nhu cầu về không gian sống chất lượng, việc tìm được một căn phòng vừa túi tiền, an toàn và tiện nghi đòi hỏi nhiều kinh nghiệm và sự chuẩn bị kỹ lưỡng.</p>

<p>Trong bài viết này, chúng tôi sẽ chia sẻ những kinh nghiệm quý báu giúp bạn tìm được phòng trọ lý tưởng, tiết kiệm thời gian và tránh những rủi ro không đáng có.</p>

<h2 id="xác-định-nhu-cầu-và-ngân-sách">Xác định nhu cầu và ngân sách</h2>

<p>Trước khi bắt đầu tìm kiếm, bạn cần xác định rõ nhu cầu và khả năng tài chính của mình. Đây là bước quan trọng giúp thu hẹp phạm vi tìm kiếm và tiết kiệm thời gian.</p>

<h3>Ngân sách hợp lý theo khu vực</h3>

<ul>
<li><strong>Khu vực trung tâm</strong>: 3.5 - 5 triệu đồng/tháng cho phòng đơn</li>
<li><strong>Khu vực gần trường đại học</strong>: 2.5 - 3.5 triệu đồng/tháng</li>
<li><strong>Khu vực ngoại thành</strong>: 1.8 - 2.5 triệu đồng/tháng</li>
</ul>

<h3>Xác định ưu tiên của bạn</h3>

<p>Hãy liệt kê những yếu tố quan trọng với bạn theo thứ tự ưu tiên:</p>
<ul>
<li>Khoảng cách đến nơi làm việc/trường học</li>
<li>Diện tích phòng</li>
<li>Có nội thất hay không</li>
<li>Phòng tắm riêng hay chung</li>
<li>Bếp riêng hay chung</li>
<li>Chỗ để xe</li>
<li>An ninh khu vực</li>
</ul>

<blockquote>
<p><strong>Lời khuyên</strong>: Không nên chi quá 30% thu nhập hàng tháng cho tiền thuê nhà để đảm bảo tài chính cá nhân.</p>
</blockquote>

<h2 id="các-khu-vực-phòng-trọ-phổ-biến">Các khu vực phòng trọ phổ biến</h2>

<h3>Tại TP.HCM</h3>

<ol>
<li><strong>Quận Tân Bình</strong>: Gần sân bay, nhiều trường đại học, giá cả hợp lý</li>
<li><strong>Quận Bình Thạnh</strong>: Kết nối tốt với trung tâm, nhiều tiện ích</li>
<li><strong>Quận Gò Vấp</strong>: Phù hợp cho sinh viên, giá rẻ hơn</li>
<li><strong>Quận 7</strong>: Môi trường sống hiện đại, nhiều khu dân cư mới</li>
<li><strong>Quận Thủ Đức</strong>: Gần khu Công nghệ cao, nhiều trường đại học lớn</li>
</ol>

<h3>Tại Hà Nội</h3>

<ol>
<li><strong>Quận Cầu Giấy</strong>: Gần nhiều trường đại học lớn</li>
<li><strong>Quận Hai Bà Trưng</strong>: Kết nối tốt với trung tâm</li>
<li><strong>Quận Đống Đa</strong>: Nhiều phòng trọ cho sinh viên</li>
<li><strong>Quận Hoàng Mai</strong>: Giá cả phải chăng, diện tích rộng rãi</li>
<li><strong>Quận Nam Từ Liêm</strong>: Gần khu vực đại học quốc gia</li>
</ol>

<h2 id="cách-tìm-phòng-trọ-hiệu-quả">Cách tìm phòng trọ hiệu quả</h2>

<h3>Tìm kiếm online</h3>

<p>Các nền tảng tìm kiếm phòng trọ uy tín:</p>

<ol>
<li><strong>Homeseeker</strong>: Nền tảng chuyên về phòng trọ với nhiều lựa chọn đa dạng</li>
<li><strong>Batdongsan.com.vn</strong>: Nhiều lựa chọn từ phòng trọ đến căn hộ</li>
<li><strong>Facebook Groups</strong>: Các nhóm "Phòng trọ giá rẻ", "Phòng trọ sinh viên"</li>
<li><strong>Cho Tot</strong>: Nhiều mức giá đa dạng, cập nhật thường xuyên</li>
<li><strong>Nhà Tốt</strong>: Tập trung vào phân khúc phòng trọ chất lượng</li>
</ol>

<h3>Tìm kiếm offline</h3>

<ul>
<li>Đi khảo sát trực tiếp khu vực muốn ở</li>
<li>Hỏi thông tin từ bạn bè, người quen đang sống tại khu vực</li>
<li>Tìm các bảng thông báo cho thuê dán tại các cột điện, cửa hàng</li>
</ul>

<h3>Thời điểm tìm phòng lý tưởng</h3>

<ul>
<li><strong>Tháng 5-6</strong>: Sinh viên nghỉ hè, nhiều phòng trống</li>
<li><strong>Tháng 8-9</strong>: Trước khi sinh viên quay lại trường</li>
<li><strong>Tránh tháng 1-2</strong>: Gần Tết, ít phòng trống và giá cao</li>
</ul>

<h2 id="những-điều-cần-kiểm-tra-khi-xem-phòng">Những điều cần kiểm tra khi xem phòng</h2>

<h3>An ninh và môi trường sống</h3>

<ul>
<li>Tình hình an ninh khu vực</li>
<li>Hàng xóm và cư dân xung quanh</li>
<li>Tiếng ồn và ô nhiễm</li>
<li>Hệ thống camera an ninh</li>
<li>Khóa cửa và bảo vệ</li>
</ul>

<h3>Cơ sở vật chất</h3>

<ul>
<li>Tường, trần có bị thấm nước, nấm mốc không</li>
<li>Hệ thống điện, nước có an toàn không</li>
<li>Nhà vệ sinh có sạch sẽ, thoát nước tốt không</li>
<li>Cửa sổ, ban công có đảm bảo an toàn không</li>
<li>Internet và sóng điện thoại có ổn định không</li>
</ul>

<h3>Tiện ích xung quanh</h3>

<p>Kiểm tra khoảng cách đến các địa điểm:</p>
<ul>
<li>Siêu thị, chợ</li>
<li>Trạm xe buýt, bến xe</li>
<li>Bệnh viện, phòng khám</li>
<li>Ngân hàng, ATM</li>
<li>Quán ăn, cửa hàng tiện lợi</li>
</ul>

<h2 id="lưu-ý-về-hợp-đồng-thuê-phòng">Lưu ý về hợp đồng thuê phòng</h2>

<h3>Những điều khoản cần chú ý</h3>

<ol>
<li><strong>Thời hạn thuê</strong>: Thường là 6 tháng hoặc 1 năm</li>
<li><strong>Tiền đặt cọc</strong>: Thường là 1-2 tháng tiền nhà</li>
<li><strong>Quy định về thanh toán</strong>: Ngày thanh toán, phương thức thanh toán</li>
<li><strong>Quy định về sửa chữa</strong>: Ai chịu trách nhiệm khi có hư hỏng</li>
<li><strong>Quy định về chấm dứt hợp đồng</strong>: Điều kiện và thời gian báo trước</li>
</ol>

<h3>Những dấu hiệu cần cảnh giác</h3>

<ul>
<li>Chủ nhà không muốn ký hợp đồng chính thức</li>
<li>Yêu cầu đặt cọc quá cao (trên 2 tháng tiền nhà)</li>
<li>Không cho xem phòng trực tiếp trước khi đặt cọc</li>
<li>Thông tin mập mờ về chi phí phát sinh</li>
</ul>

<blockquote>
<p><strong>Quan trọng</strong>: Luôn đọc kỹ hợp đồng và yêu cầu làm rõ các điều khoản chưa hiểu trước khi ký.</p>
</blockquote>

<h2 id="chi-phí-phát-sinh-khi-thuê-phòng">Chi phí phát sinh khi thuê phòng</h2>

<p>Ngoài tiền thuê hàng tháng, bạn cần chuẩn bị cho các khoản chi phí sau:</p>

<ol>
<li><strong>Tiền đặt cọc</strong>: 1-2 tháng tiền nhà</li>
<li><strong>Tiền điện</strong>: 3,000-4,000đ/kWh (có thể cao hơn giá nhà nước)</li>
<li><strong>Tiền nước</strong>: 15,000-25,000đ/m³ hoặc 70,000-150,000đ/người/tháng</li>
<li><strong>Internet</strong>: 100,000-200,000đ/tháng</li>
<li><strong>Phí gửi xe</strong>: 100,000-200,000đ/tháng</li>
<li><strong>Phí dịch vụ</strong>: 50,000-100,000đ/tháng (nếu có)</li>
</ol>

<h3>Bảng tính chi phí tham khảo</h3>

<table>
<thead>
<tr>
<th>Khoản mục</th>
<th>Chi phí trung bình (VNĐ)</th>
</tr>
</thead>
<tbody>
<tr>
<td>Tiền thuê phòng</td>
<td>3,000,000/tháng</td>
</tr>
<tr>
<td>Tiền điện</td>
<td>300,000/tháng</td>
</tr>
<tr>
<td>Tiền nước</td>
<td>100,000/tháng</td>
</tr>
<tr>
<td>Internet</td>
<td>150,000/tháng</td>
</tr>
<tr>
<td>Phí gửi xe</td>
<td>150,000/tháng</td>
</tr>
<tr>
<td>Phí dịch vụ</td>
<td>50,000/tháng</td>
</tr>
<tr>
<td><strong>Tổng cộng</strong></td>
<td><strong>3,750,000/tháng</strong></td>
</tr>
</tbody>
</table>

<h2 id="mẹo-tiết-kiệm-chi-phí-khi-thuê-phòng">Mẹo tiết kiệm chi phí khi thuê phòng</h2>

<ol>
<li><strong>Ở ghép</strong>: Chia sẻ phòng với bạn bè để giảm chi phí</li>
<li><strong>Thuê dài hạn</strong>: Thương lượng giảm giá nếu cam kết thuê từ 1 năm trở lên</li>
<li><strong>Tận dụng thời điểm thấp điểm</strong>: Tìm phòng vào tháng 5-6 hoặc sau Tết</li>
<li><strong>Tìm phòng có sẵn nội thất</strong>: Tiết kiệm chi phí mua sắm ban đầu</li>
<li><strong>Kiểm soát sử dụng điện nước</strong>: Sử dụng thiết bị tiết kiệm năng lượng</li>
</ol>

<h2 id="câu-hỏi-thường-gặp">Câu hỏi thường gặp</h2>

<h3>1. Nên thuê phòng trọ hay căn hộ mini?</h3>

<p>Tùy thuộc vào ngân sách và nhu cầu. Phòng trọ thường rẻ hơn nhưng tiện nghi hạn chế. Căn hộ mini có không gian riêng tư và tiện nghi tốt hơn nhưng giá cao hơn.</p>

<h3>2. Có nên thuê phòng qua môi giới không?</h3>

<p>Môi giới có thể giúp bạn tiết kiệm thời gian nhưng sẽ phát sinh phí môi giới (thường là 50-100% một tháng tiền nhà). Nếu có thời gian, bạn nên tìm trực tiếp để tiết kiệm chi phí.</p>

<h3>3. Cần chuẩn bị những giấy tờ gì khi thuê phòng?</h3>

<ul>
<li>CMND/CCCD (bản gốc và bản sao)</li>
<li>Hộ khẩu hoặc KT3/KT4 (nếu có)</li>
<li>Tiền đặt cọc</li>
<li>Một số chủ nhà có thể yêu cầu thông tin nơi làm việc/học tập</li>
</ul>

<h3>4. Làm thế nào để lấy lại tiền đặt cọc khi hết hợp đồng?</h3>

<ul>
<li>Báo trước với chủ nhà theo thời hạn quy định trong hợp đồng</li>
<li>Giữ phòng trong tình trạng tốt như khi nhận phòng</li>
<li>Thanh toán đầy đủ các khoản chi phí còn nợ</li>
<li>Yêu cầu biên nhận khi trả phòng và nhận lại tiền cọc</li>
</ul>

<h3>5. Có thể thương lượng giá thuê không?</h3>

<p>Hoàn toàn có thể, đặc biệt nếu bạn:</p>
<ul>
<li>Cam kết thuê dài hạn</li>
<li>Thuê vào mùa vắng khách</li>
<li>Phòng đã trống một thời gian</li>
<li>Thanh toán trước nhiều tháng</li>
</ul>

<h2>Kết luận</h2>

<p>Tìm phòng trọ là một quá trình đòi hỏi sự kiên nhẫn và cẩn trọng. Bằng cách xác định rõ nhu cầu, tìm hiểu kỹ thông tin và kiểm tra cẩn thận trước khi quyết định, bạn sẽ tìm được không gian sống phù hợp với nhu cầu và ngân sách của mình.</p>

<p>Hãy nhớ rằng, nơi bạn sống sẽ ảnh hưởng rất lớn đến chất lượng cuộc sống hàng ngày. Vì vậy, đừng vội vàng quyết định mà hãy dành thời gian để tìm được căn phòng thực sự phù hợp.</p>
';

$author = "Admin Homeseeker";
$image_url = "/frontend/assets/images/blog/phong-tro-ly-tuong.jpg"; // Đường dẫn đến hình ảnh mẫu
$tags = "phòng trọ, thuê phòng, kinh nghiệm thuê phòng, phòng trọ sinh viên, phòng trọ giá rẻ, tìm phòng trọ, hợp đồng thuê phòng, chi phí thuê phòng";
$created_at = getCurrentDateTime();

// Thêm bài viết vào cơ sở dữ liệu
$sql = "INSERT INTO blog_posts (title, excerpt, content, image_url, author, category_id, created_at, tags, views, comments_count) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 0)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sssssisss", $title, $excerpt, $content, $image_url, $author, $category_id, $created_at, $tags);

if ($stmt->execute()) {
    // Lấy ID của bài viết vừa thêm
    $post_id = $stmt->insert_id;
    
    // Cập nhật số lượng bài viết trong danh mục
    $update_sql = "UPDATE blog_categories SET post_count = post_count + 1 WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("i", $category_id);
    $update_stmt->execute();
    
    echo "Đã thêm bài viết thành công với ID: " . $post_id;
    echo "<br><a href='../../frontend/blog/post.php?id=" . $post_id . "'>Xem bài viết</a>";
    echo "<br><a href='manage_blog.php'>Quay lại quản lý blog</a>";
} else {
    echo "Lỗi: " . $stmt->error;
}

$stmt->close();
$conn->close();
?> 