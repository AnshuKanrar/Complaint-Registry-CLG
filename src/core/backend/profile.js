/**
 * User profile view, update, and password change wiring for profile.html.
 */
(function initProfilePage() {
    const endpoint = '../../backend/api/profile.php';

    function showFeedback(boxId, message, isError) {
        const box = document.getElementById(boxId);
        if (!box) {
            return;
        }
        box.textContent = message;
        box.classList.remove('d-none');
        box.style.backgroundColor = isError ? '#f8d7da' : '#d3e4cd';
        box.style.color = isError ? '#58151c' : '#254621';
    }

    function clearFeedback(boxId) {
        const box = document.getElementById(boxId);
        if (box) {
            box.textContent = '';
            box.classList.add('d-none');
        }
    }

    function renderProfile(user, csrfToken) {
        const loggedOutCard = document.getElementById('profileLoggedOut');
        const contentWrap = document.getElementById('profileContent');
        if (!loggedOutCard || !contentWrap) {
            return;
        }

        loggedOutCard.classList.add('d-none');
        contentWrap.classList.remove('d-none');

        const rolesText = Array.isArray(user.roles) && user.roles.length > 0
            ? user.roles.map((r) => (r.hostel_name ? `${r.role} (${r.hostel_name})` : r.role)).join(', ')
            : 'N/A';

        document.getElementById('summaryEmail').textContent = user.email || '';
        document.getElementById('summaryRoles').textContent = rolesText;
        document.getElementById('profileFullName').value = user.full_name || '';
        document.getElementById('profilePhone').value = user.phone || '';

        const studentSection = document.getElementById('studentInfoBlock');
        const roomGroup = document.getElementById('profileRoomGroup');
        const roomInput = document.getElementById('profileRoom');

        if (user.student_profile) {
            studentSection.classList.remove('d-none');
            roomGroup.classList.remove('d-none');
            document.getElementById('summaryRollNo').textContent = user.student_profile.roll_no || '';
            document.getElementById('summaryHostel').textContent = user.student_profile.hostel_name || 'Unassigned';
            document.getElementById('summaryBranchYear').textContent = [
                user.student_profile.branch,
                user.student_profile.admission_year,
            ].filter(Boolean).join(' · ') || 'N/A';
            roomInput.value = user.student_profile.room_no || '';
        } else {
            studentSection.classList.add('d-none');
            roomGroup.classList.add('d-none');
        }

        if (csrfToken) {
            window.CB_SESSION = window.CB_SESSION || {};
            window.CB_SESSION.csrf_token = csrfToken;
        }
    }

    async function loadProfile() {
        const loggedOutCard = document.getElementById('profileLoggedOut');
        const contentWrap = document.getElementById('profileContent');

        const response = await fetch(endpoint, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' },
        });

        if (response.status === 401) {
            if (loggedOutCard) loggedOutCard.classList.remove('d-none');
            if (contentWrap) contentWrap.classList.add('d-none');
            return;
        }

        const data = await response.json().catch(() => ({}));
        if (response.ok && data.user) {
            renderProfile(data.user, data.csrf_token);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const profileForm = document.getElementById('profileUpdateForm');
        const passwordForm = document.getElementById('passwordChangeForm');

        if (profileForm) {
            profileForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                clearFeedback('profileFeedback');

                const payload = {
                    action: 'update_profile',
                    full_name: document.getElementById('profileFullName').value.trim(),
                    phone: document.getElementById('profilePhone').value.trim(),
                };
                if (!document.getElementById('profileRoomGroup').classList.contains('d-none')) {
                    payload.room_no = document.getElementById('profileRoom').value.trim();
                }

                const csrfToken = window.CB_SESSION?.csrf_token || '';
                const response = await fetch(endpoint, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-Token': csrfToken,
                    },
                    body: JSON.stringify(payload),
                });

                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    showFeedback('profileFeedback', data.error || 'Could not update profile.', true);
                    return;
                }

                if (data.user) {
                    renderProfile(data.user, data.csrf_token);
                }
                showFeedback('profileFeedback', data.message || 'Profile saved.', false);
            });
        }

        if (passwordForm) {
            passwordForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                clearFeedback('passwordFeedback');

                const csrfToken = window.CB_SESSION?.csrf_token || '';
                const response = await fetch(endpoint, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-Token': csrfToken,
                    },
                    body: JSON.stringify({
                        action: 'change_password',
                        current_password: document.getElementById('currentPassword').value,
                        new_password: document.getElementById('newPassword').value,
                        confirm_password: document.getElementById('confirmNewPassword').value,
                    }),
                });

                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    showFeedback('passwordFeedback', data.error || 'Could not change password.', true);
                    return;
                }

                passwordForm.reset();
                showFeedback('passwordFeedback', data.message || 'Password updated.', false);
            });
        }

        loadProfile();
    });
})();
