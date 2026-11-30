/**
 * Syncs frontend auth state, logout action, and CSRF tokens with backend/auth/*.
 */
(function initSessionSync() {
    const meEndpoint = '../../backend/auth/me.php';
    const logoutEndpoint = '../../backend/auth/logout.php';

    function injectCsrfTokens(token) {
        if (!token) {
            return;
        }

        document.querySelectorAll('form[method="post" i]').forEach((form) => {
            let input = form.querySelector('input[name="csrf_token"]');
            if (!input) {
                input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'csrf_token';
                form.appendChild(input);
            }
            input.value = token;
        });
    }

    function applySessionState(data) {
        window.CB_SESSION = data;
        injectCsrfTokens(data.csrf_token);

        if (data.authenticated && data.user) {
            document.body.classList.add('is-logged-in');

            const profileLink = document.querySelector('a.logged-in-only[href="profile.html"]');
            if (profileLink && data.user.full_name) {
                const roles = Array.isArray(data.user.roles)
                    ? data.user.roles.map((r) => r.role).join(', ')
                    : '';
                profileLink.title = roles ? `${data.user.full_name} (${roles})` : data.user.full_name;

                const avatar = profileLink.querySelector('img');
                if (avatar) {
                    const encodedName = encodeURIComponent(data.user.full_name);
                    avatar.src = `https://ui-avatars.com/api/?name=${encodedName}&background=504B38&color=F8F3D9&bold=true`;
                    avatar.alt = data.user.full_name;
                }
            }
        } else {
            document.body.classList.remove('is-logged-in');
        }

        document.dispatchEvent(new CustomEvent('cb:session-ready', { detail: data }));
    }

    async function refreshSession() {
        const response = await fetch(meEndpoint, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' },
        });
        if (!response.ok) {
            return null;
        }
        const data = await response.json();
        applySessionState(data);
        return data;
    }

    function bindLogoutButton() {
        const logoutBtn = document.getElementById('logoutBtn');
        if (!logoutBtn) {
            return;
        }

        logoutBtn.addEventListener('click', async () => {
            const token = window.CB_SESSION?.csrf_token || '';
            logoutBtn.disabled = true;
            try {
                const response = await fetch(logoutEndpoint, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-Token': token,
                    },
                });
                if (response.ok) {
                    await refreshSession();
                }
            } finally {
                logoutBtn.disabled = false;
            }
        });
    }

    document.addEventListener('DOMContentLoaded', async () => {
        bindLogoutButton();
        try {
            await refreshSession();
        } catch (_err) {
            // Keep default logged-out static fallback when backend is unreachable
        }
    });
})();
