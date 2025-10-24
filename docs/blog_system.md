# Hệ thống Quản lý Blog - Homeseeker

Hệ thống quản lý blog cho phép đăng bài viết với nội dung văn bản, hình ảnh và liên kết. Hỗ trợ tích hợp với các công cụ tự động hóa như n8n và make.com.

## Tính năng

- Quản lý bài viết blog (thêm, sửa, xóa)
- Quản lý danh mục
- Hỗ trợ hình ảnh và định dạng văn bản
- API cho tích hợp với các công cụ bên ngoài
- Quản lý API keys
- Hỗ trợ tự động hóa với n8n, make.com và các công cụ khác

## Cài đặt

1. Tạo cơ sở dữ liệu bằng cách chạy script:
   ```
   http://localhost/IS207-hoomseeker/backend/db/setup_blog_tables.php
   ```

2. Truy cập trang quản lý blog:
   ```
   http://localhost/IS207-hoomseeker/backend/baiviet/manage_blog.php
   ```

## Sử dụng API

### Xác thực

Tất cả các yêu cầu API cần có header `X-Api-Key` với giá trị là API key hợp lệ. Bạn có thể tạo API key mới trong phần "API Keys" của trang quản lý blog.

### Endpoints

#### Lấy danh sách bài viết
```
GET /backend/api/blog_api.php?action=posts
```

Tham số:
- `page`: Số trang (mặc định: 1)
- `limit`: Số bài viết trên mỗi trang (mặc định: 10)
- `search`: Từ khóa tìm kiếm
- `category`: ID danh mục

#### Lấy chi tiết bài viết
```
GET /backend/api/blog_api.php?action=post&id=1
```

#### Lấy danh sách danh mục
```
GET /backend/api/blog_api.php?action=categories
```

#### Tạo bài viết mới
```
POST /backend/api/blog_api.php?action=create
```

Dữ liệu gửi đi (JSON hoặc form-data):
```json
{
  "title": "Tiêu đề bài viết",
  "excerpt": "Đoạn trích",
  "content": "Nội dung bài viết",
  "author": "Tên tác giả",
  "category_id": 1,
  "tags": "tag1,tag2,tag3",
  "image_url": "https://example.com/image.jpg"
}
```

Hoặc sử dụng form-data để upload hình ảnh:
- `title`: Tiêu đề bài viết
- `excerpt`: Đoạn trích
- `content`: Nội dung bài viết
- `author`: Tên tác giả
- `category_id`: ID danh mục
- `tags`: Các thẻ (cách nhau bởi dấu phẩy)
- `image`: File hình ảnh

#### Cập nhật bài viết
```
PUT /backend/api/blog_api.php?id=1
```

Dữ liệu gửi đi (JSON):
```json
{
  "title": "Tiêu đề bài viết đã cập nhật",
  "excerpt": "Đoạn trích mới",
  "content": "Nội dung bài viết đã cập nhật",
  "author": "Tên tác giả",
  "category_id": 2,
  "tags": "tag1,tag2,tag3",
  "image_url": "https://example.com/new-image.jpg"
}
```

#### Xóa bài viết
```
DELETE /backend/api/blog_api.php?id=1
```

## Tích hợp với n8n

1. Tạo API key mới trong phần "API Keys" của trang quản lý blog
2. Trong n8n, sử dụng node HTTP Request để gọi API:
   - URL: `http://your-domain.com/backend/api/blog_api.php?action=create`
   - Method: POST
   - Headers: `X-Api-Key: your-api-key`
   - Body: JSON hoặc Form-data với các trường như mô tả ở trên

## Tích hợp với make.com

1. Tạo API key mới trong phần "API Keys" của trang quản lý blog
2. Trong make.com, sử dụng module HTTP để gọi API:
   - URL: `http://your-domain.com/backend/api/blog_api.php?action=create`
   - Method: POST
   - Headers: `X-Api-Key: your-api-key`
   - Body: JSON hoặc Form-data với các trường như mô tả ở trên

## Ví dụ mẫu workflow n8n

Trong thư mục gốc của dự án có file `blog_auto_publisher_workflow.json` chứa mẫu workflow n8n để tự động đăng bài viết từ RSS feed. Bạn có thể import workflow này vào n8n và cấu hình lại theo nhu cầu của mình. 