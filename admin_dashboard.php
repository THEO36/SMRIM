<?php
session_start();

/* ===============================
   LOGOUT HANDLER
================================ */
if (isset($_POST['logout'])) {
    session_unset();
    session_destroy();
    header("Location: login.html");
    exit;
}

/* ===============================
   AUTH CHECK
================================ */
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

/* ===============================
   ROLE ACCESS (PAGE LEVEL)
================================ */
$allowed_roles = ['admin', 'super_admin', 'staff'];
include 'php/auth.php';

$_SESSION['role'] ??= 'staff';
$_SESSION['can_access_inventory'] ??= 0;

/* ===============================
   TAB ACCESS CHECK - REDIRECT IF NO ACCESS TO ANY TAB
   THIS MUST RUN BEFORE ANY HTML
================================ */
$userRole = $_SESSION['role'];
$canAccessStaff = in_array($userRole, ['admin', 'super_admin']);
$canAccessInventory = in_array($userRole, ['admin', 'super_admin', 'staff']) && 
                      ($_SESSION['can_access_inventory'] || in_array($userRole, ['admin', 'super_admin']));
$canAccessHistory = in_array($userRole, ['staff', 'admin', 'super_admin']);

// store current id for queries below
$currentAdminId = $_SESSION['user_id'] ?? 0; // used later when fetching user info

// If user has NO access to ANY tab, redirect immediately
if (!$canAccessStaff && !$canAccessInventory && !$canAccessHistory) {

    // Send 403 status (access denied)
    http_response_code(403);

    // Redirect back if possible
    if (!empty($_SERVER['HTTP_REFERER']) &&
        strpos($_SERVER['HTTP_REFERER'], $_SERVER['HTTP_HOST']) !== false) {

        header("Location: " . $_SERVER['HTTP_REFERER']);
    } else {
        // Fallback if no previous page
        header("Location: login.html");
    }

    exit;
}



// Only define these variables if user has access to at least one tab
?>

<?php
// Fetch logged-in user info
$stmt = $conn->prepare("SELECT username, role, profile_image FROM user WHERE id = ?");
$stmt->bind_param("i", $currentAdminId);
$stmt->execute();
$stmt->bind_result($username, $role, $profile_image);
$stmt->fetch();
$stmt->close();

// Fallback image
if (!$profile_image) {
    $profile_image = "images/profileIcon.jpg";
}
?>

<script>
  const USER_ROLE = "<?= $_SESSION['role'] ?>";
  const CAN_ACCESS_INVENTORY = <?= (int)($_SESSION['can_access_inventory'] ?? 0) ?>;
</script>
<script>
// Preview handler for the Edit Item & Variant modal main image
function previewEditMainImage(event) {
  const input = event.target;
  const preview = document.getElementById('editItemVariantImagePreview');
  const content = document.getElementById('editMainContent');

  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = function(e) {
      if (preview) {
        preview.src = e.target.result;
        preview.style.display = 'block';
      }
      if (content) {
        content.style.display = 'none';
      }
    };
    reader.readAsDataURL(input.files[0]);
  } else {
    if (preview) {
      preview.src = '';
      preview.style.display = 'none';
    }
    if (content) {
      content.style.display = 'flex';
    }
  }
}
</script>
    



