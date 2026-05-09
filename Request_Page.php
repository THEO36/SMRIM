<?php
session_start();
require_once "php/db_connect.php";

// ensure session permissions are loaded (sets role and can_access_inventory)
require_once "php/auth.php";

// determine if current user should see Inventory link
$canAccessInventory = in_array($_SESSION['role'], ['admin','super_admin','staff']) &&
                      ($_SESSION['can_access_inventory'] || in_array($_SESSION['role'], ['admin','super_admin']));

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
<title>Request Page</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<style>   .header {
      display: flex; /* horizontal layout */
      align-items: center; /* vertically center text and image */
      gap: 15px; /* space between image and text */
    }

    .header img {
      width: 180px;  /* adjustable width */
      height: auto; /* keeps image aspect ratio */
    }
    
    @media (min-width: 1200px) and (max-width: 1366px) {
      .header img {
        width: 110px; /* smaller width for medium screens */
      }
    }
    /* request step panels */
    .rp-tab { display: none; }
    .rp-tab.active { display: block; }

.pending-btn {
  background-color: #FFFFE0;
  color: #000;
  border: 1px solid #ccc;
}

.AR-modal-backdrop {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background-color: rgba(0,0,0,0.5);
  display: flex;
  justify-content: center;
  align-items: center;
  z-index: 1000;
}

.AR-modal-container {
  background: white;
  padding: 20px;
  border-radius: 8px;
  max-width: 500px;
  width: 90%;
  Margin: 20% auto;
  box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.AR-modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
}

.AR-modal-header h2 {
  margin: 0;
}

.AR-modal-close {
  cursor: pointer;
  font-size: 24px;
  color: #333;
}

.AR-modal-body {
  /* additional styles if needed */
}

.AR-modal-close:hover {
  color: #000;
}

#modalRejectBtn {
  background-color: red;
  color: white;
}


    
    </style>
<body  class="background_img <?= $_SESSION['role']; ?>">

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


   <a href="Request_Page.php" class="sidebar-link">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:8px; vertical-align:middle;">
        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
        <polyline points="14 2 14 8 20 8"></polyline>
        <line x1="16" y1="13" x2="8" y2="13"></line>
        <line x1="16" y1="17" x2="8" y2="17"></line>
        <polyline points="10 9 9 9 8 9"></polyline>
    </svg>
    <span class="sidebar-label">Request</span>
</a>

  
      <?php if ($_SESSION['role'] === 'admin'): ?>
<a href="Stock_analysis.php" class="sidebar-link">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:8px; vertical-align:middle;">
        <line x1="18" y1="20" x2="18" y2="10"></line>
        <line x1="12" y1="20" x2="12" y2="4"></line>
        <line x1="6" y1="20" x2="6" y2="14"></line>
    </svg>
    <span class="sidebar-label">Stocks</span>
</a>
<?php endif; ?>

    <?php if ($_SESSION['role'] === 'admin'): ?>
<a href="admin_dashboard.php?tab=Staff" class="sidebar-link">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:8px; vertical-align:middle;">
        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
        <circle cx="9" cy="7" r="4"></circle>
        <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
    </svg>
    <span class="sidebar-label">Manage User</span>
</a>
<?php endif; ?>

<?php if ($canAccessInventory): ?>
<a href="admin_dashboard.php?tab=Inventory" class="sidebar-link">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:8px; vertical-align:middle;">
        <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path>
        <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
        <line x1="12" y1="22.08" x2="12" y2="12"></line>
    </svg>
    <span class="sidebar-label">Inventory</span>
</a>
<?php endif; ?>
  

 
 <a href="admin_dashboard.php?tab=History" class="sidebar-link">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" 
         stroke="currentColor" stroke-width="2" 
         stroke-linecap="round" stroke-linejoin="round"
         style="margin-right:8px; vertical-align:middle;">
         
        <!-- Circle -->
        <circle cx="12" cy="12" r="9"></circle>

        <!-- Clock hands -->
        <path d="M12 7v5l3 2"></path>

    </svg>
    <span class="sidebar-label">History Logs</span>
</a>




 <button id="openRequestsBtn" class="sidebar-link" >
  <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:8px; flex-shrink: 0;">
    <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
    <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
    <path d="M9 12h6"></path>
    <path d="M9 16h6"></path>
    <path d="M9 8h6"></path>
  </svg>
  <span class="sidebar-label">View Requests</span>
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

// Highlight active sidebar link
document.addEventListener('DOMContentLoaded', () => {
    const currentPage = window.location.pathname.split('/').pop() || 'Request_Page.php';
    const currentParams = new URLSearchParams(window.location.search);
    const currentTab = currentParams.get('tab');

    const sidebarLinks = document.querySelectorAll('.sidebar-link');
    
    sidebarLinks.forEach(link => {
        const href = link.getAttribute('href');
        if (!href) return;

        const linkPage = href.split('/').pop().split('?')[0];
        const linkParams = new URLSearchParams(href.split('?')[1] || '');
        const linkTab = linkParams.get('tab');

        // Match based on current page and tab
        if (currentPage === linkPage) {
            if (currentTab && linkTab) {
                // Both have tabs - match if tabs are the same
                if (currentTab === linkTab) {
                    link.classList.add('active');
                } else {
                    link.classList.remove('active');
                }
            } else if (!currentTab && !linkTab) {
                // No tabs - just match the page
                link.classList.add('active');
            } else {
                link.classList.remove('active');
            }
        } else {
            link.classList.remove('active');
        }
    });

   
});
</script>




<!-- MAIN CONTENT -->
<div class="main-content">

  <div class="header">
 <div class="logo-title">
    <img src="images/Background/Cec_logo.svg" 
         alt="College Logo" 
         class="college-logo">
    <h1 class="school-title">CEBU EASTERN COLLEGE INC.</h1>

</div>
  </div>




<!-- Requests Modal -->
<div class="requests-modal-backdrop" id="requestsBackdrop">
  <div class="requests-modal-container">
    <div class="requests-modal-header">
      <h2>Requests List</h2>
      <span class="requests-modal-close" id="closeRequestsBtn">&times;</span>
      
    </div>

    <div class="requests-modal-body">
      <div class="requests-list-search-bar">
        <input
          type="text"
          id="searchInput"
          placeholder="Search: date (Monday, January, 2026), receipt, or name..."
        />
        <select id="filterSelect">
          <option value="receipt_number">Receipt #</option>
          <option value="full_name">Name</option>
          <option value="date_requested">Date</option>
        </select>
        <select id="dateModeSelect" style="display:none;">
          <option value="date">Date</option>
          <option value="month">Month</option>
          <option value="year">Year</option>
          <option value="day">Day</option>
        </select>

      </div>

      <!-- Print Button -->
<button id="printSelectedBtn" class="btn btn-primary" style="margin-bottom:10px;">
  Print Selected
</button>

<table id="requestsTable" class="requests-list-table">
  <thead>
    <tr>
      <!-- ID column replaced with checkbox -->
      <th>
        <input type="checkbox" id="selectAllRequests">
      </th>
      <th>Request ID</th>
      <th>Requester Info</th>
      <th>Total</th>
      <th>Date Requested</th>
      <th>Status</th>
      <th>Action</th>
    </tr>
  </thead>

  <tbody id="requestsTableBody">
    <tr>
      <td colspan="7" class="no-data">Loading...</td>
    </tr>
  </tbody>
</table>


      <div class="requests-list-pagination" id="paginationContainer"></div>
    </div>
  </div>
</div>


<!-- Status Action Modal -->
<div class="AR-modal-backdrop" id="statusActionModal" style="display:none;">
  <div class="AR-modal-container">
    <div class="AR-modal-header">
      <h2>Pending Request</h2>
      <span class="AR-modal-close" onclick="closeStatusActionModal()">&times;</span>
    </div>
    <div class="AR-modal-body">
      <p id="statusModalRequestInfo"></p>
      <div id="statusModalButtons">
        <button id="modalAcceptBtn" class="requests-list-action-btn">Accept</button>
        <button id="modalRejectBtn" class="requests-list-action-btn">Reject</button>
      </div>
      <div id="receiptEntryArea" style="display:none; margin-top:10px;">
        <label>Receipt #<br><input type="text" id="modalReceiptInput" style="width:100%; padding:6px; margin-top:4px;"></label>
        <button id="modalSubmitReceiptBtn" class="requests-list-action-btn" style="margin-top:8px;">Submit Receipt</button>
      </div>
    </div>
  </div>
</div>


<!-- Items Modal -->
<div class="items-modal-backdrop" id="itemsBackdrop">
  <div class="items-modal-container">
    <div class="items-modal-header">
      <h2>Requested Items</h2>
      <span class="items-modal-close" id="closeItemsBtn">&times;</span>
    </div>
    <div class="items-modal-body">
      <table id="itemsTable" class="requests-list-table">
        <thead>
          <tr>
            <th>Item Name</th>
            <th>Category</th>
            <th>Variant</th>
            <th>Quantity</th>
            <th>Price</th>
            <th>Subtotal</th>
          </tr>
        </thead>
        <tbody id="itemsTableBody">
          <tr>
            <td colspan="6" class="no-data">Loading...</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Requester Info Modal -->
<div class="requester-modal-backdrop" id="requesterBackdrop">
  <div class="requester-modal-container">

    <!-- Header -->
    <div class="requester-modal-header">
      <h2>Requester Information</h2>
      <span class="requester-modal-close" id="closeRequesterBtn">&times;</span>
    </div>

    <!-- Body -->
    <div class="requester-modal-body" id="requesterInfoBody">

      <!-- Loading State -->
      <div class="requests-list-no-data" id="requesterLoading">
        Loading...
      </div>

      <!-- ========================= -->
      <!-- STUDENT CONTAINER -->
      <!-- ========================= -->
      <div class="requester-student-container" id="studentContainer" style="display:none;">
        <div class="requester-info-grid">

        
          <div class="info-group">
            <label>Full Name</label>
            <p id="studentFullName"></p>
          </div>

          <div class="info-group">
            <label>Requester Type</label>
            <p id="studentRequesterType"></p>
          </div>


          <div class="info-group">
            <label>School ID</label>
            <p id="studentSchoolId"></p>
          </div>

          <div class="info-group">
            <label>Education Level</label>
            <p id="studentEducationLevel"></p>
          </div>

          <div class="info-group">
            <label>Course</label>
            <p id="studentCourse"></p>
          </div>

          <div class="info-group">
            <label>Year</label>
            <p id="studentYear"></p>
          </div>

        </div>
      </div>

      <!-- ========================= -->
      <!-- STAFF CONTAINER -->
      <!-- ========================= -->
      <div class="requester-staff-container" id="staffContainer" style="display:none;">
        <div class="requester-info-grid">

          <div class="info-group">
            <label>Full Name</label>
            <p id="staffFullName"></p>
          </div>

              <div class="info-group">
            <label>School ID</label>
            <p id="staffSchoolId"></p>
          </div>

          <div class="info-group">
            <label>Requester Type</label>
            <p id="staffRequesterType"></p>
          </div>


          <div class="info-group">
            <label>Department</label>
            <p id="staffDepartment"></p>
          </div>

          <div class="info-group">
            <label>Position</label>
            <p id="staffPosition"></p>
          </div>

        </div>
      </div>

    </div>
  </div>
