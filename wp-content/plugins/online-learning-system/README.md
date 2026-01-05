# 📚 Hướng dẫn Cài đặt và Sử dụng Plugin Online Learning System

## 📁 Cấu trúc thư mục

```
online-learning-system/
├── online-learning-system.php (File chính)
├── includes/
│   ├── class-ols-database.php
│   ├── class-ols-wallet.php
│   ├── class-ols-content.php
│   ├── class-ols-admin.php
│   └── class-ols-shortcodes.php
├── templates/
│   ├── video-player.php
│   ├── document-viewer.php
│   └── admin-content.php
├── assets/
│   ├── css/
│   │   └── style.css
│   └── js/
│       └── script.js
└── README.md
```

## 🚀 Cài đặt

### Bước 1: Upload Plugin

1. Tải toàn bộ thư mục `online-learning-system` vào `/wp-content/plugins/`
2. Hoặc nén thành file ZIP và upload qua WordPress Admin

### Bước 2: Kích hoạt Plugin

1. Vào **Dashboard** → **Plugins**
2. Tìm "Online Learning System"
3. Click **Activate**
4. Plugin sẽ tự động tạo các bảng database cần thiết

### Bước 3: Kiểm tra

Sau khi kích hoạt, bạn sẽ thấy menu mới "Online Learning" trong WordPress Admin

---

## 🎯 Hướng dẫn Sử dụng

### 1️⃣ Tạo Khóa học

1. Vào **Khóa học** → **Thêm khóa học**
2. Nhập tiêu đề và mô tả
3. Upload ảnh đại diện
4. Publish

### 2️⃣ Thêm Nội dung Khóa học

1. Vào **Online Learning** → **Nội dung khóa học**
2. Điền form:
   - **Khóa học**: Chọn khóa học đã tạo
   - **Tiêu đề**: Tên bài học
   - **Loại nội dung**: Video / PDF / Word
   - **URL**: Link video hoặc tải file lên
   - **Giá**: Số tiền cần trả để xem
   - **Preview**: Thời gian xem thử (chỉ video)
3. Click **Thêm nội dung**

### 3️⃣ Quản lý Ví thành viên

#### Nạp tiền cho thành viên:

1. Vào **Online Learning** → **Quản lý ví**
2. Chọn thành viên
3. Nhập số tiền
4. Thêm ghi chú
5. Click **Nạp tiền**

#### Quy trình thực tế:

```
Thành viên → Chuyển khoản cho Admin
           ↓
Admin kiểm tra → Nạp tiền vào ví thành viên
           ↓
Thành viên có tiền → Mua nội dung
```

### 4️⃣ Sử dụng Shortcodes

#### Hiển thị Video:
```
[ols_video id="1"]
```

#### Hiển thị Tài liệu:
```
[ols_document id="2"]
```

#### Hiển thị Ví:
```
[ols_wallet]
```

#### Hiển thị Danh sách Khóa học:
```
[ols_courses]
```

#### Hiển thị Lịch sử Giao dịch:
```
[ols_transactions limit="20"]
```

### 5️⃣ Tạo Trang cho User

#### Trang "Ví của tôi":
1. Tạo page mới tên "Ví của tôi"
2. Thêm shortcode: `[ols_wallet]`
3. Publish

#### Trang "Lịch sử giao dịch":
1. Tạo page mới
2. Thêm shortcode: `[ols_transactions]`
3. Publish

#### Trang "Khóa học":
1. Tạo page mới
2. Thêm shortcode: `[ols_courses]`
3. Publish

---

## ⚙️ Cấu hình Nội dung

### Video Configuration

**Preview Mode** (Chưa mua):
- Xem giới hạn thời gian (mặc định 30 giây)
- Không download được
- Không thể tua nhanh quá thời gian cho phép

**Full Access** (Đã mua):
- Xem không giới hạn
- Có thể tua tới lui tự do

### Document Configuration

