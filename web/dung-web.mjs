// Dựng web: ghép giá phòng và bài viết vào trang, tạo ảnh nhiều cỡ, ghi ra thư mục public/.
// Chạy: npm run build. Cloudflare tự chạy lệnh này mỗi khi kho code có thay đổi.
import { createHash } from 'node:crypto';
import { cp, mkdir, readFile, readdir, rm, stat, writeFile } from 'node:fs/promises';
import path from 'node:path';
import { marked } from 'marked';
import sharp from 'sharp';

const OUT = 'public', SITE = JSON.parse(await readFile('noi-dung.json', 'utf8'));
const esc = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
const json = (o) => JSON.stringify(o).replace(/</g, '\\u003c').replace(/&/g, '\\u0026');
const vnd = (n) => String(n).replace(/\B(?=(\d{3})+$)/g, '.') + '₫';
const SERIF = "font-family: 'Cormorant Garamond', serif; font-weight: 600";

await rm(OUT, { recursive: true, force: true });
await cp('assets', OUT + '/assets', { recursive: true });

/* ---------- Ảnh ---------- */
// Mỗi ảnh có bản 640, 960 và 1600px dạng WebP; điện thoại chỉ tải bản nhỏ.
async function picture(dir, slug, name) {
	const src = path.join(dir, name), buf = await readFile(src).catch(() => { throw new Error(`Thiếu ảnh ${name} trong bài ${slug}`); });
	const id = createHash('sha1').update(buf).digest('hex').slice(0, 8), base = `/anh/${slug}/${path.parse(name).name}-${id}`;
	const meta = await sharp(buf).rotate().toBuffer({ resolveWithObject: true }).then((r) => r.info), out = [];
	await mkdir(`${OUT}/anh/${slug}`, { recursive: true });
	const full = Math.round(meta.width * Math.min(1, 1600 / Math.max(meta.width, meta.height)));
	for (const w of [...[640, 960].filter((x) => x < full), full]) {
		const r = await sharp(buf).rotate().resize({ width: w }).webp({ quality: 78 }).toFile(`${OUT}${base}-${w}.webp`);
		out.push({ url: `${base}-${w}.webp`, w: r.width, h: r.height });
	}
	const big = out.at(-1), mid = out.find((x) => x.w >= 960) || big;
	return { src: mid.url, big: big.url, w: big.w, h: big.h, set: out.map((x) => `${x.url} ${x.w}w`).join(', ') };
}

