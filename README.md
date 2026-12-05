# OpenShop – Website Bán hàng Online (Laravel 12 + MySQL)

> Đồ án môn **Lập trình mã nguồn mở** – Đề tài 03 – HUIT. Mã nguồn phục vụ học tập.

## Ảnh chụp sản phẩm thật (Wikimedia Commons) — không phải ảnh AI

- **15 sản phẩm mẫu** được liên kết với 15 ảnh chụp thiết bị thật trên Wikimedia Commons có giấy phép mở. Danh sách tác giả/giấy phép: `resources/data/real_product_photos.json` và trang `/nguon-anh`.
- Ảnh chụp là của những thiết bị **cùng loại** (ví dụ ảnh SSD dung lượng khác), không đại diện đúng model/thông số. Giữ rõ ghi chú `Ảnh chụp tham khảo` trên sản phẩm; ảnh nguồn thuộc giấy phép CC riêng của từng tác giả.
- Ảnh được phục vụ **trực tiếp từ thư mục riêng** `public/images/real-products/<slug>.webp`. Toàn bộ 16 ảnh WebP đã có trong Git nên website hiện ảnh ngay sau `git pull`, kể cả khi không có Internet. Không cần chạy lại Seeder hoặc tạo database.
- Admin có thể thay ảnh bằng ảnh đúng mặt hàng tại **Admin → Sản phẩm → Sửa → Tải ảnh**. Ảnh upload lưu trong `storage/app/public/products/`, được ưu tiên nếu tệp còn tồn tại và không tự push GitHub. Nếu ảnh upload bị mất, website tự dùng lại ảnh mẫu; Admin có thể chọn **Xóa ảnh đã tải lên** để quay về ảnh mẫu.
- Sản phẩm mới do Admin tạo mà chưa upload ảnh vẫn hiển thị biểu tượng danh mục. **Ghi nguồn rõ ràng:** mỗi ảnh trong manifest có tác giả, liên kết gốc và đường dẫn giấy phép.

- **Banner trang chủ** sử dụng ảnh chụp góc chơi game thật của Brian Wong (CC BY-SA 2.0), được lưu ở `public/images/real-products/hero-tech.webp`; nguồn ghi tại `/nguon-anh`.


## Cấu trúc thư mục ảnh và cách hoạt động