</div>





<!-- Request & Identity (tab 1) -->
<div class="rp-tab rp-1 active">
<form id="requestForm">
  <div class="requester-container">
    <h1>Requester Information</h1>
    <hr style="margin: 20px 0; border-color: #000000;">
    <div class="requester-grid">

    <!-- left column -->
    <div class="column" style="flex:1;min-width:250px;">
      <div class="req-form-group" id="studentNameGroup">
        <label class="req-form-label">Full Name:</label>
        <input class="req-form-input" type="text" id="fullName">
      </div>
      <div class="req-form-group" id="staffNameGroup" style="display:none;">
        <label class="req-form-label">Full Name:</label>
        <input class="req-form-input" type="text" id="staffName">
      </div>

      <div class="req-form-group" id="schoolIdGroup">
        <label class="req-form-label">School ID:</label>
        <input class="req-form-input" type="text" id="schoolId" inputmode="numeric" pattern="\d{1,8}" maxlength="8"
               oninput="this.value=this.value.replace(/\D/g,'')">
      </div>

      <div class="req-form-group" id="courseGroup">
        <label class="req-form-label">Course:</label>
        <input class="req-form-input" type="text" id="course" placeholder="Enter course">
      </div>

      <div class="req-form-group" id="departmentGroup" style="display:none;">
        <label class="req-form-label">Department:</label>
        <select class="req-form-input" id="departmentSelect" style="width:270px;">
          <option value="">-- Select Department --</option>
          <option>BSIT Department</option>
          <option>BSHM Department</option>
          <option>BSTM Department</option>
          <option>BSED Department</option>
          <option>BEED Department</option>
          <option>Criminology Department</option>
        </select>
      </div>
    </div>

    <!-- right column -->
    <div class="column" style="flex:1;min-width:250px;">
      <div class="req-form-group requester-type-group">
        <label class="req-form-label">Requester Type:</label><br>
        <label><input type="radio" name="requesterType" value="student" checked> Student</label>
        <label><input type="radio" name="requesterType" value="staff"> Staff</label>
      </div>

      <div class="req-form-group" id="educationLevelGroup">
        <label class="req-form-label">Education Level:</label>
        <select class="req-form-input" id="educationLevel">
          <option value="">-- Select --</option>
          <option value="Pre-Elem">Pre-Elem</option>
          <option value="Elementary">Elementary</option>
          <option value="High School">High School</option>
          <option value="Senior High">Senior High</option>
          <option value="College">College</option>
        </select>
      </div>

      <div class="req-form-group" id="yearGroup">
        <label class="req-form-label">Year / Grade:</label>
        <select class="req-form-input" id="year">
          <option value="">-- Select --</option>
        </select>
      </div>

      <div class="req-form-group" id="positionGroup" style="display:none;">
        <label class="req-form-label">Position / Role:</label>
        <select class="req-form-input" id="positionSelect" style="width:220px;">
          <option value="">-- Select Position --</option>
          <option>Faculty</option>
          <option>Staff</option>
          <option>Coordinator</option>
          <option>Admin</option>
        </select>
      </div>
    </div>
    
<!-- navigation buttons -->
  <div style=" margin-left: 88%; margin-top:5px;">
    <button type="button" id="nextButton" class="btn btn-primary btn-form" style="box-shadow: 0 16px 8px rgba(0, 0, 0, 0.06);">Confirm</button>
  </div>
</form>
</div> <!-- end rp-1 -->
    </div>
  </div>

  

<script>
// unified form logic
document.addEventListener('DOMContentLoaded', () => {
  const requesterRadios = document.getElementsByName('requesterType');
  const studentNameGroup = document.getElementById('studentNameGroup');
  const staffNameGroup = document.getElementById('staffNameGroup');
  const schoolIdGroup = document.getElementById('schoolIdGroup');
  const educationGroup = document.getElementById('educationLevelGroup');
  const educationEl = document.getElementById('educationLevel');
  const yearGroup = document.getElementById('yearGroup');
  const yearEl = document.getElementById('year');
  const courseEl = document.getElementById('course');
  const departmentGroup = document.getElementById('departmentGroup');
  const departmentSelect = document.getElementById('departmentSelect');
  const positionGroup = document.getElementById('positionGroup');
  const positionSelect = document.getElementById('positionSelect');

  const yearOptions = {
    "Pre-Elem": ["Kinder"],
    "Elementary": ["1","2","3","4","5","6"],
    "High School": ["7","8","9","10"],
    "Senior High": ["11","12"],
    "College": ["1st","2nd","3rd","4th"]
  };

  function updateDisplay() {
    const type = document.querySelector('input[name="requesterType"]:checked')?.value || 'student';
    const isStudent = type === 'student';

    // show appropriate name field
    studentNameGroup.style.display = isStudent ? 'flex' : 'none';
    staffNameGroup.style.display   = isStudent ? 'none'  : 'flex';

    // always show school id
    schoolIdGroup.style.display = 'flex';

    educationGroup.style.display = isStudent ? 'flex' : 'none';
    yearGroup.style.display = isStudent ? 'flex' : 'none';
    // course: hide entirely when staff, disable unless college student
    courseGroup.style.display = isStudent ? 'flex' : 'none';
    courseEl.disabled = !(isStudent && educationEl.value === 'College');

    departmentGroup.style.display = isStudent ? 'none' : 'flex';
    positionGroup.style.display   = isStudent ? 'none' : 'flex';

    if (!isStudent) {
      educationEl.value = '';
      yearEl.innerHTML = '<option value="">-- Select --</option>';
      courseEl.value = '';
    } else {
      departmentSelect.value = '';
      positionSelect.value = '';
    }
  }

  requesterRadios.forEach(r => r.addEventListener('change', updateDisplay));

  educationEl.addEventListener('change', () => {
    yearEl.innerHTML = '<option value="">-- Select --</option>';
    courseEl.value = '';
    // enable course only when college student
    courseEl.disabled = !(educationEl.value === 'College' && document.querySelector('input[name="requesterType"]:checked')?.value === 'student');
    const lvl = educationEl.value;
    if (!lvl) return;
    (yearOptions[lvl] || []).forEach(y => {
      const opt = document.createElement('option');
      opt.value = y;
      opt.textContent = y;
      yearEl.appendChild(opt);
    });
  });

  updateDisplay();
});
</script>





<div id="items_container" class="rp-tab rp-2">
  <div style="text-align:center; margin-top:15px;">
  </div>
  <div id="searchBar"style="display:flex; align-items:center; gap:10px; margin-bottom:15px; margin-left:5%;">
 <input type="text" id="ItemSearch" placeholder="Search..." class="universal-search" oninput="renderCarousel()">
 <select id="typeFilter" onchange="onTypeFilterChange()" class="universal-select">
   <option value="ALL">All Types</option>
 </select>
 <select id="keywordFilter" onchange="onKeywordFilterChange()" class="universal-select">
   <option value="ALL">All Keywords</option>
 </select>
 </div>

 <!-- Tabs -->
<div class="tabs">
    <button class="tab first active" onclick="switchTab('pre-elem', this)">Pre-elem</button>
    <button class="tab" onclick="switchTab('elem', this)">Elementary</button>
    <button class="tab" onclick="switchTab('jhs', this)">Junior High</button>
    <button class="tab" onclick="switchTab('shs', this)">Senior High</button>
    <button class="tab" onclick="switchTab('college', this)">College</button>
</div>


    <div class="carousel" id="materialCarousel"></div>
    <div class="pagination" id="pagination"></div>
    <!-- navigation buttons -->
  <div style="margin-left: 85%; margin-top:-24px;"> 
    <button type="button" id="prevButton" class="btn btn-primary btn-form" style="display:none;box-shadow: 0 16px 8px rgba(0, 0, 0, 0.06);">Previous</button>
  </div>
</div>




<script>
function fuzzyMatch(query, text) {
  const q = query.toLowerCase();
  const t = text.toLowerCase();
  
  if (t === q) return 1;
  if (t.includes(q)) return 0.95;
  
  let score = 0;
  let queryIndex = 0;
  
  for (let i = 0; i < t.length && queryIndex < q.length; i++) {
    if (t[i] === q[queryIndex]) {
      score++;
      queryIndex++;
    }
  }
  
  const matchPercentage = queryIndex / q.length;
  if (matchPercentage < 0.5) return 0;
  
  const positionBonus = (score / q.length) * (queryIndex / t.length);
  return Math.min(positionBonus, 0.9);
}

//This part is for the Keywords I have added, Change it if there's anything to add or remove

// ---------- TAG & FILTER HELPERS ----------
const MIN_WORD_LENGTH = 2;
function isPureNumber(word) {
  return /^[0-9]+$/.test(word);
}
function isValidYear(word) {
  return /^[0-9]{4}$/.test(word);
}
function isValidTag(word) {
  if (isPureNumber(word)) {
    return isValidYear(word);
  }
  return word.length >= MIN_WORD_LENGTH;
}

// Natural sort (A-Z plus numeric order)
function naturalSort(a, b) {
  return a.localeCompare(b, undefined, { numeric: true, sensitivity: "base" });
}

function generateTags(itemName) {
  // treat common delimiters as spaces so that GRADE_1, GRADE-1, etc. yield
  // separate tags "GRADE" and "1" (the numeric part will be filtered out by
  // isValidTag unless it's a valid 4‑digit year).
  const normalized = String(itemName || "").replace(/[_\-\+]+/g, ' ');
  const words = normalized.split(/\s+/).filter(w => w.trim() !== "");
  const tags = new Set();
  words.forEach(word => {
    const upper = word.toUpperCase();
    if (isValidTag(upper)) {
      tags.add(upper);
    }
  });
  return Array.from(tags);
}

function populateCategoryDropdown(/*inventoryData*/) {
  const dropdown = document.getElementById('typeFilter');
  if (!dropdown) return;

  // Use sorted category IDs from metadata system directly
  const sortedIds = getSortedCategoryIds();

  // Clear dropdown and add "All Types" option
  dropdown.innerHTML = '<option value="ALL">All Types</option>';

  // Add categories in the sorted order from metadata
  sortedIds.forEach(id => {
    const name = getCategoryMetadata(id).name;
    const opt = document.createElement('option');
    opt.value = String(id);
    opt.textContent = name;
    dropdown.appendChild(opt);
  });
}

