/**
 * Bloomora AI Assistant Widget (v3.3)
 * Hội thoại đa lượt thực thụ với Gemini / OpenAI backend, tải lịch sử, nút tạo cuộc trò chuyện mới,
 * hiển thị thẻ sản phẩm thực tế, tin tức hoa & trạng thái lỗi trung thực khi dịch vụ AI gián đoạn.
 */
(function () {
  'use strict';

  const API_URL = 'api/chat.php';
  const STORAGE_KEY = 'bloomora_chat_session_id';
  const FALLBACK_IMG = 'https://images.unsplash.com/photo-1561181286-d3fee7d55364?auto=format&fit=crop&w=400&q=80';

  const STARTER_CHIPS = [
    'Tư vấn hoa sinh nhật dưới 700k',
    'Hoa khai trương sang trọng',
    'Hoa hồng đỏ có ý nghĩa gì?',
    'Shop có mã giảm giá nào không?',
    'Kiểm tra đơn hàng của tôi'
  ];

  const MODAL_IDS = [
    'authModal',
    'socialAccountsModal',
    'socialActionModal',
    'quickViewModal',
    'productDetailModal',
    'checkoutModal',
    'orderSuccessModal',
    'myOrdersModal',
    'orderTrackingModal'
  ];

  let isOpen = false;
  let isSending = false;
  let historyLoaded = false;
  let sessionId = getOrCreateSessionId();
  let lastUserMessage = '';
  let activeProductContextId = null;
  const chatProductsById = new Map();

  function getOrCreateSessionId() {
    try {
      let sid = localStorage.getItem(STORAGE_KEY) || sessionStorage.getItem(STORAGE_KEY) || '';
      sid = sid.replace(/[^a-zA-Z0-9_\-]/g, '').slice(0, 64);
      if (!sid) {
        sid = 'sess_' + Math.random().toString(36).substring(2, 10) + '_' + Date.now().toString(36);
      }
      localStorage.setItem(STORAGE_KEY, sid);
      sessionStorage.setItem(STORAGE_KEY, sid);
      return sid;
    } catch (e) {
      return 'sess_' + Date.now();
    }
  }

  function persistSessionId(nextId) {
    if (!nextId) return;
    sessionId = String(nextId).replace(/[^a-zA-Z0-9_\-]/g, '').slice(0, 64) || sessionId;
    try {
      localStorage.setItem(STORAGE_KEY, sessionId);
      sessionStorage.setItem(STORAGE_KEY, sessionId);
    } catch (e) {
      // Bỏ qua nếu trình duyệt chặn storage
    }
  }

  function createWidgetDOM() {
    if (document.getElementById('bloomora-chat-window')) return;

    const chatWin = document.createElement('div');
    chatWin.id = 'bloomora-chat-window';
    chatWin.className = 'bloomora-chat-window';
    chatWin.setAttribute('role', 'dialog');
    chatWin.setAttribute('aria-label', 'Bloomora AI Assistant');

    chatWin.innerHTML = `
      <div class="bloomora-chat-header">
        <div class="bloomora-header-info">
          <div class="bloomora-header-avatar">
            <i class="ph ph-flower-lotus"></i>
          </div>
          <div class="bloomora-header-text">
            <h3>Bloomora AI Assistant</h3>
            <div class="bloomora-header-status">
              <span class="bloomora-status-dot"></span>
              <span>Trợ lý tư vấn hoa tươi 24/7</span>
            </div>
          </div>
        </div>
        <div class="bloomora-header-actions">
          <button type="button" class="bloomora-header-btn" id="bloomora-chat-reset" title="Cuộc trò chuyện mới" aria-label="Cuộc trò chuyện mới">
            <i class="ph ph-arrow-counter-clockwise"></i>
          </button>
          <button type="button" class="bloomora-chat-close-btn" id="bloomora-chat-close" title="Đóng khung chat" aria-label="Đóng khung chat">
            <i class="ph ph-x"></i>
          </button>
        </div>
      </div>
      <div class="bloomora-chat-messages" id="bloomora-chat-msgs"></div>
      <form class="bloomora-chat-footer" id="bloomora-chat-form" autocomplete="off">
        <input
          type="text"
          id="bloomora-chat-input"
          class="bloomora-chat-input"
          maxlength="1000"
          placeholder="Nhập dịp tặng, ngân sách, tên hoa hoặc mã đơn..."
        />
        <button type="submit" id="bloomora-chat-send" class="bloomora-chat-send-btn" title="Gửi tin nhắn" aria-label="Gửi tin nhắn">
          <i class="ph ph-paper-plane-right"></i>
        </button>
      </form>
    `;

    document.body.appendChild(chatWin);

    const toggleBtn = document.getElementById('bloomora-chat-btn');
    if (toggleBtn) {
      toggleBtn.addEventListener('click', toggleChat);
    }

    document.getElementById('bloomora-chat-close').addEventListener('click', () => {
      if (isOpen) toggleChat();
    });

    document.getElementById('bloomora-chat-reset').addEventListener('click', resetConversation);

    const form = document.getElementById('bloomora-chat-form');
    const input = document.getElementById('bloomora-chat-input');
    const sendBtn = document.getElementById('bloomora-chat-send');

    const syncSendState = () => {
      sendBtn.disabled = isSending || input.value.trim().length === 0;
    };
    input.addEventListener('input', syncSendState);
    syncSendState();

    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const txt = input.value.trim();
      if (txt && !isSending) {
        sendMessage(txt);
      }
    });

    const msgsEl = document.getElementById('bloomora-chat-msgs');
    msgsEl.addEventListener('click', (e) => {
      const chipBtn = e.target.closest('[data-chat-chip]');
      if (chipBtn) {
        const query = chipBtn.getAttribute('data-chat-chip');
        if (query && !isSending) sendMessage(query);
        return;
      }

      const detailBtn = e.target.closest('[data-chat-view]');
      if (detailBtn) {
        const pid = Number(detailBtn.getAttribute('data-chat-view'));
        const slug = detailBtn.getAttribute('data-chat-slug') || '';
        const url = detailBtn.getAttribute('data-chat-url') || '';
        if (pid > 0) window.bloomoraChatOpenDetail(pid, { slug, url });
        return;
      }

      const cartBtn = e.target.closest('[data-chat-cart]');
      if (cartBtn) {
        const pid = Number(cartBtn.getAttribute('data-chat-cart'));
        const vid = Number(cartBtn.getAttribute('data-chat-variant') || 0) || null;
        if (pid > 0) window.bloomoraChatAddToCart(pid, vid, cartBtn);
        return;
      }

      const actionBtn = e.target.closest('[data-chat-action]');
      if (actionBtn) {
        const actionType = actionBtn.getAttribute('data-chat-action');
        if (actionType === 'retry' && lastUserMessage && !isSending) {
          sendMessage(lastUserMessage, { skipUserEcho: true });
        } else if (actionType === 'open_login') {
          if (isOpen) toggleChat();
          if (typeof window.openAuthModal === 'function') {
            window.openAuthModal('login');
          }
        }
      }
    });
  }

  async function toggleChat() {
    const win = document.getElementById('bloomora-chat-window');
    if (!win) return;

    isOpen = !isOpen;
    if (isOpen) {
      win.classList.add('open');
      if (!historyLoaded) {
        await loadConversationHistory();
      }
      setTimeout(() => {
        const inp = document.getElementById('bloomora-chat-input');
        if (inp) inp.focus();
      }, 220);
      scrollToBottom();
    } else {
      win.classList.remove('open');
    }
  }

  async function loadConversationHistory() {
    historyLoaded = true;
    const msgsContainer = document.getElementById('bloomora-chat-msgs');
    if (!msgsContainer) return;

    try {
      const res = await fetch(`${API_URL}?action=history&session_id=${encodeURIComponent(sessionId)}`, {
        credentials: 'same-origin'
      });
      if (!res.ok) {
        showInitialGreeting();
        return;
      }
      const data = await res.json();
      if (data && data.success && Array.isArray(data.messages) && data.messages.length > 0) {
        msgsContainer.innerHTML = '';
        data.messages.forEach((m) => {
          if (m.sender === 'user') {
            renderUserBubble(m.message || '', formatTimeFromDate(m.created_at));
          } else if (m.sender === 'bot') {
            const meta = (m.metadata && typeof m.metadata === 'object') ? m.metadata : {};
            renderBotBubble(m.message || '', {
              products: Array.isArray(meta.products) ? meta.products : [],
              articles: Array.isArray(meta.articles) ? meta.articles : [],
              actions: Array.isArray(meta.actions) ? meta.actions : [],
              time: formatTimeFromDate(m.created_at)
            });
          }
        });
        scrollToBottom();
      } else {
        showInitialGreeting();
      }
    } catch (e) {
      showInitialGreeting();
    }
  }

  async function resetConversation() {
    if (isSending) return;
    const resetBtn = document.getElementById('bloomora-chat-reset');
    if (resetBtn) resetBtn.disabled = true;

    try {
      const res = await fetch(`${API_URL}?action=reset`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ action: 'reset', session_id: sessionId })
      });
      const data = await res.json();
      if (data && data.session_id) {
        persistSessionId(data.session_id);
      }
    } catch (e) {
      persistSessionId('sess_' + Math.random().toString(36).substring(2, 10) + '_' + Date.now().toString(36));
    } finally {
      lastUserMessage = '';
      historyLoaded = true;
      const msgsContainer = document.getElementById('bloomora-chat-msgs');
      if (msgsContainer) msgsContainer.innerHTML = '';
      showInitialGreeting();
      if (resetBtn) resetBtn.disabled = false;
      const inp = document.getElementById('bloomora-chat-input');
      if (inp) inp.focus();
    }
  }

  function showInitialGreeting() {
    const msgsContainer = document.getElementById('bloomora-chat-msgs');
    if (!msgsContainer || msgsContainer.children.length > 0) return;

    const greeting =
      'Xin chào bạn! Em là **Bloomora AI Assistant**.\n' +
      'Em có thể giúp bạn chọn mẫu hoa theo dịp và ngân sách, kiểm tra tồn kho, xem mã ưu đãi, tìm hiểu ý nghĩa loài hoa hoặc tra cứu đơn hàng Bloomora.\n\n' +
      'Bạn đang muốn tìm hoa cho dịp nào hôm nay ạ?';

    renderBotBubble(greeting, {
      chips: STARTER_CHIPS
    });
  }

  async function sendMessage(text, options = {}) {
    if (isSending) return;
    const cleanText = String(text || '').trim();
    if (!cleanText) return;

    const input = document.getElementById('bloomora-chat-input');
    const sendBtn = document.getElementById('bloomora-chat-send');

    lastUserMessage = cleanText;
    if (!options.skipUserEcho) {
      renderUserBubble(cleanText);
    }
    input.value = '';

    isSending = true;
    sendBtn.disabled = true;
    scrollToBottom();

    const typingId = showTypingIndicator();

    try {
      const response = await fetch(API_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({
          message: cleanText,
          session_id: sessionId,
          product_id: activeProductContextId || undefined
        })
      });

      const data = await response.json().catch(() => null);
      removeTypingIndicator(typingId);

      if (data && data.session_id) {
        persistSessionId(data.session_id);
      }

      if (response.ok && data && data.success) {
        const replyText = data.reply || data.message || '';
        renderBotBubble(replyText, {
          products: Array.isArray(data.products) ? data.products : [],
          articles: Array.isArray(data.articles) ? data.articles : [],
          actions: Array.isArray(data.actions) ? data.actions : []
        });
      } else {
        const errMsg = (data && (data.reply || data.message))
          ? (data.reply || data.message)
          : 'Xin lỗi bạn, trợ lý Bloomora AI đang gián đoạn kết nối tạm thời. Bạn vui lòng thử gửi lại sau ít phút nhé!';
        renderBotBubble(errMsg, {
          isError: true,
          actions: (data && Array.isArray(data.actions) && data.actions.length > 0)
            ? data.actions
            : [{ type: 'retry', label: 'Thử gửi lại' }]
        });
      }
    } catch (err) {
      console.error('[Bloomora Chat]', err);
      removeTypingIndicator(typingId);
      renderBotBubble(
        'Kết nối tới máy chủ tư vấn đang bị gián đoạn. Bạn kiểm tra mạng hoặc bấm thử gửi lại nhé!',
        {
          isError: true,
          actions: [{ type: 'retry', label: 'Thử gửi lại' }]
        }
      );
    } finally {
      isSending = false;
      sendBtn.disabled = input.value.trim().length === 0;
      input.focus();
      scrollToBottom();
    }
  }

  function renderUserBubble(text, customTime = null) {
    const msgsContainer = document.getElementById('bloomora-chat-msgs');
    if (!msgsContainer) return;

    const row = document.createElement('div');
    row.className = 'bloomora-msg-row user';
    row.innerHTML = `
      <div class="bloomora-msg-bubble">
        <div>${escapeHtml(text).replace(/\n/g, '<br>')}</div>
        <span class="bloomora-msg-time">${escapeHtml(customTime || getCurrentTime())}</span>
      </div>
    `;
    msgsContainer.appendChild(row);
  }

  function renderBotBubble(text, opts = {}) {
    const msgsContainer = document.getElementById('bloomora-chat-msgs');
    if (!msgsContainer) return;

    const products = opts.products || [];
    const articles = opts.articles || [];
    const actions  = opts.actions || [];
    const chips    = opts.chips || [];
    const isError  = !!opts.isError;
    const timeStr  = opts.time || getCurrentTime();

    const row = document.createElement('div');
    row.className = 'bloomora-msg-row bot';

    let html = `
      <div class="bloomora-msg-bubble${isError ? ' is-error' : ''}">
        <div class="bloomora-msg-content">${formatMarkdown(text)}</div>
    `;

    if (products.length > 0) {
      html += `<div class="bloomora-product-cards">`;
      products.forEach((p) => {
        const pid = Number(p.id) || 0;
        if (pid > 0) chatProductsById.set(pid, p);
        const slug = String(p.slug || '').trim();
        const productUrl = slug ? `product.php?slug=${encodeURIComponent(slug)}` : (pid > 0 ? `product.php?id=${encodeURIComponent(pid)}` : '');
        const thumb = p.thumbnail ? escapeHtml(p.thumbnail) : FALLBACK_IMG;
        const priceStr = escapeHtml(p.formatted_price || formatPrice(p.effective_price || p.price));
        const oldPriceHtml = p.formatted_original_price
          ? `<span class="bloomora-card-old-price">${escapeHtml(p.formatted_original_price)}</span>`
          : '';
        const stockQty = Number(p.stock_quantity ?? 1);
        const inStock = stockQty > 0 && p.stock_status !== 'out_of_stock';
        const stockBadge = inStock
          ? `<span class="bloomora-stock-badge">Còn ${stockQty}</span>`
          : `<span class="bloomora-stock-badge is-out">Hết hàng</span>`;
        const scoreBadge = p.score
          ? `<span class="bloomora-card-tag">${escapeHtml(String(p.score))}% hợp</span>`
          : (p.category_name ? `<span class="bloomora-card-tag">${escapeHtml(p.category_name)}</span>` : '');

        html += `
          <div class="bloomora-product-card" data-product-id="${pid}">
            <img class="bloomora-card-thumb" src="${thumb}" alt="${escapeHtml(p.name || 'Hoa tươi Bloomora')}" loading="lazy"
                 onerror="this.src='${FALLBACK_IMG}'" />
            <div class="bloomora-card-body">
              <div class="bloomora-card-title">${escapeHtml(p.name || '')}</div>
              <div class="bloomora-card-meta">
                <span class="bloomora-card-price">${priceStr}</span>
                ${oldPriceHtml}
                ${stockBadge}
                ${scoreBadge}
              </div>
              <div class="bloomora-card-actions">
                <button type="button" class="bloomora-card-btn-view" data-chat-view="${pid}" data-chat-slug="${escapeHtml(slug)}" data-chat-url="${escapeHtml(productUrl)}">
                  Xem chi tiết
                </button>
                ${inStock ? `
                <button type="button" class="bloomora-card-btn-cart" data-chat-cart="${pid}"${p.variant_id ? ` data-chat-variant="${Number(p.variant_id)}"` : ''}>
                  Thêm vào giỏ
                </button>` : ''}
              </div>
            </div>
          </div>
        `;
      });
      html += `</div>`;
    }

    if (articles.length > 0) {
      html += `<div class="bloomora-article-list">`;
      articles.forEach((a) => {
        const href = a.url ? escapeHtml(a.url) : '#';
        html += `
          <a class="bloomora-article-link" href="${href}" target="_blank" rel="noopener">
            <i class="ph ph-newspaper-clipping"></i>
            <span>${escapeHtml(a.title || '')}</span>
          </a>
        `;
      });
      html += `</div>`;
    }

    if (actions.length > 0) {
      html += `<div class="bloomora-quick-replies">`;
      actions.forEach((act) => {
        const type = escapeHtml(act.type || '');
        const label = escapeHtml(act.label || '');
        html += `<button type="button" class="bloomora-action-btn" data-chat-action="${type}">${label}</button>`;
      });
      html += `</div>`;
    }

    if (chips.length > 0) {
      html += `<div class="bloomora-quick-replies">`;
      chips.forEach((chip) => {
        html += `<button type="button" class="bloomora-chip" data-chat-chip="${escapeHtml(chip)}">${escapeHtml(chip)}</button>`;
      });
      html += `</div>`;
    }

    html += `<span class="bloomora-msg-time">${escapeHtml(timeStr)}</span></div>`;
    row.innerHTML = html;
    msgsContainer.appendChild(row);
  }

  function showTypingIndicator() {
    const msgsContainer = document.getElementById('bloomora-chat-msgs');
    const id = 'typing-' + Date.now();
    const row = document.createElement('div');
    row.id = id;
    row.className = 'bloomora-msg-row bot';
    row.innerHTML = `
      <div class="bloomora-typing-bubble">
        <div class="bloomora-dot"></div>
        <div class="bloomora-dot"></div>
        <div class="bloomora-dot"></div>
      </div>
    `;
    msgsContainer.appendChild(row);
    scrollToBottom();
    return id;
  }

  function removeTypingIndicator(id) {
    const el = document.getElementById(id);
    if (el) el.remove();
  }

  function notifyChatUser(message, type = 'info') {
    if (typeof window.showToast === 'function') {
      window.showToast(message, type);
      return;
    }
    alert(message);
  }

  async function hydrateProductForChat(productId) {
    const pid = Number(productId);
    if (!pid || pid <= 0) return null;

    const cached = typeof window.findProductInApp === 'function' ? window.findProductInApp(pid) : null;
    if (cached && Array.isArray(cached.variants)) {
      return cached;
    }

    const res = await fetch(`api/products.php?id=${encodeURIComponent(pid)}`, { credentials: 'same-origin' });
    const json = await res.json().catch(() => null);
    if (!res.ok || !json || !json.success || !json.data) {
      return cached || null;
    }

    if (typeof window.cacheHydratedProduct === 'function') {
      window.cacheHydratedProduct(json.data);
    } else if (typeof AppState !== 'undefined' && Array.isArray(AppState.products)) {
      AppState.products.push(json.data);
    }
    chatProductsById.set(pid, { ...(chatProductsById.get(pid) || {}), ...json.data });
    return json.data;
  }

  window.bloomoraChatOpenDetail = function (productId, meta = {}) {
    const pid = Number(productId);
    if (!pid || pid <= 0) {
      notifyChatUser('Không tìm thấy thông tin sản phẩm để xem chi tiết.', 'error');
      return;
    }

    const stored = chatProductsById.get(pid) || (typeof window.findProductInApp === 'function' ? window.findProductInApp(pid) : null);
    const slug = String((meta && meta.slug) || (stored && stored.slug) || '').trim();
    const targetUrl = slug
      ? `product.php?slug=${encodeURIComponent(slug)}`
      : `product.php?id=${encodeURIComponent(pid)}`;

    if (isOpen) toggleChat();
    window.location.href = targetUrl;
  };

  window.bloomoraChatAddToCart = async function (productId, variantId = null, btnEl = null) {
    const pid = Number(productId);
    if (!pid || pid <= 0) {
      notifyChatUser('Không xác định được sản phẩm để thêm vào giỏ hàng.', 'error');
      return;
    }
    if (typeof window.addToCart !== 'function') {
      notifyChatUser('Chức năng giỏ hàng chưa sẵn sàng trên trang này. Đang chuyển tới trang sản phẩm...', 'warning');
      window.bloomoraChatOpenDetail(pid);
      return;
    }

    const origLabel = btnEl ? btnEl.textContent : '';
    if (btnEl) {
      btnEl.disabled = true;
      btnEl.textContent = 'Đang thêm...';
    }

    try {
      const product = await hydrateProductForChat(pid);
      if (!product) {
        notifyChatUser('Không thể tải thông tin sản phẩm. Vui lòng thử lại sau.', 'error');
        return;
      }

      const opts = {};
      if (variantId && Number(variantId) > 0) {
        opts.variantId = Number(variantId);
      }

      const ok = window.addToCart(product.id, 1, '', [], opts);
      if (ok && btnEl) {
        btnEl.textContent = 'Đã thêm ✓';
        setTimeout(() => {
          btnEl.textContent = origLabel || 'Thêm vào giỏ';
        }, 1200);
      }
    } catch (err) {
      console.error('[Bloomora Chat AddToCart]', err);
      notifyChatUser('Lỗi kết nối khi thêm sản phẩm vào giỏ hàng. Vui lòng thử lại.', 'error');
    } finally {
      if (btnEl) {
        btnEl.disabled = false;
        if (btnEl.textContent === 'Đang thêm...') {
          btnEl.textContent = origLabel || 'Thêm vào giỏ';
        }
      }
    }
  };

  window.bloomoraChatSendChip = function (query) {
    if (!isSending && query) {
      sendMessage(query);
    }
  };

  window.openBloomoraChatWithProduct = function (product) {
    if (!product || !product.id) return;
    activeProductContextId = Number(product.id) || null;
    if (!isOpen) toggleChat();
    const pName = String(product.name || 'mẫu hoa này');
    renderBotBubble(
      `Bạn đang xem **${pName}**. Em có thể tư vấn chi tiết ý nghĩa, dịp tặng phù hợp, cách bảo quản hoặc gợi ý mẫu tương tự theo ngân sách của bạn ạ!`,
      {
        chips: [
          `Ý nghĩa & dịp tặng phù hợp cho "${pName}"?`,
          `Cách bảo quản "${pName}" tươi lâu?`,
          `Gợi ý mẫu hoa tương tự "${pName}"`
        ]
      }
    );
    scrollToBottom();
  };

  function scrollToBottom() {
    const msgs = document.getElementById('bloomora-chat-msgs');
    if (msgs) msgs.scrollTop = msgs.scrollHeight;
  }

  function formatMarkdown(text) {
    let safe = escapeHtml(String(text || ''));
    safe = safe.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
    safe = safe.replace(/__(.*?)__/g, '<strong>$1</strong>');
    safe = safe.replace(/`([^`]+)`/g, '<code>$1</code>');
    safe = safe.replace(/\n/g, '<br>');
    return safe;
  }

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function formatPrice(val) {
    const n = Number(val);
    if (!Number.isFinite(n)) return '0đ';
    return new Intl.NumberFormat('vi-VN').format(n) + 'đ';
  }

  function getCurrentTime() {
    const now = new Date();
    return now.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });
  }

  function formatTimeFromDate(mysqlDateTime) {
    if (!mysqlDateTime) return getCurrentTime();
    const d = new Date(String(mysqlDateTime).replace(' ', 'T'));
    if (Number.isNaN(d.getTime())) return getCurrentTime();
    return d.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });
  }

  function initModalStateWatcher() {
    const syncVisibility = () => {
      const floatGrp = document.getElementById('floatingActionsGroup');
      const chatWin = document.getElementById('bloomora-chat-window');
      let anyModalOpen = document.body.classList.contains('overflow-hidden')
        || document.body.classList.contains('has-modal-open')
        || document.body.classList.contains('cart-open');

      if (!anyModalOpen) {
        const cartDrawer = document.getElementById('cartDrawer');
        if (cartDrawer && !cartDrawer.classList.contains('translate-x-full')) {
          anyModalOpen = true;
        }
      }

      if (!anyModalOpen) {
        for (let i = 0; i < MODAL_IDS.length; i++) {
          const el = document.getElementById(MODAL_IDS[i]);
          if (el && !el.classList.contains('hidden')) {
            anyModalOpen = true;
            break;
          }
        }
      }

      if (anyModalOpen) {
        if (floatGrp) floatGrp.classList.add('hidden-by-modal');
        if (chatWin) chatWin.classList.add('hidden-by-modal');
        if (isOpen) {
          isOpen = false;
          if (chatWin) chatWin.classList.remove('open');
        }
      } else {
        if (floatGrp) floatGrp.classList.remove('hidden-by-modal');
        if (chatWin) chatWin.classList.remove('hidden-by-modal');
      }
    };

    const observer = new MutationObserver(syncVisibility);
    observer.observe(document.body, { attributes: true, attributeFilter: ['class', 'style'] });

    const watchIds = MODAL_IDS.concat(['cartDrawer']);
    watchIds.forEach((id) => {
      const el = document.getElementById(id);
      if (el) {
        observer.observe(el, { attributes: true, attributeFilter: ['class', 'style'] });
      }
    });

    syncVisibility();
  }

  document.addEventListener('DOMContentLoaded', () => {
    createWidgetDOM();
    initModalStateWatcher();
  });
})();
