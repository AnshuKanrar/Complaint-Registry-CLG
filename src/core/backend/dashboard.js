/**
 * Dashboard ledger, search, complaint creation modal, Me Too upvotes,
 * complaint detail/status workflow, and notifications feed.
 */
(function initDashboard() {
    const complaintsEndpoint = '../../backend/api/complaints.php';
    const createEndpoint = '../../backend/api/complaints_create.php';
    const detailEndpoint = '../../backend/api/complaint_detail.php';
    const statusEndpoint = '../../backend/api/complaint_status.php';
    const upvoteEndpoint = '../../backend/api/upvote.php';
    const notificationsEndpoint = '../../backend/api/notifications.php';
    const metaEndpoint = '../../backend/api/meta.php';

    let metaData = { hostels: [], categories: [] };
    let currentComplaints = [];
    let currentQuery = '';
    let activeDetailComplaintId = 0;

    const CATEGORY_ICONS = {
        'Plumbing': '💧',
        'Electrical': '⚡',
        'Furniture & Fittings': '🪑',
        'Internet / Wi-Fi': '📶',
        'Mess & Food': '🍽️',
        'Cleanliness & Washrooms': '🧼',
        'Noise & Discipline': '🔊',
        'Other': '📝',
    };

    const STATUS_BADGE_MAP = {
        unresolved: { cls: 'status-pending', label: 'Pending' },
        in_progress: { cls: 'status-progress', label: 'In Progress' },
        finished: { cls: 'status-done', label: 'Done' },
    };

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    function formatRelativeTime(mysqlTimestamp) {
        if (!mysqlTimestamp) {
            return 'recently';
        }
        const iso = String(mysqlTimestamp).replace(' ', 'T');
        const date = new Date(iso);
        if (Number.isNaN(date.getTime())) {
            return escapeHtml(mysqlTimestamp);
        }

        const diffSec = Math.max(0, Math.floor((Date.now() - date.getTime()) / 1000));
        if (diffSec < 60) return 'just now';
        const diffMin = Math.floor(diffSec / 60);
        if (diffMin < 60) return `${diffMin} min${diffMin === 1 ? '' : 's'} ago`;
        const diffHr = Math.floor(diffMin / 60);
        if (diffHr < 24) return `${diffHr} hour${diffHr === 1 ? '' : 's'} ago`;
        const diffDay = Math.floor(diffHr / 24);
        if (diffDay < 30) return `${diffDay} day${diffDay === 1 ? '' : 's'} ago`;
        return date.toLocaleDateString();
    }

    function showBoxFeedback(boxId, message, isError) {
        const box = document.getElementById(boxId);
        if (!box) {
            return;
        }
        box.textContent = message;
        box.classList.remove('d-none');
        box.style.padding = '0.5rem 0.75rem';
        box.style.borderRadius = '8px';
        box.style.backgroundColor = isError ? '#f8d7da' : '#d3e4cd';
        box.style.color = isError ? '#58151c' : '#254621';
    }

    function clearBoxFeedback(boxId) {
        const box = document.getElementById(boxId);
        if (box) {
            box.textContent = '';
            box.classList.add('d-none');
        }
    }

    function renderComplaints() {
        const listEl = document.getElementById('complaintList');
        const countEl = document.getElementById('complaintCount');
        if (!listEl || !countEl) {
            return;
        }

        const total = currentComplaints.length;
        countEl.textContent = currentQuery
            ? `Showing ${total} result${total === 1 ? '' : 's'} for "${currentQuery}"`
            : `Showing ${total} of ${total} results`;

        if (total === 0) {
            listEl.innerHTML = `
                <li class="complaint-row theme-list-item px-4 py-4 text-center opacity-75">
                    No complaints match your search yet.
                </li>`;
            return;
        }

        const isAuthenticated = Boolean(window.CB_SESSION?.authenticated);

        listEl.innerHTML = currentComplaints.map((c) => {
            const icon = CATEGORY_ICONS[c.category_name] || '📝';
            const badge = STATUS_BADGE_MAP[c.status] || { cls: 'status-pending', label: c.status_label || c.status };
            const activeCls = c.upvoted_by_me ? ' is-active' : '';
            const upvoteTitle = c.upvoted_by_me ? 'Upvoted Me Too' : 'Upvote Me Too';
            const roomPart = c.room_no ? ` &middot; Room ${escapeHtml(c.room_no)}` : '';
            const proofPart = (c.proof_count > 0 && isAuthenticated)
                ? ` &middot; <a href="../../backend/api/proof.php?complaint_id=${c.complaint_id}" target="_blank" rel="noopener" style="color: inherit;">View Proof</a>`
                : '';

            return `
                <li class="complaint-row theme-list-item d-flex flex-wrap flex-sm-nowrap align-items-center justify-content-between gap-3 px-4 py-3" data-complaint-id="${c.complaint_id}">
                    <div class="d-flex align-items-center gap-3">
                        <div class="d-flex align-items-center justify-content-center issue-icon">
                            ${icon}
                        </div>
                        <div>
                            <div class="fw-semibold complaint-title">
                                <a href="#complaintDetailModal" data-detail-id="${c.complaint_id}" class="text-decoration-none" style="color: inherit;">
                                    ${escapeHtml(c.title)}
                                </a>
                            </div>
                            <small class="complaint-meta opacity-75">
                                <span class="fw-semibold">${escapeHtml(c.hostel_name)}</span>${roomPart} &middot; ${escapeHtml(c.category_name)} &middot; Filed ${formatRelativeTime(c.created_at)}${proofPart}
                            </small>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-auto ms-sm-0">
                        <span class="status-pill ${badge.cls}">${escapeHtml(badge.label)}</span>
                        <button type="button" class="btn-square-curved${activeCls}" data-upvote-id="${c.complaint_id}" title="${upvoteTitle}" aria-label="Upvote">
                            👍
                        </button>
                        <span class="font3 small fw-semibold" data-upvote-count="${c.complaint_id}">${c.supporter_count}</span>
                    </div>
                </li>`;
        }).join('');
    }

    async function loadComplaints(query = '') {
        currentQuery = query;
        const url = query
            ? `${complaintsEndpoint}?q=${encodeURIComponent(query)}`
            : complaintsEndpoint;

        const response = await fetch(url, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' },
        });
        if (!response.ok) {
            return;
        }
        const data = await response.json();
        currentComplaints = Array.isArray(data.complaints) ? data.complaints : [];
        renderComplaints();
    }

    function renderDetailModal(data) {
        const titleEl = document.getElementById('detailTitle');
        const bodyEl = document.getElementById('detailBody');
        const statusForm = document.getElementById('statusUpdateForm');
        const statusSelect = document.getElementById('detailStatusSelect');
        const messageInput = document.getElementById('detailStatusMessage');
        if (!titleEl || !bodyEl || !statusForm) {
            return;
        }

        clearBoxFeedback('statusUpdateFeedback');

        const c = data.complaint;
        if (!c) {
            titleEl.textContent = 'Complaint Not Found';
            bodyEl.innerHTML = '<p class="small opacity-75 mb-0">Unable to load complaint details.</p>';
            statusForm.classList.add('d-none');
            return;
        }

        activeDetailComplaintId = c.complaint_id;
        const badge = STATUS_BADGE_MAP[c.status] || { cls: 'status-pending', label: c.status_label || c.status };
        const roomPart = c.room_no ? ` &middot; Room ${escapeHtml(c.room_no)}` : '';

        titleEl.textContent = `${c.code} — ${c.title}`;

        const proofsHtml = (Array.isArray(data.proofs) && data.proofs.length > 0)
            ? `<div class="mb-3">
                    <div class="small fw-semibold mb-1">Attached Proof</div>
                    <div class="d-flex flex-wrap gap-2">
                        ${data.proofs.map((p) => `<a href="${escapeHtml(p.url)}" target="_blank" rel="noopener"><img src="${escapeHtml(p.url)}" alt="Complaint proof" style="max-height: 110px; border-radius: 8px; border: 1px solid rgba(80, 75, 56, 0.25);"></a>`).join('')}
                    </div>
               </div>`
            : '';

        const timeline = Array.isArray(data.timeline) ? data.timeline : [];
        const timelineHtml = timeline.length > 0
            ? timeline.map((t) => {
                const newLbl = (STATUS_BADGE_MAP[t.new_status]?.label) || t.new_status;
                const oldLbl = t.old_status ? ((STATUS_BADGE_MAP[t.old_status]?.label) || t.old_status) : null;
                const transition = oldLbl ? `${oldLbl} &rarr; ${newLbl}` : newLbl;
                const msgPart = t.message ? `<div class="small">${escapeHtml(t.message)}</div>` : '';
                return `
                    <div class="notif-item py-2">
                        <div class="small fw-semibold">${transition} &middot; <span class="opacity-75">${escapeHtml(t.changed_by_name)}</span></div>
                        ${msgPart}
                        <small class="font3 opacity-75">${formatRelativeTime(t.created_at)}</small>
                    </div>`;
            }).join('')
            : '<div class="small opacity-75">No timeline updates yet.</div>';

        bodyEl.innerHTML = `
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <small class="font3 opacity-75">
                    ${escapeHtml(c.hostel_name)}${roomPart} &middot; ${escapeHtml(c.category_name)} &middot; Raised by ${escapeHtml(c.raised_by)}
                </small>
                <span class="status-pill ${badge.cls}">${escapeHtml(badge.label)}</span>
            </div>
            <p class="small mb-3">${escapeHtml(c.description || '')}</p>
            ${proofsHtml}
            <div class="mb-2">
                <div class="small fw-semibold mb-1">Status Timeline</div>
                <div>${timelineHtml}</div>
            </div>`;

        if (data.can_update_status) {
            statusForm.classList.remove('d-none');
            if (statusSelect) {
                statusSelect.value = c.status;
            }
            if (messageInput) {
                messageInput.value = '';
            }
        } else {
            statusForm.classList.add('d-none');
        }
    }

    async function loadComplaintDetail(complaintId) {
        const titleEl = document.getElementById('detailTitle');
        const bodyEl = document.getElementById('detailBody');
        if (titleEl) titleEl.textContent = 'Loading complaint...';
        if (bodyEl) bodyEl.innerHTML = '<p class="small opacity-75 mb-0">Loading details...</p>';

        const response = await fetch(`${detailEndpoint}?id=${encodeURIComponent(complaintId)}`, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' },
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            if (titleEl) titleEl.textContent = 'Error';
            if (bodyEl) bodyEl.innerHTML = `<p class="small opacity-75 mb-0">${escapeHtml(data.error || 'Could not load complaint.')}</p>`;
            return;
        }
        renderDetailModal(data);
    }

    async function loadNotifications() {
        const feedEl = document.getElementById('notificationsFeed');
        if (!feedEl) {
            return;
        }

        if (!window.CB_SESSION?.authenticated) {
            feedEl.innerHTML = `
                <div class="notif-item theme-list-item px-4 py-3">
                    <div class="fw-semibold">Sign in for live notifications</div>
                    <div class="small opacity-75">Log in to see status changes and "Me Too" upvotes on your complaints.</div>
                </div>`;
            return;
        }

        const response = await fetch(notificationsEndpoint, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' },
        });
        if (!response.ok) {
            return;
        }
        const data = await response.json();
        const items = Array.isArray(data.notifications) ? data.notifications : [];

        if (items.length === 0) {
            feedEl.innerHTML = `
                <div class="notif-item theme-list-item px-4 py-3">
                    <div class="fw-semibold">You're all caught up</div>
                    <div class="small opacity-75">No updates or upvotes on your complaints yet.</div>
                </div>`;
            return;
        }

        feedEl.innerHTML = items.map((item) => `
            <div class="notif-item theme-list-item px-4 py-3">
                <div class="fw-semibold">${escapeHtml(item.title)}</div>
                <div class="small opacity-75">${escapeHtml(item.body)}</div>
                <small class="font3 opacity-75">${formatRelativeTime(item.created_at)}</small>
            </div>`).join('');
    }

    function updateCategoryOptions() {
        const hostelSelect = document.getElementById('complaintHostel');
        const categorySelect = document.getElementById('complaintCategory');
        if (!hostelSelect || !categorySelect) {
            return;
        }

        const selectedHostelId = Number(hostelSelect.value || 0);
        const previousCat = categorySelect.value;

        const filtered = selectedHostelId > 0
            ? metaData.categories.filter((cat) => Array.isArray(cat.hostel_ids) && cat.hostel_ids.includes(selectedHostelId))
            : metaData.categories;

        categorySelect.innerHTML = '<option value="">Select category</option>';
        filtered.forEach((cat) => {
            const opt = document.createElement('option');
            opt.value = String(cat.category_id);
            opt.dataset.scope = cat.scope;
            opt.textContent = cat.scope === 'room' ? `${cat.name} (Room-level)` : cat.name;
            categorySelect.appendChild(opt);
        });

        if (previousCat && filtered.some((cat) => String(cat.category_id) === previousCat)) {
            categorySelect.value = previousCat;
        }

        updateRoomRequirement();
    }

    function updateRoomRequirement() {
        const categorySelect = document.getElementById('complaintCategory');
        const roomInput = document.getElementById('complaintRoom');
        const roomLabel = document.getElementById('complaintRoomLabel');
        if (!categorySelect || !roomInput || !roomLabel) {
            return;
        }

        const selectedOption = categorySelect.options[categorySelect.selectedIndex];
        const scope = selectedOption ? selectedOption.dataset.scope : '';
        const isRoomScoped = scope === 'room';

        roomInput.required = isRoomScoped;
        roomLabel.textContent = isRoomScoped
            ? 'Room Number (required for this category)'
            : 'Room Number (optional)';
    }

    function applyStudentDefaults() {
        const profile = window.CB_SESSION?.user?.student_profile;
        if (!profile) {
            return;
        }

        const hostelSelect = document.getElementById('complaintHostel');
        const roomInput = document.getElementById('complaintRoom');

        if (hostelSelect && profile.hostel_id && !hostelSelect.value) {
            hostelSelect.value = String(profile.hostel_id);
            updateCategoryOptions();
        }
        if (roomInput && profile.room_no && !roomInput.value) {
            roomInput.value = profile.room_no;
        }
    }

    async function loadMeta() {
        const hostelSelect = document.getElementById('complaintHostel');
        if (!hostelSelect) {
            return;
        }

        const response = await fetch(metaEndpoint, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' },
        });
        if (!response.ok) {
            return;
        }

        metaData = await response.json();

        hostelSelect.innerHTML = '<option value="">Select hostel</option>';
        (metaData.hostels || []).forEach((h) => {
            const opt = document.createElement('option');
            opt.value = String(h.hostel_id);
            opt.textContent = `${h.name} (${h.code})`;
            hostelSelect.appendChild(opt);
        });

        updateCategoryOptions();
        applyStudentDefaults();
    }

    function bindSearch() {
        const searchForm = document.getElementById('searchForm');
        const searchInput = document.getElementById('searchInput');
        if (!searchForm || !searchInput) {
            return;
        }

        let debounceTimer = null;
        searchInput.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                loadComplaints(searchInput.value.trim());
            }, 250);
        });

        searchForm.addEventListener('submit', (e) => {
            e.preventDefault();
            clearTimeout(debounceTimer);
            loadComplaints(searchInput.value.trim());
        });
    }

    function bindListActions() {
        const listEl = document.getElementById('complaintList');
        if (!listEl) {
            return;
        }

        listEl.addEventListener('click', async (e) => {
            const detailLink = e.target.closest('a[data-detail-id]');
            if (detailLink) {
                const cid = Number(detailLink.dataset.detailId);
                if (cid > 0) {
                    loadComplaintDetail(cid);
                }
                return;
            }

            const btn = e.target.closest('button[data-upvote-id]');
            if (!btn) {
                return;
            }

            const complaintId = Number(btn.dataset.upvoteId);
            const csrfToken = window.CB_SESSION?.csrf_token || '';
            btn.disabled = true;

            try {
                const response = await fetch(upvoteEndpoint, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-Token': csrfToken,
                    },
                    body: JSON.stringify({ complaint_id: complaintId }),
                });

                if (response.status === 401) {
                    window.location.href = 'login.html';
                    return;
                }

                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    return;
                }

                const target = currentComplaints.find((c) => c.complaint_id === complaintId);
                if (target) {
                    target.upvoted_by_me = Boolean(data.upvoted);
                    target.supporter_count = Number(data.supporter_count);
                }

                btn.classList.toggle('is-active', Boolean(data.upvoted));
                btn.title = data.upvoted ? 'Upvoted Me Too' : 'Upvote Me Too';

                const countSpan = listEl.querySelector(`[data-upvote-count="${complaintId}"]`);
                if (countSpan) {
                    countSpan.textContent = String(data.supporter_count);
                }
            } finally {
                btn.disabled = false;
            }
        });
    }

    function bindStatusUpdateForm() {
        const form = document.getElementById('statusUpdateForm');
        if (!form) {
            return;
        }

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearBoxFeedback('statusUpdateFeedback');

            const statusSelect = document.getElementById('detailStatusSelect');
            const messageInput = document.getElementById('detailStatusMessage');
            const submitBtn = form.querySelector('button[type="submit"]');
            const csrfToken = window.CB_SESSION?.csrf_token || '';

            if (submitBtn) submitBtn.disabled = true;
            try {
                const response = await fetch(statusEndpoint, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-Token': csrfToken,
                    },
                    body: JSON.stringify({
                        complaint_id: activeDetailComplaintId,
                        status: statusSelect ? statusSelect.value : '',
                        message: messageInput ? messageInput.value.trim() : '',
                    }),
                });

                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    showBoxFeedback('statusUpdateFeedback', data.error || 'Could not update status.', true);
                    return;
                }

                await loadComplaintDetail(activeDetailComplaintId);
                showBoxFeedback('statusUpdateFeedback', 'Status updated successfully.', false);
                await loadComplaints(currentQuery);
                await loadNotifications();
            } catch (_err) {
                showBoxFeedback('statusUpdateFeedback', 'Network error while updating status.', true);
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    function bindCreateForm() {
        const form = document.getElementById('addComplaintForm');
        const hostelSelect = document.getElementById('complaintHostel');
        const categorySelect = document.getElementById('complaintCategory');
        if (!form) {
            return;
        }

        if (hostelSelect) {
            hostelSelect.addEventListener('change', updateCategoryOptions);
        }
        if (categorySelect) {
            categorySelect.addEventListener('change', updateRoomRequirement);
        }

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearBoxFeedback('addComplaintFeedback');

            const submitBtn = form.querySelector('button[type="submit"]');
            const formData = new FormData(form);
            const csrfToken = formData.get('csrf_token') || window.CB_SESSION?.csrf_token || '';

            if (submitBtn) submitBtn.disabled = true;
            try {
                const response = await fetch(createEndpoint, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-Token': csrfToken,
                    },
                    body: formData,
                });

                const data = await response.json().catch(() => ({}));
                if (response.status === 401) {
                    showBoxFeedback('addComplaintFeedback', 'Please log in before submitting a complaint.', true);
                    return;
                }
                if (!response.ok) {
                    showBoxFeedback('addComplaintFeedback', data.error || 'Could not submit complaint.', true);
                    return;
                }

                form.reset();
                applyStudentDefaults();
                updateCategoryOptions();
                clearBoxFeedback('addComplaintFeedback');
                window.location.hash = '';
                await loadComplaints(currentQuery);
                await loadNotifications();
            } catch (_err) {
                showBoxFeedback('addComplaintFeedback', 'Network error while submitting complaint.', true);
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    document.addEventListener('cb:session-ready', () => {
        applyStudentDefaults();
        loadNotifications();
        if (currentComplaints.length > 0) {
            renderComplaints();
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        bindSearch();
        bindListActions();
        bindStatusUpdateForm();
        bindCreateForm();
        loadMeta();
        loadComplaints();
    });
})();
