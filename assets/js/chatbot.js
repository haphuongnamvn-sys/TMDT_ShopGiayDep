/**
 * MAPU AI Chatbot Widget - Client Controller
 * - Gọi POST /api/chatbot (kèm X-CSRF-Token)
 * - Lưu lịch sử hội thoại trên trình duyệt (localStorage, không ảnh hưởng 17 bảng CSDL 3NF)
 * - Hiển thị thẻ sản phẩm gợi ý có ảnh, giá và link trực tiếp
 */
(function () {
    'use strict';

    const STORAGE_KEY = 'mapu_ai_chat_history_v1';
    const MAX_STORED_MESSAGES = 30;
    const WELCOME_TEXT = 'Xin chào! Mình là trợ lý tư vấn AI của **Giày - dép Mapu**. Bạn đang tìm mẫu giày/dép nào, cần tư vấn size hay mã giảm giá? Nhắn mình hỗ trợ ngay nhé!';

    const root = document.getElementById('mapuChatRoot');
    const toggleBtn = document.getElementById('mapuChatToggle');
    const closeBtn = document.getElementById('mapuChatClose');
    const clearBtn = document.getElementById('mapuChatClear');
    const panel = document.getElementById('mapuChatPanel');
    const messagesBox = document.getElementById('mapuChatMessages');
    const form = document.getElementById('mapuChatForm');
    const input = document.getElementById('mapuChatInput');
    const sendBtn = document.getElementById('mapuChatSend');
    const suggestionsBox = document.getElementById('mapuChatSuggestions');

    if (!root || !toggleBtn || !panel || !messagesBox || !form || !input) {
        return;
    }

    let isSending = false;
    let chatHistory = loadHistory();

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    // Định dạng an toàn: **in đậm**, `mã`, gạch đầu dòng (- / •) và đoạn văn thoáng mắt
    function formatInline(str) {
        let safe = escapeHtml(str);
        safe = safe.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
        safe = safe.replace(/`([^`]+)`/g, '<code class="mapu-chat-code">$1</code>');
        return safe;
    }

    function formatMessageText(text) {
        // Tự động tách xuống dòng nếu chuỗi có gạch đầu dòng "- **" dính liền trên cùng 1 dòng
        const normalized = String(text || '')
            .replace(/\r\n/g, '\n')
            .replace(/([^\n])\s+([-•])\s+(\*\*)/g, '$1\n$2 $3');
        const lines = normalized.split('\n');
        let html = '';
        let inList = false;

        lines.forEach((rawLine) => {
            const line = rawLine.trim();
            if (line === '') {
                if (inList) {
                    html += '</ul>';
                    inList = false;
                }
                return;
            }
            const bulletMatch = line.match(/^[-*•]\s+(.+)$/);
            if (bulletMatch) {
                if (!inList) {
                    html += '<ul class="mapu-chat-list">';
                    inList = true;
                }
                html += '<li>' + formatInline(bulletMatch[1]) + '</li>';
            } else {
                if (inList) {
                    html += '</ul>';
                    inList = false;
                }
                html += '<p class="mapu-chat-p">' + formatInline(line) + '</p>';
            }
        });

        if (inList) {
            html += '</ul>';
        }
        return html || formatInline(text);
    }

    function loadHistory() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (!raw) return [];
            const parsed = JSON.parse(raw);
            return Array.isArray(parsed) ? parsed.slice(-MAX_STORED_MESSAGES) : [];
        } catch (err) {
            return [];
        }
    }

    function saveHistory() {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(chatHistory.slice(-MAX_STORED_MESSAGES)));
        } catch (err) {
            // Bỏ qua nếu trình duyệt chặn localStorage
        }
    }

    function scrollToBottom() {
        messagesBox.scrollTop = messagesBox.scrollHeight;
    }

    function createMessageElement(role, text, products, isError) {
        const wrapper = document.createElement('div');
        wrapper.className = 'mapu-chat-msg ' + (role === 'user' ? 'is-user' : 'is-bot') + (isError ? ' is-error' : '');

        const bubble = document.createElement('div');
        bubble.className = 'mapu-chat-bubble';
        bubble.innerHTML = formatMessageText(text);
        wrapper.appendChild(bubble);

        if (role !== 'user' && Array.isArray(products) && products.length > 0) {
            const list = document.createElement('div');
            list.className = 'mapu-chat-products';
            products.forEach((p) => {
                const card = document.createElement('a');
                card.className = 'mapu-chat-product-card';
                card.href = p.url || '#';

                card.innerHTML =
                    '<div class="mapu-chat-card-top">' +
                        '<div class="mapu-chat-product-thumb-wrap">' +
                            '<img class="mapu-chat-product-thumb" src="' + escapeHtml(p.image || '') + '" alt="' + escapeHtml(p.name || '') + '" loading="lazy">' +
                        '</div>' +
                        '<div class="mapu-chat-product-info">' +
                            '<div class="mapu-chat-product-name">' + escapeHtml(p.name || '') + '</div>' +
                            '<div class="mapu-chat-card-price-row">' +
                                '<div class="mapu-chat-product-price">' + escapeHtml(p.price_fmt || '') + '</div>' +
                                '<span class="mapu-chat-product-cta">Xem &rarr;</span>' +
                            '</div>' +
                        '</div>' +
                    '</div>';
                list.appendChild(card);
            });
            wrapper.appendChild(list);
        }

        return wrapper;
    }

    function renderAllMessages() {
        messagesBox.innerHTML = '';
        messagesBox.appendChild(createMessageElement('model', WELCOME_TEXT, [], false));
        chatHistory.forEach((item) => {
            messagesBox.appendChild(createMessageElement(item.role, item.text, item.products || [], false));
        });
        scrollToBottom();
    }

    function addTypingIndicator() {
        const el = document.createElement('div');
        el.className = 'mapu-chat-msg is-bot';
        el.id = 'mapuChatTyping';
        el.innerHTML = '<div class="mapu-chat-bubble"><span class="mapu-chat-typing"><span></span><span></span><span></span></span></div>';
        messagesBox.appendChild(el);
        scrollToBottom();
        return el;
    }

    function openChat() {
        root.classList.add('is-open');
        toggleBtn.setAttribute('aria-expanded', 'true');
        panel.setAttribute('aria-hidden', 'false');
        scrollToBottom();
        setTimeout(() => input.focus(), 120);
    }

    function closeChat() {
        root.classList.remove('is-open');
        toggleBtn.setAttribute('aria-expanded', 'false');
        panel.setAttribute('aria-hidden', 'true');
    }

    async function sendMessage(text) {
        const clean = text.trim();
        if (!clean || isSending) return;

        isSending = true;
        sendBtn.disabled = true;

        // Hiển thị tin nhắn người dùng ngay lập tức
        messagesBox.appendChild(createMessageElement('user', clean, [], false));
        scrollToBottom();

        // Chuẩn bị lịch sử gửi lên Gemini (chỉ gồm role + text)
        const historyPayload = chatHistory.slice(-10).map((m) => ({
            role: m.role === 'model' ? 'model' : 'user',
            text: m.text,
        }));

        const typingEl = addTypingIndicator();
        const apiUrl = (window.MAPU_BASE || '') + '/api/chatbot';

        try {
            const response = await fetch(apiUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': window.MAPU_CSRF || '',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    message: clean,
                    history: historyPayload,
                }),
            });

            const data = await response.json().catch(() => null);
            typingEl.remove();

            if (!response.ok || !data || !data.ok) {
                const errMsg = (data && data.message) || 'Không thể kết nối tới trợ lý AI. Vui lòng thử lại sau.';
                messagesBox.appendChild(createMessageElement('model', errMsg, [], true));
                scrollToBottom();
                return;
            }

            const replyText = data.reply || 'Mình chưa nhận được phản hồi, bạn thử hỏi lại nhé!';
            const products = Array.isArray(data.products) ? data.products : [];

            messagesBox.appendChild(createMessageElement('model', replyText, products, false));
            scrollToBottom();

            // Chỉ lưu vào lịch sử nếu không phải cảnh báo thiếu API key
            if (data.warning !== 'missing_api_key') {
                chatHistory.push({ role: 'user', text: clean });
                chatHistory.push({ role: 'model', text: replyText, products: products });
                if (chatHistory.length > MAX_STORED_MESSAGES) {
                    chatHistory = chatHistory.slice(-MAX_STORED_MESSAGES);
                }
                saveHistory();
            }
        } catch (err) {
            typingEl.remove();
            messagesBox.appendChild(
                createMessageElement('model', 'Lỗi kết nối mạng tới máy chủ. Vui lòng kiểm tra kết nối và thử lại.', [], true)
            );
            scrollToBottom();
        } finally {
            isSending = false;
            sendBtn.disabled = false;
            input.focus();
        }
    }

    // Tự co giãn chiều cao textarea
    input.addEventListener('input', () => {
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 92) + 'px';
    });

    // Enter gửi, Shift+Enter xuống dòng
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            form.requestSubmit();
        }
    });

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const val = input.value;
        if (!val.trim() || isSending) return;
        input.value = '';
        input.style.height = 'auto';
        sendMessage(val);
    });

    toggleBtn.addEventListener('click', openChat);
    if (closeBtn) closeBtn.addEventListener('click', closeChat);

    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            if (chatHistory.length === 0) return;
            chatHistory = [];
            saveHistory();
            renderAllMessages();
            if (typeof window.showToast === 'function') {
                window.showToast('Đã làm mới cuộc trò chuyện.');
            }
        });
    }

    if (suggestionsBox) {
        // Hỗ trợ lăn chuột để cuộn ngang thanh gợi ý
        suggestionsBox.addEventListener('wheel', (e) => {
            if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
                e.preventDefault();
                suggestionsBox.scrollLeft += e.deltaY;
            }
        }, { passive: false });

        // Hỗ trợ kéo chuột ngang trên thanh gợi ý
        let isDragging = false;
        let startX = 0;
        let startScrollLeft = 0;
        let dragged = false;

        suggestionsBox.addEventListener('mousedown', (e) => {
            isDragging = true;
            dragged = false;
            startX = e.pageX - suggestionsBox.offsetLeft;
            startScrollLeft = suggestionsBox.scrollLeft;
        });
        window.addEventListener('mouseup', () => { isDragging = false; });
        suggestionsBox.addEventListener('mousemove', (e) => {
            if (!isDragging) return;
            const x = e.pageX - suggestionsBox.offsetLeft;
            const walk = x - startX;
            if (Math.abs(walk) > 4) dragged = true;
            suggestionsBox.scrollLeft = startScrollLeft - walk;
        });

        suggestionsBox.querySelectorAll('.mapu-chat-chip').forEach((chip) => {
            chip.addEventListener('click', (e) => {
                if (dragged) {
                    e.preventDefault();
                    dragged = false;
                    return;
                }
                const prompt = chip.getAttribute('data-prompt') || chip.textContent;
                if (prompt) sendMessage(prompt);
            });
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && root.classList.contains('is-open')) {
            closeChat();
        }
    });

    renderAllMessages();
})();
