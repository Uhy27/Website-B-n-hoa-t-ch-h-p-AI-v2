/**
 * Bloomora Admin - Module Tin tức Hoa & AI Tin tức
 */

// ==========================================================================
// 10B. PHÂN HỆ QUẢN LÝ TIN TỨC HOA
// ==========================================================================
let currentNewsPosts = [];
let currentNewsCategories = [];

async function loadAdminNews() {
  const q = document.getElementById('newsAdminSearch')?.value.trim() || '';
  const categoryId = document.getElementById('newsAdminCatFilter')?.value || '0';
  const status = document.getElementById('newsAdminStatusFilter')?.value || 'all';
  const tbody = document.getElementById('newsAdminTableBody');
  if (tbody) tbody.innerHTML = `<tr><td colspan="7" class="text-center py-8 text-stone-400">Đang tải bài viết...</td></tr>`;

  try {
    const params = new URLSearchParams({ q, category_id: categoryId, status });
    const res = await fetch(`../api/admin/news.php?${params.toString()}`);
    if (res.status === 401) { window.location.href = 'login.php'; return; }
    const json = await res.json();
    if (!json.success) return;

    currentNewsPosts = json.data || [];
    currentNewsCategories = json.categories || [];

    if (json.stats) {
      document.getElementById('statNewsTotal').textContent = json.stats.total || 0;
      document.getElementById('statNewsPublished').textContent = json.stats.published || 0;
      document.getElementById('statNewsFeatured').textContent = json.stats.featured || 0;
      document.getElementById('statNewsHidden').textContent = Number(json.stats.draft || 0) + Number(json.stats.hidden || 0);
    }

    const catFilter = document.getElementById('newsAdminCatFilter');
    const postCatSel = document.getElementById('newsPostCategoryInput');
    if (catFilter) {
      const prev = catFilter.value;
      catFilter.innerHTML = `<option value="0">Tất cả danh mục</option>` + currentNewsCategories.map(c => `<option value="${c.id}">${escapeHtml(c.name)}</option>`).join('');
      catFilter.value = prev;
    }
    if (postCatSel) {
      postCatSel.innerHTML = currentNewsCategories.map(c => `<option value="${c.id}">${escapeHtml(c.name)}</option>`).join('');
    }

    renderAdminNewsTable(currentNewsPosts);
  } catch (e) {
    if (tbody) tbody.innerHTML = `<tr><td colspan="7" class="text-center py-8 text-rose-500">Lỗi tải danh sách tin tức.</td></tr>`;
  }
}

