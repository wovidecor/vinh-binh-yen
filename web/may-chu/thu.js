// Email báo đơn cho chủ nhà và thư xác nhận cho khách.
// Tiêu đề luôn có [VBY-WEB] và thân thư có dòng VBYDATA:...:END để app "Lịch phòng Vịnh Bình Yên" đọc được đơn. Đừng đổi hai chỗ này.
import { OWNER, ROOMS, SITE, UNITS, dmy, isEmail, nights, sign, vnd } from './du-lieu.js';

export const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
const br = (s) => esc(s).replace(/\n/g, '<br>');
const FROM = { email: 'datphong@' + new URL(SITE.diaChiWeb).hostname, name: 'Web Vịnh Bình Yên' };
const PHONE = '0' + SITE.dienThoai.replace(/\D/g, '').replace(/^0/, '').replace(/^(\d{3})(\d{3})(\d+)$/, '$1 $2 $3');

export function view(b) {
	return { ...b, room_name: ROOMS[b.room].name + (b.room === 'vip' ? `, ${b.beds} giường` : ''), nights: nights(b.from, b.to), guests: `${b.adults} người lớn${b.babies ? `, ${b.babies} em bé dưới 3 tuổi` : ''}` };
}
export const actionUrl = async (env, origin, b, act) => `${origin}/don?so=${b.id}&viec=${act}&k=${await sign(env, `don-${b.id}-${act}-${b.ref}`)}`;

/** Dữ liệu gọn cho app Lịch phòng. */
function appData(b, coc, huy) {
	const text = JSON.stringify({ v: 1, r: b.ref, s: b.status, u: b.room === 'vip' ? 'vip' + b.beds : b.unit, f: b.from, t: b.to, a: b.adults, k: b.babies, m: b.total, n: b.name, p: b.phone, e: b.email, c: b.status === 'cho' ? coc : '', x: b.status === 'huy' ? '' : huy, g: (b.note + (b.coupon ? `\nMã giảm giá ${b.coupon}: -${vnd(b.discount)}` : '')).trim() });
	const raw = btoa(String.fromCharCode(...new TextEncoder().encode(text)));
	return 'VBYDATA:' + raw.replace(/.{64}/g, '$&\n') + '\n:END';
}
async function send(env, m) {
	if (!env.EMAIL) return false;
	try { await env.EMAIL.send({ from: FROM, ...m }); return true; } catch (e) { console.error('Chưa gửi được thư:', e.code || '', e.message); return false; }
}
const row = (k, v, bold) => `<tr><td style="padding: 11px 16px 11px 0; border-top: 1px solid #C9DAD7; color: #41595E; vertical-align: top">${esc(k)}</td><td style="padding: 11px 0; border-top: 1px solid #C9DAD7; text-align: right; font-weight: ${bold ? 700 : 500}">${br(v)}</td></tr>`;
const button = (url, label, solid) => `<a href="${esc(url)}" style="display: inline-block; margin: 0 8px 8px 0; padding: 13px 20px; border-radius: 4px; border: 1px solid #17616A; background: ${solid ? '#17616A; color: #ffffff' : '#ffffff; color: #17616A'}; font-weight: 600; text-decoration: none">${esc(label)}</a>`;