/* ---------- Bài viết ---------- */
function parse(text, file) {
	const m = text.replace(/\r/g, '').match(/^---\n([\s\S]*?)\n---\n?([\s\S]*)$/);
	if (!m) throw new Error(`${file}: thiếu phần đầu bài giữa hai dòng ---`);
	const o = {};
	for (const line of m[1].split('\n')) {
		const k = line.indexOf(':');
		if (k > 0) o[line.slice(0, k).trim()] = line.slice(k + 1).trim().replace(/^"(.*)"$/, '$1');
	}
	return { ...o, body: m[2].trim() };
}
async function body(md, dir, slug) {
	const pics = {};
	for (const m of md.matchAll(/!\[[^\]]*\]\(([^)\s]+)/g)) if (!/^https?:/.test(m[1])) pics[m[1]] ??= await picture(dir, slug, m[1]);
	const img = (name, alt, cap, sizes) => {
		const p = pics[name];
		return `<figure><img loading="lazy" decoding="async" src="${p.src}" srcset="${p.set}" sizes="${sizes}" width="${p.w}" height="${p.h}" alt="${esc(alt)}">${cap ? `<figcaption>${esc(cap)}</figcaption>` : ''}</figure>`;
	};
	// Các ảnh viết liền dòng nhau thành một nhóm ảnh.
	const html = md.replace(/(?:^!\[[^\]]*\]\([^)]+\)[ \t]*\n?)+/gm, (block) => {
		const list = [...block.matchAll(/!\[([^\]]*)\]\(([^)\s]+)(?:\s+"([^"]*)")?\)/g)].filter((x) => pics[x[2]]);
		if (!list.length) return block;
		const one = list.length === 1;
		return '\n' + (one ? img(list[0][2], list[0][1], list[0][3], '(max-width: 720px) 100vw, 700px') : `<div class="anh${list.length % 3 === 0 ? ' ba' : ''}">${list.map((x) => img(x[2], x[1], x[3], '(max-width: 720px) 50vw, 490px')).join('')}</div>`) + '\n\n';
	});
	return marked.parse(html);
}
const posts = [];
for (const slug of await readdir('bai-viet')) {
	const dir = path.join('bai-viet', slug);
	if (!(await stat(dir)).isDirectory()) continue;
	if (!/^[a-z0-9-]+$/.test(slug)) throw new Error(`Tên thư mục bài "${slug}" chỉ dùng chữ thường không dấu, số và dấu gạch ngang`);
	const vi = parse(await readFile(dir + '/vi.md', 'utf8'), slug + '/vi.md');
	const en = await readFile(dir + '/en.md', 'utf8').then((t) => parse(t, slug + '/en.md'), () => null);
	if (!vi.title || !vi.cover || Number.isNaN(Date.parse(vi.date))) throw new Error(`${slug}/vi.md: cần đủ title, date và cover`);
	if (en && en.body && !/^[a-z0-9-]+$/.test(en.slug || '')) throw new Error(`${slug}/en.md: thiếu slug`);
	const p = { slug, date: vi.date, host: vi.loai === 'nhat-ky', cover: await picture(dir, slug, vi.cover), vi: { ...vi, url: vi.body ? `/${slug}/` : '' }, en: en && en.title ? { ...en, url: en.body ? `/en/journal/${en.slug}/` : '' } : null };
	for (const l of ['vi', 'en']) if (p[l]) p[l].html = await body(p[l].body, dir, slug);
	posts.push(p);
}
posts.sort((a, b) => Date.parse(b.date) - Date.parse(a.date));

