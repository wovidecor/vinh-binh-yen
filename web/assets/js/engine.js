/*
 * Bộ hiển thị nhỏ cho các phần tương tác (lịch, đặt phòng, hỏi đáp).
 * HTML đã được WordPress in sẵn; file này chỉ cập nhật những chỗ có data-*.
 *   data-t   chữ có {{biến}}          data-b   thuộc tính có {{biến}}
 *   data-on  sự kiện -> tên hàm       data-ref phần tử trao cho component
 *   <vb-if data-if> hiện/ẩn           <vb-for data-for data-as> danh sách
 */
(function () {
	'use strict';
	const PROPS = { value: 1 }, BOOLS = { disabled: 1 };
	const read = (scope, path) => path.split('.').reduce((o, k) => (o == null ? o : o[k]), scope);
	const fill = (text, scope) => text.replace(/\{\{([\w.]+)\}\}/g, (_, p) => { const v = read(scope, p); return v == null ? '' : String(v); });
	const clean = (t) => t.replace(/\{\{\s*([\w.]+)\s*\}\}/g, '{{$1}}');

	function bind(el, scope) {
		el.vbScope = scope;
		const d = el.dataset;
		if (!el.vbInit) {
			el.vbInit = true;
			if (d.b) el.vbAttrs = Object.entries(JSON.parse(d.b));
			if (d.t !== undefined) el.vbText = clean(d.t);
			if (d.on) for (const [ev, name] of Object.entries(JSON.parse(d.on))) el.addEventListener(ev, (e) => { const f = read(el.vbScope, name); if (typeof f === 'function') f(e); });
			if (d.ref) { const f = read(scope, d.ref); if (typeof f === 'function') f(el); }
		}
		if (el.vbText !== undefined) { const v = fill(el.vbText, scope); if (el.textContent !== v) el.textContent = v; }
		if (el.vbAttrs) for (const [name, tpl] of el.vbAttrs) {
			if (BOOLS[name]) { const on = !!read(scope, tpl.replace(/[{}]/g, '')); if (el[name] !== on) el[name] = on; continue; }
			const v = fill(tpl, scope);
			if (PROPS[name]) { if (el.value !== v) el.value = v; continue; }
			if (el.getAttribute(name) !== v && !(name === 'src' && !v)) el.setAttribute(name, v);
		}
	}
	function loop(el, scope) {
		if (!el.vbTpl) {
			el.vbTpl = el.querySelector(':scope > template');
			while (el.vbTpl.nextSibling) el.vbTpl.nextSibling.remove();
			el.vbRows = [];
		}
		const list = read(scope, el.dataset.for) || [];
		while (el.vbRows.length > list.length) el.vbRows.pop().forEach((n) => n.remove());
		while (el.vbRows.length < list.length) { const f = el.vbTpl.content.cloneNode(true); el.vbRows.push([...f.childNodes]); el.append(f); }
		list.forEach((item, i) => { const s = Object.assign({}, scope, { [el.dataset.as]: item }); el.vbRows[i].forEach((n) => n.nodeType === 1 && walk(n, s)); });
	}
	function walk(el, scope) {
		const tag = el.localName;
		if (tag === 'template') return;
		if (tag === 'vb-for') return loop(el, scope);
		if (tag === 'vb-if') { const on = !!read(scope, el.dataset.if); el.hidden = !on; if (!on) return; }
		else if (el.dataset && (el.dataset.b || el.dataset.t !== undefined || el.dataset.on || el.dataset.ref)) bind(el, scope);
		for (let c = el.firstElementChild; c; c = c.nextElementSibling) walk(c, scope);
	}

	window.VBYComponent = class {
		setState(u) {
			Object.assign(this.state, typeof u === 'function' ? u(this.state) : u);
			if (!this.vbQueued && this.root) { this.vbQueued = true; queueMicrotask(() => { this.vbQueued = false; this.render(); }); }
		}
		render() { walk(this.root, this.renderVals()); if (this.componentDidUpdate) this.componentDidUpdate(); }
		mount(root) { this.root = root; this.render(); if (this.componentDidMount) this.componentDidMount(); }
	};
}());