\`\`\`text
public/
  images/
    real-products/             # 15 ảnh chụp sản phẩm thật + banner
      ban-phim-co-mini-68.webp
      chuot-gaming-6-nut.webp
      hero-tech.webp
      ...
storage/
  app/
    public/
      products/                 # Ảnh do Admin tải lên (không đưa vào Git)
resources/
  data/
    real_product_photos.json    # Danh sách slug, tác giả và giấy phép ảnh
\`\`\`

**Quy trình Laravel:** View sử dụng \`<x-product-art :product="$product" />\`; component lấy \`$product->image_url\` từ \`app/Models/Product.php\`. Laravel ưu tiên ảnh Admin đã upload (nếu tệp tồn tại), sau đó lấy ảnh WebP từ thư mục \`public/images/real-products\` theo slug. Nếu không có ảnh, giao diện hiển thị biểu tượng mặc định. Tên file, đường dẫn và nội dung của ảnh mẫu không được lưu thành dữ liệu nhị phân trong MySQL.

**Xem ảnh trực tiếp:** mở \`http://127.0.0.1:8000/images/real-products/ban-phim-co-mini-68.webp\` khi server đang chạy. Để hiển thị ảnh do Admin upload, chạy \`php artisan storage:link\` một lần.

**Cập nhật:** \`git pull origin main\` sẽ tải 16 ảnh mẫu có trong Git. Ảnh Admin upload trên máy vẫn giữ nguyên; \`git pull\` không cập nhật hay xóa chúng. Không chạy \`php artisan migrate:fresh\`.

## Danh mục hiện đại và ảnh chụp sản phẩm có thật

- Bổ sung **17 sản phẩm công nghệ**, nâng danh mục demo lên **32 sản phẩm**: điện thoại, laptop, máy tính bảng, đồng hồ thông minh, tai nghe, máy chơi game và phụ kiện.
- Các mẫu tham khảo gồm iPhone 16 Pro, Galaxy S25 Ultra, Galaxy Z Fold6, MacBook Air M4, iPad Air M2, Surface Laptop 7, Apple Watch Series 10, AirPods 4 và Nintendo Switch OLED. Mẫu có thể không còn mới nhất tại thời điểm demo.
- Các ảnh WebP là ảnh thiết bị thật lấy từ Wikimedia Commons, có tác giả, giấy phép và nguồn tại \`/nguon-anh\`; không sao chép hình từ CellphoneS. Ảnh có thể khác biến thể dung lượng/màu sắc của bản demo.
- **Giá hiển thị, tồn kho và biến thể là dữ liệu giả lập phục vụ môn học**, không đại diện giá bán hiện hành và không có liên kết thương mại với CellphoneS hay các thương hiệu.
- Seeder sử dụng \`firstOrCreate\` để không làm mất các giá sản phẩm đã sửa, đơn hàng hay dữ liệu đang có.

**Máy đã clone và đang chạy OpenShop chỉ cần cập nhật mã và thêm dữ liệu mới:**

\`\`\`powershell
cd E:\MaNguonMo\MaNguonMo_Toan
git pull origin main
php artisan db:seed --class=ModernCatalogSeeder
php artisan optimize:clear
php artisan serve
\`\`\`

Không chạy \`php artisan migrate:fresh\`. Chụp lại hình giao diện khi 32 sản phẩm đã xuất hiện và kiểm tra nhập vai Customer/Admin trước khi nộp.

## Email tự động khi đặt hàng và thay đổi trạng thái

OpenShop dùng **toantoan482005@gmail.com** làm địa chỉ gửi và dùng **email tài khoản Customer đăng nhập** làm người nhận. Email chứa mã đơn, chi tiết sản phẩm, số lượng, tổng tiền COD, người nhận và trạng thái đơn hàng. Hệ thống gửi thông báo trong các trường hợp: đặt hàng thành công, Admin xác nhận, bắt đầu giao hàng, hoàn tất và Admin hoặc khách hủy đơn. Không gửi thông báo nếu chuyển trạng thái bị từ chối.

**Cấu hình Gmail trên máy của bạn (không đưa mật khẩu lên GitHub):**

1. Mở https://myaccount.google.com/apppasswords và đăng nhập Gmail của cửa hàng. Bật Xác minh hai bước (2-Step Verification) nếu tài khoản đủ điều kiện; tạo một App Password riêng cho OpenShop. Google không cho dùng mật khẩu đăng nhập Gmail bình thường để xác thực ứng dụng SMTP.
2. Mở file .env **trong thư mục Laravel trên máy bạn**, thêm hoặc sửa các dòng:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=toantoan482005@gmail.com
MAIL_PASSWORD="THAY_BANG_MAT_KHAU_UNG_DUNG"
MAIL_FROM_ADDRESS=toantoan482005@gmail.com
MAIL_FROM_NAME="OpenShop"
MAIL_TIMEOUT=15
```

3. Mở Terminal trong VS Code, chạy:

```powershell
php artisan optimize:clear
php artisan openshop:mail-test
```

Lệnh thử nghiệm gửi **một email về chính địa chỉ người gửi** (trừ khi cung cấp tùy chọn --to=). Kiểm tra Hộp thư đến và Spam của Gmail. Nếu chưa cấu hình SMTP, MAIL_MAILER mặc định là log: Laravel chỉ ghi thông báo vào storage/logs/laravel.log và **không gửi email thật**.

**Kiểm tra nghiệp vụ:** đăng nhập Customer bằng một email của bạn → đặt đơn COD → xem thư xác nhận; chuyển trạng thái bằng Admin → xem thư cập nhật; thử hủy đơn thứ hai và xem thư hủy. Nội dung email có giao diện HTML và bản text dự phòng.

