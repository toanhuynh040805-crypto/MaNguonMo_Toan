# Sửa lỗi dấu xung đột Git trên OpenShop

Nếu trình duyệt hiển thị `<<<<<<< HEAD`, `=======`, `>>>>>>>` hoặc mã commit, mã nguồn local/hosting chưa được giải quyết xung đột Git hoặc Blade cache còn cũ. Đây không phải lỗi MySQL.

## Sửa toàn bộ file bị lỗi trên máy tính (Windows)

1. Đóng tiến trình `php artisan serve` bằng Ctrl+C.
2. Mở PowerShell trong thư mục dự án hoặc tải `scripts/repair_merge_markers.ps1` từ Git riêng.
3. Chạy `powershell -ExecutionPolicy Bypass -File .\scripts\repair_merge_markers.ps1 -ProjectPath "E:\MaNguonMo\MaNguonMo_Toan"`.
4. Script fetch `origin/main`, quét toàn bộ nguồn, sao lưu file hỏng ra thư mục backup **bên cạnh dự án**, chỉ khôi phục file có dấu xung đột, rồi gọi `php artisan view:clear`.
5. Chạy lại `php artisan serve`; tải lại trang bằng Ctrl+F5.

**Chú ý:** File hỏng được khôi phục theo Git riêng; các chỉnh sửa chưa commit trong file đó sẽ được sao lưu nhưng bị thay thế. `.env`, MySQL và ảnh khách đã upload không bị sửa. Nếu local đang thực hiện merge/rebase nhiều nhánh, cần kiểm tra `git status` trước khi tiếp tục pull/push.

## Sửa bản trên hosting InfinityFree

Upload các file mã nguồn sạch vào đúng `htdocs` (không tạo folder OpenShop_Deploy bên ngoài). Sau đó vào File Manager → `htdocs/storage/framework/views` và xóa **chỉ các file `.php` đã biên dịch** bên trong; giữ nguyên thư mục và `.gitignore`. Không xóa thư mục `storage`, không xóa `.env`, không xóa database. Tải lại website bằng Ctrl+F5.

## Ngăn tái diễn

`python3 scripts/check_merge_markers.py` kiểm tra mọi tệp nguồn theo vị trí, trả exit code 1 khi phát hiện dấu xung đột. GitHub Actions **Laravel feature tests** và **Package OpenShop for InfinityFree** đều chạy bước này trước khi kiểm thử/đóng gói. Các bài kiểm thử không thể phát hiện mã lỗi trong máy hoặc hosting nếu mã đó chưa được push lên GitHub.
