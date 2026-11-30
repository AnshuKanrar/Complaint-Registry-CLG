/**
 * Public emergency contacts loader and search wiring for emergency.html.
 */
(function initEmergencyContacts() {
    const endpoint = '../../backend/api/emergency_contacts.php';

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    function renderCard(contact) {
        const shiftLine = contact.shift_text || (contact.verified_on ? `Verified on: ${contact.verified_on}` : '');
        return `
            <div class="contact-card theme-list">
                <div>
                    <span class="role-tag font3">${escapeHtml(contact.role_tag)}</span>
                    <h3 class="person-name font1">${escapeHtml(contact.person_name)}</h3>
                    <p class="shift-text">${escapeHtml(shiftLine)}</p>
                </div>
                <div class="card-footer">
                    <span class="phone-display font3">${escapeHtml(contact.phone)}</span>
                </div>
            </div>`;
    }

    function renderGrid(gridId, items, emptyText) {
        const grid = document.getElementById(gridId);
        if (!grid) {
            return;
        }
        if (items.length === 0) {
            grid.innerHTML = `
                <div class="contact-card theme-list">
                    <div>
                        <span class="role-tag font3">Directory</span>
                        <h3 class="person-name font1">${escapeHtml(emptyText)}</h3>
                    </div>
                </div>`;
            return;
        }
        grid.innerHTML = items.map(renderCard).join('');
    }

    async function loadContacts(query = '') {
        const url = query ? `${endpoint}?q=${encodeURIComponent(query)}` : endpoint;
        const response = await fetch(url, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' },
        });
        if (!response.ok) {
            return;
        }

        const data = await response.json();
        const contacts = Array.isArray(data.contacts) ? data.contacts : [];

        renderGrid(
            'medicalContactsGrid',
            contacts.filter((c) => c.section === 'medical'),
            'No matching medical contacts'
        );
        renderGrid(
            'adminContactsGrid',
            contacts.filter((c) => c.section === 'admin'),
            'No matching administration contacts'
        );
        renderGrid(
            'guardContactsGrid',
            contacts.filter((c) => c.section === 'guard'),
            'No matching security contacts'
        );
    }

    document.addEventListener('DOMContentLoaded', () => {
        const searchInput = document.getElementById('emergencySearch');
        if (searchInput) {
            let timer = null;
            searchInput.addEventListener('input', () => {
                clearTimeout(timer);
                timer = setTimeout(() => {
                    loadContacts(searchInput.value.trim());
                }, 250);
            });
        }

        loadContacts();
    });
})();
