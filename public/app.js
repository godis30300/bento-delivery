'use strict';
const $ = s => document.querySelector(s);
const stages = ['等待接單', '餐點製作中', '外送途中', '已送達'];
const money = n => 'NT$ ' + n;
const el = (tag, text, cls = '') => {
    const e = document.createElement(tag);
    e.textContent = text;
    e.className = cls;
    return e;
};
function button(text, action, label, cls = '') {
    const b = el('button', text, cls);
    b.type = 'button';
    b.setAttribute('aria-label', label);
    b.onclick = action;
    return b;
}
function load(name, fallback) {
    try { return JSON.parse(localStorage.getItem(name)) ?? fallback; }
    catch { return fallback; }
}
async function api(action, data = {}, key = '') {
    const response = await fetch('/api.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'X-Admin-Key': key},
        body: JSON.stringify({action, ...data}),
        signal: AbortSignal.timeout(15000),
    }).catch(() => { throw Error('網路異常，請稍後重試'); });
    const result = await response.json();
    if (!response.ok) throw Error(result.error || '操作失敗');
    return result;
}
function receipt(order, token) {
    const box = el('section', '', 'ticket');
    const date = new Date(order.created * 1000).toLocaleString('zh-TW', {hour12: false});
    box.append(el('small', '#' + token.slice(-8).toUpperCase() + ' · ' + date),
        el('h3', stages[order.stage]));
    for (const [name, qty] of order.items) box.append(el('div', name + ' × ' + qty));
    box.append(el('strong', '貨到付款　' + money(order.total)));
    return box;
}
function kitchen() {
    let key = '';
    const list = $('#queue');
    async function refresh() {
        try {
            const orders = await api('list', {}, key);
            if (!key) return;
            $('#login').hidden = true;
            $('#key').value = '';
            $('#tools').hidden = false;
            $('#notice').textContent = '';
            list.replaceChildren();
            if (!orders.length) list.append(el('p', '尚無訂單'));
            for (const o of orders) {
                const box = receipt(o, o.token);
                box.append(el('p', o.customer + ' · ' + o.phone), el('div', o.address), el('p', o.note));
                if (o.stage < 3) {
                    const label = ['接單製作', '開始配送', '確認送達'][o.stage];
                    box.append(button(label, async e => {
                        const b = e.currentTarget;
                        b.disabled = true;
                        try {
                            await api('advance', {token: o.token, stage: o.stage}, key);
                            await refresh();
                        } catch (err) { $('#notice').textContent = err.message; b.disabled = false; }
                    }, label, 'red'));
                }
                list.append(box);
            }
        } catch (err) {
            $('#notice').textContent = err.message;
        }
    }
    $('#login').onsubmit = e => { e.preventDefault(); key = $('#key').value; refresh(); };
    $('#refresh').onclick = refresh;
    $('#logout').onclick = () => { key = ''; location.reload(); };
}
function storefront() {
    const menu = $('#menu'), panel = $('#panel'), form = $('#delivery'), history = $('#history');
    const cards = [...menu.children];
    const products = Object.fromEntries(cards.map(c => [c.dataset.id, {
        price: +c.dataset.price, name: c.querySelector('h3').textContent
    }]));
    const cart = Object.fromEntries(Object.entries(load('bite.cart', {})).filter(([id, n]) =>
        Object.hasOwn(products, id) && Number.isInteger(n) && n > 0 && n <= 20));
    const freeAt = +menu.dataset.free;
    const lines = () => Object.entries(cart);
    const subtotal = () => lines().reduce((s, [id, n]) => s + n * products[id].price, 0);
    const fee = () => subtotal() >= freeAt || !subtotal() ? 0 : +menu.dataset.fee;
    const total = () => subtotal() + fee();
    let sending = false;
    function controls(id) {
        const n = cart[id] || 0;
        const change = delta => {
            if (sending) return;
            if (n + delta) cart[id] = n + delta;
            else delete cart[id];
            localStorage.removeItem('bite.pending');
            draw();
        };
        const group = el('div', '', 'qty');
        const name = products[id].name;
        if (n) group.append(button('−', () => change(-1), '減少' + name), el('b', n));
        const plus = button('+', () => change(1), '加入' + name);
        plus.disabled = n >= 20;
        group.append(plus);
        return group;
    }
    function draw() {
        localStorage.setItem('bite.cart', JSON.stringify(cart));
        for (const c of cards) c.querySelector('.controls').replaceChildren(controls(c.dataset.id));
        const count = lines().reduce((s, [, n]) => s + n, 0);
        $('#count').textContent = count;
        $('#mobile').hidden = !count;
        $('#mobile').textContent = '查看購物車（' + count + '）　' + money(total());
        const summary = $('#summary');
        summary.replaceChildren();
        $('#checkout').hidden = !count || !form.hidden || !history.hidden;
        if (!count) {
            form.hidden = true;
            summary.append(el('p', '購物車還是空的，挑個喜歡的漢堡吧！'));
            return;
        }
        for (const [id, n] of lines()) {
            const row = el('div', '', 'line item');
            row.append(el('span', products[id].name), controls(id), el('b', '$' + products[id].price * n));
            summary.append(row);
        }
        const row = el('div', '', 'line');
        row.append(el('span', '外送費' + (fee() ? '（再 $' + (freeAt - subtotal()) + ' 免運）' : '')),
            el('span', fee() ? '$' + fee() : '免運'));
        summary.append(row, el('h3', '合計　' + money(total())));
    }
    function openCart() {
        history.hidden = form.hidden = true;
        $('#summary').hidden = false;
        $('#heading').textContent = '購物車';
        $('#error').textContent = '';
        draw();
        if (!panel.open) panel.showModal();
    }
    const tokens = () => load('bite.orders', []).filter(t => typeof t === 'string' && /^[a-f0-9]{32}$/.test(t));
    async function showOrders(success = false) {
        $('#heading').textContent = success ? '訂單已送出' : '我的訂單';
        $('#summary').hidden = form.hidden = $('#checkout').hidden = true;
        history.hidden = false;
        $('#error').textContent = '';
        history.replaceChildren(el('p', '這台裝置最近的 10 筆訂單'),
            button('更新進度', () => showOrders(), '更新進度', 'red'));
        if (!panel.open) panel.showModal();
        if (!tokens().length) history.append(el('p', '尚無訂單'));
        for (const token of tokens()) {
            const box = el('div', '查詢中…');
            history.append(box);
            try { box.replaceChildren(receipt(await api('track', {token}), token)); }
            catch (err) { box.textContent = err.message; }
        }
    }
    $('#orders').onclick = () => !sending && showOrders();
    $('#bag').onclick = $('#mobile').onclick = () => !sending && openCart();
    $('#close').onclick = () => { if (!sending) panel.close(); };
    panel.addEventListener('cancel', e => { if (sending) e.preventDefault(); });
    $('#checkout').onclick = () => {
        $('#heading').textContent = '外送資料';
        form.hidden = false;
        $('#checkout').hidden = true;
        form.elements.name.focus();
    };
    form.onsubmit = async e => {
        e.preventDefault();
        if (sending || !lines().length) return;
        sending = true;
        $('#send').disabled = true;
        $('#error').textContent = '';
        const token = localStorage.getItem('bite.pending') || crypto.randomUUID().replaceAll('-', '');
        localStorage.setItem('bite.pending', token);
        try {
            await api('place', {token, cart, total: total(), ...Object.fromEntries(new FormData(form))});
            localStorage.setItem('bite.orders', JSON.stringify([token, ...tokens().filter(t => t !== token)].slice(0, 10)));
            localStorage.removeItem('bite.pending');
            for (const id of Object.keys(cart)) delete cart[id];
            form.reset();
            draw();
            await showOrders(true);
        } catch (err) { $('#error').textContent = err.message; }
        finally { sending = false; $('#send').disabled = false; }
    };
    for (const b of $('#filters').children) b.onclick = () => {
        for (const f of $('#filters').children) f.setAttribute('aria-pressed', String(f === b));
        for (const c of cards) c.hidden = b.textContent !== '全部' && c.dataset.type !== b.textContent;
    };
    draw();
}
if ($('#menu')) storefront();
else kitchen();
