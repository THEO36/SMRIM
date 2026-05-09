<?php
session_start();
require_once "php/db_connect.php";

// Handle logout form submission: destroy session and redirect to login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['logout'])) {
  session_unset();
  session_destroy();
  header('Location: login.html');
  exit;
}

/*
  Adjust this depending on your login system.
  Assuming you store logged-in user ID in:
  $_SESSION['user_id']
*/

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

$currentAdminId = (int)$_SESSION['user_id'];
?>

<?php
// Fetch logged-in user info
$stmt = $conn->prepare("SELECT username, role, profile_image FROM user WHERE id = ?");
$stmt->bind_param("i", $currentAdminId);
$stmt->execute();
$stmt->bind_result($username, $role, $profile_image);
$stmt->fetch();

// Check if the user has super_admin role
if ($role !== 'super_admin') {
    header('Location: login.html');
    exit();
}

$stmt->close();

// Fallback image
if (!$profile_image) {
    $profile_image = "images/profileIcon.jpg";
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Super Admin</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body style="overflow: hidden; margin: 0; padding: 0;" class="background_img <?= $_SESSION['role']; ?>">

<!-- SIDEBAR -->
<div class="sidebar">

  <!-- PROFILE SECTION -->
  <div class="profile-box">
      <img src="<?= htmlspecialchars($profile_image) ?>" 
     alt="Profile" 
     class="profile-img"
     onclick="openImageModal()">

      <div class="profile-text">
          <div class="profile-name">
              <?= htmlspecialchars($username) ?> - 
              <?= htmlspecialchars(ucfirst(str_replace('_',' ', $role))) ?>
          </div>
      </div>
  </div>


<button id="signupbuttondesign" class="sidebar-link"onclick="openSignUpModal()">
  <span class="sidebar-label">Create User</span>
</button>



  <!-- LOGOUT BUTTON -->
<form method="POST" class="logout-container">
    <button type="submit" name="logout"
      class="sidebar-link logout-btn"
      aria-label="Logout">
      <svg class="logout-icon" viewBox="0 0 24 24" width="24" height="24">
        <path d="M16 13v-2H7V8l-5 4 5 4v-3zM20 3h-8v2h8v14h-8v2h8c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2z"/>
      </svg>
      <span class="sidebar-label">Logout</span>
    </button>
  </form>



</div>

<!-- MAIN CONTENT -->
<div class="main-content">
   

<!-- ===== CREATE USER MODAL ===== -->
<div id="signUpModal" class="modalnav">

  <form class="modal-nav" id="signup-form" enctype="multipart/form-data">
    <div class="containernav">
      <span class="close" onclick="closeSignUpModal()">&times;</span>

      <h2 style="margin-bottom:15px;">Create User Request</h2>

      <div class="form-columns">

        <!-- Profile Upload -->
        <div class="left-column">
          <label><b>Upload Profile Image</b></label><br>
          <label for="profileImage" class="upload-wrapper">
            <img id="profilePreview" src="images/profileIcon.jpg" alt="Upload">
          </label>
          <input type="file" id="profileImage" name="profile_image" accept="image/*" class="hidden-input">
        </div>

        <!-- User Info -->
        <div class="right-column">

          <label for="username_signup">Username</label>
          <input type="text"
                 id="username_signup"
                 name="username"
                 placeholder="Enter Username"
                 required>

          <label>Select Role</label>
          <div class="role-options">
            <input type="radio" id="role-admin" name="role" value="admin" required>
            <label for="role-admin" class="role-label">Admin</label>

            <input type="radio" id="role-staff" name="role" value="staff">
            <label for="role-staff" class="role-label">Staff</label>
          </div>

          <!-- Employee ID -->
          <div id="extraField" style="display:none;">
            <label id="extraLabel" for="extraInput">Employee ID</label>
            <input type="text"
                   id="extraInput"
                   name="id_number"
                   placeholder="Enter Employee ID"
                   maxlength="10"
                   required>
          </div>

          <label for="psw_signup">Password</label>
          <input type="password"
                 id="psw_signup"
                 name="password"
                 placeholder="Enter Password"
                 required>

          <label for="psw-repeat">Repeat Password</label>
          <input type="password"
                 id="psw-repeat"
                 placeholder="Repeat Password"
                 required>

                 <div id="passwordMessage" style="font-size:13px; margin-top:6px;"></div>

        </div>
      </div>

      <div class="clearfix">
        <button type="submit" class="new-session" style="width:100%;">
          Submit Request
        </button>
      </div>

    </div>
  </form>
</div>

<script src="scripts/UserRequest.js"></script>


<input type="hidden" id="currentAdminId" value="<?php echo $currentAdminId; ?>">

<div class="dean-dashboard-wrapper">

  <h1>Admin Management</h1>

  <div class="user-controls">
    <input type="text" id="userSearch" class="user-search" placeholder="Search username…">

    <select id="userSort" class="user-sort">
      <option value="asc">A-Z</option>
      <option value="desc">Z-A</option>
    </select>
  </div>

  <div class="user-container" id="userContainer">
    Loading users…
  </div>

  <div class="user-pagination" id="userPagination"></div>

  <div class="user-footer">
  </div>

</div>

<!-- Approve/Reject Modal -->
<div id="approveRejectModal" class="modal-user modal-user-approve">
  <div class="user-modal-content">
    <h2>Approve Password Reset Request</h2>
    <input type="hidden" id="approveRejectRequestId">
    <p id="approveRejectInfo">
      Do you want to approve or reject this password reset request?
    </p>
    <div style="text-align:right;">
      <button class="close">Cancel</button>
      <button class="approve">Approve</button>
      <button class="reject">Reject</button>
    </div>
  </div>
</div>

<!-- Password Reset Modal -->
<div id="userPasswordResetModal" class="modal-user modal-user-reset">
  <div class="user-modal-content">
    <h2>Reset Password</h2>
    <input type="hidden" id="userModalId">
    <label for="userNewPassword">New Password:</label>
    <input type="password" id="userNewPassword">
    <div style="text-align:right;">
      <button class="close">Cancel</button>
      <button class="save">Reset</button>
    </div>
  </div>
</div>

<!-- Edit User Modal -->
<div id="editUserModal" class="modal-user modal-user-edit">
  <div class="user-modal-content">
    <h2>Edit Admin</h2>
    <input type="hidden" id="editUserId">

    <label>ID Number</label>
    <input type="text"
       id="editUserIdNumber"
       inputmode="numeric"
       pattern="\d{6,10}"
       minlength="6"
       maxlength="10"
       title="Enter 6 to 10 digits">

    <label>Username</label>
    <input type="text" id="editUserName">

    <label>Profile Image</label>
    <input type="file" id="editUserImage" accept="image/*">

    <img id="editUserImagePreview"
         style="width:80px;height:80px;border-radius:50%;object-fit:cover;margin-bottom:10px;display:block;">

    <div style="text-align:right;">
      <button class="close">Cancel</button>
      <button class="save">Save</button>
    </div>
  </div>
</div>

<!-- Change Password Modal -->
<div id="changePasswordModal" class="modal-user modal-user-password">
  <div class="user-modal-content">
    <h2>Change Admin Password</h2>
    <input type="hidden" id="changePasswordUserId">
    <p id="changePasswordUsername" style="margin-bottom: 15px; font-weight: bold;"></p>
    <label for="changePasswordField">New Password:</label>
    <input type="password" id="changePasswordField">
    <label for="changePasswordConfirm">Confirm Password:</label>
    <input type="password" id="changePasswordConfirm">
    <div style="text-align:right;">
      <button class="close">Cancel</button>
      <button class="save">Change Password</button>
    </div>
  </div>
</div>


<script>
(() => {
  let allUsers = [];
  let currentPage = 1;
  const usersPerPage = 5;

  // Current admin ID (set from hidden input in your HTML)
  const currentAdminId = parseInt(document.getElementById('currentAdminId').value || 0);

  // Fetch users
  async function fetchUsers() {
    try {
      const res = await fetch('php/get_users.php');
      allUsers = await res.json();
      renderUsers();
    } catch (err) {
      console.error('Fetch users failed:', err);
      document.getElementById('userContainer').textContent = 'Failed to load users.';
    }
  }

  // Render user cards
  function renderUsers() {
    const searchText = document.getElementById('userSearch').value.toLowerCase();
    const sortOrder = document.getElementById('userSort').value;

    let filtered = allUsers.filter(user =>
      user.username.toLowerCase().includes(searchText) &&
      user.role === 'admin'
    );

    filtered.sort((a, b) => {
      const nameA = a.username.toLowerCase();
      const nameB = b.username.toLowerCase();
      return sortOrder === 'asc' ? nameA.localeCompare(nameB) : nameB.localeCompare(nameA);
    });

    const totalPages = Math.ceil(filtered.length / usersPerPage);
    if (currentPage > totalPages) currentPage = totalPages || 1;

    const start = (currentPage - 1) * usersPerPage;
    const paginated = filtered.slice(start, start + usersPerPage);

    const container = document.getElementById('userContainer');
    container.innerHTML = '';

    paginated.forEach(user => {
      const card = document.createElement('div');
      card.className = 'user-card' + (parseInt(user.is_blocked) ? ' blocked' : '');

      const hasPendingRequest = user.latest_request_id && user.latest_request_status === 'pending';

      card.innerHTML = `
  <img class="user-avatar" src="${user.profile_image || 'images/profileIcon.jpg'}" alt="Avatar">
  <div class="user-meta">
    <h3 title="${escapeHtml(user.username)}">${escapeHtml(user.username)}</h3>
    <p>ID: ${escapeHtml(user.id_number)}</p>
    <div><span class="user-role ${escapeHtml(user.role)}">${escapeHtml(user.role)}</span></div>
  </div>
  <div class="user-controls-col">
      ${!hasPendingRequest ? `<button class="user-btn change-password" data-user-id="${user.id}" data-username="${escapeHtml(user.username)}">Change Password</button>` : ''}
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
  </div>
`;

      container.appendChild(card);

      // Delete user
      const deleteBtn = card.querySelector('.user-btn.delete');
      if (deleteBtn) {
        deleteBtn.addEventListener('click', async e => {
          if (!confirm('Delete this admin? This action cannot be undone.')) return;
          const result = await handleAction('delete_user', e.target.dataset.userId);
          if (result && result.status === 'success') await fetchUsers();
          else if (result && result.status === 'error') alert(result.message);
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
            user.profile_image || 'images/profileIcon.jpg';
          showUserModal('editUserModal');
        });
      }

      // Change password
      const changePassBtn = card.querySelector('.user-btn.change-password');
      if (changePassBtn) {
        changePassBtn.addEventListener('click', () => {
          document.getElementById('changePasswordUserId').value = user.id;
          document.getElementById('changePasswordUsername').textContent = `Admin: ${user.username}`;
          document.getElementById('changePasswordField').value = '';
          document.getElementById('changePasswordConfirm').value = '';
          showUserModal('changePasswordModal');
        });
      }

      // Approve/Reject workflow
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
      const payload = { action, user_id: parseInt(userId), admin_id: currentAdminId };
      if (value !== null) {
        if (typeof value === 'object') {
          Object.assign(payload, value);
        } else if (action === 'change_password') {
          payload.password = value;
        } else {
          payload.value = value;
        }
      }
      const res = await fetch('php/user_actions.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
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

  // Edit User Modal logic (uses form-data upload to support profile image)
  const editUserModal = document.getElementById('editUserModal');
  if (editUserModal) {
    editUserModal.querySelector('.close').addEventListener('click', () => hideUserModal('editUserModal'));

    // Image preview on change
    const imgInput = document.getElementById('editUserImage');
    if (imgInput) {
      imgInput.addEventListener('change', function () {
        const file = this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = e => {
          document.getElementById('editUserImagePreview').src = e.target.result;
        };
        reader.readAsDataURL(file);
      });
    }

    // Save changes (multipart)
    editUserModal.querySelector('.save').addEventListener('click', async () => {
      const uid = document.getElementById('editUserId').value;
      const idNumber = document.getElementById('editUserIdNumber').value.trim();
      const username = document.getElementById('editUserName').value.trim();
      const imageInput = document.getElementById('editUserImage');

      const MIN_ID = 6;
      const MAX_ID = 10;

      if (!idNumber || !username) {
        alert('ID and Username are required.');
        return;
      }

      if (!/^\d+$/.test(idNumber) || idNumber.length < MIN_ID || idNumber.length > MAX_ID) {
        alert(`ID Number must be ${MIN_ID}-${MAX_ID} digits.`);
        return;
      }

      const formData = new FormData();
      formData.append('action', 'update_user');
      formData.append('user_id', uid);
      formData.append('id_number', idNumber);
      formData.append('username', username);
      formData.append('admin_id', currentAdminId);

      if (imageInput && imageInput.files[0]) {
        formData.append('profile_image', imageInput.files[0]);
      }

      try {
        const res = await fetch('php/user_actions.php', {
          method: 'POST',
          body: formData
        });
        const result = await res.json();
        if (result.status === 'success') {
          alert('User updated successfully');
          hideUserModal('editUserModal');
          await fetchUsers();
        } else {
          alert(result.message || 'Update failed');
        }
      } catch (err) {
        console.error(err);
        alert('Network error');
      }
    });
  }

  // Change Password Modal logic
  const changePasswordModal = document.getElementById('changePasswordModal');
  if (changePasswordModal) {
    changePasswordModal.querySelector('.close').addEventListener('click', () => hideUserModal('changePasswordModal'));

    changePasswordModal.querySelector('.save').addEventListener('click', async () => {
      const uid = document.getElementById('changePasswordUserId').value;
      const newPass = document.getElementById('changePasswordField').value.trim();
      const confirmPass = document.getElementById('changePasswordConfirm').value.trim();

      if (!newPass) {
        alert('Password is required');
        return;
      }
      if (newPass.length < 4) {
        alert('Password must be at least 4 characters');
        return;
      }
      if (newPass !== confirmPass) {
        alert('Passwords do not match');
        return;
      }

      const result = await handleAction('change_password', uid, newPass);
      if (result && result.status === 'success') {
        alert('Password changed successfully');
        hideUserModal('changePasswordModal');
        await fetchUsers();
      } else {
        alert(result.message || 'Failed to change password');
      }
    });
  }

  // Filters
  document.getElementById('userSearch').addEventListener('input', () => { currentPage = 1; renderUsers(); });
  document.getElementById('userSort').addEventListener('change', () => { currentPage = 1; renderUsers(); });

  window.refreshUserList = fetchUsers;

  fetchUsers();
})();

    </script>
</div>
</body>
</html>