/* ---------- Thẻ bài viết ---------- */
const listOf = (l) => posts.filter((p) => p[l]);
const cat = (p, l) => (p.host ? { vi: 'Nhật ký chủ nhà', en: 'Host’s Journal' } : { vi: 'Cẩm nang quanh Vịnh Hòa', en: 'Local Guide' })[l];
const tag = (p, l, style) => `<p style="${style}; font-size: 14px; font-weight: 500; color: #17616A">${cat(p, l)}${p[l].url ? '' : { vi: ' · sắp đăng', en: ' · coming soon' }[l]}</p>`;
const link = (p, l) => (p[l].url ? `<a href="${p[l].url}" style="color: inherit; text-decoration: none">${esc(p[l].title)}</a>` : esc(p[l].title));
const thumb = (p, l, style, cls = '', first = false, sizes = '(max-width: 720px) 100vw, 600px') => `<img ${first ? 'fetchpriority="high"' : 'loading="lazy"'} decoding="async"${cls ? ` class="${cls}"` : ''} src="${p.cover.src}" srcset="${p.cover.set}" sizes="${sizes}" alt="${esc(p[l].coverAlt || p.vi.coverAlt)}" style="${style}">`;
const when = (p) => (p.host ? 'showHost' : 'showGuide');
const leadFirst = (list) => { const lead = list.find((p) => p.host) || list[0]; return [lead, list.filter((p) => p !== lead)]; };
const PARTS = {
	GRID: (l) => `<div style="margin-top: 48px; display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 310px), 1fr)); gap: 40px 28px">${listOf(l).slice(0, 3).map((p) => `<vb-if data-if="${when(p)}"><article><div style="overflow: hidden; border-radius: 4px; aspect-ratio: 16 / 11">${thumb(p, l, 'width: 100%; height: 100%; object-fit: cover; display: block', 'zoom')}</div>${tag(p, l, 'margin: 18px 0 0')}<h3 style="margin: 6px 0 0; ${SERIF}; font-size: 28px; line-height: 1.22; color: #0C3B44">${link(p, l)}</h3><p style="margin: 10px 0 0; font-size: 15px; color: #41595E">${esc(p[l].excerpt)}</p></article></vb-if>`).join('')}</div>`,
	MOBILE: (l) => {
		const [lead, rest] = leadFirst(listOf(l).slice(0, 3));
		return !lead ? '' : `<article>${thumb(lead, l, 'width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: 4px; display: block')}${tag(lead, l, 'margin: 14px 0 4px')}<h3 style="margin: 0; ${SERIF}; font-size: 28px; line-height: 1.2; color: #0C3B44">${link(lead, l)}</h3></article>${rest.map((p) => `<article style="display: grid; grid-template-columns: 104px 1fr; gap: 16px; align-items: center; padding-top: 16px; margin-top: 16px; border-top: 1px solid #C9DAD7">${thumb(p, l, 'width: 104px; height: 104px; object-fit: cover; border-radius: 4px; display: block', '', false, '104px')}<h3 style="margin: 0; ${SERIF}; font-size: 23px; line-height: 1.2; color: #0C3B44">${link(p, l)}</h3></article>`).join('')}`;
	},
	ARCHIVE: (l) => {
		const [lead, rest] = leadFirst(listOf(l));
		if (!lead) return `<p style="margin-top: 36px">${{ vi: 'Chưa có bài viết nào.', en: 'No posts yet.' }[l]}</p>`;
		const btn = lead[l].url ? `<a class="btn sea" href="${lead[l].url}" style="display: inline-flex; align-items: center; justify-content: center; box-sizing: border-box; min-height: 50px; padding: 0 26px; border-radius: 4px; font-weight: 500; text-decoration: none; background: #17616A; color: #fff">${{ vi: 'Đọc bài viết', en: 'Read the story' }[l]}</a>` : '';
		return `<vb-if data-if="${when(lead)}"><article style="margin-top: 36px; display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 420px), 1fr)); gap: 28px 56px; align-items: center">${thumb(lead, l, 'width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: 4px; display: block')}<div>${tag(lead, l, 'margin: 0')}<h2 style="${SERIF}; line-height: 1.12; color: #0C3B44; text-wrap: balance; margin: 8px 0 14px; font-size: clamp(32px, 3.6vw, 48px)">${link(lead, l)}</h2><p style="margin: 0 0 22px; color: #41595E">${esc(lead[l].excerpt)}</p>${btn}</div></article></vb-if><div style="margin-top: 64px; display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 420px), 1fr)); gap: 40px 28px">${rest.map((p) => `<vb-if data-if="${when(p)}"><article>${thumb(p, l, 'width: 100%; aspect-ratio: 16 / 10; object-fit: cover; border-radius: 4px; display: block')}${tag(p, l, 'margin: 18px 0 6px')}<h3 style="margin: 0; ${SERIF}; font-size: 30px; line-height: 1.2; color: #0C3B44">${link(p, l)}</h3><p style="margin: 10px 0 0; color: #41595E; font-size: 15px">${esc(p[l].excerpt)}</p></article></vb-if>`).join('')}</div>`;
	},
	NEXT: (l, not) => {
		const list = listOf(l).filter((p) => p !== not).slice(0, 2);
		return !list.length ? '' : `<h2 style="margin: 0; ${SERIF}; line-height: 1.12; color: #0C3B44; font-size: 40px">${{ vi: 'Đọc tiếp', en: 'Read next' }[l]}</h2><div style="margin-top: 28px; display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 420px), 1fr)); gap: 32px 28px">${list.map((p) => `<article style="display: grid; grid-template-columns: 150px 1fr; gap: 22px; align-items: center">${thumb(p, l, 'width: 100%; aspect-ratio: 1; object-fit: cover; border-radius: 4px; display: block', '', false, '150px')}<div>${tag(p, l, 'margin: 0 0 4px')}<h3 style="margin: 0; ${SERIF}; line-height: 1.2; color: #0C3B44; font-size: 26px">${link(p, l)}</h3></div></article>`).join('')}</div>`;
	},
};
function postBody(p, l) {
	const en = l === 'en';
	return `<header style="max-width: 820px; margin: 0 auto; padding: calc(var(--hdr-h) + 44px) 24px 36px; text-align: center"><p style="margin: 0; font-size: 15px"><a href="${en ? '/en/vinh-hoa-beach/' : '/kham-pha/'}">${cat(p, l)}</a></p>
<h1 style="margin: 12px 0 0; ${SERIF}; font-size: clamp(38px, 4.8vw, 64px); line-height: 1.1; color: #0C3B44; text-wrap: balance">${esc(p[l].title)}</h1>${p.host ? `\n<p style="margin: 16px 0 0; color: #41595E">${en ? 'Giang, your host' : 'Giang, chủ nhà'}</p>` : ''}</header>
<div style="max-width: 1200px; margin: 0 auto; padding: 0 clamp(16px, 3vw, 40px)">${thumb(p, l, 'width: 100%; aspect-ratio: 16 / 8; object-fit: cover; object-position: 50% 40%; border-radius: 4px; display: block', '', true, '(max-width: 1200px) 100vw, 1120px')}</div>
<div class="vby-post">${p[l].html}</div>`;
}
function postHead(p, l) {
	const en = l === 'en', url = SITE.diaChiWeb + p[l].url, home = SITE.diaChiWeb + (en ? '/en/' : '/'), img = SITE.diaChiWeb + p.cover.big, name = en ? 'Vinh Binh Yen Homestay' : 'Vịnh Bình Yên';
	const og = { 'og:type': 'article', 'og:site_name': en ? name : 'Vịnh Bình Yên Homestay', 'og:locale': en ? 'en_US' : 'vi_VN', 'og:title': p[l].title, 'og:description': p[l].excerpt, 'og:image': img, 'og:url': url };
	const graph = [
		{ '@type': 'BreadcrumbList', itemListElement: [{ '@type': 'ListItem', position: 1, name: en ? 'Home' : 'Trang chủ', item: home }, { '@type': 'ListItem', position: 2, name: p[l].title, item: url }] },
		{ '@type': 'Article', headline: p[l].title, datePublished: p.date, dateModified: p.vi.updated || p.date, image: img, author: { '@type': 'Person', name: 'Giang' }, publisher: { '@id': SITE.diaChiWeb + '/#homestay' }, inLanguage: l },
	];
	return `<title>${esc(p[l].title)} | ${name}</title>
<meta name="description" content="${esc(p[l].excerpt)}">
${Object.entries(og).map(([k, v]) => `<meta property="${k}" content="${esc(v)}">`).join('\n')}
<meta name="twitter:card" content="summary_large_image">
${p.vi.url && p.en?.url ? ['vi', 'en', 'x-default'].map((x) => `<link rel="alternate" hreflang="${x}" href="${SITE.diaChiWeb}${p[x === 'vi' ? 'vi' : 'en'].url}">`).join('\n') + '\n' : ''}<link rel="canonical" href="${url}">
<script type="application/ld+json">${json({ '@context': 'https://schema.org', '@graph': graph })}</script>`;
}

