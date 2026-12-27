#!/bin/sh
# Đóng gói lại hai file .zip sau khi sửa code. Chạy: sh dist/build.sh
set -e
cd "$(dirname "$0")"
rm -f vinh-binh-yen.zip vby-booking.zip
(cd ../theme && zip -qr ../dist/vinh-binh-yen.zip vinh-binh-yen)
(cd ../plugin && zip -qr ../dist/vby-booking.zip vby-booking)