<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
  /* Base card structure for pending status */
  .user-card.pending-card {
    position: relative;

    /* Dark glass background */
    background: rgba(221, 221, 221, 0.45);
    backdrop-filter: blur(22px);

    border: 1px solid rgba(255, 255, 255, 0.08);
    color: #e5e7eb;

    display: flex;
    flex-direction: column;
    padding: 12px 20px;
    padding-bottom:6px;
    box-sizing: border-box;
    border-radius: 14px;

    /* Softer shadow for night mode */
    box-shadow: 0 8px 24px rgba(0,0,0,0.4);

    justify-content: space-between;
    align-items: flex-start;
    word-break: break-word;
    gap: 0.1px;

    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

  /* The blur overlay */
  .pending-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0; bottom: 0;
    backdrop-filter: blur(2px);
    background: rgba(0, 0, 0, 0.4);
    z-index: 1;
    border-radius: inherit;
  }

  /* Above blur layer */
  .pending-card > * {
    position: relative;
    z-index: 2;
  }

  /* Header Section for pending card */
  .pending-card .user-content {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 8px;
    width: 100%;
  }

  .pending-card .user-avatar {
    width: 100px;
    height: 80px;
    border-radius: 50%;
    object-fit: cover;
    flex: 0 0 70px;
  }

  .pending-card .user-meta h3 {
    font-size: 1.1rem;
    margin: 0;
  }

  .pending-card .user-meta p {
    font-size: 0.85rem;
    margin: 2px 0;
    opacity: 0.9;
  }

  /* Separated Footer Section */
  .pending-card .card-footer {
    margin-top: auto;
    display: flex;
    justify-content: center;
    gap: 10px;
    width: 100%;
    border-top: 1px solid rgba(255, 255, 255, 0.2);
    background: transparent;
  }

  /* Compact Button Styles */
  .pending-card .btn {
    padding: 6px 12px; /* Slimmer buttons */
    border: none;
    border-radius: 4px;
    font-weight: 600;
    font-size: 0.85rem;
    cursor: pointer;
    flex: 1;
    max-width: 90px;
    transition: background 0.2s;
  }

  .pending-card .approve-btn {
    background-color: #2e7d32; /* Slightly darker green for better contrast on red */
    color: white;
  }

  .pending-card .reject-btn {
    background-color: #c62828; 
    color: white;
    
  }
.pending-badge{
  position: absolute;
  top: 10px;
  right: 10px;
  background: #ff1744;
  color: white;
  padding: 4px 8px;
  font-size: 0.75rem;
  font-weight: bold;
  border-radius: 12px;
  cursor: default;
}
</style>
</head>
<body style="overflow: hidden; margin: 0; padding: 0;" class="background_img <?= $_SESSION['role']; ?>">

  <input type="hidden" id="currentAdminId" value="<?php echo $_SESSION['user_id']; ?>">



<div class="sidebar ">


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
<a href="request_page.php" class="sidebar-link" style="display: flex; align-items: center;">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:8px; flex-shrink: 0;">
        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
        <polyline points="14 2 14 8 20 8"></polyline>
        <line x1="16" y1="13" x2="8" y2="13"></line>
        <line x1="16" y1="17" x2="8" y2="17"></line>
    </svg>
    <span class="sidebar-label">Request</span>
</a>

<?php if ($_SESSION['role'] === 'admin'): ?>
    <a href="Stock_analysis.php" class="sidebar-link" style="display: flex; align-items: center;">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:8px; flex-shrink: 0;">
            <line x1="18" y1="20" x2="18" y2="10"></line>
            <line x1="12" y1="20" x2="12" y2="4"></line>
            <line x1="6" y1="20" x2="6" y2="14"></line>
        </svg>
        <span class="sidebar-label">Stocks</span>
    </a>

    <a href="#" class="sidebar-link tablinks" data-tab="Staff" data-roles="super_admin,admin" style="display: flex; align-items: center;">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:8px; flex-shrink: 0;">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
            <circle cx="9" cy="7" r="4"></circle>
            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
        </svg>
        <span class="sidebar-label">Manage User</span>
    </a>
<?php endif; ?>

<?php if ($canAccessInventory): ?>
    <a href="#" class="sidebar-link tablinks" data-tab="Inventory" data-roles="super_admin,admin,staff" data-requires-permission="inventory" style="display: flex; align-items: center;">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:8px; flex-shrink: 0;">
            <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path>
            <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
            <line x1="12" y1="22.08" x2="12" y2="12"></line>
        </svg>
        <span class="sidebar-label">Inventory</span>
    </a>
<?php endif; ?>

<a href="#" class="sidebar-link tablinks" data-tab="History" data-roles="staff,admin" style="display: flex; align-items: center;">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:8px; flex-shrink: 0;">
        <circle cx="12" cy="12" r="9"></circle>
        <path d="M12 7v5l3 2"></path>
    </svg>
    <span class="sidebar-label">History Logs</span>