/* ---------- Ghép trang ---------- */
const hash = async (f) => createHash('sha1').update(await readFile('assets/' + f)).digest('hex').slice(0, 8);
const ver = Object.fromEntries(await Promise.all(['css/site.css', 'js/engine.js', 'js/site.js', 'js/booking.js', 'js/gallery.js'].map(async (f) => [f, `/assets/${f}?v=${await hash(f)}`])));
const COMMON = `<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0C3B44">
<meta name="robots" content="max-image-preview:large">
<link rel="icon" href="/assets/img/logo.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600&family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Patrick+Hand&display=swap">
<link rel="stylesheet" href="${ver['css/site.css']}">`;
const core = SITE.dienThoai.replace(/\D/g, '').replace(/^0/, ''), bits = core.replace(/^(\d{3})(\d{3})(\d+)$/, '$1 $2 $3');
const PHONE = { show: '0' + bits, intl: '+84 ' + bits, wa: '84' + core };
const story = (l) => (posts.find((p) => p.host && p[l]?.url) || {})[l]?.url || { vi: '/kham-pha/', en: '/en/vinh-hoa-beach/' }[l];
const price = (r, k, l) => (l === 'en' ? '$' + SITE.gia[r][k + '_en'] : vnd(SITE.gia[r][k]));

