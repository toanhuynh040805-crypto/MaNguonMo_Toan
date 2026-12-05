# OpenShop Assistant – Chatbot tư vấn mua sắm

## Chức năng
- Nút trợ lý nổi ở góc trang cửa hàng, giao diện riêng trên mobile, câu hỏi gợi ý, mở/đóng, reset và thông báo lỗi rõ ràng.
- Tìm sản phẩm thực tế trong MySQL theo danh mục, tên, thương hiệu, ngân sách, khoảng giá và tồn kho; hỗ trợ 10 triệu, 10tr, 2tr5, 500k.
- Gợi ý ảnh sản phẩm, giá demo, trạng thái tồn kho và link xem chi tiết; câu hỏi so sánh hiển thị tối đa hai sản phẩm.
- Ghi nhớ bộ lọc danh mục/thương hiệu/giá trong session để hiểu câu tiếp theo như 'rẻ hơn'.
- Trả lời các câu hỏi về COD, cách đặt hàng, giới hạn các chính sách chưa được xác nhận.
- Tra cứu đơn của khách hàng đang đăng nhập, không cho đọc đơn của tài khoản khác, không gửi dữ liệu đơn sang Gemini.
- Không tạo, không hủy hoặc đổi trạng thái đơn qua chatbot; có kiểm tra CSRF và giới hạn tần suất gửi.

## Chế độ nội bộ – hoạt động ngay, không cần API key
Chatbot mặc định tìm kiếm và xếp hạng dữ liệu sản phẩm bằng Laravel/MySQL. Không yêu cầu thay đổi .env, migration, thư viện hay cấu hình đặc biệt để bật tư vấn cơ bản. Khi không sử dụng Gemini, giao diện ghi rõ 'Tư vấn từ dữ liệu OpenShop'.

## Gemini – hoàn toàn tùy chọn
Để dùng Gemini xếp hạng những sản phẩm đã có, chủ website có thể tự đặt GEMINI_API_KEY và GEMINI_MODEL trong file .env trên server. Model mặc định là gemini-3.8-flash nhưng chỉ hoạt động nếu tài khoản API có quyền sử dụng model đó.
Nếu Google API lỗi, vượt hạn mức hoặc mạng hosting chặn, bot tự quay về tra cứu nội bộ. AI không được tự tạo ID, giá, tồn kho, liên kết hoặc dữ liệu đơn hàng. Không đưa API key vào GitHub.

## Demo và kiểm thử
Trên localhost chạy:
    git pull origin main
    php artisan optimize:clear
    php artisan test --filter=ShoppingAssistantTest
    php artisan serve
Thử: 'Điện thoại dưới 2tr5', 'Laptop dưới 15 triệu', 'Samsung còn hàng', 'So sánh điện thoại', 'Đơn hàng của tôi', 'Thanh toán COD'.
Admin có trang /admin/chatbot để xem tình trạng cấu hình, không hiển thị khóa.

## Đưa lên hosting InfinityFree
GitHub Actions tự tạo artifact OpenShop-InfinityFree-Upload với các gói ZIP chứa mã nguồn, ảnh và vendor. Tải artifact từ lần chạy thành công gần nhất, giải nén ZIP ngoài một lần, rồi Upload & Unzip từng gói con trong htdocs.
Gói không có .env, mật khẩu hay dữ liệu upload của Admin. GIỮ NGUYÊN .env và MySQL trên hosting hiện có. Không chạy migrate:fresh.
Xem tài liệu docs/HOSTING_INFINITYFREE.md để có đủ quy trình và các kiểm tra bảo mật.

## Giới hạn
Đây là trợ lý dữ liệu cửa hàng, không phải nhân viên tư vấn trực tiếp. Giá và tồn kho có thể là dữ liệu demo; chatbot không tự suy đoán thông số chưa có. Hoạt động Gemini thật cần khóa riêng của chủ website và phụ thuộc dịch vụ bên ngoài.