</a>
   

  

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

  <!-- IMAGE MODAL -->
<div id="imageModal" class="image-modal" onclick="closeImageModal()">
    <span class="close-modal-img">&times;</span>
    <img class="modal-content-img" id="modalImage">
</div>

</div>

<script>
function openImageModal() {
    const modal = document.getElementById("imageModal");
    const modalImg = document.getElementById("modalImage");
    const profileImg = document.querySelector(".profile-img");

    modal.style.display = "block";
    modalImg.src = profileImg.src;
}

function closeImageModal() {
    document.getElementById("imageModal").style.display = "none";
}
</script>


<div id="main" class="main-content">



<div id="Staff" class="tabcontent">
  <h1 class="title-page">Manage User</h1><br>
    
    <!-- user list controls -->
    <div class="user-controls">
    <input type="text" id="userSearch" class="universal-search" placeholder="Search username…">
    <select id="userRoleFilter" class="universal-select">
      <option value="all">All Roles</option>
      <option value="admin">Admin</option>
      <option value="staff">Staff</option>
    </select>
      <select id="userSort" class="universal-select">
      <option value="asc">A-Z</option>
      <option value="desc">Z-A</option>
    </select>
    <select id="pendingDisplay" class="universal-select" title="Pending display">
      <option value="show_first">Show Pending First</option>
      <option value="include">Include Pending (A-Z)</option>
      <option value="hide">Hide Pending</option>
    </select>

      <button onclick="openSignUpModal()" class="signupbuttondesign">Create User</button>
    </div>


<!-- ===== SIGN-UP MODAL ===== -->
<div id="signUpModal" class="modalnav">

  <form class="modal-nav" id="signup-form">
    <div class="containernav">
      <span class="close" onclick="closeSignUpModal()">&times;</span>

      <div class="form-columns">
        <!-- Profile Upload -->
        <div class="left-column">
          <label><b>Upload Profile Image</b></label><br>
          <label for="profileImage" class="upload-wrapper">
            <img id="profilePreview" src="images/profileIcon.jpg" alt="Upload">
          </label>
          <input type="file" id="profileImage" name="profile_image" accept="image/*"  class="hidden-input">
        </div>

        <!-- User Info -->
        <div class="right-column">
          <label for="username_signup">Username</label>
          <input type="text" id="username_signup" name="username" placeholder="Enter Username" required>

          <label>Select Role</label>
          <div class="role-options">
            <input type="radio" id="role-admin" name="role" value="admin" required>
            <label for="role-admin" class="role-label">Admin</label>

            <input type="radio" id="role-staff" name="role" value="staff">
            <label for="role-staff" class="role-label">Staff</label>
          </div>


          <div id="extraField">
            <label id="extraLabel" for="extraInput">ID Number</label>
            <input type="number" id="extraInput" name="id_number" maxlength="10" oninput="limitInput(this)" required>
          </div>

          <label for="psw_signup">Password</label>
          <input type="password" id="psw_signup" name="password" placeholder="Enter Password" required>

          <label for="psw-repeat">Repeat Password</label>
          <input type="password" id="psw-repeat" placeholder="Repeat Password" required>
          <div id="passwordMessage" style="font-size:13px; margin-top:6px;"></div>
        </div>
      </div>

      <div class="clearfix">
        <button type="submit" class="new-session" style="width:100%;">Sign Up</button>
      </div>
    </div>
  </form>
</div>


<script src="scripts/SignupModal.js"></script>

<div class="user-dashboard" id="userDashboard">
  <!-- pending requests inserted here -->
  <div id="pendingCardsContainer"></div>
 <div class="user-container" id="userContainer">Loading users…</div>
  <div class="user-pagination" id="userPagination"></div>
  <div class="user-footer">
  </div>
</div>

<!-- Approve/Reject Modal -->
<div id="approveRejectModal" class="modal-user modal-user-approve">
  <div class="user-modal-content">
    <h2>Approve Password Reset Request</h2>
    <input type="hidden" id="approveRejectRequestId">
    <p id="approveRejectInfo">Do you want to approve or reject this password reset request?</p>
    <div style="text-align:right;">
      <button class="close">Cancel</button>
      <button class="approve">Approve</button>
      <button class="reject">Reject</button>
    </div>
  </div>
