/* OpenShop shopping assistant — zero client-side dependencies, no browser-stored transcripts. */
(() => {
    'use strict';

    const root = document.getElementById('os-chat');
    if (!root) return;

    const panel = root.querySelector('.os-chat-panel');
    const launch = root.querySelector('.os-chat-launch');
    const thread = root.querySelector('.os-chat-thread');
    const form = root.querySelector('.os-chat-form');
    const input = root.querySelector('#os-chat-input');
    const submit = form.querySelector('[type="submit"]');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let busy = false;

    function appendMessage(text, who = 'assistant') {
        const bubble = document.createElement('div');
        bubble.className = 'os-chat-bubble' + (who === 'user' ? ' is-user' : '');
        bubble.textContent = String(text);
        thread.append(bubble);
        thread.scrollTop = thread.scrollHeight;
        return bubble;
    }

    function welcome() {
        appendMessage('Xin chào! Mình là trợ lý OpenShop. Bạn đang tìm điện thoại, laptop hay phụ kiện? Hãy cho mình biết ngân sách để tìm sản phẩm phù hợp nhé.');
    }

    function toggle(visible) {
        panel.hidden = !visible;
        launch.setAttribute('aria-expanded', String(visible));
        launch.setAttribute('aria-label', visible ? 'Đóng trợ lý mua sắm OpenShop' : 'Mở trợ lý mua sắm OpenShop');
        if (visible) input.focus();
        else launch.focus();
    }

    function setBusy(value) {
        busy = value;
        submit.disabled = value;
        input.disabled = value;
        root.querySelectorAll('[data-question],[data-chat-reset]').forEach((button) => {
            button.disabled = value;
        });
        thread.setAttribute('aria-busy', String(value));
    }

    async function api(url, method, payload) {
        const response = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: payload ? JSON.stringify(payload) : undefined,
        });
        if (!response.ok) {
            const message = response.status === 419 ? 'Phiên đã hết hạn. Hãy tải lại trang rồi thử lại.'
                : response.status === 429 ? 'Bạn gửi câu hỏi hơi nhanh. Hãy thử lại sau một phút.'
                : response.status === 422 ? 'Vui lòng nhập câu hỏi ngắn hơn (tối đa 500 ký tự).'
                : 'Trợ lý đang gặp sự cố, vui lòng thử lại.';
            throw new Error(message);
        }
        return response.json();
    }

    function sameOriginUrl(value) {
        try {
            const url = new URL(value, window.location.href);
            return url.origin === window.location.origin && /^https?:$/.test(url.protocol) ? url.href : null;
        } catch {
            return null;
        }
    }

    function appendCard(container, item, product = false) {
        const href = sameOriginUrl(item.url);
        if (!href || !item.name && !item.label) return;

        const anchor = document.createElement('a');
        anchor.className = 'os-chat-product';
        anchor.href = href;

        if (product && item.image) {
            const src = sameOriginUrl(item.image);
            if (src) {
                const image = document.createElement('img');
                image.src = src;
                image.loading = 'lazy';
                image.decoding = 'async';
                image.alt = '';
                anchor.append(image);
            }
        }
        const content = document.createElement('span');
        content.className = 'os-chat-product-content';
        const title = document.createElement('strong');
        title.textContent = item.name || item.label;
        content.append(title);

        if (product) {
            const price = document.createElement('span');
            price.className = 'os-chat-product-price';
            price.textContent = Number(item.price).toLocaleString('vi-VN') + ' ₫';
            content.append(price);

            const stock = document.createElement('small');
            stock.textContent = Number(item.stock) > 0
                ? 'Còn ' + Number(item.stock) + ' sản phẩm trong kho mẫu'
                : 'Tạm hết hàng';
            content.append(stock);
        } else {
            const hint = document.createElement('small');
            hint.textContent = 'Mở trang liên quan';
            content.append(hint);
        }
        anchor.append(content);
        container.append(anchor);
    }

    async function send(rawText) {
        const text = rawText.trim();
        if (!text || busy) return;

        appendMessage(text, 'user');
        input.value = '';
        setBusy(true);
        const pending = appendMessage('Đang tìm thông tin sản phẩm…');
        pending.classList.add('is-pending');

        try {
            const response = await api(root.dataset.ask, 'POST', { message: text });
            pending.remove();
            const bubble = appendMessage(response.reply || 'Chưa có câu trả lời phù hợp.');
            (Array.isArray(response.products) ? response.products : []).forEach((product) => appendCard(bubble, product, true));
            (Array.isArray(response.links) ? response.links : []).forEach((link) => appendCard(bubble, link));

            const source = document.createElement('small');
            source.className = 'os-chat-source';
            source.textContent = response.mode === 'ai'
                ? 'Gợi ý xếp hạng bằng Gemini · Thông tin từ OpenShop'
                : 'Tư vấn từ dữ liệu OpenShop';
            bubble.append(source);
        } catch (error) {
            pending.textContent = error instanceof TypeError
                ? 'Không thể kết nối với cửa hàng. Hãy kiểm tra Internet rồi thử lại.'
                : error.message;
            pending.classList.remove('is-pending');
            pending.classList.add('is-error');
        } finally {
            setBusy(false);
            thread.scrollTop = thread.scrollHeight;
            if (!panel.hidden) input.focus();
        }
    }

    launch.addEventListener('click', () => toggle(panel.hidden));
    root.querySelector('[data-chat-close]').addEventListener('click', () => toggle(false));
    root.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) toggle(false);
    });
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        send(input.value);
    });
    root.querySelectorAll('[data-question]').forEach((button) => {
        button.addEventListener('click', () => send(button.dataset.question || button.textContent));
    });
    root.querySelector('[data-chat-reset]').addEventListener('click', async () => {
        if (busy) return;
        setBusy(true);
        try {
            await api(root.dataset.reset, 'DELETE');
            thread.replaceChildren();
            welcome();
        } catch (error) {
            appendMessage('Không thể đặt lại hội thoại. Vui lòng tải lại trang.');
        } finally {
            setBusy(false);
        }
    });

    welcome();
})();