**Preview Mode** (Chưa mua):
- **PDF**: Hiển thị trang đầu tiên
- **Word**: Chỉ hiển thị thông tin file

**Full Access** (Đã mua):
- Xem toàn bộ tài liệu
- Tải xuống file

---

## 📊 Quản trị

### Dashboard

Hiển thị thống kê:
- Tổng số người dùng
- Tổng số dư ví
- Tổng doanh thu
- Tổng tiền nạp

### Lịch sử Giao dịch

Theo dõi:
- Ai nạp tiền
- Ai mua gì
- Số tiền ra/vào
- Thời gian giao dịch

---

## 🎨 Tùy chỉnh Giao diện

### Sửa CSS:

File: `assets/css/style.css`

```css
/* Ví dụ: Thay đổi màu nút */
.ols-btn-primary {
    background: #your-color;
}
```

### Sửa Template:

Files trong `templates/`:
- `video-player.php` - Giao diện video
- `document-viewer.php` - Giao diện tài liệu
- `admin-content.php` - Trang quản trị

---

## 🔐 Bảo mật

### Video Protection:
- ✅ Disable right-click
- ✅ Disable download
- ✅ Giới hạn thời gian preview
- ✅ Không cho tua nhanh

### Document Protection:
- ✅ Preview hạn chế
- ✅ Chỉ download khi đã mua
- ✅ Theo dõi lượt truy cập

---

## 🆘 Xử lý Sự cố

### Plugin không kích hoạt được:

1. Kiểm tra PHP version (≥ 7.4)
2. Kiểm tra quyền file (755 cho thư mục, 644 cho file)
3. Xem WordPress debug log

### Không hiển thị video:

1. Kiểm tra URL video có đúng không
2. Đảm bảo file MP4 hoặc embed URL hợp lệ
3. Kiểm tra HTTPS nếu site dùng SSL

### Không trừ tiền được:

1. Kiểm tra số dư ví
2. Xem database table `wp_ols_wallet`
3. Check console browser có lỗi JS không

### Shortcode không hoạt động:

1. Đảm bảo ID nội dung đúng
2. Kiểm tra user đã đăng nhập chưa
3. Xem source code có hiển thị content không

---

## 📱 Mobile Responsive

Plugin đã được tối ưu cho:
- ✅ Desktop
- ✅ Tablet
- ✅ Mobile

---

## 🔄 Cập nhật Plugin

1. Backup database trước
2. Backup thư mục plugin cũ
3. Upload version mới
4. Test trên staging trước

---

## 💡 Tips & Tricks

### 1. Tăng Preview Time cho Video VIP:

Sửa trong template `video-player.php`:
```php
$preview_duration = 60; // 60 giây
```

### 2. Giảm giá cho thành viên VIP:

Thêm code trong `class-ols-content.php`:
```php
$price = $content->price;
if (user_has_role('vip')) {
    $price = $price * 0.8; // Giảm 20%
}
```

### 3. Email thông báo khi mua thành công:

Thêm vào function `purchase_content()`:
```php
wp_mail(
    $user->user_email,
    'Mua nội dung thành công',
    'Bạn đã mua thành công...'
);
```

---

## 📞 Hỗ trợ

Nếu có vấn đề:
1. Check WordPress debug log
2. Check browser console
3. Kiểm tra database tables
4. Xem PHP error log

---

## 🎉 Tính năng Bổ sung (Optional)

### Tính năng có thể thêm:

- [ ] Coupon giảm giá
- [ ] Subscription hàng tháng
- [ ] Quiz/Test sau mỗi bài
- [ ] Certificate khi hoàn thành
- [ ] Discussion forum
- [ ] Live chat support
- [ ] Progress tracking
- [ ] Email marketing integration

---

## 📝 Changelog

### Version 1.0.0
- ✅ Hệ thống ví điện tử
- ✅ Preview video/document
- ✅ Quản lý nội dung
- ✅ Lịch sử giao dịch
- ✅ Responsive design

---

**Chúc bạn thành công! 🚀**