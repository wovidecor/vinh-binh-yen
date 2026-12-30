// Máy chủ nhỏ của web, chạy trên Cloudflare Workers. Trang HTML và ảnh do Cloudflare trả thẳng, không qua đây.
import { SITE, UNITS, getOpts, hit, isDate, nights, now, openDb, same, setOpt, sign, unitsOf, vnd, dmy } from './du-lieu.js';
import { busy, ics, icsUrl, refresh } from './lich.js';
import { challenge, coupon, create, setStatus } from './don.js';
import { esc, mailOwner, mailTest, view } from './thu.js';

const json = (body, status = 200, more = {}) => Response.json(body, { status, headers: { 'Cache-Control': 'no-store', 'X-Robots-Tag': 'noindex', ...more } });
async function readJson(req) {
	if (!(req.headers.get('Content-Type') || '').startsWith('application/json')) return null;
	const t = await req.text();
	if (t.length > 60000) return null;
	try { return JSON.parse(t); } catch (e) { return null; }
}

/* ---------- Trang mở từ nút trong email ---------- */
// Mở ra chỉ xem, phải bấm nút mới đổi trạng thái, nên chương trình quét email không thể tự đổi.
async function orderPage(req, env, ctx, url) {
	const id = Number(url.searchParams.get('so')), act = url.searchParams.get('viec'), k = url.searchParams.get('k') || '';
	const page = (body, status = 200) => new Response(`<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Đơn đặt phòng</title><style>body{margin:0;background:#F3F8F6;color:#17353A;font:17px/1.6 system-ui,sans-serif}main{max-width:520px;margin:0 auto;padding:32px 20px}h1{font-size:26px;line-height:1.25;margin:0 0 6px}p{margin:0 0 10px}.m{padding:14px 16px;border-radius:6px;background:#D3EAE6;font-weight:600}.m.x{background:#FBEFD6}.b{width:100%;min-height:56px;margin-top:14px;border:0;border-radius:6px;background:#17616A;color:#fff;font:600 17px system-ui,sans-serif;cursor:pointer}.b.x{background:#A3341F}</style></head><body><main>${body}</main></body></html>`, { status, headers: { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store', 'X-Robots-Tag': 'noindex', 'Referrer-Policy': 'no-referrer', 'Content-Security-Policy': "default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'" } });
	let b = Number.isInteger(id) && ['coc', 'huy'].includes(act) ? await env.DB.prepare('SELECT * FROM don WHERE id = ?').bind(id).first() : null;
	if (!b || !same(k, await sign(env, `don-${id}-${act}-${b.ref}`))) return page('<h1>Đường dẫn này không đúng</h1><p>Đơn có thể đã bị xóa. Chị mở lại từ email mới nhất nhé.</p>', 404);
	let msg = '', bad = false;
	if (req.method === 'POST') {
		const e = await setStatus(env, ctx, url.origin, id, act);
		bad = !!e; msg = e || (act === 'coc' ? 'Đã giữ phòng. Web đã khóa những ngày này.' : 'Đã hủy đơn.');
		b = await env.DB.prepare('SELECT * FROM don WHERE id = ?').bind(id).first();
	}
	const v = view(b), name = { cho: 'Chờ xác nhận', coc: 'Đã cọc', huy: 'Đã hủy' }[b.status];
	return page(`<p>${b.ref}, ${name}</p><h1>${esc(b.name)}</h1><p>${esc(v.room_name)} (${UNITS[b.unit]})<br>${dmy(b.from)} – ${dmy(b.to)}, ${v.guests}<br>Tổng ${vnd(b.total)}, cọc 50% là ${vnd(b.total / 2)}</p>`
		+ (msg ? `<p class="m${bad ? ' x' : ''}" role="status">${esc(msg)}</p>` : b.status === act ? `<p class="m">Đơn này đã ở trạng thái "${name}".</p>` : `<form method="post"><button class="b${act === 'huy' ? ' x' : ''}">${act === 'coc' ? 'Khách đã cọc, giữ phòng' : 'Hủy đơn này'}</button></form>`));
}

/* ---------- Trang Quản lý ---------- */
const DAYS = 30;
const session = async (env, exp) => `${exp}.${await sign(env, `vao|${exp}|${await sign(env, 'mk|' + env.MAT_KHAU)}`)}`; // Đổi mật khẩu là mọi máy phải đăng nhập lại.
async function signedIn(req, env) {
	const c = ((req.headers.get('Cookie') || '').match(/(?:^|;\s*)vby=([^;]+)/) || [])[1];
	const exp = Number((c || '').split('.')[0]);
	return !!c && exp > now() && same(c, await session(env, exp));
}
const list = (x) => (Array.isArray(x) ? x.slice(0, 60) : []);
const text = (s, n = 80) => String(s ?? '').replace(/[\u0000-\u001f]/g, ' ').trim().slice(0, n);
const int = (v, min, max) => Math.min(max, Math.max(min, Math.round(Number(v)) || 0));

async function admin(req, env, ctx, url, path) {
	if (!env.MAT_KHAU || env.MAT_KHAU.length < 10) return json({ error: 'chua-dat' }, 503);
	if (req.method !== 'GET' && req.headers.get('Origin') !== url.origin) return json({ error: 'origin' }, 403);
	const cookie = (v, age) => ({ 'Set-Cookie': `vby=${v}; Path=/; HttpOnly; SameSite=Strict; Max-Age=${age}${url.protocol === 'https:' ? '; Secure' : ''}` });
	if (path === 'vao' && req.method === 'POST') {
		const d = await readJson(req);
		const ip = 'vao-' + (await sign(env, 'ip|' + (req.headers.get('CF-Connecting-IP') || ''))).slice(0, 20);
		if ((await hit(env, ip, 900)) > 8 || (await hit(env, 'vao', 900)) > 60) return json({ error: 'cho' }, 429);
		if (!same(await sign(env, 'mk|' + String(d?.mk ?? '')), await sign(env, 'mk|' + env.MAT_KHAU))) return json({ error: 'sai' }, 401);
		return json({ ok: true }, 200, cookie(await session(env, now() + DAYS * 86400), DAYS * 86400));
	}
	if (path === 'ra' && req.method === 'POST') return json({ ok: true }, 200, cookie('', 0));
	if (!(await signedIn(req, env))) return json({ error: 'vao' }, 401);

	if (path === 'tat-ca' && req.method === 'GET') {
		const [o, don, uses, cal] = await Promise.all([
			getOpts(env, 'lich', 'khoa_ngay', 'ma', 'turnstile'),
			env.DB.prepare("SELECT * FROM don ORDER BY status = 'cho' DESC, id DESC LIMIT 300").all(),
			env.DB.prepare("SELECT coupon, COUNT(*) AS n FROM don WHERE coupon != '' AND status != 'huy' GROUP BY coupon").all(),
			busy(env),
		]);
		const xuat = await Promise.all([...Object.entries(UNITS), ['can', 'Nguyên căn']].map(async ([u, name]) => ({ name, url: await icsUrl(env, url.origin, u) })));
		return json({ don: don.results.map(view), lich: o.lich || [], khoa_ngay: o.khoa_ngay || [], ma: (o.ma || []).map((m) => ({ ...m, uses: uses.results.find((u) => u.coupon === m.code)?.n || 0 })), turnstile: { site: o.turnstile?.site || '', co: !!o.turnstile?.secret }, xuat, phong: UNITS, doc: { at: cal.at, bad: cal.bad } });
	}
	if (req.method !== 'POST') return json({ error: 'khong-co' }, 404);
	const d = await readJson(req);
	if (!d) return json({ error: 'du-lieu' }, 400);
	if (path === 'don') {
		if (!Number.isInteger(d.id) || !['coc', 'huy'].includes(d.viec)) return json({ error: 'du-lieu' }, 400);
		const e = await setStatus(env, ctx, url.origin, d.id, d.viec);
		return json(e ? { error: e } : { ok: true }, e ? 409 : 200);
	}
	if (path === 'ma') {
		const seen = new Set();
		const rows = list(d.rows).map((r) => ({ code: text(r.code, 24).toUpperCase().replace(/[^A-Z0-9_-]/g, ''), type: r.type === 'amount' ? 'amount' : 'percent', value: r.type === 'amount' ? int(r.value, 0, 1e8) : int(r.value, 0, 100), from: isDate(r.from) ? r.from : '', to: isDate(r.to) ? r.to : '', min: int(r.min, 1, 30), max: int(r.max, 0, 1e5), on: r.on ? 1 : 0 })).filter((r) => r.code && r.value > 0 && !seen.has(r.code) && seen.add(r.code));
		await setOpt(env, 'ma', rows);
		return json({ ok: true, n: rows.length });
	}
	if (path === 'lich') {
		const rows = list(d.rows).map((r) => ({ url: text(r.url, 600).replace(/^webcal:/i, 'https:'), room: text(r.room, 8), name: text(r.name) })).filter((r) => /^https:\/\/[^\s"'<>]+$/.test(r.url) && (r.room === 'app' || unitsOf(r.room).length)).slice(0, 20);
		await setOpt(env, 'lich', rows);
		return json({ ok: true, n: rows.length, bad: (await refresh(env)).bad });
	}
	if (path === 'khoa-ngay') {
		const rows = list(d.rows).map((r) => ({ room: text(r.room, 8), from: r.from, to: r.to, note: text(r.note) })).filter((r) => unitsOf(r.room).length && isDate(r.from) && isDate(r.to) && r.to > r.from);
		await setOpt(env, 'khoa_ngay', rows);
		return json({ ok: true, n: rows.length });
	}
	if (path === 'turnstile') {
		const site = text(d.site, 100), old = (await getOpts(env, 'turnstile')).turnstile;
		await setOpt(env, 'turnstile', site ? { site, secret: text(d.secret, 200) || old?.secret || '' } : {});
		return json({ ok: true });
	}
	if (path === 'thu-thu') return json({ ok: await mailTest(env) });
	return json({ error: 'khong-co' }, 404);
}

export default {
	async fetch(req, env, ctx) {
		const url = new URL(req.url), path = url.pathname;
		try {
			await openDb(env);
			if (path.startsWith('/api/quan-ly/')) return await admin(req, env, ctx, url, path.slice(13));
			if (path === '/don' && ['GET', 'POST'].includes(req.method)) return await orderPage(req, env, ctx, url);
			if (path === '/api/booking' && req.method === 'POST') {
				const r = await create(env, ctx, url.origin, req.headers.get('CF-Connecting-IP') || '', await readJson(req));
				return json(r.body, r.status);
			}
			if (req.method === 'GET') {
				if (path === '/api/busy') {
					const [b, { turnstile }] = await Promise.all([busy(env), getOpts(env, 'turnstile')]);
					return json({ busy: b.busy, stale: b.bad.length > 0, at: b.at * 1000, siteKey: turnstile?.site && turnstile?.secret ? turnstile.site : '' });
				}
				if (path === '/api/challenge') return json(await challenge(env));
				if (path === '/api/coupon') {
					const a = url.searchParams.get('a'), b = url.searchParams.get('b');
					if (!isDate(a) || !isDate(b) || b <= a) return json({ ok: false, error: 'dates' });
					if ((await hit(env, 'ma-' + (await sign(env, 'ip|' + (req.headers.get('CF-Connecting-IP') || ''))).slice(0, 20), 3600)) > 40) return json({ ok: false, error: 'server' }, 429);
					return json(await coupon(env, url.searchParams.get('code'), nights(a, b)));
				}
				const cal = path.match(/^\/lich\/(\w+)\.ics$/);
				if (cal && (cal[1] === 'can' || Object.hasOwn(UNITS, cal[1])) && same(url.searchParams.get('k') || '', await sign(env, 'ics-' + cal[1]))) return await ics(env, cal[1]);
			}
			return json({ ok: false, error: 'khong-co' }, 404);
		} catch (e) {
			console.error(path, e.stack || e);
			return json({ ok: false, error: 'server' }, 500);
		}
	},
	/** 15 phút một lần: đọc lại lịch các kênh, gửi lại thư báo đơn bị lỗi, dọn số liệu đếm cũ. */
	async scheduled(event, env, ctx) {
		await openDb(env);
		await refresh(env);
		const { results } = await env.DB.prepare("SELECT * FROM don WHERE (mail = 'loi' OR (mail = '' AND at < ?1)) AND at > ?2 ORDER BY id LIMIT 3").bind(now() - 300, now() - 3 * 86400).all();
		for (const b of results) await mailOwner(env, SITE.diaChiWeb, b);
		await env.DB.batch([env.DB.prepare('DELETE FROM dem WHERE at < ?').bind(now() - 7200), env.DB.prepare('DELETE FROM da_dung WHERE at < ?').bind(now() - 7200)]);
	},
};
