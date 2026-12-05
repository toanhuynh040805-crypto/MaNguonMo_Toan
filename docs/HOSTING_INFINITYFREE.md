# OpenShop – triển khai chatbot và website lên InfinityFree

**Mục đích:** có thể tải mã nguồn đã đóng gói từ GitHub Actions và giải nén trực tiếp qua Chrome, không cần Composer trên hosting. Mỗi lần đẩy lên nhánh \`main\`, workflow **Package OpenShop for InfinityFree** tự tạo gói deployment.

## Tải gói đã chuẩn bị

1. Mở GitHub riêng \`MaNguonMo_Toan\` → tab **Actions** → workflow **Package OpenShop for InfinityFree**.
2. Chọn lần chạy gần nhất có biểu tượng thành công màu xanh → phần **Artifacts** → tải \`OpenShop-InfinityFree-Upload\`.
3. Giải nén **artifact ZIP** vừa tải trên máy tính, bên trong sẽ có các tệp \`openshop-core-01.zip\`, \`openshop-vendor-01.zip\` (có thể có thêm \`-02\`, \`-03\`...) và file hướng dẫn.
4. Truy cập InfinityFree → File Manager → thư mục \`htdocs\` → **Upload & Unzip**.
5. **Upload và giải nén từng ZIP con**. Các file ZIP này có đường dẫn từ gốc Laravel (\`app/\`, \`public/\`, \`vendor/\`...), không có thư mục \`OpenShop_Deploy\` bao ngoài. Nếu có folder dư thì di chuyển *nội dung* ra \`htdocs\`.
6. Nếu hosting đã có website cũ, **giữ nguyên \`htdocs/.env\` và các ảnh khách/Admin upload trong \`storage/app/public/products\`**. Không cần import lại database.
7. Các gói đã có \`htdocs/.htaccess\` với quy tắc cho Laravel 12, chặn truy cập trực tiếp các thư mục nội bộ và cho phép ảnh lưu trên public disk.
8. Kiểm tra \`/up\` (phải hiện Application up), trang chủ, tìm sản phẩm, đăng nhập, giỏ hàng, chatbot và cập nhật đơn. Kiểm tra \`/.env\` và \`/.git/config\` **phải bị chặn**, tuyệt đối không để lộ dữ liệu.
9. Nếu website báo 500, kiểm tra dòng \`production.ERROR\` gần nhất trong \`storage/logs/laravel.log\`. Không bật \`APP_DEBUG=true\` trên hosting công khai.

**Quan trọng:** Gói được tạo bởi CI không bao gồm \`.env\`, khóa ứng dụng, password MySQL/Gmail, dữ liệu khách hàng hay tệp \`.git\`. Trên hosting hiện tại của bạn, \`.env\` đã được thiết lập; hãy **giữ nguyên**, không upload lại hoặc thay bằng \`.env.example\`. Nếu chuyển sang hosting/tên miền khác, bạn phải tự cấu hình \`.env\` của hosting mới.

## Chatbot không cần thêm khóa API

- Mặc định chatbot hoạt động trong **chế độ tra cứu dữ liệu OpenShop/MySQL**, không gọi dịch vụ AI ngoài; **không cần sửa file cấu hình để dùng chatbot cơ bản**.
- Có thể bổ sung khóa Gemini để AI xếp hạng sản phẩm; đây là tính năng tùy chọn. Không có khóa hoặc API gặp lỗi, chatbot tự động chuyển về tra cứu nội bộ.
- Bot không nhận mật khẩu, không thao tác đặt/hủy đơn, không đọc đơn của người khác. Giá, tồn kho và link được trả từ dữ liệu thật của website (giá demo), không do AI tự viết.
- Không phải chạy migration mới cho module chatbot.

## Giới hạn của hosting

InfinityFree không có SSH, không chạy worker nền và có giới hạn tệp PHP cùng giới hạn upload. Workflow chia nhỏ ZIP để upload bằng trình duyệt; nếu hosting thay đổi giới hạn, cần điều chỉnh kích thước gói hoặc sử dụng FTP. Kết nối HTTPS outbound đến Google có thể bị mạng hosting hoặc Google từ chối; chế độ tra cứu nội bộ không bị ảnh hưởng.

**Không xóa database cũ** và **không chạy \`php artisan migrate:fresh\`** để cập nhật chatbot.