function updateKeywordDropdown() {
  const dropdown = document.getElementById('keywordFilter');
  if (!dropdown) return;
  const typeVal = document.getElementById('typeFilter')?.value || 'ALL';
  dropdown.innerHTML = '';
  const defaultOpt = document.createElement('option');
  defaultOpt.value = 'ALL';
  defaultOpt.textContent = 'All Keywords';
  dropdown.appendChild(defaultOpt);

  let items = inventory[currentTab] || [];
  if (typeVal !== 'ALL') {
    items = items.filter(i => String(i.category_id) === typeVal);
  }

  // count occurrences of each tag
  const tagCounts = {};
  items.forEach(item => {
    const tags = generateTags(item.name || item.title || item.item || '');
    tags.forEach(tag => {
      tagCounts[tag] = (tagCounts[tag] || 0) + 1;
    });
  });

  const uniqueTags = new Set();
  Object.keys(tagCounts).forEach(tag => {
    if (tagCounts[tag] === 1) uniqueTags.add(tag);
  });

  // add non-unique tags sorted A-Z
  Object.keys(tagCounts)
    .filter(t => !uniqueTags.has(t))
    .sort(naturalSort)
    .forEach(kw => {
      const opt = document.createElement('option');
      opt.value = kw;
      opt.textContent = kw;
      dropdown.appendChild(opt);
    });

  // compute whether any item has all-unique tags
  let hasAllUnique = false;
  items.forEach(item => {
    const tags = generateTags(item.name || item.title || item.item || '');
    if (tags.length > 0 && tags.every(t => tagCounts[t] === 1)) {
      hasAllUnique = true;
    }
  });

  // finally add Uncommon option only if such item exists
  if (hasAllUnique) {
    const opt = document.createElement('option');
    opt.value = 'UNCOMMON';
    opt.textContent = 'Uncommon';
    dropdown.appendChild(opt);
  }
}

function onTypeFilterChange() {
  updateKeywordDropdown();
  renderCarousel();
}
function onKeywordFilterChange() {
  renderCarousel();
}

// ================= form navigation =================
document.addEventListener('DOMContentLoaded', () => {
  const nextBtn = document.getElementById('nextButton');
  const prevBtn = document.getElementById('prevButton');
  function showTab(num) {
    document.querySelectorAll('.rp-tab').forEach(el => el.classList.remove('active'));
    const prevBtn = document.getElementById('prevButton');
    const nextBtn = document.getElementById('nextButton');
    if (prevBtn) prevBtn.style.display = num === 2 ? 'inline-block' : 'none';
    if (nextBtn) nextBtn.style.display = num === 1 ? 'inline-block' : 'none';
    const tab = document.querySelector('.rp-' + num);
    if (tab) tab.classList.add('active');
  }
  if (nextBtn) {
    nextBtn.addEventListener('click', () => {
      const form = document.getElementById('requestForm');
      if (form && !form.checkValidity()) {
        form.reportValidity();
        return;
      }
      showTab(2);
      // make sure categories are populated once items are visible
      if (typeof populateCategoryDropdown === 'function') populateCategoryDropdown();
      // Removed scrollIntoView for smooth tab switch
    });
  }
  if (prevBtn) {
    prevBtn.addEventListener('click', () => {
      showTab(1);
      // Removed scrollIntoView for smooth tab switch
    });
  }
  // initialize tab state
  showTab(1);
});
//This is the end of the Keywords part, again change it if there's anything to add or remove

//Remove this if there's nothing that is affecting the code
// ====== PAGINATION SETTINGS ======
//const REQ_CARDS_PER_PAGE = 1; // Show more cards per page for scrollable grid
// ================================
</script>






<!-- Modals -->
<div id="itemModal" class="modal">
  <div class="modal-content">

    <!-- Sticky Header -->
    <div class="modal-header">
      <h3 id="modalTitle"></h3>
      <span class="close" onclick="closeModal('itemModal')">&times;</span>
    </div>

    <!-- Scrollable Body -->
    <div class="modal-body">

      <div class="gender-tabs" id="genderTabs"></div>

      <!-- Grid container -->
      <div class="variant-grid" id="uniformVariants"></div>

      <div class="mt-3">
        <button class="btn btn-primary" onclick="addSelectedUniforms()">Add Selected</button>
        <button class="btn btn-danger" onclick="closeModal('itemModal')">Cancel</button>
      </div>

    </div>

  </div>
</div>

<div id="miscModal" class="modal">
  <div class="modal-content">

    <!-- Sticky Header -->
    <div class="modal-header">
      <h3 id="miscModalTitle"></h3>
      <span class="close" onclick="closeModal('miscModal')">&times;</span>
    </div>

    <!-- Scrollable Body -->
    <div class="modal-body">

      <!-- Variant container -->
      <div class="variant-grid" id="miscVariants"></div>
      <div id="miscVariantPagination" style="text-align:center; margin-top:10px;"></div>

      <div class="mt-3">
        <button class="btn btn-primary" onclick="addMiscItem()">Add Selected</button>
        <button class="btn btn-danger" onclick="closeModal('miscModal')">Cancel</button>
      </div>

    </div>
  </div>
</div>

<div id="booksModal" class="modal">
  <div class="modal-content">

    <!-- Sticky Header -->
    <div class="modal-header">
      <h3 id="booksModalTitle"></h3>
      <span class="close" onclick="closeModal('booksModal')">&times;</span>
    </div>

    <!-- Scrollable Body -->
    <div class="modal-body">

      <!-- Book Info -->
      <div class="book-info">
        <div class="variant-grid" id="bookVariants"></div>
        <div id="bookVariantPagination" style="text-align:center; margin-top:10px;"></div>
      </div>

      <div class="mt-3">
        <button class="btn btn-primary" onclick="addBookItem()">Add Selected</button>
        <button class="btn btn-danger" onclick="closeModal('booksModal')">Cancel</button>
      </div>

    </div>
  </div>
</div>

<div id="RMListModal" class="RM-List-modal">
  <div class="RM-List-content">

    <!-- Header -->
    <div class="RM-List-header">
      <div class="RM-List-title-group">
        <h2>Requested Materials</h2>
        <div class="RM-List-receipt" style="display:none;">
          <strong>Request ID</strong>
          <span id="RMListReceiptNo"></span>
        </div>
      </div>
      <span class="RM-List-close" onclick="closeRMListModal()">×</span>
    </div>

    <!-- ================= STUDENT INFO ================= -->
    <div class="RM-List-info" id="RMListStudentInfo" style="display:none;">

      <div>
        <strong>Full Name</strong>
        <span id="RMListFullName"></span>
      </div>

      <div>
        <strong>School ID</strong>
        <span id="RMListSchoolId"></span>
      </div>


      <div>
        <strong>Educational Level</strong>
        <span id="RMListEducationLevel"></span>
      </div>

      <div id="courseYearLabelDiv">
        <strong id="courseYearLabel">Course / Year</strong>
        <span id="RMListCourse"></span>
      </div>

    </div>

    <!-- ================= STAFF INFO ================= -->
    <div class="RM-List-info" id="RMListStaffInfo" style="display:none;">

      <div>
        <strong>Full Name</strong>
        <span id="RMListStaffName"></span>
      </div>

      <div>
        <strong>School ID</strong>
        <span id="RMListStaffSchoolId"></span>
      </div>

      <div>
        <strong>Department / Office</strong>
        <span id="RMListDepartment"></span>
      </div>

      <div>
        <strong>Position / Role</strong>
        <span id="RMListPosition"></span>
      </div>

    </div>

    <!-- ================= ITEMS TABLE ================= -->
    <table class="RM-List-table">
      <thead>
        <tr>
          <th>Qty</th>
          <th>Complete Description / Specification</th>
          <th>Unit Price</th>
          <th>Amount</th>
          <th id="deleteColHeader" style="display:none; width:50px; text-align:center;">Delete</th>
        </tr>
      </thead>

      <tbody id="RMListTableBody"></tbody>
      <script>
      // RM-List Table Edit Mode
      let rmListEditMode = false;
      let cartItemsBackup = []; // Backup for reverting edits
      
      function enableRMListEditMode() {
        // Store backup before entering edit mode
        cartItemsBackup = JSON.parse(JSON.stringify(cartItems));
        rmListEditMode = true;
        renderRMListTable();
      }
      
      function disableRMListEditMode() {
        rmListEditMode = false;
        renderRMListTable();
      }
      
      function revertRMListEdits() {
        // Discard changes by restoring backup
        if (cartItemsBackup.length > 0) {
          cartItems.length = 0;
          cartItems.push(...cartItemsBackup);
        }
        rmListEditMode = false;
        renderRMListTable();
      }
      
      function renderRMListTable() {
        const tbody = document.getElementById('RMListTableBody');
        tbody.innerHTML = '';
        // Show delete column header only when NOT in edit mode
        document.getElementById('deleteColHeader').style.display = rmListEditMode ? 'none' : 'table-cell';
        
        // Collect items from all carts dynamically
        let items = [];
        // flat cart
        items = items.concat(cartItems);

        let total = 0;
        items.forEach((item, idx) => {
          const tr = document.createElement('tr');
          // Qty cell
          let qtyCell;
          if (rmListEditMode) {
            qtyCell = document.createElement('td');
            const input = document.createElement('input');
            input.type = 'number';
            input.min = 1;
            input.value = item.qty;
            input.style.width = '60px';
            input.onchange = function() {
              const oldQty = item.qty;
              const newQty = parseInt(input.value, 10) || 1;
              const change = newQty - oldQty; // positive => requires additional stock
              const variantIdentifier = item.variant || item.variant_id;

              if (change > 0) {
                const available = getInventoryStockForItem(item.id, variantIdentifier);
                if (change > available) {
                  alert('Not enough stock for this variant. Available: ' + available);
                  input.value = oldQty;
                  return;
                }
              }

              const delta = oldQty - newQty;
              item.qty = newQty;
              item.amount = item.qty * item.price;
              updateInventoryStock(item.id, variantIdentifier, delta);
              renderRMListTable();
              updateRMListTotal();
            };
            qtyCell.appendChild(input);
          } else {
            qtyCell = document.createElement('td');
            qtyCell.innerText = item.qty;
          }
          // Description
          const descCell = document.createElement('td');
          const variant = item.variant || item.variant_id || '';
          const categoryName = getCategoryMetadata(item.category_id).name || '';
          let text = (item.name || item.title || 'N/A');
          if (categoryName) text = `[${categoryName}] ${text}`;
          descCell.innerText = text + (variant ? ' (' + variant + ')' : '');
          // Unit Price
          const priceCell = document.createElement('td');
          priceCell.innerText = '₱' + Number(item.price).toFixed(2);
          // Amount
          const amountCell = document.createElement('td');
          const amount = item.qty * item.price;
          amountCell.innerText = '₱' + amount.toFixed(2);
          total += amount;
          tr.appendChild(qtyCell);
          tr.appendChild(descCell);
          tr.appendChild(priceCell);
          tr.appendChild(amountCell);
          
          // Delete cell (only show when NOT in edit mode)
          if (!rmListEditMode) {
            const deleteCell = document.createElement('td');
            deleteCell.style.textAlign = 'center';
            const deleteBtn = document.createElement('button');
            deleteBtn.className = 'rm-delete';
            deleteBtn.innerText = '✕';
            deleteBtn.onclick = function() {
              const variantIdentifier = item.variant || item.variant_id;
              updateInventoryStock(item.id, variantIdentifier, item.qty);
              cartItems.splice(idx, 1);
              renderRMListTable();
              updateRMListTotal();
            };
            deleteCell.appendChild(deleteBtn);
            tr.appendChild(deleteCell);
          }
          
          tbody.appendChild(tr);
        });
        updateRMListTotal(total);
      }
      function updateRMListTotal(total) {
        document.getElementById('RMListTotal').innerText = '₱' + (typeof total === 'number' ? total.toFixed(2) : '0.00');
        // Close modal if no items left
        if (cartItems.length === 0) {
          closeRMListModal();
        }
      }
      // Edit/Save button logic
      function editRMListItems() {
        enableRMListEditMode();
        // Request ID is not editable, so keep it hidden in edit mode.
        document.getElementById('RMListEditBtn').style.display = 'none';
        document.getElementById('RMListCancelBtn').style.display = 'inline-block';
        document.getElementById('RMListSaveBtn').style.display = 'inline-block';
        document.getElementById('confirmSendBtn').style.display = 'none';
        document.getElementById('printSendBtn').style.display = 'none';
      }
      function saveRMListItems() {
        disableRMListEditMode();
        // Request ID is not editable, so skip receipt ID updates.

        document.getElementById('RMListEditBtn').style.display = 'inline-block';
        document.getElementById('RMListCancelBtn').style.display = 'none';
        document.getElementById('RMListSaveBtn').style.display = 'none';
        document.getElementById('confirmSendBtn').style.display = 'inline-block';
        document.getElementById('printSendBtn').style.display = 'inline-block';
      }
      function cancelRMListItems() {
        revertRMListEdits();

        document.getElementById('RMListEditBtn').style.display = 'inline-block';
        document.getElementById('RMListCancelBtn').style.display = 'none';
        document.getElementById('RMListSaveBtn').style.display = 'none';
        document.getElementById('confirmSendBtn').style.display = 'inline-block';
        document.getElementById('printSendBtn').style.display = 'inline-block';
      }
      // Initial render
      document.addEventListener('DOMContentLoaded', () => {
        renderRMListTable();
      });
      </script>

      <tfoot>
        <tr>
          <td colspan="3">TOTAL</td>
          <td id="RMListTotal">₱0.00</td>
        </tr>
      </tfoot>
    </table>

    <!-- ================= ACTION BUTTONS ================= -->
    <div class="RM-List-actions">
      <button id="RMListCancelBtn" type="button" onclick="cancelRMListItems()" style="display:none;">Cancel</button>
      <button id="RMListEditBtn" type="button" onclick="editRMListItems()">Edit Item</button>
      <button id="RMListSaveBtn" type="button" onclick="saveRMListItems()" style="display:none;">Save</button>
      <button id="confirmSendBtn" type="button" onclick="confirmSendRequest()">Confirm & Send</button>
      <button id="printSendBtn" type="button" onclick="sendAndPrintRMList()">Print & Send</button>
    </div>

  </div>
