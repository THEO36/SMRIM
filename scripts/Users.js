(() => {
  let allUsers = [];
  let pendingRequests = [];
  let currentPage = 1;
  const usersPerPage = 6;

  // Current admin ID (set from hidden input in your HTML)
  const currentAdminId = parseInt(document.getElementById('currentAdminId').value || 0);

  // Fetch users
  async function fetchUsers() {
  try {
    const res = await fetch('php/get_users.php');
    const data = await res.json();

    // ❌ Exclude super_admin role
    allUsers = data.filter(user => user.role !== 'super_admin');

    renderUsers();
  } catch (err) {
    console.error('Fetch users failed:', err);
    document.getElementById('userContainer').textContent = 'Failed to load users.';
  }
}

  // Fetch any pending creation requests
  async function fetchPendingRequests() {
    try {
      const res = await fetch('php/fetch_user_requests.php');
      const { status, data } = await res.json();
      if (status === 'success' && Array.isArray(data)) {
        pendingRequests = data;
      } else {
        pendingRequests = [];
      }
      renderUsers();
    } catch (err) {
      console.error('Could not fetch pending requests', err);
      pendingRequests = [];
    }
  }

  // Approve or reject a creation request and refresh list
  async function processUserRequest(requestId, action) {
    try {
      const form = new FormData();
      form.append('request_id', requestId);
      form.append('action', action);

      const res = await fetch('php/process_user_request.php', {
        method: 'POST',
        body: form
      });
      const result = await res.json();
      if (result.status === 'success') {
        // remove processed request locally then fetch fresh users
        pendingRequests = pendingRequests.filter(r => r.id != requestId);
        await fetchUsers();
      } else {
        alert(result.message || 'Failed to process request');
      }
    } catch (e) {
      console.error(e);
      alert('Network error');
    }
  }
  // Render user cards
  function renderUsers() {
    const searchText = document.getElementById('userSearch').value.toLowerCase();
    const roleFilter = document.getElementById('userRoleFilter').value;
    const sortOrder = document.getElementById('userSort').value;
    const pendingOption = (document.getElementById('pendingDisplay') && document.getElementById('pendingDisplay').value) || 'show_first';

    let filtered = allUsers.filter(user =>
      user.username.toLowerCase().includes(searchText) &&
      (roleFilter === 'all' || user.role === roleFilter)
    );

    filtered.sort((a, b) => {
      const nameA = a.username.toLowerCase();
      const nameB = b.username.toLowerCase();
      return sortOrder === 'asc' ? nameA.localeCompare(nameB) : nameB.localeCompare(nameA);
    });

    // Build combined list depending on pending display option
    let combined;
    if (pendingOption === 'hide') {
      combined = allUsers.map(u => Object.assign({}, u, { _pending: false }));
    } else {
      combined = [
        ...pendingRequests.map(r => Object.assign({}, r, { _pending: true })),
        ...allUsers.map(u => Object.assign({}, u, { _pending: false }))
      ];
    }

    let filteredCombined = combined.filter(item =>
      (item.username || '').toLowerCase().includes(searchText) &&
      (roleFilter === 'all' || item.role === roleFilter)
    );

    filteredCombined.sort((a, b) => {
      const nameA = (a.username || '').toLowerCase();
      const nameB = (b.username || '').toLowerCase();
      // when asked to show pending first, order pending items before others
      if (pendingOption === 'show_first') {
        if (a._pending && !b._pending) return -1;
        if (!a._pending && b._pending) return 1;
      }
      return sortOrder === 'asc' ? nameA.localeCompare(nameB) : nameB.localeCompare(nameA);
    });

    const totalPages = Math.ceil(filteredCombined.length / usersPerPage);
    if (currentPage > totalPages) currentPage = totalPages || 1;

    const start = (currentPage - 1) * usersPerPage;
    const paginated = filteredCombined.slice(start, start + usersPerPage);

    const container = document.getElementById('userContainer');
    container.innerHTML = '';

    // render paginated items (some may be pending)
    paginated.forEach(item => {
      if (item._pending) {
        const card = document.createElement('div');
       card.className = 'user-card pending-card';
card.innerHTML = `
  <div class="user-content" style="display: flex; align-items: center;">
    <img class="user-avatar" src="${item.profile_image || '../images/profileIcon.jpg'}" alt="Avatar">
    <div class="user-meta">
      <h3>${escapeHtml(item.username)}</h3>
      <p>ID: ${escapeHtml(item.id_number || item.id)}</p>
      <div>
        <span class="user-role ${escapeHtml(item.role)}">${escapeHtml(item.role)}</span>
        <span class="pending-badge">Pending</span>
      </div>
    </div>
  </div>
  
  <div class="card-footer">
    <button class="btn approve-btn" data-id="${item.id}" data-action="approve">Approve</button>
    <button class="btn reject-btn" data-id="${item.id}" data-action="reject">Reject</button>
  </div>
`;
        container.appendChild(card);

        card.querySelectorAll('button').forEach(btn => {
          btn.addEventListener('click', async () => {
            const reqId = btn.dataset.id;
            const act = btn.dataset.action;
            await processUserRequest(reqId, act);
          });
        });

        return;
      }

      // regular user card
      const user = item;
      const card = document.createElement('div');
      card.className = 'user-card';

      const hasPendingRequest = user.latest_request_id && user.latest_request_status === 'pending';

      card.innerHTML = `
        <img class="user-avatar" src="${user.profile_image || '../images/profileIcon.jpg'}" alt="Avatar">
        <div class="user-meta">
          <h3 title="${escapeHtml(user.username)}">${escapeHtml(user.username)}</h3>
          <p>ID: ${escapeHtml(user.id_number)}</p>
          <div><span class="user-role ${escapeHtml(user.role)}">${escapeHtml(user.role)}</span></div>
        </div>
        <div class="user-controls-col">
          ${user.role !== 'admin' ? `
            <div class="user-switch-container">
              <div>Inventory</div>
              <label class="user-switch">
                <input type="checkbox" class="perm-switch" data-user-id="${user.id}" ${parseInt(user.can_access_inventory) ? 'checked' : ''}>
                <span class="user-slider"></span>
              </label>
            </div>
            ${hasPendingRequest ? `
              <button class="user-btn reset-password" 
                data-user-id="${user.id}" 
                data-request-id="${user.latest_request_id}">
                Reset Password
              </button>
            ` : ''}
           <div class="user-btn-row">
            <button class="user-btn edit" data-user-id="${user.id}">Edit</button>
            <button class="user-btn delete" data-user-id="${user.id}">Delete</button>
           </div>
          ` : ''}
        </div>
      `;

      container.appendChild(card);

      // Permission toggle
      const permSwitch = card.querySelector('.perm-switch');
      if (permSwitch) {
        permSwitch.addEventListener('change', async e => {
          e.target.disabled = true;
          const result = await handleAction('set_permission', e.target.dataset.userId, e.target.checked ? 1 : 0);
          if (!result || result.status !== 'success') e.target.checked = !e.target.checked;
          e.target.disabled = false;
          await fetchUsers();
        });
      }

      // Delete user
      const deleteBtn = card.querySelector('.user-btn.delete');
      if (deleteBtn) {
        deleteBtn.addEventListener('click', async e => {
          if (!confirm('Delete this user? This action cannot be undone.')) return;
          const result = await handleAction('delete_user', e.target.dataset.userId);
          if (result && result.status === 'success') await fetchUsers();
        });
      }

      // Edit user
      const editBtn = card.querySelector('.user-btn.edit');
      if (editBtn) {
        editBtn.addEventListener('click', () => {
          document.getElementById('editUserId').value = user.id;
          document.getElementById('editUserIdNumber').value = user.id_number;
          document.getElementById('editUserName').value = user.username;
          document.getElementById('editUserImagePreview').src =
            user.profile_image || '../images/profileIcon.jpg';
          showUserModal('editUserModal');
        });
      }

      // Approve/Reject workflow (reset password button)
      const resetWorkflowBtn = card.querySelector('.user-btn.reset-password');
      if (resetWorkflowBtn) {
        resetWorkflowBtn.addEventListener('click', () => {
          document.getElementById('approveRejectRequestId').value = resetWorkflowBtn.dataset.requestId;
          document.getElementById('approveRejectInfo').textContent =
            'Do you want to approve or reject this password reset request?';
          showUserModal('approveRejectModal');
          window._activeResetBtn = resetWorkflowBtn;
        });
      }
    });

    renderPagination(totalPages);
  }

  // Pagination
  function renderPagination(totalPages) {
    const pagination = document.getElementById('userPagination');
    pagination.innerHTML = '';
    if (totalPages <= 1) return;

    const prevBtn = document.createElement('button');
    prevBtn.textContent = 'Prev';
    prevBtn.disabled = currentPage === 1;
    prevBtn.addEventListener('click', () => { currentPage--; renderUsers(); });
    pagination.appendChild(prevBtn);

    for (let i = 1; i <= totalPages; i++) {
      const btn = document.createElement('button');
      btn.textContent = i;
      if (i === currentPage) btn.classList.add('active');
      btn.addEventListener('click', () => { currentPage = i; renderUsers(); });
      pagination.appendChild(btn);
    }

    const nextBtn = document.createElement('button');
    nextBtn.textContent = 'Next';
    nextBtn.disabled = currentPage === totalPages;
    nextBtn.addEventListener('click', () => { currentPage++; renderUsers(); });
    pagination.appendChild(nextBtn);
  }

  // Send action to backend
  async function handleAction(action, userId, value = null) {
    try {
      const res = await fetch('php/user_actions.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action, user_id: parseInt(userId), value, admin_id: currentAdminId })
      });
      return await res.json();
    } catch (e) {
      console.error(e);
      return { status: 'error', message: 'Network error' };
    }
  }

  function escapeHtml(s) {
    if (!s && s !== 0) return '';
    return String(s).replace(/[&<>"'`=\/]/g, c =>
      ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;', '/':'&#x2F;', '`':'&#x60;', '=':'&#x3D;' }[c])
    );
  }

  // Modal helpers
  function showUserModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.style.display = 'flex';
    setTimeout(() => modal.classList.add('active'), 10);
  }

  function hideUserModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.remove('active');
    setTimeout(() => modal.style.display = 'none', 450);
  }

  // Reset Password Modal
  const resetModal = document.getElementById('userPasswordResetModal');
  if (resetModal) {
    resetModal.querySelector('.close').addEventListener('click', () => hideUserModal('userPasswordResetModal'));

    resetModal.querySelector('.save').addEventListener('click', async () => {
      const uid = document.getElementById('userModalId').value;
      const newPass = document.getElementById('userNewPassword').value.trim();
      if (newPass.length < 4) { alert('Password must be at least 4 characters'); return; }

      const result = await handleAction('reset_password', uid, newPass);
      if (result && result.status === 'success') {
        alert('Password reset successfully');
        hideUserModal('userPasswordResetModal');
        if (window._activeResetBtn) {
          window._activeResetBtn.style.display = 'none';
          window._activeResetBtn = null;
        }
        await fetchUsers();
      } else alert(result.message || 'Failed to reset password');
    });
  }

  // Approve/Reject Modal logic
  const approveRejectModal = document.getElementById('approveRejectModal');
  if (approveRejectModal) {
    approveRejectModal.querySelector('.close').addEventListener('click', () => hideUserModal('approveRejectModal'));

    // Approve
    approveRejectModal.querySelector('.approve').addEventListener('click', async () => {
      const requestId = parseInt(document.getElementById('approveRejectRequestId').value);
      try {
        const res = await fetch('php/user_actions.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'approve_request', request_id: requestId, admin_id: currentAdminId })
        });
        const result = await res.json();
        if (result.status === 'success') {
          hideUserModal('approveRejectModal');
          if (window._activeResetBtn) {
            document.getElementById('userModalId').value = window._activeResetBtn.dataset.userId;
          }
          document.getElementById('userNewPassword').value = '';
          showUserModal('userPasswordResetModal');
          await fetchUsers();
        } else alert(result.message || 'Failed to approve request');
      } catch (err) {
        console.error(err);
        alert('Network error while approving.');
      }
    });

    // Reject
    approveRejectModal.querySelector('.reject').addEventListener('click', async () => {
      const requestId = parseInt(document.getElementById('approveRejectRequestId').value);
      try {
        const res = await fetch('php/user_actions.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'reject_request', request_id: requestId, admin_id: currentAdminId })
        });
        const result = await res.json();
        if (result.status === 'success') {
          hideUserModal('approveRejectModal');
          if (window._activeResetBtn) {
            window._activeResetBtn.style.display = 'none';
            window._activeResetBtn = null;
          }
          await fetchUsers();
        } else alert(result.message || 'Failed to reject request');
      } catch (err) {
        console.error(err);
        alert('Network error while rejecting.');
      }
    });
  }
  