**Bảo mật và độ tin cậy:** Không chia sẻ App Password, mật khẩu Gmail hoặc mã xác minh; không commit file .env. Email chỉ gửi sau khi transaction MySQL đã commit; lỗi gửi SMTP không làm thất lạc đơn hàng hoặc hoàn kho. Gửi SMTP đang là chế độ đồng bộ để demo thuận tiện; khi đưa lên hosting thực tế với nhiều khách cần queue, theo dõi lỗi và retry. SMTP có thể chậm hoặc bị Gmail giới hạn số lần gửi.

## Giao diện OpenShop phiên bản cửa hàng công nghệ hiện đại

Toàn bộ giao diện người dùng đã được thiết kế lại theo hướng **nhẹ, rõ ràng, dễ thao tác trên mobile**, với cảm hứng từ luồng mua sắm của các cửa hàng công nghệ lớn nhưng không sao chép giao diện, logo hay nội dung của bất kỳ thương hiệu nào.

- Header: logo OpenShop riêng, ô tìm kiếm nổi bật, truy cập giỏ hàng, đơn hàng và tài khoản; danh mục nhanh trên màn hình lớn.
- Điện thoại: ô tìm kiếm cố định trong header và thanh điều hướng dưới cùng để truy cập trang chủ, danh mục, giỏ hàng/đơn hàng/tài khoản.
- Trang chủ: banner ảnh chụp thật, hai ô gợi ý điện thoại/laptop, danh mục bằng **icon SVG nét mảnh**, sản phẩm dạng lưới dễ so sánh, lọc và sắp xếp.
- Chi tiết sản phẩm: ảnh nền trắng, thông tin giá demo nổi bật, tồn kho minh họa, nhập số lượng, thêm giỏ, nhóm sản phẩm cùng loại.
- Giỏ hàng, thanh toán COD và quản lý đơn Customer: form rõ nhãn, tổng tiền dễ đọc, trạng thái theo dõi, danh sách sản phẩm, email tự động được giữ nguyên.
- Đăng nhập, đăng ký, tài khoản, Admin: đồng bộ palette xanh navy/blue, góc bo và icon đồng nhất.
- CSS riêng: \`public/css/storefront-refresh.css\`. Icon có thể tái sử dụng: \`resources/views/components/ui-icon.blade.php\`.

**Chạy thử và chụp ảnh giao diện:** \`git pull origin main\`, \`php artisan optimize:clear\`, \`php artisan serve\`, sau đó tải lại bằng Ctrl+F5. Không cần migrate hay seeder để đổi giao diện. Nếu chưa có 17 mẫu bổ sung, dùng \`php artisan db:seed --class=ModernCatalogSeeder\` đúng một lần (Seeder idempotent). Kiểm tra màn hình máy tính và chế độ mobile 390 px trong Chrome DevTools.

## Chức năng

- **Khách:** đăng ký, đăng nhập, đăng xuất; xem/tìm/lọc/sắp xếp sản phẩm, phân trang.
- **Customer:** quản lý giỏ hàng trong session (thêm nhanh bằng AJAX, vẫn có form POST dự phòng); đặt hàng COD; lọc đơn cá nhân, in phiếu COD và xem lịch sử xử lý; hủy đơn chờ xác nhận; cập nhật tài khoản, đổi mật khẩu.
- **Admin:** dashboard doanh thu 6 tháng theo ngày hoàn tất, cảnh báo tồn kho; CRUD danh mục và sản phẩm (có upload ảnh); tìm kiếm, phân trang, lọc tồn kho; quản lý đơn theo trạng thái/ngày đặt, in phiếu và xuất CSV theo bộ lọc.
- **Dữ liệu:** Eloquent ORM, 6 bảng nghiệp vụ gồm `users`, `categories`, `products`, `orders`, `order_items`, `order_status_histories`; Migration, Seeder, Validation, Middleware.
- **An toàn cơ bản:** CSRF, băm mật khẩu, không cho tự đăng ký Admin, chỉ xem đơn của chính mình, khóa hàng khi đặt và hoàn tồn kho một lần khi hủy; chặn xóa sản phẩm thuộc đơn chưa kết thúc; giảm rủi ro CSV injection.

Sơ đồ ERD, Use Case, kiến trúc, báo cáo, test case, kịch bản demo và phân công nhóm nằm trong `docs/`.

### Bổ sung (11/2026)

- **Quên mật khẩu** (`/quen-mat-khau`) dùng Password Broker của Laravel, email tiếng Việt, liên kết hết hạn sau 60 phút.
- **Lọc theo khoảng giá** và **sắp xếp theo đánh giá** trên trang chủ.
- **Sản phẩm yêu thích** (`/yeu-thich`): nút trái tim AJAX trên thẻ và trang chi tiết; bảng `wishlists`.
- **Đánh giá sản phẩm**: chỉ khách có đơn **Hoàn tất** chứa sản phẩm mới được đánh giá (`ProductPolicy::review`); mỗi khách một đánh giá, gửi lại là sửa; Admin kiểm duyệt tại **Admin → Đánh giá**.
- **Admin → Người dùng**: tìm kiếm, xem số đơn/tổng mua, **khóa/mở khóa** tài khoản khách (`users.locked_at`); tài khoản bị khóa không đăng nhập được và bị đăng xuất ngay ở lần truy cập kế tiếp.
- **Dashboard**: top 5 sản phẩm bán chạy theo đơn hoàn tất.
- **Đường dẫn (slug) cố định**: đổi tên sản phẩm/danh mục không còn đổi URL hay làm mất ảnh chụp mẫu; Admin có thể sửa slug thủ công nếu thật sự cần.
- Đổi email tài khoản phải nhập mật khẩu hiện tại; khách tìm đơn theo mã hoặc tên sản phẩm.
- Kỹ thuật: `OrderService` dùng chung cho đặt hàng/chuyển trạng thái/hoàn kho, FormRequest, `OrderPolicy`, View Composer có cache cho menu.

- **Mã giảm giá**: giảm % (có mức trần) hoặc số tiền, đơn tối thiểu, số lượt, thời gian áp dụng. Khách nhập mã ở giỏ hàng; mã được kiểm tra lại có khóa dòng khi đặt hàng nên không vượt số lượt; hủy đơn trả lại lượt dùng. Admin quản lý ở **Admin → Mã giảm giá**. Mã demo: `OPENSHOP10`, `GIAM200K` (`php artisan db:seed --class=CouponSeeder`).
- **Email qua hàng đợi (Queue)**: `OrderUpdateMail` implements `ShouldQueue`, thử lại 3 lần. Với `QUEUE_CONNECTION=sync` (mặc định Laragon) email vẫn gửi ngay; đặt `QUEUE_CONNECTION=database` và chạy `php artisan queue:work` để gửi nền.
- **Thông báo trong web**: chuông trên header (Laravel Notifications, kênh `database`). Khách nhận thông báo mỗi lần đơn đổi trạng thái; Admin nhận thông báo khi có đơn mới hoặc khách hủy đơn.

Sau khi `git pull`, chạy `php artisan migrate` để tạo các migration mới (không cần `migrate:fresh`).

## Chạy bằng Docker (không cần Laragon)

```powershell
docker compose up -d --build      # lần đầu mất vài phút để cài thư viện
# mở http://127.0.0.1:8000  — Admin: admin@example.test / AdminOpenShop123 (chỉ dùng local)
docker compose exec app sh docker/run-tests.sh   # chạy test trên SQLite, không đụng MySQL
docker compose down               # tắt; dữ liệu MySQL được giữ trong volume
```

Container tự `migrate`, `db:seed`, `storage:link` khi khởi động. Service `queue` chạy `queue:work` để gửi email nền; sau khi sửa code PHP hãy chạy `docker compose restart queue`. Email ở chế độ `log` (`storage/logs/laravel.log`). **Không** chạy `php artisan test` trực tiếp trong container: biến môi trường Docker sẽ trỏ test vào MySQL — `tests/TestCase.php` đã chặn trường hợp này.

## ĐÃ CLONE VÀ CHẠY ĐƯỢC WEBSITE? CHỈ CẦN CẬP NHẬT

Mở **Terminal của VS Code** trong thư mục hiện tại (ví dụ `E:\MaNguonMo\MaNguonMo_Toan`), **không clone lại**:

```powershell
git status
git pull origin main
php artisan optimize:clear
php artisan migrate
php artisan storage:link
php artisan serve
```

- Nếu `php artisan serve` đang chạy, nhấn `Ctrl + C` ở Terminal chạy server trước khi khởi động lại.
- Nếu `storage:link` báo `The [public/storage] link already exists`, có thể bỏ qua.
- **KHÔNG chạy `migrate:fresh`**: lệnh đó xóa bảng và dữ liệu hiện có. Mã cập nhật lần này không cần tạo database mới và bổ sung migration cho `completed_at` và bảng `order_status_histories`. Chạy `php artisan migrate` để bổ sung, không xóa dữ liệu cũ.
- Nếu `git status` hiện có tệp đang sửa, hãy kiểm tra và lưu/commit/stash thay đổi trước khi pull; **không đưa `.env` lên Git**.

## Cài đặt nhanh trên Windows (Laragon)

**Yêu cầu:** PHP >= 8.2, Composer, MySQL (Laragon), các PHP extensions phổ biến của Laravel (`pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, ...). GitHub chỉ lưu mã nguồn, **không** lưu thư mục `vendor/` hoặc `.env`.

