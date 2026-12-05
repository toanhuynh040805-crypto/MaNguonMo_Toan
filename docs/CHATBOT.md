# OpenShop AI
Module bổ sung, không cần migration hoặc package mới. Widget nổi trên trang cửa hàng (không trên trang admin), responsive, nút gợi ý, reset hội thoại. Tra cứu danh mục, ngân sách, thương hiệu, giá/tồn kho, link chi tiết, COD, tra cứu đơn của chính khách hàng. Không đặt/hủy đơn qua bot. Không hỗ trợ tra mã giảm giá vì Git riêng hiện không có bảng mã giảm giá. Không lưu transcript dài hạn; bộ lọc trong session. Admin /admin/chatbot hiển thị cấu hình, không lộ khóa.
## Chạy
git pull origin main
php artisan optimize:clear
php artisan serve
Mặc định chạy tra cứu nội bộ, không cần API. Để bật AI, tạo khóa ở https://aistudio.google.com/apikey, thêm GEMINI_API_KEY và GEMINI_MODEL (model có quyền dùng trong tài khoản) vào .env máy chủ, chạy php artisan optimize:clear. AI chỉ xếp hạng ID sản phẩm đã truy vấn, server trả giá và tồn kho; lỗi HTTP, model hoặc timeout thì fallback có nhãn rõ ràng. Không gửi đơn hàng đến Gemini. Widget thông báo câu hỏi sản phẩm có thể gửi đến Gemini, không nhập dữ liệu riêng tư. Không commit .env. Hosting cần HTTPS outbound tới Google và PHP HTTP client hoạt động; nếu không thì tra cứu nội bộ vẫn dùng được.
## Kiểm thử
php artisan test --filter=ShoppingAssistantTest
Kịch bản demo: điện thoại dưới 10 triệu, laptop dưới 15 triệu, tra cứu đơn DH000001 bằng đúng tài khoản, kiểm tra ẩn sản phẩm không hoạt động, thử không API và lỗi API. Chưa xác minh API thật/hosting. Giá và số lượng là dữ liệu demo của cửa hàng.
