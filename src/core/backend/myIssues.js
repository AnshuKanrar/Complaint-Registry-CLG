/**
 * Personal issues ledger and search wiring for myIssues.html.
 */
(function initMyIssues() {
    const endpoint = '../../backend/api/my_issues.php';

    const STATUS_CLASS_MAP = {
        unresolved: { cls: 'status-pending', label: 'Pending' },
        in_progress: { cls: 'status-progress', label: 'In Progress' },
        finished: { cls: 'status-resolved', label: 'Resolved' },
    };

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    function formatDate(mysqlTimestamp) {
        if (!mysqlTimestamp) {
            return '';
        }
        const date = new Date(String(mysqlTimestamp).replace(' ', 'T'));
        if (Number.isNaN(date.getTime())) {
            return escapeHtml(mysqlTimestamp);
        }
        return date.toLocaleDateString('en-GB', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        });
    }

    function renderLoggedOutState(listEl, counterEl) {
        counterEl.textContent = 'Total Filed: 0';
        listEl.innerHTML = `
            <article class="issue-card theme-list">
                <h2 class="issue-title font1">Login required</h2>
                <p class="issue-description">Please log in to view complaints submitted by your account.</p>
                <div>
                    <a href="login.html" class="btn-rect-curved btn-primary">Login</a>
                </div>
            </article>`;
    }

    function renderIssues(issues, total) {
        const listEl = document.getElementById('myIssuesList');
        const counterEl = document.getElementById('myIssuesCounter');
        if (!listEl || !counterEl) {
            return;
        }

        counterEl.textContent = `Total Filed: ${total}`;

        if (!issues.length) {
            listEl.innerHTML = `
                <article class="issue-card theme-list">
                    <h2 class="issue-title font1">No complaints found</h2>
                    <p class="issue-description">You have not filed any matching complaints yet.</p>
                </article>`;
            return;
        }

        listEl.innerHTML = issues.map((issue) => {
            const badge = STATUS_CLASS_MAP[issue.status] || { cls: 'status-pending', label: issue.status_label || issue.status };
            const locationText = issue.room_no
                ? `${issue.hostel_name}, Room ${issue.room_no}`
                : issue.hostel_name;
            const rightFooter = issue.finished_at
                ? `Resolved on: ${formatDate(issue.finished_at)}`
                : `Location: ${escapeHtml(locationText)}`;

            return `
                <article class="issue-card theme-list">
                    <div class="issue-top-row">
                        <div class="issue-meta font3">
                            <span>${escapeHtml(issue.code)}</span>
                            <span>&bull;</span>
                            <span class="category-tag">${escapeHtml(issue.category_name)}</span>
                        </div>
                        <span class="status-badge ${badge.cls} font3">${escapeHtml(badge.label)}</span>
                    </div>

                    <h2 class="issue-title font1">${escapeHtml(issue.title)}</h2>
                    <p class="issue-description">${escapeHtml(issue.description)}</p>

                    <div class="issue-footer font3">
                        <span>Filed on: ${formatDate(issue.created_at)}</span>
                        <span>${rightFooter}</span>
                    </div>
                </article>`;
        }).join('');
    }

    async function loadMyIssues(query = '') {
        const listEl = document.getElementById('myIssuesList');
        const counterEl = document.getElementById('myIssuesCounter');
        if (!listEl || !counterEl) {
            return;
        }

        const url = query
            ? `${endpoint}?q=${encodeURIComponent(query)}`
            : endpoint;

        const response = await fetch(url, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' },
        });

        if (response.status === 401) {
            renderLoggedOutState(listEl, counterEl);
            return;
        }

        if (!response.ok) {
            return;
        }

        const data = await response.json();
        renderIssues(Array.isArray(data.issues) ? data.issues : [], Number(data.total || 0));
    }

    document.addEventListener('DOMContentLoaded', () => {
        const searchInput = document.getElementById('myIssuesSearch');
        if (searchInput) {
            let timer = null;
            searchInput.addEventListener('input', () => {
                clearTimeout(timer);
                timer = setTimeout(() => {
                    loadMyIssues(searchInput.value.trim());
                }, 250);
            });
        }

        loadMyIssues();
    });
})();