function renderAdminNewsTable(posts) {
  const tbody = document.getElementById('newsAdminTableBody');
  if (!tbody) return;
  if (!posts.length) {
    tbody.innerHTML = `<tr><td colspan="7" class="text-center py-10 text-stone-400">Chưa có bài viết nào phù hợp.</td></tr>`;
    return;
  }
  const badgeMap = {
    published: 'bg-emerald-100 text-emerald-800',
    draft: 'bg-stone-100 text-stone-700',
    hidden: 'bg-amber-100 text-amber-800',
    deleted: 'bg-rose-100 text-rose-700'
  };
  tbody.innerHTML = posts.map(p => `
    <tr class="hover:bg-stone-50 transition">
      <td class="py-3 px-4 font-mono font-bold text-stone-500">#${p.id}</td>
      <td class="py-3 px-4">
        <div class="flex items-center space-x-3">
          <img src="../${escapeHtml(p.thumbnail || 'uploads/products/bouquets/PRD005/main.webp')}" class="w-11 h-11 rounded-xl object-cover border border-stone-200 shrink-0" />
          <div class="min-w-0 max-w-sm">
            <div class="font-bold text-stone-900 line-clamp-2 break-words leading-snug">${escapeHtml(p.title)}</div>
            <div class="text-[10px] text-stone-400 font-mono truncate mt-0.5">${escapeHtml(p.slug)}</div>
          </div>
        </div>
      </td>
      <td class="py-3 px-4"><span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 font-semibold">${escapeHtml(p.category_name)}</span></td>
      <td class="py-3 px-4">
        <button onclick="quickToggleNewsPost(${p.id}, {is_featured: ${Number(p.is_featured) === 1 ? 0 : 1}})" class="px-2 py-0.5 rounded-full text-[10px] font-bold border ${Number(p.is_featured) === 1 ? 'bg-amber-100 text-amber-800 border-amber-300' : 'bg-stone-50 text-stone-400 border-stone-200'}">
          ${Number(p.is_featured) === 1 ? '★ Nổi bật' : 'Thường'}
        </button>
      </td>
      <td class="py-3 px-4"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${badgeMap[p.status] || 'bg-stone-100'}">${escapeHtml(p.status)}</span></td>
      <td class="py-3 px-4 font-mono text-[11px] text-stone-500">${escapeHtml((p.published_at || p.created_at || '').slice(0, 16))}</td>
      <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
        ${p.status === 'published'
          ? `<button onclick="quickToggleNewsPost(${p.id}, {status: 'hidden'})" class="px-2 py-1 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-lg text-[11px] font-semibold">Ẩn</button>`
          : `<button onclick="quickToggleNewsPost(${p.id}, {status: 'published'})" class="px-2 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-lg text-[11px] font-semibold">Xuất bản</button>`}
        <button onclick="openNewsPostModal(${p.id})" class="p-1.5 bg-stone-100 hover:bg-stone-200 text-stone-700 rounded-lg"><i class="ph ph-pencil-simple text-sm"></i></button>
        <button onclick="softDeleteNewsPost(${p.id})" class="p-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-lg"><i class="ph ph-trash text-sm"></i></button>
      </td>
    </tr>
  `).join('');
}

function openNewsPostModal(id = null) {
  const modal = document.getElementById('newsPostModal');
  if (!modal) return;
  const p = id ? currentNewsPosts.find(x => Number(x.id) === Number(id)) : null;
  document.getElementById('newsPostModalTitle').textContent = p ? `Sửa Bài Viết #${p.id}` : 'Thêm Bài Viết Mới';
  document.getElementById('newsPostIdInput').value = p ? p.id : '';
  document.getElementById('newsPostTitleInput').value = p ? (p.title || '') : '';
  document.getElementById('newsPostCategoryInput').value = p ? String(p.category_id) : (currentNewsCategories[0]?.id || '1');
  document.getElementById('newsPostThumbInput').value = p ? (p.thumbnail || '') : 'uploads/products/bouquets/PRD005/main.webp';
  document.getElementById('newsPostStatusInput').value = p ? (p.status || 'published') : 'published';
  document.getElementById('newsPostExcerptInput').value = p ? (p.excerpt || '') : '';
  document.getElementById('newsPostContentInput').value = p ? (p.content || '') : '';
  document.getElementById('newsPostFeaturedInput').checked = !!(p && Number(p.is_featured) === 1);
  modal.classList.remove('hidden');
}

function closeNewsPostModal() {
  document.getElementById('newsPostModal')?.classList.add('hidden');
}

async function uploadNewsThumbnail(inputEl) {
  const file = inputEl.files?.[0];
  if (!file) return;
  const fd = new FormData();
  fd.append('image', file);
  try {
    const res = await fetch('../api/admin/upload.php', { method: 'POST', body: fd });
    const json = await res.json();
    if (json.success && json.url) {
      document.getElementById('newsPostThumbInput').value = json.url;
      showAdminToast('Đã upload ảnh đại diện bài viết!', 'success');
    } else {
      showAdminToast(json.message || 'Upload ảnh thất bại.', 'error');
    }
  } catch (e) {
    showAdminToast('Lỗi upload ảnh.', 'error');
  }
}