</div>

<script src="scripts/RMList/RMList.js"></script>




<!-- Receipt Counter Modal (uses existing modal markup; centered) -->

<div class="requests-modal-backdrop" id="receiptBackdrop">
  <div class="requests-modal-container">
    <div class="requests-modal-header">
      <h3>Receipt Counter</h3>
      <span class="requests-modal-close" id="closeReceiptBackdrop">&times;</span>
    </div>

    <div class="requests-modal-body">
      <div class="receipt-counter-body" style="display:flex; gap:8px; align-items:center;">
        <input
          class="receiptCounterInput"
          type="number"
          id="newReceiptNumber"
          min="1"
          placeholder="Enter starting receipt number"
          style="flex:1; padding:8px; border-radius:6px; border:1px solid #ccc; font-size:16px;">

        <button id="setReceiptBtn" class="btn btn-primary" style="padding:8px 12px; min-width:110px;">Set Receipt</button>
      </div>
    </div>
  </div>
</div>

<script>
function openReceiptCounterModal() {
  document.getElementById('receiptBackdrop').style.display = 'flex';
}
function closeReceiptCounterModal() {
  document.getElementById('receiptBackdrop').style.display = 'none';
}

document.addEventListener('DOMContentLoaded', () => {
  const openBtn = document.getElementById('openReceiptCounterBtn');
  if (openBtn) openBtn.addEventListener('click', openReceiptCounterModal);

  const closeBtn = document.getElementById('closeReceiptBackdrop');
  if (closeBtn) closeBtn.addEventListener('click', closeReceiptCounterModal);

  const backdrop = document.getElementById('receiptBackdrop');
  if (backdrop) backdrop.addEventListener('click', (e) => {
    if (e.target === backdrop) closeReceiptCounterModal();
  });

  // Wire Set button to existing handler if present, otherwise fallback
  const setBtn = document.getElementById('setReceiptBtn');
  if (setBtn) setBtn.addEventListener('click', () => {
    if (typeof updateReceiptCounter === 'function') {
      updateReceiptCounter();
    } else {
      // fallback: close modal
      closeReceiptCounterModal();
    }
  });
});
</script>

<!-- Toast -->
<div id="receiptToast" class="toast_ReceiptCounter"></div>

<script src="scripts/Admin_Control_JS/Admin_Receipt_Counter.js"></script>



<script>
// ==================== CATEGORY METADATA SYSTEM ====================
// This system allows dynamic support for new categories without code changes.
// Edit the categoryMetadataConfig to add new categories with their properties.
// ===================================================================

const categoryMetadataConfig = {
  // Format: categoryId: { name, has_gender, modal_type, sort_order, containerIds }
  // has_gender: whether category supports gender-based filtering
  // modal_type: 'uniform' | 'book' | 'misc'
  // sort_order: display order in dropdown (lower = earlier)
  // containerIds: { variants, pagination } - container IDs for rendering
  3: {
    name: 'Uniform',
    has_gender: true,
    modal_type: 'uniform',
    sort_order: 1,
    containerIds: { variants: 'uniformVariants', pagination: 'variantPagination' }
  },
  4: {
    name: 'Book',
    has_gender: false,
    modal_type: 'book',
    sort_order: 2,
    containerIds: { variants: 'bookVariants', pagination: 'bookVariantPagination' }
  },
  1: {
    name: 'School Supplies',
    has_gender: false,
    modal_type: 'misc',
    sort_order: 3,
    containerIds: { variants: 'miscVariants', pagination: 'miscVariantPagination' }
  },
  2: {
    name: 'School Accessories',
    has_gender: false,
    modal_type: 'misc',
    sort_order: 4,
    containerIds: { variants: 'miscVariants', pagination: 'miscVariantPagination' }
  },
  5: {
    name: 'Miscellaneous',
    has_gender: false,
    modal_type: 'misc',
    sort_order: 5,
    containerIds: { variants: 'miscVariants', pagination: 'miscVariantPagination' }
  }
};

// Helper function to get category metadata
function getCategoryMetadata(categoryId) {
  return categoryMetadataConfig[categoryId] || categoryMetadataConfig[1]; // Default to School Supplies
}

// Helper function to check if category has gender support
function categoryHasGender(categoryId) {
  return getCategoryMetadata(categoryId).has_gender;
}

// Helper function to get modal ID for category
function getModalIdForCategory(categoryId) {
  const modalType = getCategoryMetadata(categoryId).modal_type;
  if (modalType === 'uniform') return 'itemModal';
  if (modalType === 'book') return 'booksModal';
  return 'miscModal';
}

// Helper function to get variant container ID for category
function getVariantContainerId(categoryId) {
  return getCategoryMetadata(categoryId).containerIds.variants;
}

// Helper function to get pagination container ID for category
function getPaginationContainerId(categoryId) {
  return getCategoryMetadata(categoryId).containerIds.pagination;
}

// Helper function to get sorted category IDs for dropdown
function getSortedCategoryIds() {
  return Object.keys(categoryMetadataConfig)
    .map(id => parseInt(id))
    .sort((a, b) => categoryMetadataConfig[a].sort_order - categoryMetadataConfig[b].sort_order);
}

let currentTab = "pre-elem";
let inventory = {
  "pre-elem": [], "elem": [], "jhs": [], "shs": [], "college": []
};

let currentPage = 0,
    currentItem = null,
    total = 0,
    selectedGender = "Male",
    variantPage = 0;

const selectedUniformQuantities = {}; // stores qty per variant selected in modal
const selectedBookQuantities = {}; // stores qty per selected book variant in modal

// flat list of items added by the user (cart no longer categorized)
const cartItems = [];

// Note: previous multi-category cart code has been removed; operations now use cartItems directly

// ---------------------- Inventory Helpers ----------------------

function findInventoryItemsById(id){
  // Return unique inventory objects for given id (avoid duplicates across tabs)
  const map = new Map();
  for (const cat in inventory) {
    const list = inventory[cat] || [];
    for (const it of list) {
      if (String(it.id) === String(id) && !map.has(String(it.id))) {
        map.set(String(it.id), it);
      }
    }
  }
  return Array.from(map.values());
}

function getInventoryStockForItem(id, variant) {
  const items = findInventoryItemsById(id);
  if (items.length === 0) return 0;
  const it = items[0];

  // ✅ Prefer variants array (match by variant_id or variant name)
  if (it.variants && Array.isArray(it.variants)) {
    let v = null;
    if (typeof variant === 'number' || !isNaN(parseInt(variant, 10))) {
      const vid = parseInt(variant, 10);
      v = it.variants.find(vv => Number(vv.variant_id) === vid);
    }
    if (!v) {
      // try variantName_variantId pattern
      const parts = String(variant).split('_');
      if (parts.length === 2 && !isNaN(parseInt(parts[1], 10))) {
        const vid = parseInt(parts[1], 10);
        v = it.variants.find(vv => Number(vv.variant_id) === vid);
      }
    }
    if (!v) v = it.variants.find(vv => (vv.variant || '').toLowerCase() === String(variant).toLowerCase());
    if (v) return v.qty || 0;
  }

  // fallback to stock_for_variant (legacy)
  if (variant && it.stock_for_variant?.[variant] !== undefined) {
    return it.stock_for_variant[variant];
  }

  return 0;
}


