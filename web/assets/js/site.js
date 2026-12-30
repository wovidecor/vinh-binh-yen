/* Trang web Vịnh Bình Yên: menu, lịch trống, chọn phòng, hỏi đáp. Dữ liệu lấy từ window.VBY do dung-web.mjs ghi vào trang. */
(function () {
'use strict';
const CFG = window.VBY;
const VND = (n) => String(n).replace(/\B(?=(\d{3})+$)/g, '.');
const P = (r, k) => VND(CFG.prices[r][k]) + '₫', K = (r, k) => VND(CFG.prices[r][k] / 1000) + 'k', U = (r, k) => '$' + CFG.prices[r][k + '_en'];
CFG.lang = document.documentElement.lang.slice(0, 2) === 'en' ? 'en' : 'vi';

class Site extends VBYComponent {
constructor(p) {
super(p);
this.state = { lang: 'vi', vip: 1, menu: false, scrolled: false, faq: 0, cat: 'all', modal: '', banner: '', a: '', b: '', m: '', gname: '', gphone: '', cin: '', cout: '', guests: '2', chat: false, msgs: [], draft: '', bay: false };
this.state.cin = this.add(this.today(), 7); this.state.cout = this.add(this.today(), 9);
if (CFG.lang === 'en') this.state.lang = 'en';
if (CFG.room) this.state.modal = CFG.room;
this.setHero = (el) => { this.hero = el; if (el) { el.muted = true; this.motion(); } };
this.setBay = (el) => { this.bay = el; if (el) el.muted = true; };
this.setRail = (el) => { this.rail = el; };
this.setLog = (el) => { this.log = el; };
this.onScroll = (e) => { const t = e && e.target, d = document.scrollingElement; if (t && t !== document && t.clientHeight < window.innerHeight - 40) return; const y = Math.max(window.scrollY, d ? d.scrollTop : 0, t && t.scrollTop ? t.scrollTop : 0); const s = y > 40; if (s !== this.state.scrolled) this.setState({ scrolled: s }); };
this.motion = () => { if (!this.hero) return; if (this.mq && this.mq.matches) this.hero.pause(); else { const r = this.hero.play(); if (r && r.catch) r.catch(() => {}); } };
}
componentDidMount() {
this.mq = window.matchMedia('(prefers-reduced-motion: reduce)');
if (this.mq.addEventListener) this.mq.addEventListener('change', this.motion);
document.addEventListener('scroll', this.onScroll, true);
this.motion();
}
componentWillUnmount() {
document.removeEventListener('scroll', this.onScroll, true);
if (this.mq && this.mq.removeEventListener) this.mq.removeEventListener('change', this.motion);
}
componentDidUpdate() { if (this.log) this.log.scrollTop = this.log.scrollHeight; }
slide(dir) { const r = this.rail; if (r) r.scrollBy({ left: dir * (r.clientWidth / 4 + 5), behavior: this.mq && this.mq.matches ? 'auto' : 'smooth' }); }
open(room, banner, a, b) { this.setState({ modal: room, banner: banner || '', a: a || '', b: b || '', m: (a || this.today()).slice(0, 7), menu: false }); }
iso(d) { const z = (n) => String(n).padStart(2, '0'); return d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate()); }
today() { return this.iso(new Date()); }
add(s, n) { const [y, m, d] = s.split('-').map(Number); return this.iso(new Date(y, m - 1, d + n)); }
wd(s) { const [y, m, d] = s.split('-').map(Number); return (new Date(y, m - 1, d).getDay() + 6) % 7; }
nights(a, b) { const o = []; for (let d = a; d < b && o.length < 370; d = this.add(d, 1)) o.push(d); return o; }
stay(type, a, b) {
const free = ({ single: ['don3', 'don1', 'don2'], vip: ['vip'], dorm: ['dorm'] }[type] || []).filter((u) => !CFG.busy.some((x) => x[0] === u && x[1] < b && a < x[2]));
return { unit: free[0] || '', state: !free.length ? 'full' : CFG.stale ? 'ask' : 'ok' };
}
cost(type, a, b, en) {
const p = CFG.prices[type === 'vip' ? 'vip' + this.state.vip : type], r = en ? [p.day_en, p.end_en] : [p.day, p.end];
return this.nights(a, b).reduce((t, d) => t + r[this.wd(d) > 3 ? 1 : 0], 0);
}
links(type, a, b, adults) {
const LIST = { don1: '1486701271578265084', don2: '1609850771156206026', don3: '1839201684700243826', dorm: '1486710686489994852', vip1: '1493531191858251364', vip2: '1486715578028808991' };
const ok = a && b && a < b, u = type === 'vip' ? 'vip' + this.state.vip : type === 'dorm' ? 'dorm' : (ok && this.stay('single', a, b).unit) || 'don3';
return [
{ name: 'Airbnb', color: '#C23350', icon: 'M3 9.5L10 3l7 6.5M5 8v9h10V8M8.5 17v-5h3v5', href: 'https://www.airbnb.com' + (CFG.lang === 'en' ? '' : '.vn') + '/rooms/' + LIST[u] + (ok ? '?check_in=' + a + '&check_out=' + b + '&adults=' + adults : '') },
{ name: 'Booking.com', color: '#1C56B0', icon: 'M2 16V5M2 13h16v3M18 13v-2a3 3 0 0 0-3-3H8v5M5 10h.01', href: 'https://www.booking.com/hotel/vn/vinh-binh-yen-homestay-song-cau' + (CFG.lang === 'en' ? '' : '.vi') + '.html' + (ok ? '?checkin=' + a + '&checkout=' + b + '&group_adults=' + adults + '&no_rooms=1' : '') },
{ name: 'Agoda', color: '#7440AD', icon: 'M3 7h14v10H3zM7 7V4h6v3M7 7v10M13 7v10', href: 'https://www.agoda.com/vinh-binh-yen-homestay-vinh-hoa-bay/hotel/song-cau-vn.html' + (ok ? '?checkIn=' + a + '&los=' + this.nights(a, b).length + '&adults=' + adults + '&rooms=1' : '') }];
}
pickDay(d) {
const { a, b, modal } = this.state;
if (a && !b && d > a && this.stay(modal, a, d).state !== 'full') this.setState({ b: d, banner: '' });
else if (this.stay(modal, d, this.add(d, 1)).state !== 'full') this.setState({ a: d, b: '', banner: '' });
}
say(text) {
const en = this.state.lang === 'en';
const q = text.toLowerCase();
const has = (...w) => w.some((x) => q.includes(x));
let a;
if (en) {
if (has('vip', '1 vs 2')) a = 'Our VIP Room (1 room) has 2 setups:\n1 bed (1.6m Queen): ' + U('vip1', 'day') + '/night, 2 adults and 1 baby under 3\n2 beds: ' + U('vip2', 'day') + '/night, 4 adults and 1 baby under 3';
else if (has('dorm')) a = 'The Dorm Room (4 beds, 2 toilets) is ' + U('dorm', 'day') + '/night (Mon–Thu) and ' + U('dorm', 'end') + ' (weekend) for the whole room.';
else if (has('scooter', 'rental')) a = 'We offer scooter rentals for $6/day, bicycles for village rides, and airport transfers from Tuy Hoa or Phu Cat.';
else if (has('single', 'room', 'price', 'rate')) a = 'Single Room: ' + U('single', 'day') + '/night (Mon–Thu), ' + U('single', 'end') + ' (weekend)\nVIP Room: ' + U('vip1', 'day') + ' (1 bed) / ' + U('vip2', 'day') + ' (2 beds)\nDorm (whole room): ' + U('dorm', 'day') + ' (Mon–Thu), ' + U('dorm', 'end') + ' (weekend)';
else a = 'Thank you for reaching out! Feel free to message us on WhatsApp at ' + CFG.phone.show + ' for direct booking.';
} else if (has('vip')) a = 'PHÒNG VIP (01 phòng) có 2 tùy chọn:\nBố trí 1 giường (1m6): ' + P('vip1', 'day') + '/đêm, 2 người lớn và 1 em bé dưới 3 tuổi\nBố trí 2 giường: ' + P('vip2', 'day') + '/đêm, tối đa 4 người lớn và 1 em bé dưới 3 tuổi';
else if (has('dorm')) a = 'PHÒNG DORM 4 GIƯỜNG 2 TOILET thuê nguyên phòng: ' + P('dorm', 'day') + '/đêm (T2–T5), ' + P('dorm', 'end') + '/đêm (cuối tuần).';
else if (has('xe')) a = 'Tụi mình có cho thuê xe máy tay ga giá 150.000₫/ngày, xe đạp dạo làng chài và hỗ trợ đưa đón sân bay Tuy Hòa / Phù Cát.';
else if (has('đơn', 'giá', 'phòng', 'giường')) a = '3 hạng phòng của tụi mình:\nPhòng Đơn 1m6 (3 phòng): ' + K('single', 'day') + '/đêm (T2–T5), ' + K('single', 'end') + ' (cuối tuần)\nPhòng VIP (01 phòng): ' + K('vip1', 'day') + ' (1 giường) / ' + K('vip2', 'day') + ' (2 giường)\nPhòng Dorm 4 giường 2 toilet: ' + K('dorm', 'day') + '/đêm (T2–T5), ' + K('dorm', 'end') + ' (cuối tuần), nguyên phòng';
else a = 'Cảm ơn bạn đã nhắn tin! Để giữ phòng nhanh nhất, bạn có thể nhắn Zalo/WhatsApp: ' + CFG.phone.show + '.';
this.setState((s) => ({ msgs: [...s.msgs, { me: true, text }, { me: false, text: a }], draft: '' }));
}
save(type) { try { sessionStorage.setItem('vby-book', JSON.stringify({ type, vip: this.state.vip, a: this.state.modal === type ? this.state.a : '', b: this.state.modal === type ? this.state.b : '' })); } catch (x) {} }
renderVals() {
const s = this.state, en = s.lang === 'en', L = (vi, e) => (en ? e : vi);
const on = '#17616A', w = '#ffffff';
const names = { single: L('Phòng Đơn 1 Giường 1m6', 'Single Room (1.6m bed)'), vip: L('Phòng VIP', 'VIP Room'), dorm: L('Phòng Dorm 4 Giường 2 Toilet', 'Dorm (4 beds, 2 toilets)') };
const type = s.modal, td = this.today(), dmy = (x) => x.split('-').reverse().join('/'), adults = s.guests === '6' ? 4 : +s.guests;
const m = s.m || td.slice(0, 7), first = m + '-01', y = +m.slice(0, 4), mo = +m.slice(5), len = new Date(y, mo, 0).getDate();
const shift = (n) => { const d = new Date(y, mo - 1 + n, 1); this.setState({ m: this.iso(d).slice(0, 7) }); };
const st = type && s.a && s.b ? this.stay(type, s.a, s.b) : null, ready = !!st && st.state !== 'full', nn = ready ? this.nights(s.a, s.b).length : 0;
const vnd = (n) => String(n).replace(/\B(?=(\d{3})+$)/g, '.');
const roomVi = type === 'vip' ? 'VIP ' + s.vip + ' giường' : type === 'dorm' ? 'Dorm 4 giường' : 'Phòng đơn ' + (st && st.unit ? st.unit.slice(3) : '');
const people = type === 'dorm' ? Math.max(4, adults) : type === 'vip' && s.vip === 2 ? 4 : 2;
const msg = ready ? (en ? 'Hello, I would like to book ' + names[type] + ', ' + dmy(s.a) + ' - ' + dmy(s.b) + '. ' : '') + 'Khách: ' + (s.gname.trim() || '...') + ', ' + roomVi + ', ' + dmy(s.a) + ' - ' + dmy(s.b) + (s.gphone.trim() ? ', SĐT ' + s.gphone.trim() : '') + ', tổng ' + vnd(this.cost(type, s.a, s.b, false)) + 'đ. Đặt từ web.' : '';
const summary = ready ? dmy(s.a) + ' – ' + dmy(s.b) + ', ' + nn + L(' đêm, ', nn > 1 ? ' nights, ' : ' night, ') + (en ? '$' + this.cost(type, s.a, s.b, true) : vnd(this.cost(type, s.a, s.b, false)) + '₫') + (st.state === 'ask' ? L('. Ngày này cần Vịnh Bình Yên kiểm tra lại.', '. We need to double-check these dates.') : '') : s.a ? L('Nhận phòng ' + dmy(s.a) + '. Chọn ngày trả phòng.', 'Check-in ' + dmy(s.a) + '. Now pick your check-out date.') : L('Chọn ngày nhận phòng.', 'Pick your check-in date.');
const guessType = s.guests === '4' ? 'vip' : s.guests === '6' ? 'dorm' : 'single';
const faqs = en ? [
['What are check-in and check-out times?', 'Check-in is from 15:00 to 22:00 (later arrivals are welcome) and check-out is before 11:00. If the room is ready early, we gladly welcome early check-in at no extra fee.'],
['How do booking and cancellation work?', 'Check live dates on this site, then place a 50% deposit to hold your room. Cancel 5 days or more before arrival and your deposit is refunded. Free rescheduling is available up to 5 days prior.'],
['What is the difference between VIP 1-bed and 2-bed?', 'Both use our spacious VIP Room. The 1-bed setup (1.6m Queen bed for 2 adults and 1 baby under 3) is ' + U('vip1', 'day') + '/night; the 2-bed setup (up to 4 adults and 1 baby under 3) is ' + U('vip2', 'day') + '/night.'],
...(CFG.page === 'hoi-dap' ? [
['How do I get to Vinh Hoa Beach from Quy Nhon?', 'Vinh Hoa is about 45 km south of Quy Nhon. Take a taxi, hire a car or ride a scooter down highway QL1A, then turn toward Vinh Hoa Beach (about 5.9 km). We can arrange a pick-up.'],
['When is the best time to visit Vinh Hoa Beach?', 'February to April is usually dry with calm water. It is sunny and hot until September, and October to December is the rainy season.'],
['Is the dorm shared with other travellers?', 'No. The dorm is rented as a whole room, so it is private to your group.'],
['Who welcomes us and hands over the key?', 'Our housekeeper welcomes you and gives you the key at check-in.'],
['Can we cook at the homestay?', 'Yes. The market is very close, so you can shop and cook in the shared kitchen.'],
['Is there an ATM nearby?', 'Not in the village. The nearest ATM and clinic are in Song Cau, about 5 km away. A grocery shop is 100 m from the house.'],
['Can we smoke or hold a party?', 'The house is non-smoking and does not host parties or events.']
] : []),
['Do you offer parking and allow kids or pets?', 'Yes, free motorbike and car parking is available inside. Children under 3 stay free with parents; please notify us in advance for small pets.']
] : [
['Giờ nhận phòng (Check-in) và trả phòng (Check-out)?', 'Giờ nhận phòng từ 15:00 đến 22:00 (đến muộn hơn vẫn nhận được) và trả phòng trước 11:00. Nếu phòng trống sớm, Vịnh Bình Yên luôn sẵn lòng hỗ trợ bạn nhận phòng sớm mà không tính thêm phí.'],
['Đặt phòng và chính sách hủy như thế nào?', 'Bạn kiểm tra ngày trống trực tiếp trên web, sau đó cọc 50% để giữ phòng. Hủy trước ngày đến từ 5 ngày sẽ được hoàn cọc; đổi lịch trước 5 ngày được hỗ trợ miễn phí.'],
['Phòng VIP 1 giường và 2 giường khác nhau ra sao?', 'Cả hai đều sử dụng cùng không gian Phòng VIP rộng rãi. Nếu bạn chọn bố trí 1 giường Queen 1m6 (2 người lớn và 1 em bé dưới 3 tuổi) giá là ' + P('vip1', 'day') + '/đêm; nếu bố trí 2 giường (tối đa 4 người lớn và 1 em bé dưới 3 tuổi) giá là ' + P('vip2', 'day') + '/đêm.'],
...(CFG.page === 'hoi-dap' ? [
['Ai đón và giao chìa khóa cho khách?', 'Quản gia sẽ đón bạn và giao chìa khóa khi nhận phòng.'],
['Khách có tự nấu ăn được không?', 'Được. Chợ ở rất gần, bạn đi chợ rồi về nấu ở bếp chung.'],
['Gần nhà có ATM không?', 'Trong làng không có ATM. ATM và phòng khám gần nhất ở Sông Cầu, cách khoảng 5 km. Tiệm tạp hóa cách nhà 100 m.'],
['Có được hút thuốc hay tổ chức tiệc không?', 'Nhà không hút thuốc và không nhận tổ chức tiệc, sự kiện.']
] : []),
['Homestay có chỗ gửi xe và đón trẻ em / thú cưng không?', 'Chúng mình có bãi gửi xe máy và ô tô miễn phí trong sân. Trẻ em dưới 3 tuổi ngủ cùng bố mẹ miễn phí; vui lòng báo trước nếu bạn đi cùng thú cưng nhỏ.']
];
const hello = L('Xin chào! Tôi là trợ lý AI của Vịnh Bình Yên. Bạn cần hỏi về Phòng Đơn 1m6, Phòng VIP (1 hoặc 2 giường), Phòng Dorm hay thuê xe?', 'Hello! I am the AI assistant for Vinh Binh Yen. Ask me about our Single Room, VIP Room (1 or 2 beds), Dorm Room, or rentals!');
return {
lang: s.lang, isVi: !en, isEn: en, viLine: en ? 'none' : 'underline', enLine: en ? 'underline' : 'none',
headBg: s.scrolled || s.menu ? '#0C3B44' : 'rgba(12,59,68,0)', menu: s.menu, toggleMenu: () => this.setState({ menu: !s.menu }),
heroRef: this.setHero, bayRef: this.setBay, railRef: this.setRail, logRef: this.setLog,
railPrev: () => this.slide(-1), railNext: () => this.slide(1),
bayPlaying: s.bay, bayPaused: !s.bay, bayLabel: s.bay ? L('Tạm dừng video', 'Pause video') : L('Phát video flycam', 'Play drone video'),
toggleBay: () => { if (this.bay) { if (s.bay) this.bay.pause(); else { const r = this.bay.play(); if (r && r.catch) r.catch(() => {}); } } this.setState({ bay: !s.bay }); },
cin: s.cin, cout: s.cout, guests: s.guests, onCin: (e) => this.setState({ cin: e.target.value }), onCout: (e) => this.setState({ cout: e.target.value }), onGuests: (e) => this.setState({ guests: e.target.value }),
g2: L('1 – 2 người lớn', '1 – 2 adults'), g4: L('3 – 4 người lớn', '3 – 4 adults'), g6: L('Nhóm 4 người, 4 giường (Dorm)', 'Group of 4, 4 beds (Dorm)'),
quickCheck: (e) => { e.preventDefault(); const r = guessType; if (r === 'vip') this.setState({ vip: 2 }); const bad = s.cout <= s.cin || s.cin < td; if (bad) return this.open(r, L('Ngày trả phòng cần sau ngày nhận phòng. Bạn chọn lại trên lịch nhé.', 'Check-out must be after check-in. Please pick your dates below.')); const x = this.stay(r, s.cin, s.cout); if (x.state === 'full') return this.open(r, L('Phòng này đã kín trong khoảng ', 'This room is booked for ') + dmy(s.cin) + ' – ' + dmy(s.cout) + L('. Bạn chọn ngày khác nhé.', '. Please pick other dates.')); this.open(r, '', s.cin, s.cout); },
channels: type ? this.links(type, s.a, s.b, people) : this.links(guessType, s.cin > td ? s.cin : '', s.cout, adults),
vip1: s.vip === 1, vip2: s.vip === 2, pickVip1: () => this.setState({ vip: 1 }), pickVip2: () => this.setState({ vip: 2 }),
v1bg: s.vip === 1 ? on : w, v1fg: s.vip === 1 ? w : on, v2bg: s.vip === 2 ? on : w, v2fg: s.vip === 2 ? w : on,
goSingle: () => this.save('single'), goVip: () => this.save('vip'), goDorm: () => this.save('dorm'), goBook: () => this.save(s.modal || 'single'),
bookSingle: () => this.open('single'), bookVip: () => { const d = CFG.room && document.getElementById('dat-phong'); if (d) { this.setState({ menu: false }); d.scrollIntoView({ behavior: 'smooth' }); } else this.open('vip'); }, bookDorm: () => this.open('dorm'),
showGuide: s.cat !== 'host', showHost: s.cat !== 'guide',
tabs: [['all', L('Tất cả', 'All')], ['guide', L('Cẩm nang quanh Vịnh Hòa', 'Local Guide')], ['host', L('Nhật ký chủ nhà', 'Host\u2019s Journal')]].map(([k, label]) => ({ label, on: s.cat === k, bg: s.cat === k ? on : 'transparent', fg: s.cat === k ? w : on, pick: () => this.setState({ cat: k }) })),
faqs: faqs.map(([q, a], i) => ({ q, a, open: s.faq === i, icon: s.faq === i ? 'M3 10h14' : 'M3 10h14M10 3v14', toggle: () => this.setState({ faq: s.faq === i ? -1 : i }) })),
modal: !!s.modal, modalVip: s.modal === 'vip', modalName: names[s.modal] || '', banner: s.banner, closeModal: () => this.setState({ modal: '' }), closeLabel: L('Đóng', 'Close'),
dow: en ? ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] : ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'],
monthName: en ? ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'][mo - 1] + ' ' + y : 'Tháng ' + mo + ', ' + y,
prevM: () => shift(-1), nextM: () => shift(1), prevL: L('Tháng trước', 'Previous month'), nextL: L('Tháng sau', 'Next month'), atFirst: m <= td.slice(0, 7), atLast: m >= this.add(td, 365).slice(0, 7),
blanks: Array.from({ length: this.wd(first) }, (_, i) => i),
days: type ? Array.from({ length: len }, (_, i) => { const n = i + 1, d = m + '-' + String(n).padStart(2, '0'), k = this.stay(type, d, this.add(d, 1)).state, end = s.a && !s.b && d > s.a && this.stay(type, s.a, d).state !== 'full', past = d < td, on = d === s.a || d === s.b, mid = s.b && d > s.a && d < s.b, off = past || (k === 'full' && !end && !on); return { n, on, off, label: dmy(d) + ', ' + (past ? L('đã qua', 'past') : { ok: L('còn trống', 'available'), ask: L('cần hỏi lại', 'ask first'), full: L('đã đặt', 'booked') }[k]), bg: on ? '#17616A' : mid ? '#CFE6E3' : past ? 'transparent' : k === 'full' ? '#D5DEDD' : k === 'ask' ? '#FBEFD6' : w, fg: on ? w : past ? '#6B7D7F' : k === 'full' ? '#566A6C' : '#17353A', bd: on || mid ? '#17616A' : past ? 'transparent' : k === 'full' ? '#D5DEDD' : k === 'ask' ? '#A8741A' : '#17616A', bs: 'solid', td: !on && !past && k === 'full' ? 'line-through' : 'none', pick: () => this.pickDay(d) }; }) : [],
summary, ready, gname: s.gname, gphone: s.gphone, onName: (e) => this.setState({ gname: e.target.value }), onPhone: (e) => this.setState({ gphone: e.target.value }),
msgText: msg, waHref: 'https://wa.me/' + CFG.phone.wa + '?text=' + encodeURIComponent(msg),
copyMsg: () => { try { navigator.clipboard.writeText(msg).catch(() => {}); } catch (x) {} },
chat: s.chat, toggleChat: () => this.setState({ chat: !s.chat }),
msgs: [{ me: false, text: hello }, ...s.msgs].map((m) => ({ text: m.text, side: m.me ? 'flex-end' : 'flex-start', bg: m.me ? on : w, fg: m.me ? w : '#17353A' })),
sugg: (en ? ['VIP 1 vs 2 beds price?', 'Dorm room rate?', 'Scooter rental?'] : ['Giá phòng VIP 1/2 giường?', 'Phòng Dorm bao nhiêu?', 'Thuê xe máy?']).map((t) => ({ t, send: () => this.say(t) })),
draft: s.draft, onDraft: (e) => this.setState({ draft: e.target.value }), chatPh: L('Hỏi về giá phòng, thuê xe...', 'Ask about rates, rentals...'),
sendChat: (e) => { e.preventDefault(); const t = s.draft.trim(); if (t) this.say(t); }
};
}
}

/* Lịch trống và giờ cập nhật. Chưa tải được thì lịch hiện "cần kiểm tra lại", không báo nhầm là còn phòng. */
window.VBYLoad = () => fetch(CFG.api + 'busy', { cache: 'no-store' }).then((r) => r.json()).then((r) => {
if (!r.busy) throw new Error('busy');
CFG.busy = r.busy; CFG.stale = r.stale; CFG.siteKey = r.siteKey || '';
const at = new Date(r.at).toLocaleString(CFG.lang === 'en' ? 'en-GB' : 'vi-VN', { timeZone: 'Asia/Ho_Chi_Minh', hour: '2-digit', minute: '2-digit', day: 'numeric', month: CFG.lang === 'en' ? 'short' : 'numeric', year: 'numeric' });
document.querySelectorAll('[data-sync]').forEach((e) => { e.textContent = at; });
});
window.VBYSite = Site;
const root = document.getElementById('vby');
if (root && CFG.page !== 'dat-phong') {
const site = new Site();
site.mount(root);
/* trang là file tĩnh, nên lịch trống luôn hỏi riêng */
window.VBYLoad().then(() => site.setState({})).catch(() => {});
}
}());