async function handleSaveNewsPost(e) {
  e.preventDefault();
  const id = document.getElementById('newsPostIdInput').value;
  const payload = {
    title: document.getElementById('newsPostTitleInput').value.trim(),
    category_id: Number(document.getElementById('newsPostCategoryInput').value || 1),
    thumbnail: document.getElementById('newsPostThumbInput').value.trim(),
    status: document.getElementById('newsPostStatusInput').value,
    excerpt: document.getElementById('newsPostExcerptInput').value.trim(),
    content: document.getElementById('newsPostContentInput').value.trim(),
    is_featured: document.getElementById('newsPostFeaturedInput').checked ? 1 : 0
  };
  try {
    const url = id ? `../api/admin/news.php?id=${id}` : '../api/admin/news.php';
    const res = await fetch(url, {
      method: id ? 'PUT' : 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const json = await res.json();
    if (json.success) {
      showAdminToast(json.message || 'Đã lưu bài viết!', 'success');
      closeNewsPostModal();
      loadAdminNews();
    } else {
      showAdminToast(json.message || 'Không thể lưu bài viết.', 'error');
    }
  } catch (err) {
    showAdminToast('Lỗi kết nối máy chủ.', 'error');
  }
}

async function quickToggleNewsPost(id, patch) {
  const res = await fetch(`../api/admin/news.php?id=${id}`, {
    method: 'PUT',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(patch)
  });
  const json = await res.json();
  if (json.success) {
    showAdminToast(json.message || 'Đã cập nhật!', 'success');
    loadAdminNews();
  }
}

async function softDeleteNewsPost(id) {
  if (!confirm(`Chuyển bài viết #${id} vào thùng rác (xóa mềm)?`)) return;
  const res = await fetch(`../api/admin/news.php?id=${id}`, { method: 'DELETE' });
  const json = await res.json();
  if (json.success) {
    showAdminToast(json.message || 'Đã xóa mềm bài viết.', 'success');
    loadAdminNews();
  }
}

async function openNewsCategoryModal() {
  document.getElementById('newsCategoryModal')?.classList.remove('hidden');
  const res = await fetch('../api/admin/news.php?type=categories');
  const json = await res.json();
  const box = document.getElementById('newsCategoriesListBox');
  if (!box) return;
  box.innerHTML = (json.data || []).map(c => `
    <div class="flex items-center justify-between p-2.5 bg-stone-50 border border-stone-200 rounded-xl">
      <div>
        <strong class="text-stone-900">${escapeHtml(c.name)}</strong>
        <span class="block text-[10px] text-stone-400 font-mono">${escapeHtml(c.slug)} • ${c.post_count || 0} bài</span>
      </div>
      <button type="button" onclick="deleteNewsCategory(${c.id})" class="p-1.5 text-rose-600 hover:bg-rose-100 rounded-lg"><i class="ph ph-trash"></i></button>
    </div>
  `).join('');
}

function closeNewsCategoryModal() {
  document.getElementById('newsCategoryModal')?.classList.add('hidden');
}

async function handleSaveNewsCategory(e) {
  e.preventDefault();
  const name = document.getElementById('newNewsCatName').value.trim();
  if (!name) return;
  const res = await fetch('../api/admin/news.php?type=categories', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ name })
  });
  const json = await res.json();
  if (json.success) {
    document.getElementById('newNewsCatName').value = '';
    showAdminToast(json.message, 'success');
    openNewsCategoryModal();
    loadAdminNews();
  } else {
    showAdminToast(json.message || 'Lỗi thêm danh mục.', 'error');
  }
}

async function deleteNewsCategory(id) {
  const res = await fetch(`../api/admin/news.php?type=categories&id=${id}`, { method: 'DELETE' });
  const json = await res.json();
  if (json.success) {
    showAdminToast(json.message, 'success');
    openNewsCategoryModal();
    loadAdminNews();
  } else {
    showAdminToast(json.message || 'Không thể xóa danh mục.', 'error');
  }
}

// ==========================================================================
// 10C. PHÂN HỆ AI TỰ ĐỘNG CẬP NHẬT TIN TỨC HOA
// ==========================================================================
let currentAiNewsPosts = [];