function updateInventoryStock(id, variantIdentifier, delta) {
  const items = findInventoryItemsById(id);
  items.forEach(it => {
    if (!variantIdentifier) return;

    // Try to find variant by id or name
    let v = null;
    if (typeof variantIdentifier === 'number' || !isNaN(parseInt(variantIdentifier, 10))) {
      const vid = parseInt(variantIdentifier, 10);
      v = it.variants?.find(vv => Number(vv.variant_id) === vid) || null;
    }

    if (!v) {
      // support 'name_id' keys
      const parts = String(variantIdentifier).split('_');
      if (parts.length === 2 && !isNaN(parseInt(parts[1], 10))) {
        const vid = parseInt(parts[1], 10);
        v = it.variants?.find(vv => Number(vv.variant_id) === vid) || null;
      }
    }

    if (!v) {
      v = it.variants?.find(vv => (vv.variant || '').toLowerCase() === String(variantIdentifier).toLowerCase()) || null;
    }

    if (v) {
      v.qty = Math.max(0, (v.qty || 0) + delta);
    }

    // legacy mirror
    if (!it.stock_for_variant) it.stock_for_variant = {};
    const key = v ? `${v.variant}_${v.variant_id}` : String(variantIdentifier);
    it.stock_for_variant[key] = Math.max(0, (it.stock_for_variant[key] || 0) + delta);
  });
} 



function findCartRow(tableBody, id, variant, gender, type){
  for(const row of Array.from(tableBody.children)){
    if(row.dataset.id === String(id)
       && (row.dataset.variant || '') === (variant || '')
       && (row.dataset.gender || '') === (gender || '')
       && (row.dataset.type || '') === (type || '')
    ) return row;
  }
  return null;
}

function formatPrice(p){
  return Number(p).toFixed(2);
}
// ------------ Grade Level Mapping Helper ----------------------
// Standardized mapping function to convert normalized grade_level to tab
// JHS (Junior High School) = Grades 7-10
// Works for ALL categories: uniform, book, misc
function getTabFromNormalizedGradeLevel(normalizedLevel) {
  const lvl = (normalizedLevel || '').toLowerCase().trim();
  
  // Handle specific grade codes (kindergarten, grade-1 through grade-12, college-1 through college-4)
  if (lvl === 'kindergarten') return 'pre-elem';
  if (/^grade-[1-6]$/.test(lvl)) return 'elem';
  if (/^grade-([7-9]|10)$/.test(lvl)) return 'jhs';
  if (/^grade-(11|12)$/.test(lvl)) return 'shs';
  if (/^college-[1-4]$/.test(lvl) || /^[1-4](?:st|nd|rd|th)?-year-college$/.test(lvl)) return 'college';
  
  // Handle broad category codes (pre-elem, elem, jhs, shs, college)
  if (lvl === 'pre-elem' || lvl === 'pre-elementary') return 'pre-elem';
  if (lvl === 'elem' || lvl === 'elementary') return 'elem';
  if (lvl === 'jhs' || lvl === 'junior-high' || lvl === 'junior-high-school') return 'jhs';
  if (lvl === 'shs' || lvl === 'senior-high' || lvl === 'senior-high-school') return 'shs';
  if (lvl === 'college') return 'college';
  
  // Fallback
  console.warn(`Unknown grade_level: "${normalizedLevel}". Defaulting to "college".`);
  return 'college';
}

// ------------ Fetch Inventory ----------------------
async function fetchInventory() {
  try {
    const res = await fetch('php/fetch_inventory.php');
    const data = await res.json();

    if (data.status === 'success') {
      // Reset inventory tabs
      inventory = { "pre-elem": [], "elem": [], "jhs": [], "shs": [], "college": [] };

      // Sort items by category_id: 3=Uniform, 4=Book, 1=School Supplies, 2=School Materials, 5=Misc
      const categoryOrderId = { 3: 1, 4: 2, 1: 3, 2: 4, 5: 5 };
      const sortedItems = [...data.data].sort((a, b) => {
        const ca = categoryOrderId[a.category_id] || 99;
        const cb = categoryOrderId[b.category_id] || 99;
        return ca - cb;
      });

      sortedItems.forEach(item => {
        let tabs = [];
        (item.grade_levels || []).forEach(level => {
          const tab = getTabFromNormalizedGradeLevel(level);
          if (tab && !tabs.includes(tab)) tabs.push(tab);
        });
        if (tabs.length === 0) {
          tabs.push('college');
        }
        tabs.forEach(cat => {
          inventory[cat].push({
            id: item.id,
            category_id: item.category_id,
            name: item.item || '',
            type: item.category,
            img: item.image || "uploads/item_6984115c8b708_007db2e9a720.jpg",
            gender: item.gender || "Unisex",
            title: item.title || "",
            subject: item.subject || "",
            grade: item.grade || "",
            grade_level: item.grade_levels || [],
            variants: (item.variants || []).map(v => ({
              ...v,
              // ensure we always have an image property, fall back to parent item
              image: v.variant_image || item.image || "uploads/item_6984115c8b708_007db2e9a720.jpg"
            })),
            stock_for_variant: item.stock_for_variant || {},
            variant_prices: item.variant_prices || {}
          });
        });
      });

      // Populate category dropdown and render carousel
      populateCategoryDropdown(data.data);
      updateKeywordDropdown();
      renderCarousel();

    } else {
      alert("Failed to fetch inventory: " + data.message);
    }

  } catch (err) {
    console.error("Fetch error:", err);
    alert("Error fetching inventory. Check console.");
  }
}

// ---------------------- UI Tabs & Carousel ----------------------

function switchTab(tab, el){
  document.querySelectorAll('.tab').forEach(t=>t.classList.remove('active'));
  el.classList.add('active');
  currentTab = tab;
  currentPage = 0;
  updateKeywordDropdown();
  renderCarousel();
}

function renderCarousel(){
  let items = inventory[currentTab] || [];
  const perPage = 5;

  // apply dropdown filters first
  const typeVal = document.getElementById('typeFilter')?.value || 'ALL';
  if (typeVal !== 'ALL') {
    items = items.filter(i => String(i.category_id) === typeVal);
  }
  const kwVal = document.getElementById('keywordFilter')?.value || 'ALL';
  if (kwVal !== 'ALL') {
    if (kwVal === 'UNCOMMON') {
      // keep only items whose every tag is unique (count===1)
      const counts = {};
      items.forEach(it => {
        generateTags(it.name || it.title || it.item || '').forEach(tag => {
          counts[tag] = (counts[tag] || 0) + 1;
        });
      });
      items = items.filter(it => {
        const tags = generateTags(it.name || it.title || it.item || '');
        if (tags.length === 0) return false;
        return tags.every(tag => counts[tag] === 1);
      });
    } else {
      items = items.filter(item =>
        generateTags(item.name || item.title || item.item || '').includes(kwVal)
      );
    }
  }

  // --- Search text input ---
  const keyword = document.getElementById("ItemSearch")?.value.toLowerCase() || "";

  if (keyword) {
    items = items.filter(m =>
      fuzzyMatch(keyword, m.name || '') > 0 ||
      fuzzyMatch(keyword, m.title || '') > 0 ||
      fuzzyMatch(keyword, m.subject || '') > 0 ||
      (m.variants || []).some(v => fuzzyMatch(keyword, v.variant || '') > 0)
    );
  }

  // If no items found in current tab and there's a keyword, search other tabs
  if (items.length === 0 && keyword) {
    for (let tab in inventory) {
      if (tab === currentTab) continue;

      let otherItems = inventory[tab] || [];

      otherItems = otherItems.filter(m =>
        fuzzyMatch(keyword, m.name || '') > 0 ||
        fuzzyMatch(keyword, m.title || '') > 0 ||
        fuzzyMatch(keyword, m.subject || '') > 0 ||
        (m.variants || []).some(v => fuzzyMatch(keyword, v.variant || '') > 0)
      );

      if (otherItems.length > 0) {
        currentTab = tab;
        items = otherItems;

        // Update tab UI
        let tabButtons = document.querySelectorAll('.tab');
        tabButtons.forEach(btn => {
          if (btn.onclick.toString().includes(`'${currentTab}'`)) {
            btn.classList.add('active');
          } else {
            btn.classList.remove('active');
          }
        });

        //This part calls the updateKeywordDropdown function to refresh the keyword dropdown options based on the new tab's items. It ensures that the dropdown reflects the correct keywords for the currently displayed items.

        // refresh keywords for new tab
        updateKeywordDropdown();

        break;
      }
    }
  }


  // --- Pagination (1-based) ---
  const totalPages = Math.max(1, Math.ceil(items.length / perPage));

  // Ensure currentPage is valid
  if (!currentPage || currentPage < 1) currentPage = 1;
  if (currentPage > totalPages) currentPage = totalPages;

  const start = (currentPage - 1) * perPage;
  const pageItems = items.slice(start, start + perPage);

  const carousel = document.getElementById("materialCarousel");
  carousel.innerHTML = pageItems.length
    ? pageItems.map(m => `
        <div class="carousel-item">
          <img src="${m.img}" alt="${m.name || m.title || 'Item'}" onclick="openImageViewer('${m.img.replace(/'/g, "\\'")}')"> 
          <div class="carousel-item-name">${m.name || m.title || "Unnamed Item"}</div>
          <button class="carousel-item-btn" onclick="openModal(${m.id})">View Items</button>
        </div>
      `).join("")
    : `<div class="carousel-empty">No items found</div>`;

  // --- Pagination UI ---
  const pag = document.getElementById("pagination");

  pag.innerHTML = `
    <span class="item-pagination ${currentPage===1 ? 'disabled' : ''}"
          onclick="gotoPage(1)">«</span>

    <span class="item-pagination ${currentPage===1 ? 'disabled' : ''}"
          onclick="gotoPage(${currentPage - 1})">‹</span>

    <span class="item-pagination active">
      ${currentPage} / ${totalPages}
    </span>

    <span class="item-pagination ${currentPage===totalPages ? 'disabled' : ''}"
          onclick="gotoPage(${currentPage + 1})">›</span>

    <span class="item-pagination ${currentPage===totalPages ? 'disabled' : ''}"
          onclick="gotoPage(${totalPages})">»</span>
  `;
}


function gotoPage(page){
  currentPage = page;
  renderCarousel();
}


// ============= Cross-Tab Search Navigation =============
// Global state for search navigation
let searchResults = [];
let searchResultIndex = 0;
let searchTabIndex = 0;

document.addEventListener('DOMContentLoaded', () => {
  const searchInput = document.getElementById("ItemSearch");
  if (searchInput) {
    searchInput.addEventListener("keydown", function(e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        navigateToNextSearchMatch();
      }
    });
  }
  // populate keywords based on initial tab/inventory (may be empty until fetch)
  updateKeywordDropdown();
});

