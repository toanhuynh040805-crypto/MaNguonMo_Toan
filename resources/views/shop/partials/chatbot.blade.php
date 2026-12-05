<div id="os-chat" data-ask="{{ route('chatbot.ask') }}" data-reset="{{ route('chatbot.reset') }}">
    <button type="button" class="os-chat-launch" aria-label="Mở trợ lý OpenShop" aria-expanded="false" aria-controls="os-chat-panel">
        <svg width="27" height="27" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 3h14a3 3 0 0 1 3 3v10a3 3 0 0 1-3 3h-9l-5 3v-3a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3Z"/><path d="M7 9h10M7 13h7"/></svg>
        <span>Trợ lý AI</span>
    </button>
    <section id="os-chat-panel" class="os-chat-panel" hidden aria-label="Trợ lý mua sắm OpenShop">
        <header class="os-chat-header"><div><strong>OpenShop AI</strong><small>Trợ lý tư vấn mua sắm</small></div><button type="button" data-chat-reset title="Cuộc trò chuyện mới" aria-label="Cuộc trò chuyện mới">↻</button><button type="button" data-chat-close aria-label="Đóng">×</button></header>
        <div class="os-chat-thread" role="log" aria-live="polite" aria-relevant="additions"></div>
        <div class="os-chat-quick"><button type="button">Điện thoại dưới 10 triệu</button><button type="button">Laptop dưới 15 triệu</button><button type="button">Đơn hàng của tôi</button><button type="button">Thanh toán COD</button></div>
        <form class="os-chat-form"><label class="visually-hidden" for="os-chat-input">Câu hỏi</label><input id="os-chat-input" maxlength="500" placeholder="Bạn cần tìm gì?" autocomplete="off" required><button type="submit" aria-label="Gửi câu hỏi">Gửi</button></form>
        <small class="os-chat-note">Giá và tồn kho lấy từ cửa hàng. Nếu AI được bật, câu hỏi sản phẩm có thể gửi đến Gemini; không nhập thông tin riêng tư. Tra cứu đơn xử lý nội bộ.</small>
    </section>
</div>
