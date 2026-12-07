/**
 * Bloomora Admin - Module Kiểm duyệt Đánh giá
 */

// ==========================================================================
// 9. PHÂN HỆ KIỂM DUYỆT ĐÁNH GIÁ
// ==========================================================================
let currentReviewsPage = 1;
let currentAdminReviews = [];

async function loadAdminReviews(page = 1) {
  currentReviewsPage = page;
  const status = document.getElementById('statusReviewFilter')?.value || 'all';
  const rating = document.getElementById('ratingReviewFilter')?.value || 'all';
  const q = (document.getElementById('qReviewFilter')?.value || '').trim();
  const tbody = document.getElementById('reviewsTableBody');

  if (tbody) tbody.innerHTML = `<tr><td colspan="7" class="text-center py-10 text-stone-400">Đang tải danh sách đánh giá...</td></tr>`;

  try {
    const query = new URLSearchParams({ page, limit: 15, status, rating, q });
    const res = await fetch(`../api/admin/reviews.php?${query.toString()}`);
    if (res.status === 401) { window.location.href = 'login.php'; return; }
    const json = await res.json();

    if (!json.success) {
      if (tbody) tbody.innerHTML = `<tr><td colspan="7" class="text-center py-8 text-rose-500">${escapeHtml(json.message)}</td></tr>`;
      return;
    }

    if (json.stats) {
      const s = json.stats;
      document.getElementById('statRevTotal').textContent = s.total || 0;
      document.getElementById('statRevPending').textContent = s.pending || 0;
      document.getElementById('statRevApproved').textContent = s.approved || 0;
      document.getElementById('statRevRejected').textContent = (Number(s.rejected || 0) + Number(s.hidden || 0));
    }

    currentAdminReviews = json.data || [];
    renderAdminReviewsTable(currentAdminReviews);
  } catch (err) {
    if (tbody) tbody.innerHTML = `<tr><td colspan="7" class="text-center py-8 text-rose-500">Lỗi kết nối kiểm duyệt.</td></tr>`;
  }
}

function renderAdminReviewsTable(reviews) {
  const tbody = document.getElementById('reviewsTableBody');
  if (!tbody) return;

  if (reviews.length === 0) {
    tbody.innerHTML = `<tr><td colspan="7" class="text-center py-12 text-stone-400">Không tìm thấy đánh giá nào phù hợp.</td></tr>`;
    return;
  }

  tbody.innerHTML = reviews.map(r => {
    let stars = '';
    for (let i = 1; i <= 5; i++) {
      stars += `<i class="ph-fill ph-star ${i <= r.rating ? 'text-amber-400' : 'text-stone-200'}"></i>`;
    }

    let imagesHtml = '<span class="text-stone-300 italic text-[11px]">Không có ảnh</span>';
    if (r.images && r.images.length > 0) {
      imagesHtml = `<div class="flex items-center space-x-1.5 overflow-x-auto py-1">` +
        r.images.map(img => `
          <img src="../${escapeHtml(img.image_url)}" 
               onclick="openAdminLightbox('../${escapeHtml(img.image_url)}')" 
               alt="Ảnh thực tế" 
               class="w-11 h-11 rounded-lg object-cover border border-stone-200 cursor-pointer hover:opacity-80 transition shadow-sm flex-shrink-0" />
        `).join('') + `</div>`;
    }

    let replyHtml = '';
    if (r.reply) {
      replyHtml = `
        <div class="p-2 bg-rose-50/70 rounded-xl border border-rose-100 text-[11px]">
          <div class="font-bold text-rose-700 flex items-center justify-between mb-0.5">
            <span>Bloomora Florist:</span>
            <span class="text-[10px] text-stone-400 font-normal font-mono">${escapeHtml(r.reply.created_at || '')}</span>
          </div>
          <p class="text-stone-700 line-clamp-2">${escapeHtml(r.reply.reply_content)}</p>
        </div>
      `;
    } else {
      replyHtml = `
        <button onclick="openReplyModal(${r.id}, '${escapeHtml(r.user_name || 'Khách hàng')}', '${escapeHtml(r.comment || '')}')" 
                class="text-[11px] font-semibold text-rose-600 hover:text-rose-700 flex items-center space-x-1 hover:underline">
          <i class="ph ph-chat-text"></i>
          <span>Gửi phản hồi shop</span>
        </button>
      `;
    }

    let actionsHtml = `<div class="flex items-center justify-end space-x-1.5 whitespace-nowrap">`;
    if (r.moderation_status === 'pending') {
      actionsHtml += `
        <button onclick="handleModerateReview(${r.id}, 'approve')" class="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-bold text-[11px] shadow-sm transition">
          Duyệt
        </button>
        <button onclick="openRejectModal(${r.id})" class="px-2.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg font-semibold text-[11px] transition">
          Từ chối
        </button>
      `;
    } else if (r.moderation_status === 'approved') {
      actionsHtml += `
        <button onclick="handleModerateReview(${r.id}, 'hide')" class="px-2.5 py-1 bg-stone-100 hover:bg-stone-200 text-stone-600 rounded-lg font-semibold text-[11px] transition">
          Ẩn
        </button>
      `;
    } else {
      actionsHtml += `
        <button onclick="handleModerateReview(${r.id}, 'approve')" class="px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-lg font-semibold text-[11px] transition">
          Duyệt lại
        </button>
      `;
    }
    actionsHtml += `
      <button onclick="openReviewCrudModal(${r.id})" class="p-1.5 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-lg transition" title="Sửa đánh giá"><i class="ph ph-pencil-simple text-sm"></i></button>
      <button onclick="deleteAdminReview(${r.id})" class="p-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg transition" title="Xóa đánh giá"><i class="ph ph-trash text-sm"></i></button>
    </div>`;

    return `
      <tr class="hover:bg-stone-50 transition">
        <td class="py-3 px-4">
          <div class="font-bold text-stone-900">${escapeHtml(r.product_name)}</div>
          <div class="text-[10px] text-stone-400 font-mono">Đơn: #${escapeHtml(r.order_code)}</div>
        </td>
        <td class="py-3 px-4 font-semibold text-stone-800">
          ${escapeHtml(r.user_name || 'Khách hàng')}
        </td>
        <td class="py-3 px-4 max-w-xs">
          <div class="flex items-center mb-1">${stars}</div>
          <p class="text-stone-700 italic">"${escapeHtml(r.comment || '')}"</p>
        </td>
        <td class="py-3 px-4 min-w-[120px]">
          ${imagesHtml}
        </td>
        <td class="py-3 px-4">
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${r.moderation_status === 'approved' ? 'bg-emerald-100 text-emerald-800' : (r.moderation_status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800')}">
            ${r.moderation_status}
          </span>
        </td>
        <td class="py-3 px-4 max-w-xs">
          ${replyHtml}
        </td>
        <td class="py-3 px-4 text-right">
          ${actionsHtml}
        </td>
      </tr>
    `;
  }).join('');
}