function navigateToNextSearchMatch() {
  const keyword = document.getElementById("ItemSearch")?.value.toLowerCase().trim();
  if (!keyword) {
    alert("Please enter a search term");
    return;
  }

  // If no previous search or keyword changed, rebuild searchResults
  if (!searchResults.length || searchResults[0].keyword !== keyword) {
    searchResults = [];
    searchResultIndex = 0;
    searchTabIndex = 0;

    const tabs = ["pre-elem", "elem", "jhs", "shs", "college"];

    // Iterate through inventory properly
    for (const tab of tabs) {
      const tabItems = inventory[tab] || [];
      
      for (const item of tabItems) {
        const itemGrades = item.grade_level || [];
        const itemName = (item.name || item.title || item.item || "").toLowerCase();

        const score = fuzzyMatch(keyword, itemName);
        if (score < 0.5) continue;

        // Check if this item is already in searchResults (avoid duplicates)
        const exists = searchResults.some(r => r.id === item.id);
        if (exists) continue;

        const availableTabs = [];
        for (const checkTab of tabs) {
          const checkTabItems = inventory[checkTab] || [];
          if (checkTabItems.some(i => i.id === item.id)) {
            availableTabs.push(checkTab);
          }
        }

        if (availableTabs.length > 0) {
          searchResults.push({
            keyword,
            id: item.id,
            name: item.name || item.title || item.item,
            availableTabs,
            item,
            score
          });
        }
      }
    }

    // Sort by score
    searchResults.sort((a, b) => b.score - a.score);

    if (searchResults.length === 0) {
      alert(`No items found matching "${keyword}"`);
      return;
    }
  }

  // Get current item
  const match = searchResults[searchResultIndex];
  const currentTabName = match.availableTabs[searchTabIndex];

  // Switch to the correct tab
  if (currentTabName !== currentTab) {
    const tabButtons = document.querySelectorAll('.tab');
    for (const btn of tabButtons) {
      if (btn.textContent.toLowerCase().includes(currentTabName) || 
          btn.onclick?.toString().includes(`'${currentTabName}'`)) {
        switchTab(currentTabName, btn);
        break;
      }
    }
  }

  // Highlight item after tab switch
  setTimeout(() => {
    const itemElement = document.querySelector(`[data-item-id="${match.id}"]`);
    if (itemElement) {
      itemElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
      itemElement.style.backgroundColor = '#FFFF00';
      itemElement.style.transition = 'background-color 0.3s';
      setTimeout(() => {
        itemElement.style.backgroundColor = '';
      }, 2000);
    }
  }, 300);

  // Show feedback
  const tabRange = match.availableTabs.join(' → ');
  alert(`"${match.name}"\nAvailable on: ${tabRange}\nItem ${searchResultIndex + 1} of ${searchResults.length}, Tab ${searchTabIndex + 1} of ${match.availableTabs.length}`);

  // Move to next tab for same item, or next item if finished
  searchTabIndex++;
  if (searchTabIndex >= match.availableTabs.length) {
    searchTabIndex = 0;
    searchResultIndex = (searchResultIndex + 1) % searchResults.length;
  }
}
// Add these helper functions right after the fuzzyMatch function (around line 485)

function getFilteredGradesByLevel(level) {
  const mapping = {
    'pre-elem': ['kindergarten'],
    'elem': ['grade-1', 'grade-2', 'grade-3', 'grade-4', 'grade-5', 'grade-6'],
    'jhs': ['grade-7', 'grade-8', 'grade-9', 'grade-10'],
    'shs': ['grade-11', 'grade-12'],
    'college': ['college-1', 'college-2', 'college-3', 'college-4']  };
  return mapping[level] || [];
}

function openModal(id) {
  const modal = document.getElementById(id);
  if (modal) {
    modal.classList.remove('hidden');  // Remove hidden class
    modal.style.display = "block";      // Explicit display block
  }
}

function closeModal(id) {
  const modal = document.getElementById(id);
  if (modal) {
    modal.classList.add('hidden');    // Add hidden class
    modal.style.display = "none";      // Explicit display none
  }
}


// ---------------------- Modals & Variants ----------------------

function closeModal(mid){
  document.getElementById(mid).style.display="none";
  for(let k in selectedUniformQuantities) delete selectedUniformQuantities[k];
}

/* Image Viewer Modal */
function openImageViewer(src) {
  const html = `
    <div id="imageViewerModal" style="display:flex; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.9); z-index:9999; align-items:center; justify-content:center;" onclick="if(event.target.id==='imageViewerModal') closeImageViewer()">
      <div style="position:relative; max-width:20%; max-height:10%; margin-bottom: 400px;">
        <img src="${src}" style="max-width:100%; max-height:100%; border-radius:8px;">
        <button onclick="closeImageViewer()" style="position:absolute; top:10px; right:10px; background:#fff; border:none; padding:8px 12px; border-radius:4px; cursor:pointer; font-size:18px; font-weight:bold;">×</button>
      </div>
    </div>
  `;
  if (!document.getElementById('imageViewerModal')) {
    document.body.insertAdjacentHTML('beforeend', html);
  } else {
    document.getElementById('imageViewerModal').style.display = 'flex';
  }
}

function closeImageViewer() {
  const modal = document.getElementById('imageViewerModal');
  if (modal) modal.remove();
}function renderGenderTabs() {
  const genderTabsDiv = document.getElementById('genderTabs');
  if (!genderTabsDiv || !currentItem || !Array.isArray(currentItem.variants)) return;

  // Only show tabs for categories that support gender
  if (!categoryHasGender(currentItem.category_id)) {
    genderTabsDiv.innerHTML = '';
    return;
  }

  // Collect unique genders from variants
  let genders = Array.from(
    new Set(currentItem.variants.map(v => (v.gender || 'Unisex').toLowerCase()))
  );

  // Capitalize gender names
  let genderLabels = genders.map(g =>
    g.charAt(0).toUpperCase() + g.slice(1)
  );

  // Ensure "Male" is first if it exists
  genderLabels.sort((a, b) => {
    if (a === 'Male') return -1;
    if (b === 'Male') return 1;
    return a.localeCompare(b);
  });

  // Remove duplicates just in case
  const uniqueTabs = [...new Set(genderLabels)];

  genderTabsDiv.innerHTML = uniqueTabs.map((g, index) =>
    `<button type="button"
        class="gender-tab${index === 0 ? ' active' : ''}"
        onclick="selectGenderTab('${g}', this)">
        ${g}
     </button>`
  ).join('');

  // Default selected tab = first one (Male if available)
  selectedGender = uniqueTabs[0] || null;
}
function selectGenderTab(g, btn) {
  selectedGender = g;
  document.querySelectorAll('.gender-tab').forEach(tab => tab.classList.remove('active'));
  btn.classList.add('active');
  renderVariants();
}

function updateVariantSelection(input, variantId) {
  const qty = parseInt(input.value) || 0;
  selectedUniformQuantities[variantId] = qty;
}

function updateBookVariantSelection(input, variantId) {
  const qty = parseInt(input.value) || 0;
  selectedBookQuantities[variantId] = qty;
}

function variantGotoPage(p) {
  variantPage = p;
  // Check if current item is a book using metadata
  if (currentItem && getCategoryMetadata(currentItem.category_id).modal_type === 'book') {
    renderBookVariants();
  } else {
    renderVariants();
  }
}

function openModal(id) {
  // Search all tabs for the item, not just current tab
  currentItem = null;
  for (const tab in inventory) {
    const item = inventory[tab].find(i => i.id === id);
    if (item) {
      currentItem = item;
      // Switch to the tab where item was found
      if (tab !== currentTab) {
        const tabButtons = document.querySelectorAll('.tab');
        for (const btn of tabButtons) {
          if (btn.onclick?.toString().includes(`'${tab}'`)) {
            switchTab(tab, btn);
            break;
          }
        }
      }
      break;
    }
  }
  
  variantPage = 0;
  if (!currentItem) { 
    alert("Item not found."); 
    return; 
  }

  // Determine modal ID based on category metadata
  const modalId = getModalIdForCategory(currentItem.category_id);
  const modal = document.getElementById(modalId);
  
  if (!modal) {
    alert("Modal not found for category ID: " + currentItem.category_id);
    return;
  }

  modal.style.display = "block";

  // Update modal content based on type
  const modalType = getCategoryMetadata(currentItem.category_id).modal_type;
  const catName = getCategoryMetadata(currentItem.category_id).name || '';

  if (modalType === 'uniform') {
    // Uniform-specific setup
    document.getElementById("modalTitle").innerText = `${catName}: ${currentItem.name}`;
    renderGenderTabs();
    renderVariants();

  } else if (modalType === 'book') {
    // Book-specific setup
    const booksModalTitle = document.getElementById("booksModalTitle");
    if (booksModalTitle) booksModalTitle.innerText = `${catName}: ${currentItem.name || currentItem.item || ''}`;

    const bookGradeLabel = document.getElementById("bookGradeLabel");
    if (bookGradeLabel) bookGradeLabel.innerText = currentItem.grade || '';
    const bookTitleEl = document.getElementById("bookTitle");
    if (bookTitleEl) bookTitleEl.value = currentItem.title || currentItem.item || '';
    const bookSubjectEl = document.getElementById("bookSubject");
    if (bookSubjectEl) bookSubjectEl.value = currentItem.subject || '';

    // reset previous selections
    for (let k in selectedBookQuantities) delete selectedBookQuantities[k];

    // render per-variant controls
    renderBookVariants();

  } else {
    // Misc-specific setup
    document.getElementById("miscModalTitle").innerText = `${catName}: ${currentItem.name}`;
    renderVariants();
  }
}

