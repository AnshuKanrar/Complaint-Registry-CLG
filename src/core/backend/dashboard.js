/**
 * Dashboard ledger, search, complaint creation modal, and Me Too upvote wiring.
 */
(function initDashboard() {
    const complaintsEndpoint = '../../backend/api/complaints.php';
    const createEndpoint = '../../backend/api/complaints_create.php';
    const upvoteEndpoint = '../../backend/api/upvote.php';
    const metaEndpoint = '../../backend/api/meta.php';

    let metaData = { hostels: [], categories: [] };
    let currentComplaints = [];
    let currentQuery = '';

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
                            <div class="fw-semibold complaint-title">${escapeHtml(c.title)}</div>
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

    function showModalFeedback(message, isError) {
        const box = document.getElementById('addComplaintFeedback');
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

    function clearModalFeedback() {
        const box = document.getElementById('addComplaintFeedback');
        if (box) {
            box.textContent = '';
            box.classList.add('d-none');
        }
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

    function bindUpvotes() {
        const listEl = document.getElementById('complaintList');
        if (!listEl) {
            return;
        }

        listEl.addEventListener('click', async (e) => {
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
            clearModalFeedback();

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
                    showModalFeedback('Please log in before submitting a complaint.', true);
                    return;
                }
                if (!response.ok) {
                    showModalFeedback(data.error || 'Could not submit complaint.', true);
                    return;
                }

                form.reset();
                applyStudentDefaults();
                updateCategoryOptions();
                clearModalFeedback();
                window.location.hash = '';
                await loadComplaints(currentQuery);
            } catch (_err) {
                showModalFeedback('Network error while submitting complaint.', true);
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    document.addEventListener('cb:session-ready', () => {
        applyStudentDefaults();
        if (currentComplaints.length > 0) {
            renderComplaints();
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        bindSearch();
        bindUpvotes();
        bindCreateForm();
        loadMeta();
        loadComplaints();
    });
})();
