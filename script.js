/**
 * HOSTEL PRO - Frontend JavaScript (Full)
 * Handles: AJAX, Modals, Tabs, Notifications, Reports,
 * Contact Messages Load & Reply, All Admin/Student Actions
 */
const App = {
    init() {
        this.bindEvents();
        this.initTabs();
        this.initModals();
    },

    bindEvents() {
        document.querySelectorAll('.ajax-form').forEach(form => {
            form.addEventListener('submit', e => this.handleSubmit(e, form));
        });

        document.querySelectorAll('[data-modal]').forEach(btn => {
            btn.addEventListener('click', () => this.openModal(btn.dataset.modal));
        });

        document.querySelectorAll('.close-btn').forEach(btn => {
            btn.addEventListener('click', () => this.closeAllModals());
        });

        const toggle = document.getElementById('sidebarToggle');
        if (toggle) {
            toggle.addEventListener('click', () => {
                const sidebar = document.querySelector('.sidebar');
                if (sidebar) sidebar.classList.toggle('open');
            });
        }

        const mobileBtn = document.getElementById('mobileMenuBtn');
        if (mobileBtn) {
            mobileBtn.addEventListener('click', () => {
                const menu = document.querySelector('.mobile-menu');
                if (menu) menu.classList.toggle('show');
            });
        }

        const notifBtn = document.getElementById('notifBtn');
        if (notifBtn) notifBtn.addEventListener('click', () => this.loadNotifications());

        window.addEventListener('click', e => {
            if (e.target.classList.contains('modal')) this.closeAllModals();
        });
    },

    initTabs() {
        document.querySelectorAll('.nav-item[data-target]').forEach(item => {
            item.addEventListener('click', () => {
                const target = item.dataset.target;
                document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
                item.classList.add('active');

                document.querySelectorAll('.tab-pane').forEach(pane => pane.classList.add('hidden'));
                const targetPane = document.getElementById(target);
                if (targetPane) targetPane.classList.remove('hidden');

                if (window.innerWidth <= 768) {
                    const sidebar = document.querySelector('.sidebar');
                    if (sidebar) sidebar.classList.remove('open');
                }

                if (target === 'tab-students') this.loadAllStudents();
                if (target === 'tab-reports') {
                    const reportResult = document.getElementById('reportResult');
                    if (reportResult) reportResult.innerHTML = '';
                }
                if (target === 'tab-contacts') this.loadContactMessages();
            });
        });
    },

    initModals() {},

    openModal(id) {
        const modal = document.getElementById(id);
        if (modal) modal.classList.add('active');
    },

    closeAllModals() {
        document.querySelectorAll('.modal').forEach(m => m.classList.remove('active'));
    },

    showToast(msg, type = 'success') {
        let container = document.querySelector('.toast-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'toast-container';
            document.body.appendChild(container);
        }
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.innerText = msg;
        container.appendChild(toast);
        setTimeout(() => toast.remove(), 4000);
    },

    escapeHtml(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, function(m) {
            switch (m) {
                case '&':
                    return '&amp;';
                case '<':
                    return '&lt;';
                case '>':
                    return '&gt;';
                case '"':
                    return '&quot;';
                case "'":
                    return '&#39;';
            }
            return m;
        });
    },

    async handleSubmit(e, form) {
        e.preventDefault();
        const btn = form.querySelector('button[type="submit"]');
        if (!btn) return;
        const original = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = 'Processing...';
        try {
            const fd = new FormData(form);
            const resp = await fetch('ajax.php', { method: 'POST', body: fd });
            const json = await resp.json();
            if (json.success) {
                this.showToast(json.message, 'success');
                if (json.data && json.data.redirect) setTimeout(() => location.href = json.data.redirect, 1000);
                else if (json.data && json.data.reload) setTimeout(() => location.reload(), 1000);
                else if (!form.dataset.noredirect) form.reset();
                this.closeAllModals();
            } else {
                this.showToast(json.message, 'error');
            }
        } catch (err) {
            this.showToast('Network error - please try again', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = original;
        }
    },

    async loadNotifications() {
        const tokenMeta = document.querySelector('meta[name="csrf-token"]');
        if (!tokenMeta) return;
        const fd = new FormData();
        fd.append('action', 'get_notifications');
        fd.append('csrf_token', tokenMeta.content);
        const resp = await fetch('ajax.php', { method: 'POST', body: fd });
        const json = await resp.json();
        if (json.success) {
            let html = '<ul style="list-style:none; padding:0">';
            json.data.notifications.forEach(n => {
                html += `<li style="padding:0.75rem; border-bottom:1px solid #eee;">
                    <strong>${this.escapeHtml(n.title)}</strong><br>
                    <small>${this.escapeHtml(n.message)}</small><br>
                    <span style="font-size:0.7rem; color:#999;">${new Date(n.created_at).toLocaleString()}</span>
                </li>`;
            });
            html += '</ul>';
            const list = document.getElementById('notificationsList');
            if (list) list.innerHTML = html;
            this.openModal('notificationsModal');
        }
    },

    async runAllocationEngine() {
        if (!confirm('Run allocation engine? This will assign rooms to all approved applications.')) return;
        const tokenMeta = document.querySelector('meta[name="csrf-token"]');
        if (!tokenMeta) return;
        const fd = new FormData();
        fd.append('action', 'run_allocation');
        fd.append('csrf_token', tokenMeta.content);
        const resp = await fetch('ajax.php', { method: 'POST', body: fd });
        const json = await resp.json();
        this.showToast(json.message, json.success ? 'success' : 'error');
        if (json.success) setTimeout(() => location.reload(), 2000);
    },

    async generateReport() {
        const typeEl = document.getElementById('reportType');
        if (!typeEl) return;
        const type = typeEl.value;
        const tokenMeta = document.querySelector('meta[name="csrf-token"]');
        if (!tokenMeta) return;
        const fd = new FormData();
        fd.append('action', 'get_report');
        fd.append('report_type', type);
        fd.append('csrf_token', tokenMeta.content);
        const resp = await fetch('ajax.php', { method: 'POST', body: fd });
        const json = await resp.json();
        const result = document.getElementById('reportResult');
        if (json.success && result) result.innerHTML = json.data.html;
        else this.showToast(json.message, 'error');
    },

    async loadAllStudents() {
        const tokenMeta = document.querySelector('meta[name="csrf-token"]');
        if (!tokenMeta) return;
        const fd = new FormData();
        fd.append('action', 'get_all_students');
        fd.append('csrf_token', tokenMeta.content);
        const resp = await fetch('ajax.php', { method: 'POST', body: fd });
        const json = await resp.json();
        if (json.success && json.data.students) {
            let html = '';
            for (let s of json.data.students) {
                const firstName = this.escapeHtml(s.first_name);
                const lastName = this.escapeHtml(s.last_name);
                const studentId = this.escapeHtml(s.student_id || '-');
                const email = this.escapeHtml(s.email);
                const status = this.escapeHtml(s.status);
                html += `<tr>
                    <td>${firstName} ${lastName}</td>
                    <td>${studentId}</td>
                    <td>${email}</td>
                    <td><span class="badge ${status}">${status}</span></td>
                    <td>
                        <button class="btn btn-sm btn-outline" onclick="App.resetStudentPassword(${s.id})">Reset Pass</button>
                        <button class="btn btn-sm btn-danger" onclick="App.disableStudent(${s.id})">Disable</button>
                    </td>
                </tr>`;
            }
            const list = document.getElementById('allStudentsList');
            if (list) list.innerHTML = html;
        }
    },

    async loadContactMessages() {
        const tokenMeta = document.querySelector('meta[name="csrf-token"]');
        if (!tokenMeta) return;
        const fd = new FormData();
        fd.append('action', 'get_contact_messages');
        fd.append('csrf_token', tokenMeta.content);
        const resp = await fetch('ajax.php', { method: 'POST', body: fd });
        const json = await resp.json();
        if (json.success && json.data.messages) {
            let html = '';
            for (let m of json.data.messages) {
                const name = this.escapeHtml(m.name); // escaped for HTML
                const nameAttr = this.escapeAttr(m.name); // escaped for attribute
                const email = this.escapeHtml(m.email);
                const messageSnippet = this.escapeHtml(
                    m.message.length > 80 ? m.message.substring(0, 80) + '...' : m.message
                );
                const statusBadge = m.is_replied ?
                    '<span class="badge success">Replied</span>' :
                    '<span class="badge warning">Pending</span>';
                const actionBtn = !m.is_replied ?
                    `<button class="btn btn-sm btn-primary" onclick="App.openReplyModal(${m.id}, '${nameAttr}')">Reply</button>` :
                    'Replied';

                html += `<tr>
                    <td>${name}</td>
                    <td>${email}</td>
                    <td style="max-width:250px; overflow:hidden;">${messageSnippet}</td>
                    <td>${statusBadge}</td>
                    <td>${new Date(m.created_at).toLocaleDateString()}</td>
                    <td>${actionBtn}</td>
                </tr>`;
            }
            const list = document.getElementById('contactMessagesList');
            if (list) list.innerHTML = html;
        }
    },

    // New helper to escape text for HTML attribute values (single-quoted)
    escapeAttr(str) {
        if (!str) return '';
        return String(str).replace(/[&"']/g, function(m) {
            switch (m) {
                case '&':
                    return '&amp;';
                case '"':
                    return '&quot;';
                case "'":
                    return '&#39;';
            }
            return m;
        });
    },

    openReplyModal(id, name) {
        const msgId = document.getElementById('replyMessageId');
        if (msgId) msgId.value = id;
        const replyText = document.getElementById('replyText');
        if (replyText) replyText.value = '';
        const header = document.querySelector('#replyContactModal .modal-header h3');
        if (header) header.innerHTML = `Reply to ${this.escapeHtml(name)}`;
        this.openModal('replyContactModal');
    },

    async approveApplication(id) { this.sendSimpleAction('approve_application', id); },
    async rejectApplication(id) { if (confirm('Reject this application?')) this.sendSimpleAction('reject_application', id); },
    async removeAllocation(id) { if (confirm('Revoke this allocation?')) this.sendSimpleAction('remove_allocation', id); },
    async verifyStudent(id) { this.sendSimpleAction('verify_student', id); },
    async disableStudent(id) { if (confirm('Disable this student account?')) this.sendSimpleAction('disable_student', id); },

    async resetStudentPassword(id) {
        const newPass = prompt('Enter new password (min 6 characters):');
        if (!newPass || newPass.length < 6) return alert('Password must be at least 6 characters.');
        const tokenMeta = document.querySelector('meta[name="csrf-token"]');
        if (!tokenMeta) return;
        const fd = new FormData();
        fd.append('action', 'reset_student_password');
        fd.append('id', id);
        fd.append('new_password', newPass);
        fd.append('csrf_token', tokenMeta.content);
        const resp = await fetch('ajax.php', { method: 'POST', body: fd });
        const json = await resp.json();
        this.showToast(json.message, json.success ? 'success' : 'error');
    },

    editHostel(id, name, block, gender) {
        document.getElementById('edit_hostel_id').value = id;
        document.getElementById('edit_hostel_name').value = name;
        document.getElementById('edit_hostel_block').value = block;
        document.getElementById('edit_hostel_gender').value = gender;
        this.openModal('editHostelModal');
    },

    deleteHostel(id) {
        if (confirm('Delete hostel? This will delete all rooms inside.')) this.sendSimpleAction('delete_hostel', id);
    },

    editRoom(id, hostelId, roomNumber, capacity, status) {
        document.getElementById('edit_room_id').value = id;
        document.getElementById('edit_room_hostel').value = hostelId;
        document.getElementById('edit_room_number').value = roomNumber;
        document.getElementById('edit_room_capacity').value = capacity;
        document.getElementById('edit_room_status').value = status;
        this.openModal('editRoomModal');
    },

    deleteRoom(id) { if (confirm('Delete room?')) this.sendSimpleAction('delete_room', id); },

    async editAnnouncement(id) {
        const tokenMeta = document.querySelector('meta[name="csrf-token"]');
        if (!tokenMeta) return;
        const fd = new FormData();
        fd.append('action', 'get_announcement');
        fd.append('id', id);
        fd.append('csrf_token', tokenMeta.content);
        const resp = await fetch('ajax.php', { method: 'POST', body: fd });
        const json = await resp.json();
        if (json.success) {
            document.getElementById('edit_announce_id').value = json.data.id;
            document.getElementById('edit_announce_title').value = json.data.title;
            document.getElementById('edit_announce_category').value = json.data.category;
            document.getElementById('edit_announce_message').value = json.data.message;
            document.getElementById('edit_announce_audience').value = json.data.audience;
            this.openModal('editAnnounceModal');
        } else {
            this.showToast(json.message, 'error');
        }
    },

    deleteAnnouncement(id) {
        if (confirm('Delete announcement?')) this.sendSimpleAction('delete_announcement', id);
    },

    async editAdmin(id) {
        const tokenMeta = document.querySelector('meta[name="csrf-token"]');
        if (!tokenMeta) return;
        const fd = new FormData();
        fd.append('action', 'get_admin');
        fd.append('id', id);
        fd.append('csrf_token', tokenMeta.content);
        const resp = await fetch('ajax.php', { method: 'POST', body: fd });
        const json = await resp.json();
        if (json.success) {
            document.getElementById('edit_admin_id').value = json.data.id;
            document.getElementById('edit_admin_first').value = json.data.first_name;
            document.getElementById('edit_admin_last').value = json.data.last_name;
            document.getElementById('edit_admin_email').value = json.data.email;
            document.getElementById('edit_admin_phone').value = json.data.phone;
            this.openModal('editAdminModal');
        } else {
            this.showToast(json.message, 'error');
        }
    },

    disableAdmin(id) {
        if (confirm('Disable this admin?')) this.sendSimpleAction('disable_admin', id);
    },

    async sendSimpleAction(action, id) {
        const tokenMeta = document.querySelector('meta[name="csrf-token"]');
        if (!tokenMeta) return;
        const fd = new FormData();
        fd.append('action', action);
        fd.append('id', id);
        fd.append('csrf_token', tokenMeta.content);
        const resp = await fetch('ajax.php', { method: 'POST', body: fd });
        const json = await resp.json();
        this.showToast(json.message, json.success ? 'success' : 'error');
        if (json.success && json.data && json.data.reload) location.reload();
        else if (json.success) setTimeout(() => location.reload(), 1000);
    }
};

document.addEventListener('DOMContentLoaded', () => App.init());