function renderVariants() {
  // Get container ID from metadata
  const containerId = getVariantContainerId(currentItem.category_id);
  const container = document.getElementById(containerId);
  if (!container) return;

  container.classList.add('variant-grid');
  container.innerHTML = "";

  const variants = Array.isArray(currentItem.variants) ? currentItem.variants : [];
  if (variants.length === 0) {
    container.innerHTML = "<p>No variants available</p>";
    return;
  }

  // Check if category has gender support
  const hasGender = categoryHasGender(currentItem.category_id);
  
  // Gender filter (only if category supports gender)
  let filtered = variants;
  if (hasGender && selectedGender !== "All") {
    filtered = variants.filter(
      v => (v.gender || 'Unisex').toLowerCase() === selectedGender.toLowerCase()
    );
  }

  const perPage = 5;
  const totalPages = Math.max(1, Math.ceil(filtered.length / perPage));
  variantPage = Math.max(0, Math.min(variantPage, totalPages - 1));

  const start = variantPage * perPage;
  const pageItems = filtered.slice(start, start + perPage);

  pageItems.forEach(v => {
    const qty = v.qty || 0;
    const price = v.price || 0;

    const card = document.createElement("div");
    card.className = "variant-card" + (qty <= 0 ? " out" : "");

    const imgSrc = (v.variant_image && v.variant_image.trim()) ? v.variant_image : currentItem.image;

    let inputHtml = "";
    if (qty > 0) {
      inputHtml = `<input type="number" min="0" max="${qty}" value="0" onchange="updateVariantSelection(this,${v.variant_id})">`;
    } else {
      inputHtml = `<div class="out-of-stock" style="color:#a00; font-weight:bold;">Out of stock</div>`;
    }

    card.innerHTML = `
      <img src="${imgSrc}" style="max-width:80px; margin-bottom:8px;">
      <div class="variant-name" style="word-wrap: break-word; overflow-wrap: break-word; word-break: break-word; max-width: 100%; overflow: hidden;">${v.variant || 'Default'}</div>
      <div class="price" style="">₱${price}</div>
      ${hasGender ? `<div class="gender">${v.gender || 'Unisex'}</div>` : ''}
            <div class="stock" style="font-size: 16px; font-weight: bold;">Stock: ${qty}</div>
      ${inputHtml}
    `;
    container.appendChild(card);
  });

  /* Pagination */
  const pagContainerId = getPaginationContainerId(currentItem.category_id);

  let pag = document.getElementById(pagContainerId);
  if (!pag) {
    pag = document.createElement("div");
    pag.id = pagContainerId;
    pag.style.textAlign = "center";
    pag.style.marginTop = "10px";
    container.after(pag);
  }

  pag.innerHTML = `
    <span class="item-pagination ${variantPage === 0 ? 'disabled' : ''}"
          onclick="variantGotoPage(0)">«</span>
    <span class="item-pagination ${variantPage === 0 ? 'disabled' : ''}"
          onclick="variantGotoPage(${variantPage - 1})">‹</span>
    <span class="item-pagination active">${variantPage + 1} / ${totalPages}</span>
    <span class="item-pagination ${variantPage === totalPages - 1 ? 'disabled' : ''}"
          onclick="variantGotoPage(${variantPage + 1})">›</span>
    <span class="item-pagination ${variantPage === totalPages - 1 ? 'disabled' : ''}"
          onclick="variantGotoPage(${totalPages - 1})">»</span>
  `;
}

function renderBookVariants() {
  const container = document.getElementById('bookVariants');
  if (!container || !currentItem || !Array.isArray(currentItem.variants)) return;

  container.innerHTML = "";

  const variants = currentItem.variants;
  if (variants.length === 0) {
    container.innerHTML = "<p>No variants available</p>";
    return;
  }

  const perPage = 3;
  const totalPages = Math.max(1, Math.ceil(variants.length / perPage));
  variantPage = Math.max(0, Math.min(variantPage, totalPages - 1));

  const start = variantPage * perPage;
  const pageItems = variants.slice(start, start + perPage);

  pageItems.forEach(v => {
    const card = document.createElement('div');
    card.className = 'book-variant-card variant-card ';

    const qty = v.qty || 0;
    let inputHtml = '';
    if (qty > 0) {
      inputHtml = `<input type="number" min="0" max="${qty}"
               value="${selectedBookQuantities[v.variant_id] || 0}"
               onchange="updateBookVariantSelection(this, ${v.variant_id})">`;
    } else {
      inputHtml = `<div class="out-of-stock" style="color:#a00; font-weight:bold;">Out of stock</div>`;
    }

    const bookImgSrc = (v.variant_image && v.variant_image.trim()) ? v.variant_image : currentItem.image;
    card.innerHTML = `
      <img src="${bookImgSrc}"
           style="max-width:100px; margin-bottom:6px;">
      <div><strong style="word-wrap: break-word; overflow-wrap: break-word; word-break: break-word; max-width: 100%; overflow: hidden; display: block;">${v.variant || 'Default'}</strong></div>
      <div class="title" style=" margin-top:6px;">Subject: ${v.title || 'N/A'}</div>
      <div class="price" style="">Price: ₱${(v.price || 0).toFixed(2)}</div>
      <div class="stock" style="font-size: 16px; font-weight: bold;">Stock: ${qty}</div>
      ${inputHtml}
      
    `;
    container.appendChild(card);
  });

  /* Pagination */
  const pag = document.getElementById('bookVariantPagination');
  if (!pag) return;

  pag.innerHTML = `
    <span class="item-pagination ${variantPage === 0 ? 'disabled' : ''}"
          onclick="variantPage=0; renderBookVariants()">«</span>
    <span class="item-pagination ${variantPage === 0 ? 'disabled' : ''}"
          onclick="variantPage--; renderBookVariants()">‹</span>
    <span class="item-pagination active">${variantPage + 1} / ${totalPages}</span>
    <span class="item-pagination ${variantPage === totalPages - 1 ? 'disabled' : ''}"
          onclick="variantPage++; renderBookVariants()">›</span>
    <span class="item-pagination ${variantPage === totalPages - 1 ? 'disabled' : ''}"
          onclick="variantPage=${totalPages - 1}; renderBookVariants()">»</span>
  `;
}





// Unified add-to-cart function based on category_id
function addItemToCart() {
  if (!currentItem) {
    alert("No item selected");
    return;
  }

  const categoryId = currentItem.category_id;
  const cart = cartItems; // flat list
  const today = new Date().toLocaleDateString();
  const metadata = getCategoryMetadata(categoryId);
  const hasGender = metadata.has_gender;
  
  // Store selected quantities (uniform or misc uses selectedUniformQuantities)
  const selectedQties = (metadata.modal_type === 'book')
    ? selectedBookQuantities
    : selectedUniformQuantities;

  // Validation pass
  for (const variantId in selectedQties) {
    const addQtyRequested = parseInt(selectedQties[variantId]) || 0;
    if (!addQtyRequested) continue;

    const variant = currentItem.variants.find(x => String(x.variant_id || x.id) === String(variantId));
    if (!variant) continue;

    const available = variant.qty || 0;
    const existing = cart.find(it =>
      String(it.id) === String(currentItem.id) &&
      String(it.variant_id) === String(variant.variant_id || variant.id) &&
      (!hasGender || String(it.gender || '') === String(selectedGender))
    );
    const oldQty = existing ? existing.qty : 0;
    const allowedMax = available + oldQty;

    if (addQtyRequested > allowedMax) {
      alert(`Requested quantity (${addQtyRequested}) exceeds available stock (${allowedMax}) for ${variant.variant || 'variant'}.`);
      return;
    }
  }

  // Add items to cart
  let anyAdded = false;
  for (const variantId in selectedQties) {
    const addQtyRequested = parseInt(selectedQties[variantId]) || 0;
    if (!addQtyRequested) continue;

    const variant = currentItem.variants.find(x => String(x.variant_id || x.id) === String(variantId));
    if (!variant) continue;

    const available = variant.qty || 0;
    const price = variant.price ?? currentItem.price ?? 0;

    const existing = cart.find(it =>
      String(it.id) === String(currentItem.id) &&
      String(it.variant_id) === String(variant.variant_id || variant.id) &&
      (!hasGender || String(it.gender || '') === String(selectedGender))
    );

    const oldQty = existing ? existing.qty : 0;
    const allowedMax = available + oldQty;

    let addQty = addQtyRequested;
    if (oldQty + addQty > allowedMax) {
      addQty = allowedMax - oldQty;
      if (addQty <= 0) {
        alert(`Not enough stock for ${variant.variant || 'variant'}. Available: ${allowedMax}`);
        continue;
      }
    }

    const itemData = {
      id: currentItem.id,
      variant_id: variant.variant_id || variant.id,
      item_name: currentItem.name || currentItem.item || currentItem.title || '',
      name: currentItem.name || currentItem.item || currentItem.title || '',
      variant: variant.variant || '',
      qty: addQty,
      price: price,
      image: currentItem.img || currentItem.image || '',
      variant_image: variant.variant_image || variant.variant_img || '',
      img: currentItem.img || currentItem.image || '',
      variant_img: variant.variant_image || variant.variant_img || '',
      metaDate: today,
      category_id: categoryId, // Store for reference
      category_name: getCategoryMetadata(categoryId).name || ''
    };

    // Add extra fields for specific modal types
    if (metadata.modal_type === 'uniform') {
      itemData.gender = selectedGender;
    } else if (metadata.modal_type === 'book') {
      itemData.title = currentItem.title || currentItem.item || '';
      itemData.subject = currentItem.subject || '';
      itemData.grade = currentItem.grade || '';
    }

    if (existing) {
      existing.qty = oldQty + addQty;
    } else {
      cart.push(itemData);
    }

    updateInventoryStock(currentItem.id, variant.variant_id || variant.id, -addQty);
    total += price * addQty;
    anyAdded = true;
    delete selectedQties[variantId];
  }

  if (!anyAdded && metadata.modal_type === 'book') {
    alert('No book variants selected.');
  }

  const totalEl = document.getElementById("total");
  if (totalEl) totalEl.innerText = total.toFixed(2);

  // Close appropriate modal
  const modalId = getModalIdForCategory(categoryId);
  openRequestedMaterialsModal();
  closeModal(modalId);

  renderVariants();
}

// ===================== BOOKS (calls unified function) =====================
function addBookItem() {
  addItemToCart();
}

// ===================== MISC (calls unified function) =====================
function addMiscItem() {
  addItemToCart();
}

// Backward compatibility alias
function addSelectedUniforms() {
  addItemToCart();
}