</div>

<!-- Existing Password Reset Modal -->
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
<div id="editUserModal" class="modal-user">
  <div class="user-modal-content">
    <h2>Edit User</h2>

    <input type="hidden" id="editUserId">

    <label>ID Number</label>
    <input type="text"
       id="editUserIdNumber"
       inputmode="numeric"
       pattern="\d{6,10}"
       minlength="6"
       maxlength="10"
       title="Enter 7 to 8 digits">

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

<script src="scripts/Users.js"></script>

  </div>

  <div id="Inventory" class="tabcontent">
    <h1 class="title-page">Inventory Management</h1><br>
<!-- ======================
     SEARCH AND ADD ITEM BAR
     ====================== -->
<div style="display:flex; align-items:center; gap:16px; margin-bottom:20px; width: 30%">
  <input id="searchInput" type="text" placeholder="Search items..." aria-label="Search items" class="universal-search">
  <select id="categoryFilter" onchange="filterByCategory()" class="universal-select">
    <option value="ALL">All Categories</option>
  </select>
  <select id="keywordFilter" onchange="onKeywordFilterChange()" class="universal-select">
    <option value="ALL">All Keywords</option>
  </select>

  <button class="inventory-save-btn" id="addItemBtn" aria-label="Add Item" style="background:#4CAF50; font-size:20px; min-width:150px; margin-bottom: 10px;">+ Add Item</button>
</div>



<!-- ======================
     TABS
     ====================== -->
<div class="inventory-tabs">
  <button class="inventory-tab-btn inventory-active" onclick="filterByLevel('pre-elem')">Pre-Elem</button>
  <button class="inventory-tab-btn" onclick="filterByLevel('elem')">Elem</button>
  <button class="inventory-tab-btn" onclick="filterByLevel('jhs')">JHS</button>
  <button class="inventory-tab-btn" onclick="filterByLevel('shs')">SHS</button>
  <button class="inventory-tab-btn" onclick="filterByLevel('college')">College</button>
</div>

<!-- ======================
     INVENTORY TABLE
     ====================== -->
     <div class="inventory-container">
<table id="inventoryTable" class="inventory-table" aria-live="polite">
  <thead>
    <tr>
      <th>Image</th>
      <th>Item</th>
      <th>Category</th>
      <th>Date Added</th>
      <th>Last Modified</th>
      <th>Actions</th>
    </tr>
  </thead>
  <tbody></tbody>
</table>
</div>
<div id="noItemsMsg" style="display:none; text-align:center; color:#888; font-size:18px; margin:40px 0;">No items found for this level or search.</div>
<div class="inventory-pagination"></div>

<!-- ======================
     ADD ITEM MODAL
     ====================== -->
<div id="add_item_modal" class="inventory-modal" role="dialog" aria-modal="true" aria-labelledby="addItemModalTitle">
  
  <div class="inventory-modal-content">
    <div class="inventory-modal-header">
       <h2 id="addItemModalTitle">Add New Item</h2>
     <button class="inventory-close-btn" onclick="closeAddItemModal()" aria-label="Close Add Item Modal">×</button>
    </div>

     <div class="inventory-modal-body">
   

    <form class="inventory-edit-form">
      <!-- Item Name -->
      <label>Item Name
        <input type="text" id="newItemName" required aria-required="true">
      </label>

      <!-- Category -->
      <label>Category
        <select id="newItemCategory" required aria-required="true" onchange="handleCategoryChange()" class="universal-select">
          <option value="">Select category</option>
        </select>
      </label>



      <!-- Book Title -->
      <label id="bookTitleLabel" style="display:none;">Book Title
        <input type="text" id="bookTitleInput">
      </label>

      <!-- Book Subject -->
      <label id="bookSubjectLabel" style="display:none;">Subject
        <input type="text" id="bookSubjectInput">
      </label>

