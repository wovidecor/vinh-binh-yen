// Dữ liệu chung: phòng, ngày, tiền, cài đặt và cơ sở dữ liệu.
import SITE from '../noi-dung.json' with { type: 'json' };

export { SITE };
export const OWNER = 'giangqn2002@gmail.com';
export const ROOMS = {
	single: { name: 'Phòng Đơn 1 Giường 1m6', units: ['don3', 'don1', 'don2'], adults: 2, babies: 1 },
	vip: { name: 'Phòng VIP', units: ['vip'], adults: 4, babies: 1 },
	dorm: { name: 'Phòng Dorm 4 Giường 2 Toilet', units: ['dorm'], adults: 4, babies: 2 },
};
export const UNITS = { don1: 'Phòng đơn 1', don2: 'Phòng đơn 2', don3: 'Phòng đơn 3', vip: 'Phòng VIP', dorm: 'Phòng Dorm' };

/** Mã phòng -> các phòng thật bị khóa. */
export function unitsOf(code) {
	const c = String(code || '').trim().toLowerCase();
	if (c === 'can') return Object.keys(UNITS);
	if (c === 'vip1' || c === 'vip2') return ['vip'];
	return Object.hasOwn(UNITS, c) ? [c] : [];
}

export const now = () => Math.floor(Date.now() / 1000);
export const today = () => new Date(Date.now() + 7 * 36e5).toISOString().slice(0, 10);
export const isDate = (s) => typeof s === 'string' && /^\d{4}-\d\d-\d\d$/.test(s) && !Number.isNaN(Date.parse(s)) && new Date(s).toISOString().slice(0, 10) === s;
export const addDays = (d, n) => new Date(Date.parse(d) + n * 864e5).toISOString().slice(0, 10);
export const nights = (a, b) => Math.round((Date.parse(b) - Date.parse(a)) / 864e5);
export const dmy = (d) => d.split('-').reverse().join('/');
export const vnd = (n) => String(Math.round(n)).replace(/\B(?=(\d{3})+$)/g, '.') + '₫';

/** Tổng tiền phòng. Cuối tuần là đêm thứ 6, thứ 7 và chủ nhật. */
export function cost(room, beds, from, to) {
	const p = SITE.gia[room === 'vip' ? 'vip' + (beds === 2 ? 2 : 1) : room];
	let sum = 0;
	for (let d = from; d < to; d = addDays(d, 1)) sum += [0, 5, 6].includes(new Date(d).getUTCDay()) ? p.end : p.day;
	return sum;
}

/** 0987..., +84987..., 84987... thành 0987...; số nước ngoài giữ dấu +. Sai thì trả về chuỗi rỗng. */
export function cleanPhone(s) {
	let x = String(s || '').replace(/[\s.\-()]/g, '');
	if (/^(\+84|84)\d{9}$/.test(x)) x = '0' + x.replace(/^\+?84/, '');
	if (/^(\d)\1+$/.test(x.replace('+', '').slice(1))) return '';
	return /^0[35789]\d{8}$/.test(x) || /^\+(?!84)[1-9]\d{7,14}$/.test(x) ? x : '';
}
export const isEmail = (s) => typeof s === 'string' && s.length <= 120 && /^[^\s@<>"(),;:\\[\]]+@[a-z0-9-]+(\.[a-z0-9-]+)+$/i.test(s);

/* ---------- Cơ sở dữ liệu ---------- */
const SCHEMA = [
	`CREATE TABLE IF NOT EXISTS don (id INTEGER PRIMARY KEY AUTOINCREMENT, ref TEXT NOT NULL UNIQUE, status TEXT NOT NULL, room TEXT NOT NULL, beds INTEGER NOT NULL, unit TEXT NOT NULL, "from" TEXT NOT NULL, "to" TEXT NOT NULL, adults INTEGER NOT NULL, babies INTEGER NOT NULL, name TEXT NOT NULL, phone TEXT NOT NULL, email TEXT NOT NULL, note TEXT NOT NULL, coupon TEXT NOT NULL, subtotal INTEGER NOT NULL, discount INTEGER NOT NULL, total INTEGER NOT NULL, lang TEXT NOT NULL, mail TEXT NOT NULL DEFAULT '', guest_mail TEXT NOT NULL DEFAULT '', at INTEGER NOT NULL)`,
	'CREATE INDEX IF NOT EXISTS don_status ON don (status, "to")',
	'CREATE INDEX IF NOT EXISTS don_at ON don (at)',
	'CREATE TABLE IF NOT EXISTS cai_dat (k TEXT PRIMARY KEY, v TEXT NOT NULL)',
	'CREATE TABLE IF NOT EXISTS dem (k TEXT NOT NULL, at INTEGER NOT NULL)',
	'CREATE INDEX IF NOT EXISTS dem_k ON dem (k, at)',
	'CREATE TABLE IF NOT EXISTS da_dung (k TEXT PRIMARY KEY, at INTEGER NOT NULL)',
];
let ready;
export function openDb(env) {
	ready ??= env.DB.batch(SCHEMA.map((s) => env.DB.prepare(s))).catch((e) => { ready = undefined; throw e; });
	return ready;
}
export async function getOpts(env, ...keys) {
	const { results } = await env.DB.prepare(`SELECT k, v FROM cai_dat WHERE k IN (${keys.map(() => '?').join(',')})`).bind(...keys).all();
	return Object.fromEntries(results.map((r) => [r.k, JSON.parse(r.v)]));
}
export const setOpt = (env, k, v) => env.DB.prepare('INSERT INTO cai_dat (k, v) VALUES (?1, ?2) ON CONFLICT (k) DO UPDATE SET v = ?2').bind(k, JSON.stringify(v)).run();

/** Ghi một lần và cho biết trong khoảng thời gian qua đã có bao nhiêu lần, tính cả lần này. */
export async function hit(env, key, seconds) {
	const r = await env.DB.batch([
		env.DB.prepare('INSERT INTO dem (k, at) VALUES (?, ?)').bind(key, now()),
		env.DB.prepare('SELECT COUNT(*) AS n FROM dem WHERE k = ? AND at > ?').bind(key, now() - seconds),
	]);
	return r[1].results[0].n;
}

/* ---------- Chữ ký ---------- */
// Khóa ký tự tạo ở lần chạy đầu, chỉ nằm trong cơ sở dữ liệu, không có trong kho code.
let keyBox;
async function key(env) {
	keyBox ??= (async () => {
		const raw = [...crypto.getRandomValues(new Uint8Array(32))].map((b) => b.toString(16).padStart(2, '0')).join('');
		await env.DB.prepare("INSERT INTO cai_dat (k, v) VALUES ('khoa', ?) ON CONFLICT (k) DO NOTHING").bind(JSON.stringify(raw)).run();
		const { khoa } = await getOpts(env, 'khoa');
		return crypto.subtle.importKey('raw', new TextEncoder().encode(khoa), { name: 'HMAC', hash: 'SHA-256' }, false, ['sign']);
	})().catch((e) => { keyBox = undefined; throw e; });
	return keyBox;
}
export async function sign(env, text) {
	const s = await crypto.subtle.sign('HMAC', await key(env), new TextEncoder().encode(text));
	return [...new Uint8Array(s)].map((b) => b.toString(16).padStart(2, '0')).join('').slice(0, 40);
}
export function same(a, b) {
	const x = new TextEncoder().encode(String(a)), y = new TextEncoder().encode(String(b));
	if (x.length !== y.length) return false;
	let d = 0;
	for (let i = 0; i < x.length; i++) d |= x[i] ^ y[i];
	return d === 0;
}
