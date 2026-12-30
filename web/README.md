# Web Vịnh Bình Yên (bản HTML, chạy trên Cloudflare)

Không cần WordPress hay hosting. Trang là file HTML; phần đặt phòng do một máy chủ nhỏ (Cloudflare Worker) xử lý.

| Thư mục, file | Nội dung |
|---|---|
| `trang/` | Các trang tiếng Việt và tiếng Anh (`trang/en/`) |
| `bai-viet/` | Bài viết, mỗi bài một thư mục gồm `vi.md`, `en.md` và ảnh |
| `noi-dung.json` | Giá phòng, số điện thoại, tên miền |
| `may-chu/` | Đặt phòng, lịch trống, mã giảm giá, email báo đơn |
| `quan-ly/` | Trang quản lý ở `/quan-ly/` |
| `dung-web.mjs` | Ghép tất cả thành web hoàn chỉnh trong `public/` |

## Đưa lên Cloudflare lần đầu

1. **Workers & Pages > Create application > GitHub**, chọn kho này. Root directory: `web`. Deploy command: `npx wrangler deploy`.
2. Trong Worker vừa tạo, **Settings > Variables and Secrets**: thêm Secret `MAT_KHAU`, từ 10 ký tự. Đây là mật khẩu trang `/quan-ly/`.
3. Tên miền `vinhbinhyen.com` đã nằm trong Cloudflare: **Settings > Domains & Routes**, thêm tên miền.
4. **Email Routing** của tên miền: bật, thêm và xác minh `giangqn2002@gmail.com`. Mở `/quan-ly/#cai-dat`, bấm **Gửi một thư thử**.
5. Mở `/quan-ly/#lich`, dán địa chỉ iCal bí mật của lịch **Lịch web Vịnh Bình Yên**, chọn **App Lịch phòng**.
6. Tạo khóa Turnstile, dán vào `/quan-ly/#cai-dat`.

Mỗi lần kho code đổi, Cloudflare tự dựng lại web. Mật khẩu, lịch bí mật và khóa Turnstile không bao giờ ghi vào kho code.

## Thêm bài viết

Tạo thư mục `bai-viet/dia-chi-bai-viet/` gồm ảnh và `vi.md`:

```
---
title: Tiêu đề
excerpt: Một câu tóm tắt
date: 2027-01-05T08:00:00+07:00
loai: cam-nang
cover: anh-bia.jpg
coverAlt: Mô tả ảnh bìa
---
Nội dung. Các ảnh viết liền dòng nhau sẽ thành một nhóm:

![Mô tả ảnh](a.jpg)
![Mô tả ảnh](b.jpg "Chú thích, nếu có")
```

`loai` là `cam-nang` hoặc `nhat-ky`. Bản tiếng Anh ở `en.md`, thêm dòng `slug`. Bài chưa có nội dung sẽ hiện "sắp đăng". Thu ảnh về khoảng 2000px trước khi đưa vào kho; web tự tạo các cỡ nhỏ hơn.

## Chạy thử trên máy

`npm install`, ghi `MAT_KHAU="..."` vào `.dev.vars`, rồi `npm run dev`.
