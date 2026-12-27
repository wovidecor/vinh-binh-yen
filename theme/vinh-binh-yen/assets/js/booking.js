/* Trang Đặt phòng: chọn phòng và ngày, mã giảm giá, thông tin khách, xác minh người thật, gửi đơn. */
(function () {
'use strict';
const CFG = window.VBY;
const VND = (n) => String(n).replace(/\B(?=(\d{3})+$)/g, '.');
const P = (r, k) => VND(CFG.prices[r][k]) + '₫', U = (r, k) => '$' + CFG.prices[r][k + '_en'];

class Booking extends window.VBYSite {
constructor(p) {
super(p);
this.born = Date.now();
Object.assign(this.state, { modal: 'single', step: 1, pax: 2, kids: 0, note: '', gmail: '', trap: '', code: '', disc: null, codeErr: '', errs: {}, ch: { id: '', t: 0, o: [], ok: false }, pick: '', token: '', sending: false, refCode: '' });
}
componentDidMount() { super.componentDidMount(); this.startBooking(); }
startBooking() {
try { const q = JSON.parse(sessionStorage.getItem('vby-book') || 'null'); if (q && ['single', 'vip', 'dorm'].includes(q.type)) { const good = q.a && q.b && q.a >= this.today() && this.stay(q.type, q.a, q.b).state !== 'full'; this.setState({ modal: q.type, vip: q.vip === 2 ? 2 : 1, a: good ? q.a : '', b: good ? q.b : '', m: (good ? q.a : this.today()).slice(0, 7) }); } } catch (x) {}
this.refresh();
if (!CFG.siteKey) this.newPic(); else { const t = document.createElement('script'); t.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit'; t.async = true; t.onload = () => this.drawTs(); document.head.appendChild(t); }
}
setTs = (el) => { this.ts = el; this.drawTs(); };
drawTs() { if (this.ts && !this.ts.firstChild && CFG.siteKey && window.turnstile) this.tsId = window.turnstile.render(this.ts, { sitekey: CFG.siteKey, callback: (t) => this.setState({ token: t, errs: { ...this.state.errs, human: '' } }), 'expired-callback': () => this.setState({ token: '' }) }); }
refresh() { return fetch(CFG.api + 'busy', { cache: 'no-store' }).then((r) => r.json()).then((r) => { if (!r.busy) throw new Error('busy'); CFG.busy = r.busy; CFG.stale = r.stale; this.setState({}); return true; }).catch(() => { CFG.stale = true; this.setState({}); return false; }); }
maxPax(type, vip) { return type === 'dorm' || (type === 'vip' && vip === 2) ? 4 : 2; }
maxKid(type) { return type === 'dorm' ? 2 : 1; }
chooseRoom(type, vip) {
const s = this.state, bad = s.a && s.b && this.stay(type, s.a, s.b).state === 'full';
const next = { modal: type, vip, pax: Math.min(s.pax, this.maxPax(type, vip)), kids: Math.min(s.kids, this.maxKid(type)), banner: bad ? (s.lang === 'en' ? 'This room is booked on those dates. Please pick others.' : 'Phòng này đã kín những ngày bạn chọn. Bạn chọn ngày khác nhé.') : '' };
this.setState(bad ? { ...next, a: '', b: '' } : next);
}
off(vnd, n) { const d = this.state.disc; if (!d || n < (d.min || 1)) return 0; return Math.min(vnd, d.type === 'percent' ? Math.round(vnd * d.value / 100 / 1000) * 1000 : d.value); }
tryCode() {
const s = this.state, code = s.code.trim().toUpperCase(), n = s.a && s.b ? this.nights(s.a, s.b).length : 0;
if (!code) return this.setState({ codeErr: 'empty', disc: null });
if (!n) return this.setState({ codeErr: 'dates', disc: null });
return fetch(CFG.api + 'coupon?code=' + encodeURIComponent(code) + '&a=' + s.a + '&b=' + s.b, { cache: 'no-store' }).then((r) => r.json()).then((r) => this.setState(r.ok ? { disc: r, code: r.code, codeErr: '' } : { disc: null, codeErr: r.error === 'min' ? 'min' + r.min : r.error || 'server' })).catch(() => this.setState({ disc: null, codeErr: 'server' }));
}
/* câu đố do máy chủ ra đề và chấm lại khi nhận đơn */
newPic(err) { return fetch(CFG.api + 'challenge', { cache: 'no-store' }).then((r) => r.json()).then((r) => this.setState({ ch: { id: r.id, t: r.ask, o: r.order, ok: false }, pick: '', errs: { ...this.state.errs, human: err || '' } })).catch(() => {}); }
tapPic(i) {
const c = this.state.ch;
if (i !== c.t) return this.newPic('pic');
this.setState({ ch: { ...c, ok: true }, pick: String(i), errs: { ...this.state.errs, human: '' } });
}
phone(v) {
let x = v.replace(/[\s.\-()]/g, '');
if (/^(\+84|84)\d{9}$/.test(x)) x = '0' + x.replace(/^\+?84/, '');
if (/^(\d)\1+$/.test(x.replace('+', '').slice(1))) return '';
return /^0[35789]\d{8}$/.test(x) || /^\+(?!84)[1-9]\d{7,14}$/.test(x) ? x : '';
}
top() { const e = document.scrollingElement; if (e && e.scrollTo) e.scrollTo(0, 0); }
goNext() {
const s = this.state, go = () => { if (this.stay(this.state.modal, s.a, s.b).state === 'full') this.setState({ a: '', b: '', banner: s.lang === 'en' ? 'Someone has just booked these dates. Please pick others.' : 'Những ngày này vừa có người đặt. Bạn chọn ngày khác nhé.' }); else { this.setState({ step: 2 }); this.top(); } };
if (!s.a || !s.b) return;
this.refresh().then(go);
}
send() {
const s = this.state, name = s.gname.trim(), ph = this.phone(s.gphone), errs = {};
if (name.length < 2) errs.name = 1;
if (!ph) errs.phone = 1;
if (s.gmail.trim() && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(s.gmail.trim())) errs.mail = 1;
if (CFG.siteKey ? !s.token : !s.ch.ok) errs.human = 'need';
if (s.trap || Date.now() - this.born < 3000) errs.send = 'server';
this.setState({ errs });
if (Object.keys(errs).length || s.sending) return;
this.setState({ sending: true });
const body = { name, phone: ph, email: s.gmail.trim(), note: s.note.trim(), room: s.modal, beds: s.vip, guests: s.pax, babies: s.kids, checkin: s.a, checkout: s.b, coupon: this.off(1e9, this.nights(s.a, s.b).length) ? s.disc.code : '', website: s.trap, token: s.token, pic: s.ch.id, pick: s.pick, lang: s.lang };
fetch(CFG.api + 'booking', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) }).then((r) => r.json()).then((r) => {
if (r.ok) { this.setState({ step: 3, refCode: r.ref, sending: false }); try { sessionStorage.removeItem('vby-book'); } catch (x) {} return this.top(); }
if (!CFG.siteKey) this.newPic(r.error === 'human' ? 'need' : ''); if (r.error === 'full') this.refresh();
if (window.turnstile && this.tsId) window.turnstile.reset(this.tsId);
this.setState({ sending: false, token: '', errs: { [['name', 'phone', 'mail', 'human'].includes(r.error) ? r.error : 'send']: r.error } });
}).catch(() => this.setState({ sending: false, errs: { send: 'server' } }));
}
renderVals() {
const v = super.renderVals(), s = this.state, en = s.lang === 'en', L = (a, b) => (en ? b : a), type = s.modal;
const IMG = { single: CFG.assets + 'img/single.jpg', vip: s.vip === 2 ? CFG.assets + 'img/vip2.jpg' : CFG.assets + 'img/vip1.jpg', dorm: CFG.assets + 'img/dorm3.jpg' };
const dmy = (x) => (x ? x.split('-').reverse().join('/') : L('Chưa chọn', 'Not chosen'));
const vnd = (n) => String(n).replace(/\B(?=(\d{3})+$)/g, '.') + '₫';
const both = s.a && s.b, st = both ? this.stay(type, s.a, s.b).state : '', ok = !!both && st !== 'full', n = ok ? this.nights(s.a, s.b).length : 0;
const sub = ok ? this.cost(type, s.a, s.b, false) : 0, usd = ok ? this.cost(type, s.a, s.b, true) : 0, off = this.off(sub, n);
const offU = sub ? Math.round(usd * off / sub) : 0, max = this.maxPax(type, s.vip), min = s.disc ? s.disc.min || 1 : 1;
const names = { single: L('Phòng Đơn 1 Giường 1m6', 'Single Room (1.6m bed)'), vip: L('Phòng VIP', 'VIP Room'), dorm: L('Phòng Dorm 4 Giường 2 Toilet', 'Dorm (4 beds, 2 toilets)') };
const line = names[type] + (type === 'vip' ? L(', ' + s.vip + ' giường', s.vip === 2 ? ', 2 beds' : ', 1 bed') : '');
const ce = s.codeErr, ask = st === 'ask';
const PIC = [['chiếc ghe', 'boat', 'M2 16h20l-3 5H5zM12 16V3l7 10h-7'], ['con cá', 'fish', 'M3 12c3-5 10-6 14-1l4-4v10l-4-4c-4 5-11 4-14-1zM7.5 11h.01'], ['cây dừa', 'palm tree', 'M12 21c0-5 0-8 1-12M13 9c-2-4-6-4-8-2M13 9c3-4 7-3 8 0M13 9c-4-1-7 1-7 4M13 9c3 0 5 2 5 5'], ['ngôi nhà', 'house', 'M3 11l9-7 9 7M6 9v11h12V9M10 20v-6h4v6']];
const e = s.errs, SEND = { full: L('Phòng vừa kín trong những ngày này. Bạn đổi ngày giúp nhé.', 'These dates have just been booked. Please change your dates.'), limit: L('Số này đã gửi nhiều đơn hôm nay. Bạn gọi ' + CFG.phone.show + ' giúp nhé.', 'Too many requests today. Please call ' + CFG.phone.intl + '.'), coupon: L('Mã giảm giá không còn dùng được. Bạn bỏ mã rồi gửi lại nhé.', 'This discount code no longer works. Remove it and send again.') };
const totalText = ok ? (en ? '$' + (usd - offU) : vnd(sub - off)) : '–';
return { ...v,
s1: s.step === 1, s2: s.step === 2, s3: s.step === 3, s12: s.step < 3,
steps: [L('Phòng và ngày', 'Room and dates'), L('Thông tin liên hệ', 'Contact details'), L('Chờ xác nhận', 'Confirmation')].map((t, i) => { const on = s.step >= i + 1, cur = s.step === i + 1; return { n: i + 1, t, cur: cur ? 'step' : 'false', fw: cur ? 600 : 400, fg: cur ? '#0C3B44' : '#41595E', bg: on ? '#17616A' : 'transparent', nfg: on ? '#ffffff' : '#17616A' }; }),
rooms: [['single', L('Tối đa 2 người lớn và 1 em bé dưới 3 tuổi', 'Up to 2 adults and 1 baby under 3'), L('từ ' + P('single', 'day') + ' / đêm', 'from ' + U('single', 'day') + ' / night')], ['vip', L('Tối đa 4 người lớn và 1 em bé dưới 3 tuổi', 'Up to 4 adults and 1 baby under 3'), L('từ ' + P('vip1', 'day') + ' / đêm', 'from ' + U('vip1', 'day') + ' / night')], ['dorm', L('Tối đa 4 người lớn và 2 em bé dưới 3 tuổi', 'Up to 4 adults and 2 babies under 3'), L('từ ' + P('dorm', 'day') + ' / đêm', 'from ' + U('dorm', 'day') + ' / night')]].map(([k, meta, price]) => ({ name: names[k], meta, price, img: IMG[k], on: type === k, bd: type === k ? '#17616A' : '#C9DAD7', bg: type === k ? '#E1EFEC' : '#ffffff', pick: () => this.chooseRoom(k, s.vip) })),
beds1: () => this.chooseRoom('vip', 1), beds2: () => this.chooseRoom('vip', 2),
pax: s.pax, atMin: s.pax <= 1, atMax: s.pax >= max, less: () => this.setState({ pax: Math.max(1, s.pax - 1) }), more: () => this.setState({ pax: Math.min(max, s.pax + 1) }), lessL: L('Bớt một người lớn', 'One adult fewer'), moreL: L('Thêm một người lớn', 'One adult more'), maxText: type === 'vip' && s.vip === 1 ? L('Tối đa 2 người. Chọn 2 giường nếu đi 3 – 4 người.', 'Up to 2. Choose 2 beds for 3 – 4 adults.') : L('Tối đa ' + max + ' người', 'Up to ' + max),
kids: s.kids, kidText: L('Tối đa ' + this.maxKid(type) + ' bé', 'Up to ' + this.maxKid(type)), kMin: s.kids <= 0, kMax: s.kids >= this.maxKid(type), kLess: () => this.setState({ kids: Math.max(0, s.kids - 1) }), kMore: () => this.setState({ kids: Math.min(this.maxKid(type), s.kids + 1) }), kLessL: L('Bớt một em bé', 'One baby fewer'), kMoreL: L('Thêm một em bé', 'One baby more'),
paxText: s.pax + L(' người lớn', s.pax > 1 ? ' adults' : ' adult') + (s.kids ? ', ' + s.kids + L(' em bé', s.kids > 1 ? ' babies' : ' baby') : ''),
avBg: !both ? '#E1EFEC' : ask ? '#FBEFD6' : '#D3EAE6', avFg: ask ? '#A8741A' : '#17616A', avIcon: !both ? 'M3 5h16v14H3zM3 10h16M7 3v4M15 3v4' : ask ? 'M11 4v9M11 17.5h.01' : 'M4 12l5 5L18 6',
avHead: !s.a ? L('Chọn ngày nhận phòng', 'Pick your check-in date') : !s.b ? L('Chọn ngày trả phòng', 'Pick your check-out date') : ask ? L('Ngày này cần kiểm tra lại', 'We need to double-check these dates') : L('Phòng còn trống', 'This room is available'),
avText: !both ? L('Ngày gạch ngang là ngày đã có khách.', 'Crossed-out days are already booked.') : dmy(s.a) + ' – ' + dmy(s.b) + ', ' + n + L(' đêm. ', n > 1 ? ' nights. ' : ' night. ') + (ask ? L('Bạn vẫn gửi yêu cầu được, Vịnh Bình Yên sẽ báo lại.', 'You can still send a request and we will get back to you.') : ''),
roomImg: IMG[type], roomLine: line, dIn: dmy(s.a), dOut: dmy(s.b), nightsText: ok ? L('Giá phòng, ' + n + ' đêm', 'Room, ' + n + (n > 1 ? ' nights' : ' night')) : L('Giá phòng', 'Room'), subtotal: ok ? (en ? '$' + usd : vnd(sub)) : '–',
hasDisc: off > 0, discText: '−' + (en ? '$' + offU : vnd(off)), totalText,
code: s.code, onCode: (x) => this.setState({ code: x.target.value, codeErr: '' }), applyCode: (x) => { x.preventDefault(); this.tryCode(); }, dropCode: () => this.setState({ code: '', disc: null, codeErr: '' }), codeOn: s.disc ? s.disc.code : '',
codeFg: ce || (s.disc && ok && !off) ? '#A3341F' : '#17616A',
codeMsg: ce ? (ce.slice(0, 3) === 'min' ? L('Mã này dùng cho đơn từ ' + ce.slice(3) + ' đêm.', 'This code needs at least ' + ce.slice(3) + ' nights.') : { empty: L('Bạn nhập mã trước nhé.', 'Enter a code first.'), dates: L('Bạn chọn ngày trước, rồi áp dụng mã.', 'Pick your dates first, then apply the code.'), expired: L('Mã này không nằm trong thời gian áp dụng.', 'This code is not valid today.'), used: L('Mã này đã hết lượt dùng.', 'This code has been fully used.'), server: L('Chưa kiểm tra được mã. Bạn thử lại nhé.', 'Could not check the code. Please try again.') }[ce] || L('Không tìm thấy mã này. Bạn kiểm tra lại chữ và số nhé.', 'We could not find this code. Check the spelling.')) : s.disc ? (ok && !off ? L('Mã này dùng cho đơn từ ' + min + ' đêm.', 'This code needs at least ' + min + ' nights.') : s.disc.type === 'percent' ? L('Đã áp dụng mã, giảm ' + s.disc.value + '%.', 'Code applied, ' + s.disc.value + '% off.') : L('Đã áp dụng mã, giảm ' + vnd(s.disc.value) + '.', 'Code applied.')) : '',
notReady: !ok, goCls: ok ? 'btn sun' : '', goBg: ok ? '#E9B65A' : '#D5DEDD', goFg: ok ? '#0C3B44' : '#4C6064', goText: L('Đặt phòng', 'Book this room'), goNote: ok ? L('Bước sau bạn điền tên và số điện thoại.', 'Next, add your name and phone number.') : L('Chọn ngày còn trống để mở nút này.', 'Pick available dates to continue.'),
next: () => this.goNext(), back: () => { this.setState({ step: 1 }); this.top(); },
onName: (x) => this.setState({ gname: x.target.value, errs: { ...e, name: 0 } }), onPhone: (x) => this.setState({ gphone: x.target.value, errs: { ...e, phone: 0 } }), gmail: s.gmail, onMail: (x) => this.setState({ gmail: x.target.value, errs: { ...e, mail: 0 } }), badMail: !!e.mail, mailBd: e.mail ? '#A3341F' : '#A9C9C5', eMail: e.mail ? L('Email chưa đúng. Bạn sửa lại hoặc để trống nhé.', 'This email does not look right. Fix it or leave it empty.') : '',
note: s.note, onNote: (x) => this.setState({ note: x.target.value }), notePh: L('Ví dụ: giờ đến, em bé đi cùng, đặt BBQ buổi tối', 'For example: arrival time, a baby, an evening BBQ'), trap: s.trap, onTrap: (x) => this.setState({ trap: x.target.value }),
badName: !!e.name, badPhone: !!e.phone, nameBd: e.name ? '#A3341F' : '#A9C9C5', phoneBd: e.phone ? '#A3341F' : '#A9C9C5',
eName: e.name ? L('Bạn điền tên liên hệ giúp nhé.', 'Please enter a contact name.') : '', ePhone: e.phone ? L('Số điện thoại chưa đúng. Ví dụ: 0912 345 678.', 'This number does not look right. Example: +1 415 555 0132.') : '',
eHuman: e.human === 'pic' ? L('Chưa đúng hình. Bạn thử lại với câu mới nhé.', 'Not that one. Please try the new question.') : e.human ? L('Bạn hoàn tất phần xác minh này trước khi gửi.', 'Please complete this check before sending.') : '', eSend: e.name || e.phone || e.mail ? L('Bạn xem lại thông tin liên hệ ở phía trên nhé.', 'Please check your contact details above.') : e.send ? SEND[e.send] || L('Chưa gửi được yêu cầu. Bạn thử lại, hoặc gọi ' + CFG.phone.show + '.', 'Could not send your request. Try again or call ' + CFG.phone.intl + '.') : '',
useTs: !!CFG.siteKey, tsRef: this.setTs, chAsk: !CFG.siteKey && !s.ch.ok, chOk: CFG.siteKey ? !!s.token : s.ch.ok, chText: L('Bạn chạm vào hình ' + PIC[s.ch.t][0] + ':', 'Tap the picture of the ' + PIC[s.ch.t][1] + ':'), pics: s.ch.o.map((i) => ({ d: PIC[i][2], label: L(PIC[i][0], PIC[i][1]), tap: () => this.tapPic(i) })),
sending: s.sending, sendText: s.sending ? L('Đang gửi...', 'Sending...') : L('Gửi yêu cầu, ' + totalText, 'Send request, ' + totalText), submit: (x) => { x.preventDefault(); this.send(); },
refCode: s.refCode, doneWa: 'https://wa.me/' + CFG.phone.wa + '?text=' + encodeURIComponent(L('Xin chào Vịnh Bình Yên, mình vừa gửi yêu cầu đặt phòng ', 'Hello Vinh Binh Yen, I just sent booking request ') + s.refCode + ': ' + line + ', ' + dmy(s.a) + ' - ' + dmy(s.b) + ', ' + s.gname + '.'), doneText: L('Tụi mình sẽ gọi hoặc nhắn Zalo số ' + s.gphone + ' để xác nhận.', 'We will call or message ' + s.gphone + ' to confirm.'),
nextText: L('Khi xác nhận, Vịnh Bình Yên gửi bạn cách đặt cọc 50%' + (ok ? ' (' + vnd(Math.round((sub - off) / 2)) + ')' : '') + '. Nhận được cọc là phòng được giữ cho bạn. Bạn có thể đổi hoặc hủy trước ngày đến 5 ngày.', 'Once confirmed, we send you the 50% deposit details' + (ok ? ' ($' + Math.round((usd - offU) / 2) + ')' : '') + '. Your room is held when the deposit arrives. You can reschedule or cancel up to 5 days before arrival.')
};
}
}

const root = document.getElementById('vby');
if (root) new Booking().mount(root);
}());