<!-- Grade / Levels -->
<div class="grade-selection" id="gradeSelectionWrapper">
  <label class="form-label">Grade / Levels</label>

  <div id="gradeSelectionContainer">
    <!--
      JS will populate this container dynamically with:
      - .grade-group divs (collapsible main grades)
      - sub-grade checkbox items
    -->
  </div>
</div>






      <!-- Main Image -->
<label class="main-image-label">Main Image</label>
<div class="variant-image-wrapper">
    <span style="font-weight:600; font-size: 0.85rem; color: #1e293b; display: block; margin-bottom: 8px; text-align: center;">Item Image</span>
    <label for="newItemImageInput" class="variant-image-dropzone" id="mainImageDropzone">
        <div class="dropzone-content" id="mainImageContent">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                <circle cx="12" cy="13" r="4"></circle>
            </svg>
            <span style="font-size: 0.75rem; color: #64748b; margin-top: 4px;">Click to change image</span>
        </div>
        <img id="newItemImagePreview" class="variant-preview-img" style="display:none;">
    </label>
    <input type="file" id="newItemImageInput" accept="image/*" style="display:none;" onchange="previewMainImage(event)">
</div>
<script>
function previewMainImage(event) {
  const input = event.target;
  const preview = document.getElementById('newItemImagePreview');
  const content = document.getElementById('mainImageContent');

  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = function(e) {
      if (preview) {
        preview.src = e.target.result;
        preview.style.display = 'block'; // Show image
      }
      if (content) {
        content.style.display = 'none';   // Hide SVG and text
      }
    };
    reader.readAsDataURL(input.files[0]);
  } else {
    if (preview) {
      preview.src = '';
      preview.style.display = 'none';
    }
    if (content) {
      content.style.display = 'flex'; // Bring back instructions if cleared
    }
  }
}

function previewEditImage(event) {
  const input = event.target;
  const preview = document.getElementById('editItemImagePreview');
  const content = document.getElementById('editImageContent');

  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = function(e) {
      if (preview) {
        preview.src = e.target.result;
        preview.style.display = 'block';
      }
      if (content) {
        content.style.display = 'none'; // This hides the camera/text
      }
    };
    reader.readAsDataURL(input.files[0]);
  } else {
    if (preview) {
      preview.src = '';
      preview.style.display = 'none';
    }
    if (content) {
      content.style.display = 'flex';
    }
  }
}
</script>
<br>
      <!-- Variant Container -->
      <div id="newVariantContainer"></div>

      <!-- Add Variant -->
      <button type="button" id="addVariantButton"
              onclick="addVariantFieldToModal()"
              class="inventory-save-btn" style="background:#4CAF50; min-width:120px; ">
        + Add Variant
      </button>

      <!-- Submit -->
      <button type="submit"
              class="inventory-save-btn"
              style="margin-top:15px;">
        Save Item
      </button>
    </form>
  </div>
</div>
</div>

<!-- ======================
     VIEW VARIANTS MODAL
     ====================== -->
<div id="variant_modal" class="inventory-modal">
  <div class="inventory-modal-content">

    <!-- HEADER -->
    <div class="inventory-modal-header">
      <h2 id="variantModalTitle">Variants</h2>
      <button class="inventory-close-btn" onclick="closeVariantModal()">×</button>
    </div>
 <div class="inventory-modal-body">
    

    <div class="inventory-variant-actions">
      <button class="inventory-variant-btn" style="background:#4CAF50; padding: 10px 12px;" onclick="openAddVariantModal()" aria-label="Add variant">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <line x1="12" y1="5" x2="12" y2="19"></line>
          <line x1="5" y1="12" x2="19" y2="12"></line>
        </svg>
      </button>
      <button class="inventory-save-btn" style="padding: 10px 12px;" onclick="openMultiEditVariantModal()" aria-label="Edit variants">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M12 20h9"></path>
          <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5Z"></path>
        </svg>
      </button>
    </div>
<!-- gender tabs -->
    <div class="gender-tabs" id="variantGenderTabs"></div>
    
    <div id="variantGrid" class="inventory-variant-grid"></div>
</div>
  </div>
</div>
<!-- ======================
     ADD VARIANT MODAL
     ====================== -->