1. Khởi chạy Laragon (MySQL). Mở Terminal:

   ```powershell
   cd C:\laragon\www
   git clone https://github.com/toanhuynh040805-crypto/MaNguonMo_Toan.git OpenShop
   cd OpenShop
   composer install
   Copy-Item .env.example .env
   php artisan key:generate
   ```

2. Trong HeidiSQL/phpMyAdmin, chạy:

   ```sql
   CREATE DATABASE openshop_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

3. Chỉnh `.env`:

   ```dotenv
   APP_NAME=OpenShop
   APP_URL=http://127.0.0.1:8000
   APP_ENV=local
   APP_DEBUG=true
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=openshop_db
   DB_USERNAME=root
   DB_PASSWORD=
   SESSION_DRIVER=file
   CACHE_STORE=file
   QUEUE_CONNECTION=sync
   SEED_ADMIN_EMAIL=admin@example.test
   SEED_ADMIN_PASSWORD="TU_DAT_MAT_KHAU_RIENG_TOI_THIEU_12_KY_TU"
   ```

   **Quan trọng:** Tự thay mật khẩu Admin bằng mật khẩu mạnh (tối thiểu 12 ký tự); không dùng giá trị ví dụ. Nếu MySQL của bạn dùng mật khẩu, chỉnh `DB_PASSWORD`. Không đưa `.env` lên GitHub.

4. Chạy:

   ```powershell
   php artisan config:clear
   php artisan migrate --seed
   php artisan storage:link
   php artisan serve
   ```

5. Mở **http://127.0.0.1:8000**. Đăng nhập Admin bằng email/mật khẩu đã tự đặt trong `.env`; tài khoản Customer tạo qua **Đăng ký**.

**Chạy lại Seeder không tự đổi mật khẩu Admin đã có**. Nếu muốn thay mật khẩu, hãy dùng chức năng đổi mật khẩu sau khi đăng nhập.

**Nếu Seeder chưa tạo Admin:** kiểm tra hai biến `SEED_ADMIN_EMAIL` / `SEED_ADMIN_PASSWORD` rồi chạy `php artisan db:seed`.

## Kiểm thử

```powershell
php artisan test
```

Bộ kiểm thử sử dụng database SQLite in-memory theo cấu hình PHPUnit; cần extension PHP `pdo_sqlite`, `sqlite3`, `gd` (bài test upload ảnh) và `fileinfo`. GitHub Actions chạy kiểm thử tự động khi push. **Chưa khẳng định kiểm thử thực tế trên máy Windows/Laragon** nếu chưa chạy các lệnh trên.

## Quy trình demo

1. Customer đăng ký/đăng nhập → tìm, lọc sản phẩm → thêm giỏ → sửa số lượng → đặt hàng COD.
2. Customer xem đơn vừa đặt, lọc và in phiếu COD; Admin xác nhận → giao hàng → hoàn thành; kiểm tra nhật ký xử lý và doanh thu 6 tháng.
3. Tạo đơn mới; Customer hủy đơn chờ xác nhận → kiểm tra tồn kho được hoàn lại.
4. Admin CRUD danh mục/sản phẩm, tìm kiếm, phân trang, theo dõi tồn kho và xuất đơn hàng CSV.
5. Customer vào **Tài khoản** sửa thông tin, đổi mật khẩu; thử đường dẫn `/admin` bằng Customer để kiểm tra phân quyền.
6. Xem kịch bản 8–12 phút trong `docs/08_Kich_ban_demo_hoan_chinh.md`.

## Lưu ý triển khai

- **Firebase Hosting tĩnh không chạy được backend Laravel/MySQL.** Cần host PHP + MySQL, document root trỏ đến `public/`, `APP_DEBUG=false`, HTTPS và không công khai `.env`.
- Bootstrap được tải qua CDN; máy cần mạng để tải phần giao diện mặc định.
- Thanh toán COD phục vụ demo; không có cổng thanh toán hoặc vận chuyển thật.
- Có thể đọc đối chiếu yêu cầu, bản mô tả chức năng, Use Case và ERD trong thư mục `docs/`.

## Nguồn tham khảo

- [Laravel 12 documentation](https://laravel.com/docs/12.x)
- Quy định đánh giá môn Lập trình mã nguồn mở, Khoa CNTT HUIT, ngày 06/08/2026.
- Đề cương học phần Lập trình mã nguồn mở của HUIT.


## Khắc phục lỗi thường gặp trên máy Windows

- **ERR_CONNECTION_REFUSED tại 127.0.0.1:8000**: kiểm tra Terminal VS Code còn chạy `php artisan serve` hay không; chạy lại nếu server đã dừng.
- **`mysql` is not recognized trong PowerShell**: đây là lỗi PATH của MySQL CLI, không nhất thiết là lỗi MySQL. Bạn có thể dùng **Laragon → Start All → Database (HeidiSQL)** để tạo `openshop_db`. Laravel kết nối qua PDO/MySQL nên không bắt buộc CLI `mysql` có trong PATH.
- **`Nothing to migrate`**: mọi migration đã chạy, không phải lỗi.
- **`composer.lock` untracked**: đây là tệp lock do Composer sinh trên máy local, nên được commit lên Git để khóa phiên bản gói trước khi triển khai nhóm; không xóa `vendor` chỉ để xử lý cảnh báo này.
- **Lỗi SQLite khi chạy test tại Windows**: bật `pdo_sqlite` và `sqlite3` trong PHP CLI hoặc xem kết quả test tương ứng trên GitHub Actions.
- **Trang vẫn như trước sau `git pull`**: chạy `php artisan optimize:clear`, tải lại Chrome bằng Ctrl+F5; đảm bảo server đang chạy từ đúng thư mục dự án.

## Kiểm tra sau mỗi lần cập nhật

```powershell
cd E:\MaNguonMo\MaNguonMo_Toan
git pull origin main
php artisan optimize:clear
php artisan migrate
php artisan test --filter=OnlineShopTest
php artisan serve
```

**Chú ý:** Giữ Terminal chạy `php artisan serve`; mở Terminal thứ hai nếu cần chạy thêm lệnh. Dữ liệu sản phẩm và tài khoản trong MySQL được giữ nguyên khi dùng `php artisan migrate`.

## Trợ lý mua sắm OpenShop

Đã tích hợp chatbot với dữ liệu MySQL, gợi ý giá/tồn kho, so sánh, tra cứu đơn riêng tư. Không cần API key để sử dụng chế độ nội bộ; Gemini là tùy chọn. Đóng gói InfinityFree tự động ở GitHub Actions. Xem docs/CHATBOT.md và docs/HOSTING_INFINITYFREE.md.
