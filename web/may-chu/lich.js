// Lịch trống: gộp đơn web đã cọc, ngày tự khóa và lịch iCal của các kênh.
import { UNITS, addDays, getOpts, isDate, now, setOpt, sign, today, unitsOf } from './du-lieu.js';

/** Đọc nội dung .ics thành danh sách { from, to, title }. */
export function parseIcs(text) {
	const out = [];
	for (const ev of text.replace(/\r?\n[ \t]/g, '').split('BEGIN:VEVENT').slice(1)) {
		const a = ev.match(/^DTSTART[^:\r\n]*:(\d{4})(\d{2})(\d{2})/mi), b = ev.match(/^DTEND[^:\r\n]*:(\d{4})(\d{2})(\d{2})/mi);
		if (!a || /^STATUS:CANCELLED/mi.test(ev)) continue;
		const from = `${a[1]}-${a[2]}-${a[3]}`;
		let to = b ? `${b[1]}-${b[2]}-${b[3]}` : '';
		if (!isDate(from)) continue;
		if (!isDate(to) || to <= from) to = addDays(from, 1);
		out.push({ from, to, title: (ev.match(/^SUMMARY[^:\r\n]*:([^\r\n]*)/mi) || ['', ''])[1].trim() });
	}
	return out;
}

/** Tải lại mọi lịch kênh. Kênh lỗi thì giữ bản đọc được gần nhất và đánh dấu. */
export async function refresh(env) {
	const { lich = [], kho_lich: old } = await getOpts(env, 'lich', 'kho_lich');
	const day = today(), feeds = {}, bad = [];
	await Promise.all(lich.map(async (row) => {
		const id = row.room + '|' + row.url;
		let text = '';
		try {
			const r = await fetch(row.url, { headers: { 'User-Agent': 'VinhBinhYen-Calendar/1.0' }, signal: AbortSignal.timeout(8000) });
			if (r.ok) text = await r.text();
		} catch (e) { /* coi như kênh lỗi */ }
		if (!text.includes('BEGIN:VCALENDAR')) {
			bad.push(row.name || UNITS[row.room] || row.room);
			if (old?.feeds?.[id]) feeds[id] = old.feeds[id];
			return;
		}
		feeds[id] = parseIcs(text).filter((e) => e.to > day).flatMap((e) => {
			// Lịch do app Lịch phòng ghi: mã phòng nằm trong tiêu đề, dạng [VBY-BUSY:don1].
			const code = row.room === 'app' ? (e.title.match(/\[VBY-BUSY:(\w+)\]/) || [])[1] : row.room;
			return unitsOf(code).map((u) => [u, e.from, e.to]);
		});
	}));
	const box = { at: now(), feeds, bad: [...new Set(bad)] };
	await setOpt(env, 'kho_lich', box);
	return box;
}

/** Các khoảng bận, chỉ gồm mã phòng và ngày. Không có tên khách. */
export async function busy(env, force = false) {
	const day = today();
	const [{ lich = [], khoa_ngay = [], kho_lich }, web] = await Promise.all([
		getOpts(env, 'lich', 'khoa_ngay', 'kho_lich'),
		env.DB.prepare(`SELECT unit, "from", "to" FROM don WHERE status = 'coc' AND "to" > ?`).bind(day).all(),
	]);
	let box = { at: now(), feeds: {}, bad: [] };
	if (lich.length) {
		const age = now() - (kho_lich?.at || 0);
		box = (force ? age > 45 : age > 1200) ? await refresh(env) : kho_lich;
	}
	const list = [
		...Object.values(box.feeds).flat(),
		...khoa_ngay.flatMap((b) => unitsOf(b.room).map((u) => [u, b.from, b.to])),
		...web.results.map((r) => [r.unit, r.from, r.to]),
	].filter((b) => b[2] > day);
	return { busy: [...new Map(list.map((b) => [b.join(), b])).values()], bad: box.bad, at: box.at };
}
export const taken = (list, unit, from, to) => list.some((b) => b[0] === unit && b[1] < to && from < b[2]);

/** Lịch .ics để Airbnb, Booking.com, Agoda tự đóng ngày khi web có đơn đã cọc. */
export const icsUrl = async (env, origin, unit) => `${origin}/lich/${unit}.ics?k=${await sign(env, 'ics-' + unit)}`;
export async function ics(env, unit) {
	const units = unitsOf(unit);
	const { results } = await env.DB.prepare(`SELECT unit, "from", "to" FROM don WHERE status = 'coc' AND "to" > ?`).bind(today()).all();
	const stamp = new Date().toISOString().replace(/[-:]|\.\d+/g, '');
	const lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Vinh Binh Yen//Dat phong//VI', 'CALSCALE:GREGORIAN'];
	for (const r of results) if (units.includes(r.unit)) lines.push('BEGIN:VEVENT', `UID:${r.unit}-${r.from}-${r.to}@vinhbinhyen.com`, 'DTSTAMP:' + stamp, 'DTSTART;VALUE=DATE:' + r.from.replaceAll('-', ''), 'DTEND;VALUE=DATE:' + r.to.replaceAll('-', ''), 'SUMMARY:Reserved (website)', 'END:VEVENT');
	return new Response([...lines, 'END:VCALENDAR', ''].join('\r\n'), { headers: { 'Content-Type': 'text/calendar; charset=utf-8', 'Cache-Control': 'no-store' } });
}