<div id="add_variant_modal" class="inventory-modal" role="dialog" aria-modal="true" aria-labelledby="addVariantModalTitle">
  
  <div class="inventory-modal-content">
     <div class="inventory-modal-header">
      <h2 id="addVariantModalTitle">Add Variant(s)</h2>
      <button class="inventory-close-btn" onclick="closeAddVariantModal()" aria-label="Close Add Variant Modal">×</button>
    </div>
     <div class="inventory-modal-body">
    

    <form id="addVariantForm" class="inventory-edit-form" onsubmit="event.preventDefault(); saveNewVariants();">
      <!-- Hidden field to hold the parent inventory ID -->
      <input type="hidden" id="editItemId" name="inventory_id" value="">

      <!-- Container where new variant fields will be dynamically added -->
      <div id="addVariantFields"></div>

      <!-- Template for a variant card (clone this in JS) -->
      <template id="variantFieldTemplate">
      <div class="inventory-variant"
          style="border:1px solid #ccc; padding:10px; border-radius:6px; margin-bottom:10px;">

        <label>Variant Name
          <input type="text"
                class="inventory-modal-variant-name"
                placeholder="Variant Name"
                required>
        </label>

        <label>Stock
          <input type="number"
                class="inventory-modal-variant-stock"
                min="0"
                value="0"
                required>
        </label>

        <label>Price (₱)
          <input type="number"
                class="inventory-modal-variant-price"
                step="0.01"
                min="0"
                value="0.00"
                required>
        </label>

        <label>Variant Image
          <input type="file"
                class="inventory-variant-image-input"
                accept="image/*">
        </label>

        <button type="button"
                class="inventory-variant-btn"
                style="background:#f44336; margin-top:5px;"
                onclick="removeVariantField(this)">
          Remove Variant
        </button>
      </div>
    </template>

      <!-- Buttons -->
      <button type="button" class="inventory-variant-btn" style="background:#4CAF50; margin-top:10px;"
              onclick="addVariantFieldToModal()" aria-label="Add Another Variant">
        + Add Another Variant
      </button>

      <button type="submit" class="inventory-save-btn" style="margin-top:15px;">
        Save Variant(s)
      </button>
    </form>
  </div>
</div>
</div>

<!-- ======================
     EDIT ITEM MODAL
     ====================== -->
<div id="item_edit_modal" class="inventory-modal">
  
  <div class="inventory-modal-content">
     <div class="inventory-modal-header">
      <h2>Edit Item Info</h2>
      <button class="inventory-close-btn" onclick="closeItemEditModal()">×</button>
    </div>
     <div class="inventory-modal-body">
    <form class="inventory-edit-form">
      <!-- Item Name -->
      <label>Item Name
        <input type="text" id="editItemName" placeholder="Enter item name">
      </label>

    <!-- Category (display-only) -->
<div class="form-group">
  <label for="editItemCategory">Category</label>
  <input type="text" id="editItemCategory" readonly>
</div>

<!-- Grade / Levels (with main and sub-grades for books) -->
<div class="grade-selection" id="editGradeSelectionContainerWrapper">
  <label class="form-label">Grade / Levels</label>
  <div id="editGradeSelectionContainer">
    <!-- Main and sub-grades will be rendered here by JavaScript -->
  </div>
</div>

    <div class="variant-image-wrapper">
    <span style="font-weight:600; font-size: 0.85rem; color: #1e293b; display: block; margin-bottom: 8px; text-align: center;">Item Image</span>

    <label for="editItemImageInput" class="variant-image-dropzone" id="editImageDropzone">
        <div class="dropzone-content" id="editImageContent">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                <circle cx="12" cy="13" r="4"></circle>
            </svg>
            <span style="font-size: 0.75rem; color: #64748b; margin-top: 4px;">Click to change image</span>
        </div>
        <img id="editItemImagePreview" class="variant-preview-img" style="display:none;">
    </label>

    <input type="file" id="editItemImageInput" accept="image/*" style="display:none;" onchange="previewEditImage(event)">
</div>
</label>
      <!-- Save Button -->
      <button type="button" class="inventory-save-btn" onclick="saveItemEdits()">Save Changes</button>
    </form>
  </div>
