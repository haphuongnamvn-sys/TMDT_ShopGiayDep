<!-- Chatbot AI Tư vấn sản phẩm MAPU (Gemini API) -->
<div class="mapu-chat-root" id="mapuChatRoot">
    <button type="button" class="mapu-chat-fab" id="mapuChatToggle" aria-label="Mở trợ lý tư vấn MAPU AI" aria-expanded="false">
        <span class="mapu-chat-fab-icon" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                <path d="M8 10h.01"></path>
                <path d="M12 10h.01"></path>
                <path d="M16 10h.01"></path>
            </svg>
        </span>
        <span class="mapu-chat-fab-label">Tư vấn AI</span>
    </button>

    <section class="mapu-chat-panel" id="mapuChatPanel" aria-label="Trợ lý tư vấn sản phẩm MAPU AI" aria-hidden="true">
        <header class="mapu-chat-header">
            <div class="mapu-chat-header-info">
                <div class="mapu-chat-avatar" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 2l2.4 6.6L21 11l-6.6 2.4L12 20l-2.4-6.6L3 11l6.6-2.4L12 2z"></path>
                    </svg>
                </div>
                <div>
                    <strong class="mapu-chat-title">Trợ lý MAPU AI</strong>
                    <span class="mapu-chat-status"><i></i>Tư vấn giày dép 24/7</span>
                </div>
            </div>
            <div class="mapu-chat-header-actions">
                <button type="button" class="mapu-chat-icon-btn" id="mapuChatClear" title="Xóa lịch sử trò chuyện" aria-label="Xóa lịch sử trò chuyện">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                        <path d="M10 11v6"></path>
                        <path d="M14 11v6"></path>
                    </svg>
                </button>
                <button type="button" class="mapu-chat-icon-btn" id="mapuChatClose" title="Thu gọn" aria-label="Đóng cửa sổ chat">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>
        </header>

        <div class="mapu-chat-messages" id="mapuChatMessages" role="log" aria-live="polite"></div>

        <div class="mapu-chat-suggestions" id="mapuChatSuggestions">
            <button type="button" class="mapu-chat-chip" data-prompt="Gợi ý giày chạy bộ dưới 1 triệu">Giày chạy bộ dưới 1 triệu</button>
            <button type="button" class="mapu-chat-chip" data-prompt="Chân dài 25.5cm nên đi size giày nào?">Tư vấn chọn size giày</button>
            <button type="button" class="mapu-chat-chip" data-prompt="Shop hiện có mã giảm giá nào?">Mã giảm giá hôm nay</button>
            <button type="button" class="mapu-chat-chip" data-prompt="Gợi ý dép hoặc sandal đi mưa thoáng mát">Dép &amp; Sandal đi mưa</button>
        </div>

        <form class="mapu-chat-form" id="mapuChatForm">
            <textarea id="mapuChatInput" rows="1" maxlength="800" placeholder="Hỏi về mẫu giày, size, màu, giá..." aria-label="Nhập câu hỏi tư vấn"></textarea>
            <button type="submit" class="mapu-chat-send" id="mapuChatSend" aria-label="Gửi tin nhắn">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="22" y1="2" x2="11" y2="13"></line>
                    <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                </svg>
            </button>
        </form>
    </section>
</div>