function finish(html, l, post) {
	html = html.replace('<!--CHUNG-->', () => (html.includes('content="noindex"') ? COMMON.replace(/<meta name="robots"[^>]*>\n/, '') : COMMON))
		.replace(/<!--POSTS:(\w+)-->/g, (_, k) => PARTS[k](l, post))
		.replace(/<!--JS page=(\S*) room=(\S*) js=(\S*)-->/, (_, page, room, js) => `<script>window.VBY=${json({ page, room, assets: '/assets/', api: '/api/', busy: [], stale: true, prices: SITE.gia, siteKey: '', phone: PHONE })}</script>\n` + js.split(',').map((f) => `<script src="${ver[`js/${f}.js`]}"></script>`).join('\n'))
		.replace(/\[\[p:(\w+):(\w+):(\w+)\]\]/g, (_, r, k, x) => price(r, k, x))
		.replace(/\[\[n:(\w+):(\w+)\]\]/g, (_, r, k) => SITE.gia[r][k])
		.replaceAll('[[SYNC]]', '<span data-sync>…</span>').replaceAll('[[STORY]]', story(l)).replaceAll('[[SITE]]', SITE.diaChiWeb);
	const left = html.match(/\[\[[^\]]*\]\]|<!--(?:POST|HEAD|JS|CHUNG)[^>]*>/);
	if (left) throw new Error('Còn chỗ chưa điền: ' + left[0]);
	return html;
}
async function save(url, html) {
	const f = OUT + (url.endsWith('/') ? url + 'index.html' : url);
	await mkdir(path.dirname(f), { recursive: true });
	await writeFile(f, html);
}
const urls = [];
for (const f of (await readdir('trang', { recursive: true })).filter((x) => x.endsWith('.html') && !path.basename(x).startsWith('_'))) {
	const name = f.replaceAll('\\', '/').slice(0, -5), l = /^en(\/|$)/.test(name) ? 'en' : 'vi', html = finish(await readFile('trang/' + f, 'utf8'), l);
	if (name.endsWith('404')) { await save(`/${name}.html`, html); continue; }
	const url = name === 'index' ? '/' : `/${name}/`;
	urls.push({ url });
	await save(url, html);
}
const taken = new Set(urls.map((u) => u.url));
for (const p of posts) for (const l of ['vi', 'en']) {
	if (!p[l]?.url) continue;
	if (taken.has(p[l].url)) throw new Error(`Trùng địa chỉ ${p[l].url}`);
	taken.add(p[l].url);
	const t = await readFile(l === 'en' ? 'trang/_bai-en.html' : 'trang/_bai.html', 'utf8');
	await save(p[l].url, finish(t.replace('<!--HEAD-->', () => postHead(p, l)).replace('<!--POST-->', () => postBody(p, l)).replaceAll('[[VI]]', p.vi.url || '/').replaceAll('[[EN]]', p.en?.url || '/en/'), l, p));
	urls.push({ url: p[l].url, at: p.vi.updated || p.date });
}
await cp('quan-ly', OUT + '/quan-ly', { recursive: true });
await writeFile(OUT + '/sitemap.xml', `<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n${urls.sort((a, b) => a.url.localeCompare(b.url)).map((u) => `<url><loc>${SITE.diaChiWeb}${u.url}</loc>${u.at ? `<lastmod>${u.at}</lastmod>` : ''}</url>`).join('\n')}\n</urlset>\n`);
await writeFile(OUT + '/robots.txt', `User-agent: *\nDisallow: /api/\n\nSitemap: ${SITE.diaChiWeb}/sitemap.xml\n`);
await writeFile(OUT + '/_headers', `/*
  X-Content-Type-Options: nosniff
  Referrer-Policy: strict-origin-when-cross-origin
  X-Frame-Options: SAMEORIGIN
/anh/*
  Cache-Control: public, max-age=31536000, immutable
/assets/*
  Cache-Control: public, max-age=604800
/quan-ly/*
  X-Robots-Tag: noindex
  Cache-Control: no-store
https://:project.:account.workers.dev/*
  X-Robots-Tag: noindex
`);
console.log(`Xong: ${urls.length} trang, ${posts.length} bài viết.`);