</div>
</div>
<!-- ======================
     EDIT ITEM & VARIANT MODAL
     ====================== -->
<div id="edit_item_variant_modal" class="inventory-modal">
  <div class="inventory-modal-content" style="border-radius: 12px; overflow: hidden;">
    
    <div class="inventory-modal-header">
      <h2 style="font-size: 1.25rem; font-weight: 600;">Edit Item & Variant</h2>
      <button class="inventory-close-btn" onclick="closeEditItemVariantModal()">×</button>
    </div>

    <div class="inventory-modal-body" style="padding: 20px;">
      <form class="inventory-edit-form" onsubmit="event.preventDefault(); saveItemVariantEdits();">

        <div class="variant-card" style="margin-bottom: 20px; border: 1px solid #e2e8f0; border-radius: 8px; padding: 15px;">
          <h3 style="font-size: 0.9rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 15px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">Item Information</h3>

          <label style="display: block; margin-bottom: 12px;">Item Name
            <input type="text" id="editItemVariantName" required style="width: 100%; margin-top: 5px;">
          </label>

          <div class="form-group" style="margin-bottom: 12px;">
            <label for="editItemVariantCategory">Category</label>
            <input type="text" id="editItemVariantCategory" readonly style="width: 100%; background-color: #f8fafc; color: #64748b; border: 1px solid #e2e8f0; cursor: not-allowed; margin-top: 5px;">
          </div>

          <div class="grade-selection" id="editGradeSelectionContainerVariant" style="margin-bottom: 20px;">
            <label class="form-label" style="font-weight: 500;">Grade / Levels</label>
            <div id="editGradeSelectionContainerInnerVariant" style="margin-top: 8px;">
              </div>
          </div>

          <div class="variant-image-wrapper">
            <span style="font-weight:600; font-size: 0.85rem; color: #1e293b; display: block; margin-bottom: 8px; text-align: center;">Item Image</span>
            
            <label for="editItemVariantImageInput" class="variant-image-dropzone" id="editMainDropzone">
                <div class="dropzone-content" id="editMainContent">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                        <circle cx="12" cy="13" r="4"></circle>
                    </svg>
                    <span style="font-size: 0.75rem; color: #64748b; margin-top: 8px;">Click to change item image</span>
                </div>
                <img id="editItemVariantImagePreview" class="variant-preview-img" style="display:none;">
            </label>

            <input type="file" id="editItemVariantImageInput" accept="image/*" style="display:none;" onchange="previewEditMainImage(event)">
          </div>
        </div>

        <div class="variant-card" style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
          <h3 id="editItemVariantSectionTitle" style="font-size: 0.9rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 15px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">Variant(s)</h3>
          <div id="multiEditVariantFieldsVariant">
              </div>
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 10px;">
            <button type="button" class="inventory-cancel-btn" onclick="closeEditItemVariantModal()" style="background: #f1f5f9; color: #475569; padding: 10px 20px; border-radius: 6px; font-weight: 500;">Cancel</button>
            <button type="submit" class="inventory-save-btn" style="padding: 10px 25px; border-radius: 6px; font-weight: 600;">Save All Changes</button>
        </div>
      </form>
    </div>
  </div>


</div>
<!-- ======================
     EDIT VARIANT MODAL
     ====================== -->
<div id="edit_variant_modal" class="inventory-modal">
  
  <div class="inventory-modal-content">
    <div class="inventory-modal-header">
      <h2 id="editVariantModalTitle">Edit Variant(s)</h2>
      <button class="inventory-close-btn" onclick="closeEditVariantModal()">×</button>
    </div>

     <div class="inventory-modal-body">
  <form class="inventory-edit-form" id="multiEditVariantForm" onsubmit="event.preventDefault(); saveVariantEdits();">
      <div id="multiEditVariantFields"></div>
  <button type="submit" class="inventory-save-btn">Save Changes</button>
    </form>
  </div>
</div>
</div>


<!-- ======================
     IMAGE VIEWER MODAL
     ====================== -->