function openRequestedMaterialsModal() {
  fetchAndDisplayReceiptNo();
  const modal   = document.getElementById("RMListModal");
  const tbody   = document.getElementById("RMListTableBody");
  const totalEl = document.getElementById("RMListTotal");

  const studentInfo = document.getElementById('RMListStudentInfo');
  const staffInfo   = document.getElementById('RMListStaffInfo');

  tbody.innerHTML = "";
  let total = 0;

  const requesterType = document.querySelector('input[name="requesterType"]:checked')?.value || "student";

  /* =============================
     Show correct info section
  ============================== */
  if (requesterType === "student") {
    studentInfo.style.display = "grid";
    staffInfo.style.display   = "none";

    const fullNameEl = document.getElementById("fullName");
    const schoolIdEl = document.getElementById("schoolId");
    const courseEl   = document.getElementById("course");
    const yearEl     = document.getElementById("year");
    const educationEl = document.getElementById("educationLevel");

    document.getElementById("RMListFullName").innerText  = fullNameEl?.value || "N/A";
    document.getElementById("RMListSchoolId").innerText  = schoolIdEl?.value || "N/A";
    
    // Set education level
    const educationLevel = educationEl?.value || "N/A";
    document.getElementById("RMListEducationLevel").innerText = educationLevel;
    
    // Update label and format course/year based on education level
    const courseYearLabel = document.getElementById("courseYearLabel");
    const course = courseEl?.value || "N/A";
    const year = yearEl?.value || "N/A";
    if (educationLevel === "College") {
      courseYearLabel.innerText = "Course / Year";
      document.getElementById("RMListCourse").innerText = `${course} - ${year}`;
    } else {
      courseYearLabel.innerText = "Year / Grade";
      document.getElementById("RMListCourse").innerText = year;
    }

    // also propagate school ID for student
    document.getElementById("RMListSchoolId").innerText =
      document.getElementById('schoolId')?.value || "N/A";

  } else {
    studentInfo.style.display = "none";
    staffInfo.style.display   = "grid";

    const deptSelect = document.getElementById("departmentSelect");
    const posSelect  = document.getElementById("positionSelect");
    const staffNameEl= document.getElementById("staffName");

    document.getElementById("RMListStaffName").innerText =
      staffNameEl?.value || "N/A";

    // copy school ID input from form
    document.getElementById("RMListStaffSchoolId").innerText =
      document.getElementById('schoolId')?.value || "N/A";

    document.getElementById("RMListDepartment").innerText =
      deptSelect?.value || "N/A";

    document.getElementById("RMListPosition").innerText =
      posSelect?.value || "N/A";
  }

  /* =============================
     Build flat list from all carts
  ============================== */
  // build flat list from single cart
  if (cartItems.length === 0) {
    modal.style.display = "none";
    return;
  }
  const allItems = cartItems.map((item,i) => ({ item, cart: getCategoryMetadata(item.category_id).name, cartId: item.category_id, index: i }));

  /* =============================
     Render rows
  ============================== */
  allItems.forEach(({ item, cart, cartId, index }) => {
    const qty    = item.qty;
    const price  = Number(item.price || 0);
    const amount = qty * price;
    total += amount;

    // include human-readable category name
    const categoryName = getCategoryMetadata(item.category_id).name;
    let desc = item.item_name || item.name || "";
    if (categoryName) desc = `[${categoryName}] ${desc}`;
    if (item.variant) desc += ` – ${item.variant}`;
    if (item.gender && item.gender !== "Unisex") desc += ` (${item.gender})`;

    const tr = document.createElement("tr");
    tr.dataset.itemId = item.id;
    tr.dataset.variantId = item.variant_id || item.variant;
    tr.dataset.cart = cart;
    tr.dataset.categoryId = cartId;
    tr.dataset.index = index;
    tr.innerHTML = `
      <td>${qty}</td>
      <td data-desc="${desc}">${desc}</td>
      <td class="unit-price">₱${price.toFixed(2)}</td>
      <td class="amount">₱${amount.toFixed(2)}</td>
      <td>
        <button type="button" class="rm-delete"
          data-cart="${cart}" data-category-id="${cartId}" data-index="${index}"
          style="color:red;font-weight:bold;border:none;background:none;cursor:pointer">
          ✕
        </button>
      </td>
    `;
    tbody.appendChild(tr);
  });

  totalEl.innerHTML = `<strong>₱${total.toFixed(2)}</strong>`;

  /* =============================
     Delete item handling
  ============================== */
  tbody.querySelectorAll(".rm-delete").forEach(btn => {
    btn.addEventListener("click", () => {
      const idx = Number(btn.dataset.index); // index in flat cartItems

      // ✅ Validate index before deletion
      if (isNaN(idx) || idx < 0 || idx >= cartItems.length) {
        console.error("Invalid cart delete index", idx);
        return;
      }

      // ✅ Remove item from cartItems
      const removed = cartItems.splice(idx, 1)[0];
      if (removed) {
        updateInventoryStock(removed.id, removed.variant_id || removed.variant, removed.qty);
        total = Math.max(0, total - (removed.price * removed.qty));
      }

      // ✅ Remove the row from modal table
      const row = btn.closest("tr");
      if (row) row.remove();

      // 🔄 Re-index remaining buttons
      tbody.querySelectorAll('.rm-delete').forEach((button, i) => {
        button.dataset.index = i;
      });

      // ✅ Update total in modal
      const totalEl = document.getElementById("RMListTotal");
      if (totalEl) {
        let newTotal = 0;
        tbody.querySelectorAll(".amount").forEach(cell => {
          newTotal += parseFloat(cell.innerText.replace("₱", "").replace(",", "")) || 0;
        });
        totalEl.innerHTML = `<strong>₱${newTotal.toFixed(2)}</strong>`;
      }

      // ✅ Close modal if table is empty (no items left in RM-List table)
      const tableEmpty = tbody.querySelectorAll("tr").length === 0;
      if (tableEmpty) {
        console.log("RM-List table is empty, closing modal...");
        modal.style.display = "none";
      }
    });
  });

  modal.style.display = "flex";
}
  


function fetchAndDisplayReceiptNo() {
  const receiptSpan = document.getElementById('RMListReceiptNo');
  const receiptInput = document.getElementById('RMListReceiptInput');

  if (receiptSpan) {
    receiptSpan.textContent = '';
    receiptSpan.style.display = 'inline';
  }

  if (receiptInput) {
    receiptInput.value = '';
    receiptInput.style.display = 'none';
  }

  // Optionally show a placeholder or text when there is no receipt yet
  // if (receiptSpan) receiptSpan.innerText = 'PENDING';
}

function openRMListModal() {
  openRequestedMaterialsModal();
}


function closeRMListModal() {
  // If in edit mode, revert edits before closing
  if (rmListEditMode) {
    revertRMListEdits();
    document.getElementById('RMListReceiptNo').style.display = 'inline';
    document.getElementById('RMListReceiptInput').style.display = 'none';
    document.getElementById('RMListEditBtn').style.display = 'inline-block';
    document.getElementById('RMListCancelBtn').style.display = 'none';
    document.getElementById('RMListSaveBtn').style.display = 'none';
    document.getElementById('confirmSendBtn').style.display = 'inline-block';
    document.getElementById('printSendBtn').style.display = 'inline-block';
  }
  const modal = document.getElementById("RMListModal");
  if (modal) {
    modal.style.display = "none";
  }
}

function confirmSendRequest() {
  closeRMListModal();
  sendRequest();
}
function sendRequest() {
    // flatten cart array for request
    let cart = cartItems.map(item => ({
      inventory_id: item.id,
      variant_id: item.variant_id || item.variant?.id || null,
      qty: item.qty,
      price: item.price,
      image: item.img,
      variant_image: item.variant_image || null,
      item_name: item.item_name || item.name || item.title || '',
      variant: item.variant,
      // type now holds category name instead of numeric id
      type: item.category_name || getCategoryMetadata(item.category_id).name || '',
      gender: item.gender || null,
      category_id: item.category_id,
      category_name: item.category_name || getCategoryMetadata(item.category_id).name || ''
    }));

    if (cart.length === 0) {
        alert("No request added. Please add at least one item.");
        return;
    }

    // Determine requester type
    const requesterType = document.querySelector('input[name="requesterType"]:checked')?.value || "student";

    let userInfo = {};

    if (requesterType === "student") {
        userInfo = {
            requester_type: "student",
            full_name: (document.getElementById("fullName")?.value || "").trim(),
            school_id: (document.getElementById("schoolId")?.value || "").trim(),
            education_level: (document.getElementById("educationLevel")?.value || "").trim(),
            course: (document.getElementById("course")?.value || "").trim(),
            year: (document.getElementById("year")?.value || "").trim(),
            department: null,
            position: null,
        };
    } else if (requesterType === "staff") {
        const deptSelect = document.getElementById("departmentSelect");
        const posSelect  = document.getElementById("positionSelect");

        userInfo = {
            requester_type: "staff",
            full_name: (document.getElementById("staffName")?.value || "").trim(),
            school_id: (document.getElementById("schoolId")?.value || "").trim(),
            education_level: null,
            course: null,
            year: null,
            department: deptSelect.value,
            position: posSelect.value
        };
    }

    // Prepare request payload
    const requestText = cart.map(item =>
        `${item.qty}x ${item.item_name}${item.variant ? ` (${item.variant})` : ""}`
    ).join(", ");
    const totalPrice = cart.reduce((sum, item) => sum + item.qty * (item.price || 0), 0);

    // Get receipt number from RMListReceiptNo span
    const receiptNo = (document.getElementById('RMListReceiptNo')?.innerText || '').trim();

    const payload = {
        ...userInfo,
        request_data: cart,
        request_text: requestText,
        total: totalPrice,
        receipt_no: receiptNo
    };

    // Send to backend
    fetch("php/send_request.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload)
    })
    .then(async res => {
        const text = await res.text();
        try {
            return JSON.parse(text);
        } catch (err) {
            console.error("Invalid JSON from server:", text);
            alert("Error: Server returned invalid JSON. Check console.");
            throw new Error("Server returned invalid JSON");
        }
    })
    .then(data => {
        console.log("Server response:", data);

        if (data.status === "success") {
          alert(`Request sent successfully!\n${data.message || ""}`);

          // Update receipt counter in database when request is sent
          if (receiptNo) {
            fetch('php/Admin_Control/receipt_counter.php', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
              },
              body: 'last_number=' + encodeURIComponent(receiptNo)
            })
            .then(res => res.json())
            .then(data => {
              console.log('Receipt counter updated after send:', data);
            })
            .catch(err => {
              console.error('Error updating receipt counter after send:', err);
            });
          }

          // clear the flat cart
          cartItems.length = 0;

          // Reset total
          const totalEl = document.getElementById("total");
          if (totalEl) totalEl.innerText = "0.00";

          // Close modal
          const modal = document.getElementById("RMListModal");
          if (modal) modal.style.display = "none";

          // if print was requested, fire after successful send
          if (window.shouldPrintReceipt) {
              printRMListModal();
              window.shouldPrintReceipt = false;
          }
      } else {
            // reset print flag and captured data so we don't accidentally print later
            window.shouldPrintReceipt = false;
            window.printDataCapture = null;

            let msg = data.message || "Unknown error";
            if (data.skipped && data.skipped.length > 0) {
                const skippedText = data.skipped.map(s =>
                    `${s.requested}x item ${s.inventory_id}${s.variant_id ? ` (variant ${s.variant_id})` : ""} — available: ${s.available}`
                ).join("\n");
                msg += "\nSkipped items due to insufficient stock:\n" + skippedText;
            }
            alert("Error sending request:\n" + msg);
        }
    })
    .catch(err => {
        console.error("sendRequest error:", err);
        // clear flag so that a failed network request can't trigger a print later
        window.shouldPrintReceipt = false;
        window.printDataCapture = null;
        alert("Failed to send request — check console for details.");
    });
}


window.addEventListener('DOMContentLoaded', () => {
    // populate keywords initially (inventory may still load)
    updateKeywordDropdown();
    fetchInventory();
});


fetchInventory();

</script>
</div>

<script src="scripts/request_list.js"></script>

<!-- ================= PRINT LAYOUT ================= -->
<!-- JS dynamically builds print-half divs with print-grid tables -->
<div id="RMPrintLayout"></div>



</body>
</html>
