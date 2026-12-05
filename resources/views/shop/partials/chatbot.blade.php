<div id="os-chat"
     data-ask="{{ route('chatbot.ask') }}"
     data-reset="{{ route('chatbot.reset') }}"
     aria-label="Trợ lý mua sắm OpenShop">
    <button class="os-chat-launch" type="button"
            aria-label="Mở trợ lý mua sắm OpenShop"
            aria-expanded="false" aria-controls="os-chat-panel">
        <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24"
             fill="none" stroke="currentColor" stroke-width="1.8"
             stroke-linecap="round" stroke-linejoin="round">
            <path d="M20 11.5a8 8 0 0 1-8 8 8.4 8.4 0 0 1-3.7-.9L4 20l1.4-4.3A8.4 8.4 0 0 1 4.5 12a8 8 0 0 1 8-8h.5A8 8 0 0 1 20 11.5Z"/>
            <path d="M9 11.5h7M9 15h4"/>
        </svg>
        <span>Trợ lý mua sắm</span>
    </button>

    <section class="os-chat-panel" id="os-chat-panel" hidden
             aria-label="Hội thoại tư vấn mua sắm">
        <header class="os-chat-header">
            <span class="os-chat-avatar" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                    <rect x="4" y="5" width="16" height="14" rx="4"/>
                    <path d="M8 10h.01M16 10h.01M8 14c2.6 2 5.4 2 8 0M12 2v3"/>
                </svg>
            </span>
            <div class="os-chat-heading">
                <strong>OpenShop Assistant</strong>
                <small><span class="os-chat-status-dot"></span> Tư vấn bằng dữ liệu cửa hàng</small>
            </div>
            <button type="button" class="os-chat-icon-btn" data-chat-reset
                    aria-label="Bắt đầu cuộc trò chuyện mới" title="Cuộc trò chuyện mới">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                     aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
            </button>
            <button type="button" class="os-chat-icon-btn" data-chat-close
                    aria-label="Đóng cửa sổ trợ lý" title="Đóng">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                     aria-hidden="true"><path d="m5 5 14 14M19 5 5 19"/></svg>
            </button>
        </header>

        <div class="os-chat-thread" role="log" aria-live="polite"
             aria-relevant="additions" aria-label="Nội dung hội thoại"></div>

        <div class="os-chat-quick" role="group" aria-label="Câu hỏi gợi ý">
            <button type="button" data-question="Điện thoại dưới 10 triệu">Điện thoại dưới 10 triệu</button>
            <button type="button" data-question="Laptop dưới 15 triệu">Laptop dưới 15 triệu</button>
            <button type="button" data-question="Đơn hàng của tôi">Đơn hàng của tôi</button>
            <button type="button" data-question="Thanh toán COD">Thanh toán COD</button>
        </div>

        <form class="os-chat-form">
            <label class="visually-hidden" for="os-chat-input">Nhập câu hỏi cho OpenShop</label>
            <input id="os-chat-input" type="text" maxlength="500" required
                   autocomplete="off" placeholder="Hỏi về sản phẩm, giá, đơn hàng…">
            <button type="submit" aria-label="Gửi câu hỏi">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                     aria-hidden="true"><path d="m5 12 14-8-4 16-3-7-7-1Z"/><path d="m12 13 7-9"/></svg>
            </button>
        </form>
        <p class="os-chat-note">Giá và tồn kho lấy từ danh mục cửa hàng. Khi bật Gemini, nội dung hỏi về sản phẩm có thể được gửi đến Google. Không nhập mật khẩu hoặc thông tin riêng tư.</p>
    </section>
</div>
