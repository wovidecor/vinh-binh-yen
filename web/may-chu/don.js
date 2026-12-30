// Đơn đặt phòng: xác minh người thật, mã giảm giá, nhận đơn, đổi trạng thái.
import { ROOMS, addDays, cleanPhone, cost, getOpts, hit, isDate, isEmail, nights, now, same, sign, today } from './du-lieu.js';
import { busy, taken } from './lich.js';
import { mailGuest, mailOwner } from './thu.js';

const MAX_PHONE = 3;  // Số đơn tối đa một số điện thoại gửi trong ngày.
const MAX_IP = 6;     // Số lần gửi tối đa từ một mạng trong một giờ.
const MAX_DAY = 40;   // Tổng số đơn web nhận trong ngày.
const err = (error, status = 400) => ({ status, body: { ok: false, error } });

/* ---------- Xác minh người thật ---------- */
const random = (n, chars) => [...crypto.getRandomValues(new Uint8Array(n))].map((b) => chars[b % chars.length]).join('');
export async function challenge(env) {
	const order = [0, 1, 2, 3].map((i) => [crypto.getRandomValues(new Uint32Array(1))[0], i]).sort((a, b) => a[0] - b[0]).map((x) => x[1]);
	const ask = Number(random(1, '0123')), nonce = random(16, 'abcdefghijklmnopqrstuvwxyz012345'), at = now();
	return { id: `${nonce}.${at}.${await sign(env, `hinh|${nonce}|${at}|${ask}`)}`, ask, order };
}
async function human(env, d) {
	const { turnstile } = await getOpts(env, 'turnstile');
	if (turnstile?.site && turnstile?.secret) {
		if (typeof d.token !== 'string' || !d.token) return false;
		try {
			const r = await fetch('https://challenges.cloudflare.com/turnstile/v0/siteverify', { method: 'POST', body: new URLSearchParams({ secret: turnstile.secret, response: d.token }), signal: AbortSignal.timeout(8000) });
			return (await r.json()).success === true;
		} catch (e) { return false; }
	}
	const [nonce, at, sig, more] = String(d.pic || '').split('.'), age = now() - Number(at);
	if (more !== undefined || !/^[a-z0-5]{16}$/.test(nonce) || !/^\d+$/.test(at || '') || age < 2 || age > 1200) return false;
	if (!same(sig, await sign(env, `hinh|${nonce}|${at}|${Number(d.pick)}`))) return false;
	// Mỗi câu chỉ dùng một lần.
	return (await env.DB.prepare('INSERT INTO da_dung (k, at) VALUES (?, ?) ON CONFLICT (k) DO NOTHING').bind(nonce, now()).run()).meta.changes === 1;
}

/* ---------- Mã giảm giá ---------- */
export async function coupon(env, code, n) {
	const c = String(code || '').trim().toUpperCase(), { ma = [] } = await getOpts(env, 'ma'), x = c && ma.find((m) => m.code === c && m.on);
	if (!x) return { ok: false, error: 'notfound' };
	if ((x.from && x.from > today()) || (x.to && x.to < today())) return { ok: false, error: 'expired' };
	if (n < x.min) return { ok: false, error: 'min', min: x.min };
	if (x.max > 0 && (await env.DB.prepare("SELECT COUNT(*) AS n FROM don WHERE coupon = ? AND status != 'huy'").bind(c).first()).n >= x.max) return { ok: false, error: 'used' };
	return { ok: true, code: c, type: x.type, value: x.value, min: x.min };
}
const discount = (c, sub) => Math.min(sub, Math.max(0, c.type === 'percent' ? Math.round(sub * Math.min(100, c.value) / 100 / 1000) * 1000 : c.value));

/* ---------- Nhận đơn ---------- */
function check(d) {
	if (!d || typeof d !== 'object' || d.website) return 'invalid'; // Ô ẩn "website": người thật không thấy, máy mới điền.
	if (typeof d.room !== 'string' || !Object.hasOwn(ROOMS, d.room) || !isDate(d.checkin) || !isDate(d.checkout)) return 'invalid';
	const n = nights(d.checkin, d.checkout), r = ROOMS[d.room];
	if (d.checkin < today() || n < 1 || n > 30 || d.checkin > addDays(today(), 400)) return 'dates';
	if (d.room === 'vip' && ![1, 2].includes(d.beds)) return 'invalid';
	const max = d.room === 'vip' && d.beds === 1 ? 2 : r.adults, babies = d.babies ?? 0;
	if (!Number.isInteger(d.guests) || d.guests < 1 || d.guests > max || !Number.isInteger(babies) || babies < 0 || babies > r.babies) return 'invalid';
	for (const k of ['name', 'phone', 'note', 'email', 'coupon']) if (d[k] !== undefined && typeof d[k] !== 'string') return 'invalid';
	const name = (d.name || '').trim();
	if (name.length < 2 || name.length > 80) return 'name';
	if (!cleanPhone(d.phone)) return 'phone';
	if (d.email && !isEmail(d.email.trim())) return 'mail';
	return (d.note || '').length > 500 ? 'invalid' : '';
}
const clean = (s, lines) => String(s || '').replace(lines ? /[\u0000-\u0009\u000b-\u001f\u007f]/g : /[\u0000-\u001f\u007f]/g, ' ').trim();