async function loadAdminNewsAI() {
  try {
    const res = await fetch('../api/admin/news_ai.php');
    if (res.status === 401) { window.location.href = 'login.php'; return; }
    const json = await res.json();
    if (!json.success) return;

    const st = json.stats || {};
    document.getElementById('statAiTotal').textContent = st.total_ai || 0;
    document.getElementById('statAiPending').textContent = st.pending_review || 0;
    document.getElementById('statAiPublished').textContent = st.published || 0;
    document.getElementById('statAiRejected').textContent = st.rejected || 0;

    const cfg = json.settings || {};
    document.getElementById('statAiLastRun').textContent = cfg.last_run_at ? `${cfg.last_run_at}${cfg.last_error ? ' • Lỗi: ' + cfg.last_error : ' • OK'}` : 'Chưa chạy lần nào';

    const ks = json.api_key_status || {};
    const keyBadge = document.getElementById('statAiKeyBadge');
    if (keyBadge) {
      keyBadge.innerHTML = ks.configured
        ? `<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">API Key (.env) sẵn sàng (${ks.has_gemini_key ? 'Gemini' : ''}${ks.has_gemini_key && ks.has_openai_key ? ' + ' : ''}${ks.has_openai_key ? 'OpenAI' : ''})</span>`
        : `<span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 font-bold">Chưa cấu hình GEMINI_API_KEY / OPENAI_API_KEY trong .env</span>`;
    }

    document.getElementById('aiAutoEnabledInput').checked = cfg.auto_enabled === '1';
    document.getElementById('aiPostsPerRunInput').value = cfg.posts_per_run || '3';
    document.getElementById('aiFrequencyInput').value = cfg.frequency_minutes || '360';
    document.getElementById('aiDailyLimitInput').value = cfg.daily_limit || '10';
    document.getElementById('aiProviderInput').value = cfg.ai_provider || 'gemini';
    document.getElementById('aiModelInput').value = cfg.ai_model || 'gemini-2.0-flash';
    try {
      const tArr = JSON.parse(cfg.selected_topics || '[]');
      document.getElementById('aiTopicsInput').value = Array.isArray(tArr) ? tArr.join(', ') : (cfg.selected_topics || '');
    } catch (e) {
      document.getElementById('aiTopicsInput').value = cfg.selected_topics || '';
    }

    // Sources
    const srcBox = document.getElementById('newsAiSourcesList');
    if (srcBox) {
      const srcs = json.sources || [];
      srcBox.innerHTML = srcs.map(s => `
        <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-stone-50 border border-stone-200">
          <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2">
              <strong class="text-stone-900 truncate">${escapeHtml(s.name)}</strong>
              <span class="px-1.5 py-0.5 rounded bg-stone-200 text-[10px] font-bold uppercase">${escapeHtml(s.source_type)}</span>
              <span class="px-1.5 py-0.5 rounded text-[10px] font-bold ${Number(s.is_active) === 1 ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-200 text-stone-500'}">${Number(s.is_active) === 1 ? 'Bật' : 'Tắt'}</span>
            </div>
            <p class="text-[10px] text-stone-400 font-mono truncate">${escapeHtml(s.url)}</p>
          </div>
          <button type="button" onclick="toggleNewsSource(${s.id}, ${Number(s.is_active) === 1 ? 0 : 1}, '${escapeHtml(s.name)}', '${escapeHtml(s.source_type)}', '${escapeHtml(s.url)}')" class="px-2 py-1 rounded-lg bg-white border border-stone-200 font-semibold">${Number(s.is_active) === 1 ? 'Tắt' : 'Bật'}</button>
          <button type="button" onclick="deleteNewsSource(${s.id})" class="p-1.5 text-rose-600 hover:bg-rose-100 rounded-lg"><i class="ph ph-trash"></i></button>
        </div>
      `).join('') || '<p class="text-stone-400 italic">Chưa có nguồn tin nào.</p>';
    }

    // AI Posts Queue
    currentAiNewsPosts = json.posts || [];
    const tbody = document.getElementById('newsAiPostsBody');
    if (tbody) {
      const badge = {
        pending_review: 'bg-amber-100 text-amber-800',
        draft: 'bg-stone-100 text-stone-700',
        published: 'bg-emerald-100 text-emerald-800',
        rejected: 'bg-rose-100 text-rose-800'
      };
      tbody.innerHTML = currentAiNewsPosts.map(p => `
        <tr class="hover:bg-stone-50">
          <td class="py-3 px-4 max-w-xs">
            <div class="font-bold text-stone-900 line-clamp-2 break-words">${escapeHtml(p.title)}</div>
            ${Number(p.image_missing) === 1 ? '<span class="text-[10px] text-amber-700 font-semibold">⚠ Thiếu ảnh đại diện</span>' : ''}
          </td>
          <td class="py-3 px-4 max-w-[180px]">
            <div class="font-semibold text-stone-700 truncate">${escapeHtml(p.source_name || '')}</div>
            ${p.source_url ? `<a href="${escapeHtml(p.source_url)}" target="_blank" rel="noopener" class="text-[10px] text-rose-600 hover:underline font-mono truncate block">Nguồn gốc ↗</a>` : ''}
          </td>
          <td class="py-3 px-4"><span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 font-semibold">${escapeHtml(p.category_name)}</span></td>
          <td class="py-3 px-4 font-mono text-[11px] text-stone-500">${escapeHtml((p.created_at || '').slice(0, 16))}</td>
          <td class="py-3 px-4"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${badge[p.status] || 'bg-stone-100'}">${escapeHtml(p.status)}</span></td>
          <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
            <button onclick="previewAiNewsPost(${p.id})" class="px-2 py-1 bg-stone-100 hover:bg-stone-200 rounded-lg font-semibold">Xem</button>
            <button onclick="editAiPostInNewsModal(${p.id})" class="px-2 py-1 bg-stone-100 hover:bg-stone-200 rounded-lg font-semibold">Sửa</button>
            ${p.status !== 'published' ? `<button onclick="approveAiNewsPost(${p.id})" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-bold">Duyệt</button>` : ''}
            ${p.status !== 'rejected' ? `<button onclick="rejectAiNewsPost(${p.id})" class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-lg font-semibold">Từ chối</button>` : ''}
          </td>
        </tr>
      `).join('') || `<tr><td colspan="6" class="text-center py-8 text-stone-400">Chưa có bài viết AI nào được tạo.</td></tr>`;
    }

    // Logs
    const logBox = document.getElementById('newsAiLogsBox');
    if (logBox) {
      logBox.innerHTML = (json.logs || []).map(l => `
        <div class="p-2 rounded-lg border ${l.level === 'error' ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-stone-50 border-stone-200 text-stone-700'}">
          [${escapeHtml(l.created_at)}] <strong>${escapeHtml(l.level.toUpperCase())}</strong> ${l.source_name ? `(${escapeHtml(l.source_name)})` : ''}: ${escapeHtml(l.message)}
        </div>
      `).join('') || '<p class="text-stone-400">Chưa có nhật ký chạy.</p>';
    }
  } catch (e) {
    showAdminToast('Lỗi tải dữ liệu AI Tin tức.', 'error');
  }
}

async function handleSaveNewsAiSettings(e) {
  e.preventDefault();
  const topics = document.getElementById('aiTopicsInput').value.split(',').map(s => s.trim()).filter(Boolean);
  const res = await fetch('../api/admin/news_ai.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      action: 'save_settings',
      auto_enabled: document.getElementById('aiAutoEnabledInput').checked ? 1 : 0,
      posts_per_run: Number(document.getElementById('aiPostsPerRunInput').value || 3),
      frequency_minutes: Number(document.getElementById('aiFrequencyInput').value || 360),
      daily_limit: Number(document.getElementById('aiDailyLimitInput').value || 10),
      ai_provider: document.getElementById('aiProviderInput').value,
      ai_model: document.getElementById('aiModelInput').value.trim(),
      selected_topics: topics
    })
  });
  const json = await res.json();
  showAdminToast(json.message || 'Đã lưu cấu hình AI.', json.success ? 'success' : 'error');
}

async function handleAddNewsSource(e) {
  e.preventDefault();
  const res = await fetch('../api/admin/news_ai.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      action: 'save_source',
      name: document.getElementById('srcNameInput').value.trim(),
      source_type: document.getElementById('srcTypeInput').value,
      url: document.getElementById('srcUrlInput').value.trim(),
      is_active: 1
    })
  });
  const json = await res.json();
  if (json.success) {
    document.getElementById('srcNameInput').value = '';
    document.getElementById('srcUrlInput').value = '';
    showAdminToast(json.message, 'success');
    loadAdminNewsAI();
  } else {
    showAdminToast(json.message || 'Không thể thêm nguồn tin.', 'error');
  }
}

async function toggleNewsSource(id, nextActive, name, type, url) {
  const res = await fetch('../api/admin/news_ai.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'save_source', id, name, source_type: type, url, is_active: nextActive })
  });
  const json = await res.json();
  if (json.success) loadAdminNewsAI();
}

async function deleteNewsSource(id) {
  if (!confirm('Xóa nguồn tin này?')) return;
  const res = await fetch('../api/admin/news_ai.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'delete_source', id })
  });
  const json = await res.json();
  if (json.success) loadAdminNewsAI();
}

async function triggerNewsAiRunNow(btn) {
  if (btn) { btn.disabled = true; btn.innerHTML = 'Đang chạy...'; }
  try {
    const res = await fetch('../api/admin/news_ai.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'run_now' })
    });
    const json = await res.json();
    if (json.success) {
      showAdminToast(`Hoàn tất: tạo ${json.posts_created || 0} bài, bỏ qua trùng ${json.duplicates_skipped || 0}.`, json.error_message ? 'warning' : 'success');
      loadAdminNewsAI();
    } else {
      showAdminToast(json.message || 'Chạy thu thập thất bại.', 'error');
    }
  } finally {
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="ph ph-play"></i><span>Chạy Thu Thập Ngay</span>'; }
  }
}

function previewAiNewsPost(id) {
  const p = currentAiNewsPosts.find(x => Number(x.id) === Number(id));
  if (!p) return;
  document.getElementById('aiPreviewTitle').textContent = p.title || '';
  document.getElementById('aiPreviewMeta').innerHTML = `Danh mục: <strong>${escapeHtml(p.category_name)}</strong> • Nguồn: ${escapeHtml(p.source_name || '')} • Từ khóa SEO: <em>${escapeHtml(p.seo_keywords || '')}</em>`;
  document.getElementById('aiPreviewBody').innerHTML = p.content || '';
  document.getElementById('newsAiPreviewModal').classList.remove('hidden');
}

function editAiPostInNewsModal(id) {
  const p = currentAiNewsPosts.find(x => Number(x.id) === Number(id));
  if (!p) return;
  currentNewsPosts = currentAiNewsPosts;
  if (!currentNewsCategories.length) {
    loadAdminNews().then(() => openNewsPostModal(id));
  } else {
    openNewsPostModal(id);
  }
}

async function approveAiNewsPost(id) {
  const res = await fetch('../api/admin/news_ai.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'approve_post', post_id: id })
  });
  const json = await res.json();
  showAdminToast(json.message || 'Đã duyệt!', json.success ? 'success' : 'error');
  loadAdminNewsAI();
}

async function rejectAiNewsPost(id) {
  const reason = prompt('Nhập lý do từ chối bài viết AI:', 'Nội dung chưa phù hợp với phong cách Bloomora');
  if (reason === null) return;
  const res = await fetch('../api/admin/news_ai.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'reject_post', post_id: id, reason })
  });
  const json = await res.json();
  showAdminToast(json.message || 'Đã từ chối!', json.success ? 'success' : 'error');
  loadAdminNewsAI();
}