async function handleModerateReview(reviewId, modStatus) {
  try {
    const res = await fetch('../api/admin/reviews.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ review_id: reviewId, action: 'moderate', status: modStatus })
    });
    const json = await res.json();
    if (json.success) {
      loadAdminReviews(currentReviewsPage);
    } else {
      alert('Lỗi: ' + json.message);
    }
  } catch (err) {
    alert('Lỗi kết nối kiểm duyệt.');
  }
}

function openRejectModal(reviewId) {
  document.getElementById('rejectReviewId').value = reviewId;
  document.getElementById('rejectPresetReason').value = '';
  document.getElementById('rejectCustomReason').value = '';
  document.getElementById('rejectReviewModal').classList.remove('hidden');
}

function closeRejectModal() {
  document.getElementById('rejectReviewModal').classList.add('hidden');
}

async function handleRejectSubmit(e) {
  e.preventDefault();
  const reviewId = document.getElementById('rejectReviewId').value;
  const reason = document.getElementById('rejectCustomReason').value.trim();

  try {
    const res = await fetch('../api/admin/reviews.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ review_id: reviewId, action: 'moderate', status: 'reject', reason })
    });
    const json = await res.json();
    if (json.success) {
      closeRejectModal();
      loadAdminReviews(currentReviewsPage);
    } else {
      alert('Lỗi: ' + json.message);
    }
  } catch (err) {
    alert('Lỗi máy chủ.');
  }
}

function openReplyModal(reviewId, customerName, commentText) {
  document.getElementById('replyReviewId').value = reviewId;
  document.getElementById('replyModalCustomerName').textContent = `Phản hồi khách: ${customerName}`;
  document.getElementById('replyModalReviewText').textContent = `"${commentText}"`;
  document.getElementById('replyContentInput').value = '';
  document.getElementById('replyReviewModal').classList.remove('hidden');
}

function closeReplyModal() {
  document.getElementById('replyReviewModal').classList.add('hidden');
}

async function handleReplySubmit(e) {
  e.preventDefault();
  const reviewId = document.getElementById('replyReviewId').value;
  const reply_content = document.getElementById('replyContentInput').value.trim();

  try {
    const res = await fetch('../api/admin/reviews.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ review_id: reviewId, action: 'reply', reply_content })
    });
    const json = await res.json();
    if (json.success) {
      closeReplyModal();
      loadAdminReviews(currentReviewsPage);
    } else {
      alert('Lỗi: ' + json.message);
    }
  } catch (err) {
    alert('Lỗi máy chủ.');
  }
}