export async function create(env, ctx, origin, ip, d) {
	const bad = check(d);
	if (bad) return err(bad);
	if ((await hit(env, 'ip-' + (await sign(env, 'ip|' + ip)).slice(0, 20), 3600)) > MAX_IP) return err('limit', 429); // Chỉ lưu mã băm, không lưu địa chỉ IP.
	if (!(await human(env, d))) return err('human');
	const phone = cleanPhone(d.phone), since = now() - 86400;
	const count = await env.DB.prepare('SELECT COUNT(*) AS n, COALESCE(SUM(phone = ?), 0) AS mine FROM don WHERE at > ?').bind(phone, since).first();
	if (count.mine >= MAX_PHONE || count.n >= MAX_DAY) return err('limit', 429);

	const cal = await busy(env, true), unit = ROOMS[d.room].units.find((u) => !taken(cal.busy, u, d.checkin, d.checkout));
	if (!unit) return err('full', 409);
	const beds = d.room === 'vip' ? d.beds : 1, sub = cost(d.room, beds, d.checkin, d.checkout);
	let off = 0, code = '';
	if (d.coupon) {
		const c = await coupon(env, d.coupon, nights(d.checkin, d.checkout));
		if (!c.ok) return err('coupon');
		code = c.code; off = discount(c, sub);
	}
	const ref = `VBY-${today().slice(8)}${today().slice(5, 7)}-${random(4, 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789')}`;
	const b = { ref, status: 'cho', room: d.room, beds, unit, from: d.checkin, to: d.checkout, adults: d.guests, babies: d.babies ?? 0, name: clean(d.name), phone, email: (d.email || '').trim(), note: clean(d.note, true), coupon: code, subtotal: sub, discount: off, total: sub - off, lang: d.lang === 'en' ? 'en' : 'vi', at: now() };
	const keys = Object.keys(b);
	b.id = (await env.DB.prepare(`INSERT INTO don (${keys.map((k) => `"${k}"`).join(', ')}) VALUES (${keys.map(() => '?').join(', ')})`).bind(...keys.map((k) => b[k])).run()).meta.last_row_id;

	ctx.waitUntil((async () => {
		const warn = [];
		if (count.mine) warn.push(`Số điện thoại này đã gửi ${count.mine + 1} đơn trong 24 giờ qua.`);
		if (cal.bad.length) warn.push(`Chưa đọc được lịch: ${cal.bad.join(', ')}. Chị kiểm tra kênh này trước khi nhận cọc.`);
		if (await env.DB.prepare(`SELECT 1 FROM don WHERE status = 'cho' AND unit = ? AND "from" < ? AND "to" > ? AND id != ? LIMIT 1`).bind(unit, b.to, b.from, b.id).first()) warn.push('Có đơn web khác đang chờ cho cùng phòng, trùng ngày.');
		await mailOwner(env, origin, b, warn);
	})());
	return { status: 200, body: { ok: true, ref, total: b.total } };
}

/** Đổi trạng thái: coc (đã cọc, khóa phòng) hoặc huy. Trả về chuỗi rỗng khi xong, hoặc câu giải thích. */
export async function setStatus(env, ctx, origin, id, status) {
	const b = await env.DB.prepare('SELECT * FROM don WHERE id = ?').bind(id).first();
	if (!b) return 'Không tìm thấy đơn này.';
	if (b.status === status) return '';
	if (status === 'coc') {
		const list = (await busy(env, true)).busy;
		// Ưu tiên phòng đã xếp; phòng đó vừa kín thì xếp phòng khác cùng hạng. Câu lệnh ghi tự kiểm lại, nên hai đơn không thể giữ cùng một phòng.
		const units = [b.unit, ...ROOMS[b.room].units.filter((u) => u !== b.unit)].filter((u) => !taken(list, u, b.from, b.to));
		let done = false;
		for (const u of units) {
			const r = await env.DB.prepare(`UPDATE don SET status = 'coc', unit = ?1 WHERE id = ?2 AND status != 'coc' AND NOT EXISTS (SELECT 1 FROM don x WHERE x.status = 'coc' AND x.unit = ?1 AND x."from" < ?4 AND x."to" > ?3)`).bind(u, id, b.from, b.to).run();
			if (r.meta.changes) { done = true; break; }
		}
		if (!done) return 'Phòng này đã có khách khác trong những ngày đó. Chị kiểm tra lịch rồi báo lại cho khách.';
	} else if (!(await env.DB.prepare('UPDATE don SET status = ? WHERE id = ? AND status != ?').bind(status, id, status).run()).meta.changes) return '';
	const next = await env.DB.prepare('SELECT * FROM don WHERE id = ?').bind(id).first();
	ctx.waitUntil((async () => { await mailOwner(env, origin, next); if (status === 'coc') await mailGuest(env, next); })());
	return '';
}
