<?php
session_start();
require_once "../includes/db_connect.php";

$pageTitle = "User Management";
include "admin_header.php";
?>

<div class="flex flex-col gap-8">
    <!-- Header/Filter Bar -->
    <div class="bg-white dark:bg-slate-900 p-6 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col md:flex-row justify-between items-center gap-4">
        <div class="relative w-full md:w-96">
            <i class="fas fa-search absolute left-5 top-1/2 -translate-y-1/2 text-slate-400"></i>
            <input type="text" id="userSearch" placeholder="Search by name, email or username..." 
                class="w-full pl-12 pr-6 py-3 rounded-2xl bg-slate-50 dark:bg-slate-800 border-none focus:ring-2 focus:ring-brandGreen outline-none transition-all">
        </div>
        <div class="flex items-center gap-3 w-full md:w-auto">
            <button onclick="openAddModal()" class="px-6 py-3 bg-brandGreen text-white font-bold rounded-2xl hover:bg-brandGreen shadow-lg shadow-brandGreen/20 active:scale-95 transition-all text-sm uppercase tracking-widest flex items-center gap-2">
                <i class="fas fa-plus"></i>
                <span>Add Member</span>
            </button>
            <select id="roleFilter" class="bg-slate-50 dark:bg-slate-800 border-none rounded-2xl px-6 py-3 text-sm font-bold focus:ring-2 focus:ring-brandGreen outline-none">
                <option value="">All Roles</option>
                <option value="user">User</option>
                <option value="coach">Coach</option>
                <option value="admin">Admin</option>
            </select>
            <button onclick="loadUsers()" class="p-3 bg-slate-100 dark:bg-slate-800 rounded-2xl hover:text-brandGreen transition-colors">
                <i class="fas fa-sync-alt"></i>
            </button>
        </div>
    </div>

    <!-- Users Table Container -->
    <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 dark:bg-slate-800/50 text-xs font-bold uppercase tracking-widest text-slate-400">
                        <th class="px-8 py-5">Full Name & Username</th>
                        <th class="px-8 py-5">Contact Info</th>
                        <th class="px-8 py-5">Role</th>
                        <th class="px-8 py-5">Elo Rating</th>
                        <th class="px-8 py-5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="userTableBody" class="divide-y divide-slate-100 dark:divide-slate-800">
                    <!-- Loaded via AJAX -->
                    <tr>
                        <td colspan="5" class="px-8 py-20 text-center">
                            <div class="flex flex-col items-center gap-4 text-slate-400">
                                <i class="fas fa-circle-notch fa-spin text-3xl"></i>
                                <p class="font-bold uppercase tracking-widest text-xs">Loading members...</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="userModal" class="fixed inset-0 z-[100] hidden items-center justify-center p-6 bg-slate-900/60 backdrop-blur-sm overflow-y-auto pt-24 pb-12">
    <div class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-[40px] shadow-2xl border border-slate-200 dark:border-slate-800 overflow-hidden animate-slide-up my-auto">
        <div class="p-8 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center">
            <h3 class="text-xl font-black uppercase tracking-tight" id="modalTitle">Edit Member</h3>
            <button onclick="closeModal()" class="w-10 h-10 flex items-center justify-center rounded-xl bg-slate-100 dark:bg-slate-800 hover:text-red-500 transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="editUserForm" class="p-8 space-y-6" enctype="multipart/form-data">
            <input type="hidden" name="id" id="edit_id">
            
            <div class="flex justify-center mb-6">
                <div class="relative group">
                    <img id="profile_preview" src="../assets/images/default-avatar.png" alt="Profile" class="w-24 h-24 rounded-full object-cover border-4 border-slate-100 dark:border-slate-800 shadow-lg">
                    <label for="profile_picture" class="absolute bottom-0 right-0 w-8 h-8 bg-brandGreen text-white rounded-full flex items-center justify-center cursor-pointer shadow-lg hover:scale-110 transition-transform">
                        <i class="fas fa-camera text-xs"></i>
                    </label>
                    <input type="file" name="profile_picture" id="profile_picture" class="hidden" accept="image/*" onchange="previewImage(this)">
                </div>
            </div>
            
            <div class="space-y-6">
                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2 ml-1">Username</label>
                    <input type="text" name="username" id="edit_username" required
                        class="w-full px-5 py-3 rounded-2xl bg-slate-50 dark:bg-slate-800 border-none focus:ring-2 focus:ring-brandGreen outline-none transition-all">
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2 ml-1">Email Address</label>
                    <input type="email" name="email" id="edit_email" required
                        class="w-full px-5 py-3 rounded-2xl bg-slate-50 dark:bg-slate-800 border-none focus:ring-2 focus:ring-brandGreen outline-none transition-all">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2 ml-1">First Name</label>
                    <input type="text" name="first_name" id="edit_first_name" required
                        class="w-full px-5 py-3 rounded-2xl bg-slate-50 dark:bg-slate-800 border-none focus:ring-2 focus:ring-brandGreen outline-none transition-all">
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2 ml-1">Last Name</label>
                    <input type="text" name="last_name" id="edit_last_name" required
                        class="w-full px-5 py-3 rounded-2xl bg-slate-50 dark:bg-slate-800 border-none focus:ring-2 focus:ring-brandGreen outline-none transition-all">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2 ml-1">Role</label>
                    <select name="role" id="edit_role" required
                        class="w-full px-5 py-3 rounded-2xl bg-slate-50 dark:bg-slate-800 border-none focus:ring-2 focus:ring-brandGreen outline-none transition-all font-bold appearance-none">
                        <option value="user">User</option>
                        <option value="coach">Coach</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2 ml-1">Elo Rating</label>
                    <input type="number" name="elo_rating" id="edit_elo_rating" required
                        class="w-full px-5 py-3 rounded-2xl bg-slate-50 dark:bg-slate-800 border-none focus:ring-2 focus:ring-brandGreen outline-none transition-all">
                </div>
            </div>

            <div id="sendPasswordContainer">
                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2 ml-1">Password Management</label>
                <button type="button" id="sendPasswordBtn" onclick="sendNewPassword()" class="w-full py-4 bg-brandOrange/10 text-brandOrange hover:bg-brandOrange hover:text-white font-bold rounded-2xl transition-all uppercase text-[11px] tracking-widest flex items-center justify-center gap-2">
                    <i class="fas fa-paper-plane"></i>
                    <span>Send new password to user</span>
                </button>
            </div>

            <!-- Membership Activation Section (edit mode only) -->
            <div id="membershipSection" class="hidden">
                <label class="block text-[10px] font-black uppercase tracking-widest text-slate-400 mb-3 ml-1">Membership</label>
                <div class="bg-slate-50 dark:bg-slate-800 rounded-2xl p-4 space-y-4">
                    <!-- Status + expiry display -->
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span id="membership_status_dot" class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>
                            <span id="membership_status_label" class="text-sm font-bold capitalize text-slate-700 dark:text-slate-200">—</span>
                        </div>
                        <span id="membership_renewal_label" class="text-xs text-slate-400 font-medium"></span>
                    </div>
                    <!-- Duration picker + apply -->
                    <div class="flex gap-2">
                        <select id="membership_duration"
                            class="flex-grow px-4 py-2.5 rounded-xl bg-white dark:bg-slate-700 border border-slate-200 dark:border-slate-600 text-sm font-bold focus:ring-2 focus:ring-brandGreen outline-none appearance-none">
                            <option value="1m">Activate — 1 Month</option>
                            <option value="3m">Activate — 3 Months</option>
                            <option value="6m">Activate — 6 Months</option>
                            <option value="1y">Activate — 1 Year</option>
                            <option value="deactivate">Deactivate</option>
                        </select>
                        <button type="button" onclick="applyMembership()"
                            class="px-5 py-2.5 bg-brandGreen text-white text-xs font-black uppercase tracking-widest rounded-xl hover:bg-brandGreen/90 active:scale-95 transition-all shadow-md shadow-brandGreen/20 whitespace-nowrap">
                            Apply
                        </button>
                    </div>
                </div>
            </div>

            <div class="pt-4 flex gap-3">
                <button type="submit" id="submitBtn" class="flex-grow py-4 bg-brandGreen text-white font-bold rounded-2xl hover:bg-brandGreen shadow-lg shadow-brandGreen/20 active:scale-95 transition-all uppercase text-[11px] tracking-widest">
                    Save Changes
                </button>
                <button type="button" id="deleteBtn" onclick="deleteUser()" class="w-14 h-14 bg-red-50 text-red-500 dark:bg-red-900/10 dark:text-red-400 flex items-center justify-center rounded-2xl hover:bg-red-500 hover:text-white transition-all active:scale-95">
                    <i class="fas fa-trash-alt"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    async function loadUsers() {
        const query = document.getElementById('userSearch').value;
        const role = document.getElementById('roleFilter').value;
        const tbody = document.getElementById('userTableBody');
        
        try {
            const response = await fetch(`admin_users_ajax.php?action=list&search=${encodeURIComponent(query)}&role=${role}`);
            const data = await response.json();
            
            if (data.status === 'success') {
                tbody.innerHTML = data.users.length ? data.users.map(user => `
                    <tr class="text-sm hover:bg-slate-50 dark:hover:bg-slate-800/20 transition-colors">
                        <td class="px-8 py-5 flex items-center gap-3">
                            ${user.profile_picture ? 
                                `<img src="../${user.profile_picture}" alt="Profile" class="w-10 h-10 rounded-full object-cover border-2 border-brandGreen">` : 
                                `<div class="w-10 h-10 rounded-full bg-slate-200 dark:bg-slate-700 flex items-center justify-center border-2 border-slate-300 dark:border-slate-600"><i class="fas fa-user text-slate-400"></i></div>`
                            }
                            <div>
                                <p class="font-bold text-slate-900 dark:text-white">${user.first_name || ''} ${user.last_name || ''}</p>
                                <p class="text-xs text-slate-400 font-medium">@${user.username}</p>
                            </div>
                        </td>
                        <td class="px-8 py-5">
                            <p class="font-medium truncate max-w-[200px]">${user.email}</p>
                        </td>
                        <td class="px-8 py-5">
                            <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest ${
                                user.role === 'admin' ? 'bg-red-100 text-red-600 dark:bg-red-900/30' : 
                                user.role === 'coach' ? 'bg-amber-100 text-amber-600 dark:bg-amber-900/30' : 
                                'bg-emerald-100 text-emerald-600 dark:bg-emerald-900/30'
                            }">${user.role}</span>
                        </td>
                        <td class="px-8 py-5">
                            <span class="font-black text-brandGreen">${user.elo_rating}</span>
                        </td>
                        <td class="px-8 py-5 text-right">
                            <button onclick='openEditModal(${JSON.stringify(user)})' class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center hover:bg-brandGreen hover:text-white transition-all shadow-sm">
                                <i class="fas fa-cog text-xs"></i>
                            </button>
                        </td>
                    </tr>
                `).join('') : `<tr><td colspan="5" class="px-8 py-10 text-center text-slate-400 italic">No users found.</td></tr>`;
            }
        } catch (error) {
            console.error('Fetch error:', error);
        }
    }

    function openEditModal(user) {
        document.getElementById('edit_id').value = user.id;
        document.getElementById('edit_username').value = user.username || '';
        document.getElementById('edit_email').value = user.email || '';
        document.getElementById('edit_first_name').value = user.first_name || '';
        document.getElementById('edit_last_name').value = user.last_name || '';
        document.getElementById('edit_role').value = user.role;
        document.getElementById('edit_elo_rating').value = user.elo_rating;

        // Populate membership section
        const statusDot   = document.getElementById('membership_status_dot');
        const statusLabel = document.getElementById('membership_status_label');
        const renewalLbl  = document.getElementById('membership_renewal_label');
        const statusColors = { active: 'bg-emerald-500', inactive: 'bg-amber-400', expired: 'bg-red-400' };
        const st = user.membership_status || 'inactive';
        statusDot.className   = `w-2.5 h-2.5 rounded-full ${statusColors[st] || 'bg-slate-400'}`;
        statusLabel.textContent = st.charAt(0).toUpperCase() + st.slice(1);
        renewalLbl.textContent  = user.renewal_date ? `Expires: ${user.renewal_date}` : 'No expiry set';
        document.getElementById('membershipSection').classList.remove('hidden');
        let previewImg = document.getElementById('profile_preview');
        if (user.profile_picture) {
            previewImg.src = "../" + user.profile_picture;
        } else {
            previewImg.src = "../assets/images/default-avatar.png"; // Fallback or clear
        }

        document.getElementById('modalTitle').innerText = 'Edit Member';
        
        if (parseInt(user.id) === <?php echo (int)$_SESSION['id']; ?>) {
            document.getElementById('deleteBtn').classList.add('hidden');
            document.getElementById('sendPasswordContainer').classList.add('hidden');
            document.getElementById('membershipSection').classList.add('hidden');
        } else {
            document.getElementById('deleteBtn').classList.remove('hidden');
            document.getElementById('sendPasswordContainer').classList.remove('hidden');
        }
        
        document.getElementById('submitBtn').innerText = 'Save Changes';
        
        document.getElementById('userModal').classList.remove('hidden');
        document.getElementById('userModal').classList.add('flex');
    }

    function openAddModal() {
        document.getElementById('editUserForm').reset();
        document.getElementById('edit_id').value = '';
        
        document.getElementById('modalTitle').innerText = 'Add New Member';
        
        document.getElementById('deleteBtn').classList.add('hidden');
        document.getElementById('sendPasswordContainer').classList.add('hidden');
        document.getElementById('membershipSection').classList.add('hidden');
        document.getElementById('submitBtn').innerText = 'Create Member';
        document.getElementById('profile_preview').src = "../assets/images/default-avatar.png";
        
        document.getElementById('userModal').classList.remove('hidden');
        document.getElementById('userModal').classList.add('flex');
    }

    function previewImage(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('profile_preview').src = e.target.result;
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    function closeModal() {
        document.getElementById('userModal').classList.add('hidden');
        document.getElementById('userModal').classList.remove('flex');
    }

    async function applyMembership() {
        const id       = document.getElementById('edit_id').value;
        const duration = document.getElementById('membership_duration').value;
        if (!id) return;

        const btn = document.querySelector('#membershipSection button[onclick="applyMembership()"]');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i>';

        try {
            const res  = await fetch('admin_users_ajax.php?action=set_membership', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `id=${id}&duration=${encodeURIComponent(duration)}`
            });
            const data = await res.json();

            if (data.status === 'success') {
                showToast(data.message);
                // Refresh the status badge without closing the modal
                const userRes  = await fetch(`admin_users_ajax.php?action=list&edit_id=${id}`);
                const userData = await userRes.json();
                if (userData.status === 'success' && userData.users.length > 0) {
                    const u = userData.users[0];
                    const statusColors = { active: 'bg-emerald-500', inactive: 'bg-amber-400', expired: 'bg-red-400' };
                    const st = u.membership_status || 'inactive';
                    document.getElementById('membership_status_dot').className =
                        `w-2.5 h-2.5 rounded-full ${statusColors[st] || 'bg-slate-400'}`;
                    document.getElementById('membership_status_label').textContent =
                        st.charAt(0).toUpperCase() + st.slice(1);
                    document.getElementById('membership_renewal_label').textContent =
                        u.renewal_date ? `Expires: ${u.renewal_date}` : 'No expiry set';
                }
                loadUsers(); // refresh the table in background
            } else {
                showToast(data.message, 'error');
            }
        } catch (err) {
            console.error(err);
            showToast('Failed to apply membership. Please try again.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    }

    async function sendNewPassword() {
        const id = document.getElementById('edit_id').value;
        const btn = document.getElementById('sendPasswordBtn');
        if (!confirm('Are you sure you want to generate a new password and email it to this user?')) return;
        
        btn.disabled = true;
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Sending...';
        
        try {
            const response = await fetch('admin_users_ajax.php?action=send_password', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `id=${id}`
            });
            const res = await response.json();
            alert(res.message);
        } catch (error) {
            console.error(error);
            alert('Failed to send password. Please try again.');
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    }

    async function deleteUser() {
        const id = document.getElementById('edit_id').value;
        if (parseInt(id) === <?php echo (int)$_SESSION['id']; ?>) {
            showToast('You cannot delete your own account.', 'error');
            return;
        }
        if (!confirm('Are you sure you want to delete this user? This action cannot be undone.')) return;
        
        const response = await fetch('admin_users_ajax.php?action=delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `id=${id}`
        });
        const res = await response.json();
        if (res.status === 'success') {
            closeModal();
            loadUsers();
            showToast(res.message || 'User deleted successfully.');
        } else {
            showToast(res.message || 'Failed to delete user.', 'error');
        }
    }

    document.getElementById('editUserForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('edit_id').value;
        const action = id ? 'update' : 'create';
        
        const formData = new FormData(e.target);
        
        const response = await fetch(`admin_users_ajax.php?action=${action}`, {
            method: 'POST',
            body: formData
        });
        const res = await response.json();
        if (res.status === 'success') {
            closeModal();
            loadUsers();
            showToast(res.message);
        } else {
            showToast(res.message, 'error');
        }
    });

    // Event listeners for search and filters
    document.getElementById('userSearch').addEventListener('input', loadUsers);
    document.getElementById('roleFilter').addEventListener('change', loadUsers);

    // Initial load
    window.addEventListener('DOMContentLoaded', () => {
        const urlParams = new URLSearchParams(window.location.search);
        const editId = urlParams.get('edit_id');
        
        if (editId) {
            // Fetch single user and open modal
            fetch(`admin_users_ajax.php?action=list&edit_id=${editId}`)
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'success' && data.users.length > 0) {
                        openEditModal(data.users[0]);
                        // Remove param from URL without reload
                        window.history.replaceState({}, document.title, window.location.pathname);
                    }
                });
        }
        loadUsers();
    });
</script>

<?php include "admin_footer.php"; ?>