/** Báo cho chủ nhà: đơn mới, đã cọc hoặc đã hủy. */
export async function mailOwner(env, origin, raw, warnings = []) {
	const b = view(raw), label = { cho: 'Đơn mới', coc: 'Đã cọc', huy: 'Đã hủy' }[b.status];
	const [coc, huy] = await Promise.all([actionUrl(env, origin, b, 'coc'), actionUrl(env, origin, b, 'huy')]);
	const rows = [['Nhận phòng', dmy(b.from) + ', từ 14:00'], ['Trả phòng', dmy(b.to) + ', trước 12:00'], ['Số đêm', String(b.nights)], ['Số khách', b.guests], ['Phòng xếp cho khách', UNITS[b.unit]], ['Email khách', b.email || 'Không có'], ['Yêu cầu đặc biệt', b.note || 'Không có'], ['Giá phòng', vnd(b.subtotal)]];
	if (b.coupon) rows.push(['Mã giảm giá ' + b.coupon, '−' + vnd(b.discount)]);
	rows.push(['Tổng tiền', vnd(b.total), true], ['Cọc 50%', vnd(b.total / 2), true]);
	const foot = { cho: 'Đơn đang chờ xác nhận, phòng chưa bị khóa. Khi khách đã cọc, chị bấm "Khách đã cọc, giữ phòng" để web khóa ngày.' + (b.email ? ' Trả lời thư này là trả lời thẳng cho khách.' : ''), coc: 'Web đã khóa những ngày này. Chị kiểm tra Airbnb, Booking.com và Agoda đã đóng ngày tương ứng.', huy: 'Đơn đã hủy, web mở lại những ngày này.' }[b.status];
	const data = appData(b, coc, huy);
	const html = `<div style="max-width: 600px; margin: 0 auto; font-family: Arial, sans-serif; font-size: 16px; line-height: 1.55; color: #17353A; background: #ffffff"><div style="padding: 22px 28px; background: #0C3B44; color: #ffffff"><div style="font-size: 14px; color: #CFE3E1">${label} ${b.ref}</div><div style="margin-top: 4px; font-size: 24px; font-weight: 700; line-height: 1.3">${esc(b.room_name)}</div></div><div style="padding: 24px 28px 28px">`
		+ `<p style="margin: 0 0 4px; font-size: 20px; font-weight: 700">${esc(b.name)}</p><p style="margin: 0 0 18px; font-size: 18px">${esc(b.phone)}</p>`
		+ `<div>${button('tel:' + b.phone, 'Gọi khách')}${button('https://zalo.me/' + b.phone.replace('+', ''), 'Mở Zalo')}${button('https://wa.me/' + b.phone.replace(/^0/, '84').replace('+', ''), 'Mở WhatsApp')}</div>`
		+ (b.status === 'cho' ? `<div style="margin-top: 6px">${button(coc, 'Khách đã cọc, giữ phòng', true)}${button(huy, 'Hủy đơn')}</div>` : '')
		+ warnings.map((w) => `<p style="margin: 10px 0 0; padding: 12px 16px; background: #FBEFD6">${esc(w)}</p>`).join('')
		+ `<table style="width: 100%; margin-top: 18px; border-collapse: collapse; font-size: 16px">${rows.map((r) => row(...r)).join('')}</table><p style="margin: 20px 0 0; font-size: 15px; color: #41595E">${esc(foot)}</p>`
		+ `<p style="margin: 24px 0 0; font-size: 11px; line-height: 1.4; color: #6B8286; word-break: break-all">Mã cho app Lịch phòng, chị không cần đọc.<br>${br(data)}</p></div></div>`;
	const text = `${label} ${b.ref}\n${b.room_name}\n${b.name}, ${b.phone}\n\n${warnings.map((w) => w + '\n').join('')}${rows.map((r) => `${r[0]}: ${r[1]}`).join('\n')}\n\n${foot}\n\n${data}\n`;
	const ok = await send(env, { to: OWNER, subject: `[VBY-WEB] ${label} ${b.ref}: ${b.room_name}, ${dmy(b.from)} – ${dmy(b.to)}, ${b.name.replace(/\s+/g, ' ')}`, html, text, ...(b.email ? { replyTo: b.email } : {}) });
	await env.DB.prepare('UPDATE don SET mail = ? WHERE id = ?').bind(ok ? 'ok' : 'loi', b.id).run();
	return ok;
}

/** Thư xác nhận cho khách. Cloudflare gói miễn phí không cho gửi tới người ngoài, nên trang Quản lý luôn có sẵn tin nhắn để gửi Zalo. */
export async function mailGuest(env, raw) {
	const b = view(raw);
	if (!isEmail(b.email)) return;
	const en = b.lang === 'en', head = en ? 'Your room at Vinh Binh Yen is confirmed' : 'Vịnh Bình Yên đã giữ phòng cho bạn';
	const room = en ? { single: 'Single Room (1.6m bed)', vip: `VIP Room, ${b.beds} bed${b.beds === 2 ? 's' : ''}`, dorm: 'Dorm (4 beds, 2 toilets)' }[b.room] : b.room_name;
	const rows = en ? [['Reference', b.ref], ['Room', room], ['Check-in', dmy(b.from) + ', from 14:00'], ['Check-out', dmy(b.to) + ', before 12:00'], ['Total', vnd(b.total), true]] : [['Mã đơn', b.ref], ['Phòng', room], ['Nhận phòng', dmy(b.from) + ', từ 14:00'], ['Trả phòng', dmy(b.to) + ', trước 12:00'], ['Tổng tiền', vnd(b.total), true]];
	const end = en ? `We have received your deposit. Vinh Hoa Hamlet, Song Cau Ward, Dak Lak Province, Vietnam. Call, Zalo or WhatsApp: +84 ${PHONE.slice(1)}.` : `Tụi mình đã nhận tiền cọc. Địa chỉ: Thôn Vịnh Hòa, phường Sông Cầu, tỉnh Đắk Lắk. Gọi, Zalo hoặc WhatsApp: ${PHONE}.`;
	const html = `<div style="max-width: 600px; margin: 0 auto; font-family: Arial, sans-serif; font-size: 16px; line-height: 1.55; color: #17353A"><div style="padding: 24px 28px; background: #0C3B44; color: #ffffff; font-size: 24px; font-weight: 700; line-height: 1.3">${head}</div><div style="padding: 24px 28px"><table style="width: 100%; border-collapse: collapse">${rows.map((r) => row(...r)).join('')}</table><p style="margin: 20px 0 0">${esc(end)}</p></div></div>`;
	const ok = await send(env, { to: b.email, subject: `${head} (${b.ref})`, html, text: `${head}\n\n${rows.map((r) => `${r[0]}: ${r[1]}`).join('\n')}\n\n${end}\n`, replyTo: OWNER });
	await env.DB.prepare('UPDATE don SET guest_mail = ? WHERE id = ?').bind(ok ? 'ok' : 'loi', b.id).run();
}
export const mailTest = (env) => send(env, { to: OWNER, subject: 'Thư thử từ website Vịnh Bình Yên', html: '<p>Website gửi được email tới địa chỉ này.</p>', text: 'Website gửi được email tới địa chỉ này.' });
