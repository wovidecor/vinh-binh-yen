# Website Vịnh Bình Yên

**Bản đang dùng nằm trong thư mục [`web`](web)**: HTML chạy trên Cloudflare, không cần WordPress. Phần dưới đây là bản WordPress cũ, giữ để tham khảo.

Website WordPress của homestay Vịnh Bình Yên (Thôn Vịnh Hòa, phường Sông Cầu, tỉnh Đắk Lắk). Song ngữ Việt – Anh, có đặt phòng trực tiếp.

**[Mở bản xem thử](https://playground.wordpress.net/?mode=seamless&blueprint-url=https://raw.githubusercontent.com/wovidecor/vinh-binh-yen/main/preview/blueprint.json)**: chạy WordPress ngay trong trình duyệt, không cần cài đặt. Bản này không gửi email và tự xóa dữ liệu khi đóng.

| Thư mục | Nội dung |
|---|---|
| `theme/vinh-binh-yen` | Giao diện |
| `plugin/vby-booking` | Đặt phòng, giá, mã giảm giá, lịch trống, email báo đơn |
| `dist` | Hai file `.zip` để tải lên WordPress |
| `preview` | Cấu hình bản xem thử |

## Cài lên hosting

1. Trong wp-admin, vào **Plugin > Cài mới > Tải plugin lên**, chọn `dist/vby-booking.zip`, rồi kích hoạt.
2. Vào **Giao diện > Theme > Thêm mới > Tải theme lên**, chọn `dist/vinh-binh-yen.zip`, rồi kích hoạt. Các trang tự được tạo.
3. Cài plugin **WP Mail SMTP** và nối với Gmail, để email báo đơn không rơi vào thư rác.
4. Vào **Đặt phòng > Cài đặt**, bấm **Gửi một thư thử**.
5. Tạo khóa Turnstile miễn phí ở dash.cloudflare.com và dán vào **Đặt phòng > Cài đặt**. Chưa có khóa thì web dùng câu đố chọn hình.
6. Website cần chạy bằng `https://`.

## Nối với app "Lịch phòng Vịnh Bình Yên"

**Đơn web vào app:** web gửi email có tiêu đề `[VBY-WEB]` tới `giangqn2002@gmail.com`. App đọc Gmail, hiện đơn ở đầu trang và báo trong app. Khi bấm **Khách đã cọc, giữ phòng**, web khóa ngày, gửi thư xác nhận cho khách (nếu khách để email) và app tự đổi trạng thái.

**Ngày bận từ app sang web:**

1. Trong Google Lịch, tạo lịch mới tên **Lịch web Vịnh Bình Yên**.
2. Mở cài đặt lịch đó, chép **Địa chỉ bí mật ở định dạng iCal**.
3. Trong wp-admin, vào **Đặt phòng > Lịch các kênh**, dán vào và chọn **App Lịch phòng (mọi phòng)**.

Có thể dán thêm lịch `.ics` của Airbnb, Booking.com, Agoda ở cùng trang đó. Cũng ở đó có lịch của web để dán ngược lại cho các kênh.

Đường dẫn lịch bí mật và khóa Turnstile chỉ lưu trong wp-admin. Đừng ghi vào kho code này, vì kho đang công khai.

## Quản lý hằng ngày (wp-admin > Đặt phòng)

- **Đơn đặt phòng:** xem đơn, giữ phòng, hủy đơn.
- **Giá phòng:** sửa một chỗ, mọi trang đổi theo.
- **Mã giảm giá:** thêm mã, thời hạn, số lượt.
- **Lịch các kênh:** nối lịch và khóa ngày bằng tay.

Bài viết ở mục Khám phá là bài viết thường của WordPress.

## Bản tiếng Anh và SEO

- Mỗi trang có địa chỉ tiếng Anh riêng: `/en/`, `/en/rooms/`, `/en/vinh-hoa-beach/`... Danh sách, tiêu đề và mô tả hiện trên Google nằm ở `theme/vinh-binh-yen/inc/english.php`.
- Bài viết có đủ tiêu đề và nội dung tiếng Anh sẽ tự có trang ở `/en/journal/`.
- Sơ đồ trang để gửi Google Search Console: `/wp-sitemap.xml` (đã gồm các trang tiếng Anh).

## Ảnh trong bài viết

- Tải ảnh gốc lên thẳng trong wp-admin. Web tự thu về cạnh dài 1600px, đổi sang WebP, tạo thêm bản 640px và 960px, rồi bỏ file gốc (`inc/images.php`). Giữ bản gốc ở Google Drive.
- Chèn nhiều ảnh bằng khối **Thư viện ảnh**. Khách bấm vào ảnh để mở lớn và vuốt qua.
- Video nên đăng YouTube rồi dán link vào bài.