// Edit Modal Logic
const editModal = document.getElementById('editUserModal');

if (editModal) {

  // Close
  editModal.querySelector('.close').addEventListener('click', () =>
    hideUserModal('editUserModal')
  );

  // Image preview
  document.getElementById('editUserImage').addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = e => {
      document.getElementById('editUserImagePreview').src = e.target.result;
    };
    reader.readAsDataURL(file);
  });

  // Save changes
  editModal.querySelector('.save').addEventListener('click', async () => {

    const id = document.getElementById('editUserId').value;
    const idNumber = document.getElementById('editUserIdNumber').value.trim();
    const username = document.getElementById('editUserName').value.trim();
    const imageInput = document.getElementById('editUserImage');

    const MIN_ID = 6;
    const MAX_ID = 10;

    if (!idNumber || !username) {
      alert("ID and Username are required.");
      return;
    }

    if (!/^\d+$/.test(idNumber) || idNumber.length < MIN_ID || idNumber.length > MAX_ID) {
      alert(`ID Number must be ${MIN_ID}-${MAX_ID} digits.`);
      return;
    }

    const formData = new FormData();
    formData.append('action', 'update_user');
    formData.append('user_id', id);
    formData.append('id_number', idNumber);
    formData.append('username', username);
    formData.append('admin_id', currentAdminId);

    if (imageInput.files[0]) {
      formData.append('profile_image', imageInput.files[0]);
    }

    try {
      const res = await fetch('php/user_actions.php', {
        method: 'POST',
        body: formData
      });

      const result = await res.json();

      if (result.status === 'success') {
        alert("User updated successfully");
        hideUserModal('editUserModal');
        await fetchUsers();
      } else {
        alert(result.message || "Update failed");
      }

    } catch (err) {
      console.error(err);
      alert("Network error");
    }

  });
}
  // Filters
  document.getElementById('userSearch').addEventListener('input', () => { currentPage = 1; renderUsers(); });
  document.getElementById('userRoleFilter').addEventListener('change', () => { currentPage = 1; renderUsers(); });
  document.getElementById('userSort').addEventListener('change', () => { currentPage = 1; renderUsers(); });
  const pendingSelect = document.getElementById('pendingDisplay');
  if (pendingSelect) pendingSelect.addEventListener('change', () => { currentPage = 1; renderUsers(); });

  window.refreshUserList = fetchUsers;

  // initial load of both users and pending requests
  fetchPendingRequests();
  fetchUsers();
})();