<div id="image_viewer_modal" class="inventory-modal" style="display:none; position:fixed; inset:0; justify-content:center; align-items:center; background:rgba(0,0,0,0.8); z-index:2000;">
  <div class="inventory-modal-content" style="background:transparent; border:none; padding:0; box-shadow:none; max-width:90%; max-height:90%; display:flex; justify-content:center; align-items:center;">
    <img id="imageViewerImg" src="" alt="Image Viewer" style="max-width:100%; max-height:calc(100vh - 40px); display:block; margin:0 auto; border-radius:6px;">
  </div>
</div>


<div id="noItemsMsg" style="display:none; text-align:center; color:#888; font-size:18px; margin:40px 0;">
  No items found for this level or search.</div>

<div class="inventory-pagination"></div>


     <script src="scripts/inventory_script.js"></script>


  </div><div id="History" class="tabcontent">
  <div class="history-log-wrapper">

    <!-- ✅ History Log Section -->
    <section id="history-log-section">
      <h1 class="title-page">History Logs</h1>
      <br>

      <!-- ✅ Filter Controls -->
      <div class="history-log-filter-bar">
        <input type="text" id="history-search" placeholder="Search logs..." class="universal-search" />

        <select id="action-filter" class="universal-select">
          <option value="">All Actions</option>
          <option value="add">Add</option>
          <option value="edit">Edit</option>
          <option value="delete">Delete</option>
          <option value="User Login">User Login</option>
          <option value="User Created">User Created</option>
          <option value="Password Reset Requested">Password Reset Requested</option>
          <option value="Inventory Permission">Inventory Permission</option>
        </select>

        <select id="table-filter" class="universal-select">
          <option value="">All Tables</option>
          <option value="inventory_group">Inventory & Variants</option>
          <option value="user">User</option>
          <option value="request">Request</option>
          <option value="password_reset_requests">Password Reset Requests</option>
        </select>
      </div>

      <!-- ✅ History Table -->
  <table id="history-table" class="history-log-table">
    <thead>
      <tr>
        <th>User</th>
        <th style="width: 150px;">Action</th>
        <th>Table</th>
        <th>Record ID</th>
        <th style="text-align: center;">Details</th>
        <th>Date</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td colspan="6" class="loading-cell">
          <div class="loading-spinner-container">
            <span class="loading-text">⏳ Loading logs...</span>
          </div>
        </td>
      </tr>
    </tbody>
  </table>

      <!-- ✅ Pagination -->
      <div id="pagination" class="history-log-pagination">
        <button id="prev-page" disabled>⬅ Prev</button>
        <span id="page-info">Page 1</span>
        <button id="next-page" disabled>Next ➡</button>
      </div>
    </section>

    <!-- ✅ Modal for Details -->
    <div id="history-logs-detail-modal" aria-hidden="true">
      <div class="history-logs-detail-modal-content" role="dialog" aria-modal="true">
        <div class="history-logs-detail-header">
          <h3 id="history-logs-detail-title">History Details</h3>
          <button class="history-logs-detail-close" id="history-logs-detail-close" aria-label="Close details">&times;</button>
        </div>
        <div class="history-logs-detail-json" id="history-logs-detail-json">
          <!-- JSON details printed here dynamically -->
        </div>
      </div>
    </div>

  </div> 
</div>
<!-- Inventory_SubCategories.js disabled - file not needed for this version -->
<!-- <script src="scripts/Admin_Control_JS/Inventory_SubCategories.js"></script> -->

<script src="scripts/history_logs.js"></script>
<script src="scripts/Admin_Sidebar_TabSwitching.js"></script>

<?php if (!empty($_GET['tab'])): ?>
<script>
// server‑side fallback in case the URL‑based initializer didn’t run
// (ensures tab opens even if JS listener attached late)
window.addEventListener('DOMContentLoaded', () => {
    const requested = <?= json_encode($_GET['tab']) ?>;
    const target = document.querySelector(`.tablinks[data-tab="${requested}"]`);
    if (target && typeof canAccessTab === 'function' && canAccessTab(target)) {
        target.click();
    }
});
</script>
<?php endif; ?>

</body>
</html>
