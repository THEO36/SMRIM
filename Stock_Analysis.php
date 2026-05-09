<?php
include "php/db_connect.php";

/* =========================================
   TOTAL ITEMS ON INVENTORY
========================================= */
$totalItemsQuery = mysqli_query($conn, "SELECT COUNT(*) as total FROM inventory_variants");
$totalItems = mysqli_fetch_assoc($totalItemsQuery)['total'] ?? 0;

/* All Inventory Items with variants */
$allInventoryQuery = mysqli_query($conn, "
    SELECT i.item, i.category, v.variant, v.qty, v.price, i.date_added
    FROM inventory_variants v
    JOIN inventory i ON i.id = v.inventory_id
    ORDER BY i.item ASC, v.variant ASC
");

$allInventoryItems = [];
while($row = mysqli_fetch_assoc($allInventoryQuery)){
    $allInventoryItems[] = $row;
}

/* =========================================
   LOW STOCK
========================================= */
$LOW_STOCK_LIMIT = 20;

$lowStockQuery = mysqli_query($conn, "
    SELECT COUNT(*) as low_stock 
    FROM inventory_variants 
    WHERE qty > 0 AND qty < $LOW_STOCK_LIMIT
");
$lowStock = mysqli_fetch_assoc($lowStockQuery)['low_stock'] ?? 0;

$lowStockListQuery = mysqli_query($conn, "
    SELECT i.item, i.category, v.variant, v.gender, v.qty
    FROM inventory_variants v
    JOIN inventory i ON i.id = v.inventory_id
    WHERE v.qty > 0 AND v.qty < $LOW_STOCK_LIMIT
    ORDER BY v.qty ASC
");

$lowStockItems = [];
while($row = mysqli_fetch_assoc($lowStockListQuery)){
    $lowStockItems[] = $row;
}

/* =========================================
   OUT OF STOCK
========================================= */
$outStockQuery = mysqli_query($conn, "
    SELECT COUNT(*) as out_stock 
    FROM inventory_variants 
    WHERE qty = 0
");
$outStock = mysqli_fetch_assoc($outStockQuery)['out_stock'] ?? 0;

$outStockListQuery = mysqli_query($conn, "
    SELECT i.item, i.category, v.variant, v.gender
    FROM inventory_variants v
    JOIN inventory i ON i.id = v.inventory_id
    WHERE v.qty = 0
");

$outStockItems = [];
while($row = mysqli_fetch_assoc($outStockListQuery)){
    $outStockItems[] = $row;
}

/* =========================================
   TOTAL VALUE & QTY
========================================= */
$valueQuery = mysqli_query($conn, "SELECT SUM(qty * price) as total_value FROM inventory_variants");
$totalValue = mysqli_fetch_assoc($valueQuery)['total_value'] ?? 0;

$totalQtyQuery = mysqli_query($conn, "SELECT SUM(qty) as total_qty FROM inventory_variants");
$totalQty = mysqli_fetch_assoc($totalQtyQuery)['total_qty'] ?? 0;



// calculate total requests over last 7 days (sum of quantities)
$totalRequests7 = 0;

for ($i = 6; $i >= 0; $i--) {
    $date = date("Y-m-d", strtotime("-$i days"));
    $dates[] = date("M d", strtotime($date));

    $query = mysqli_query($conn, "
        SELECT request_data 
        FROM request 
        WHERE DATE(date_requested) = '$date'
    ");

    $dailyTotal = 0;

    while ($row = mysqli_fetch_assoc($query)) {
        $items = json_decode($row['request_data'], true);
        if (is_array($items)) {
            foreach ($items as $item) {
                $dailyTotal += (int)$item['qty'];
            }
        }
    }

    $requestCounts[] = $dailyTotal;
    $totalRequests7 += $dailyTotal;
}

/* =========================================
   MOST REQUESTED ITEM (7 DAYS)
========================================= */
$topItems = [];

$topQuery = mysqli_query($conn, "
    SELECT request_data 
    FROM request 
    WHERE date_requested >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
");

while ($row = mysqli_fetch_assoc($topQuery)) {
    $items = json_decode($row['request_data'], true);
    if (is_array($items)) {
        foreach ($items as $item) {
            // some historical requests might use different field names or be malformed
            $name = $item['item_name'] 
        ?? $item['item'] 
        ?? $item['name'] 
        ?? $item['title'] 
        ?? 'Unknown';
            $qty = isset($item['qty']) ? (int)$item['qty'] : 0;

            if(!isset($topItems[$name])){
                $topItems[$name] = 0;
            }
            $topItems[$name] += $qty;
        }
    }
}



/* =========================================
   STOCK PER ITEM
========================================= */
$stockQuery = mysqli_query($conn, "
    SELECT i.item, SUM(v.qty) as total_qty
    FROM inventory i
    JOIN inventory_variants v ON i.id = v.inventory_id
    GROUP BY i.item
");

$stockLabels = [];
$stockData = [];

while ($row = mysqli_fetch_assoc($stockQuery)) {
    $stockLabels[] = $row['item'];
    $stockData[] = $row['total_qty'];
}

/* =========================================
   RECENT REQUESTS (Last 7 Days) - flattened rows
========================================= */
$requestRows = [];
$recentReqQuery = mysqli_query($conn, "
    SELECT id, receipt_number, request_data, date_requested, total
    FROM request
    WHERE date_requested >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    ORDER BY date_requested DESC
");
while ($r = mysqli_fetch_assoc($recentReqQuery)) {
    $items = json_decode($r['request_data'], true);
    if (is_array($items)) {
        foreach ($items as $it) {
            $name = $it['item_name'] 
        ?? $it['item'] 
        ?? $it['name'] 
        ?? $it['title'] 
        ?? 'Unknown';
            $variant = $it['variant'] ?? $it['variant_name'] ?? '-';
            $qty = isset($it['qty']) ? (int)$it['qty'] : 0;
            $price = isset($it['price']) ? (float)$it['price'] : 0;
            $amount = $price > 0 ? $qty * $price : '';
            $requestRows[] = [
                'item' => $name,
                'variant' => $variant,
                'receipt' => $r['receipt_number'] ?? $r['id'],
                'amount' => $amount,
                'date' => date("m/d/Y", strtotime($r['date_requested']))
            ];
        }
    }
}
?>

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

// Check if the user has admin role
if ($role !== 'admin') {
    header('Location: Request_page.php');
    exit();
}

$stmt->close();

// Fallback image
if (!$profile_image) {
    $profile_image = "images/profileIcon.jpg";
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Stock Analysis</title>
    <link rel="stylesheet" href="css/style.css">
<script src="scripts/chart.js"></script>

<style>
.SA-dashboard { max-width:1400px; margin:auto; }


.SA-cards {
    display: grid;   
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
    margin-bottom: 5px;
    padding: 10px;
}

.SA-card {
    background: linear-gradient(180deg, #2c3e50, #1f2a36);
    padding: 12px;
    border-radius: 14px;
    text-align: center;
    cursor: pointer;
    transition: 0.18s;
    border: 1px solid rgba(0, 0, 0, 0.13);
    backdrop-filter: blur(8px);
    color: white;
    font-size: 14px;

    aspect-ratio: 4 / 1; 
    display: flex;
    justify-content: left;

    flex-direction: row;
    gap:20px;
}

.SA-card h1 {
 margin-top:-10px;
}

.SA-card p {
 margin-top:5px;
}

.SA-card img {
 margin-left:10px;
}

.SA-card:hover { transform:translateY(-4px); background: linear-gradient(180deg, #0b1b2b, #1c2c3d); }

.SA-main {
    display:grid;
    grid-template-columns:280px 1fr;
    gap:20px;
}

.SA-left-panel, .SA-chart-panel {
    background: linear-gradient(180deg, #2c3e50, #1f2a36);
    padding:20px;
    border-radius:14px;
    backdrop-filter: blur(8px);
    border:1px solid rgba(0, 0, 0, 0.13);;
}

.SA-chart-panel {
    height: auto;
    min-height: 300px;
}

#stockChart { background:white; border-radius:10px; padding:8px; color:black; }

.SA-modal {
    display:none;
    position:fixed;
    width:100%; height:100%;
    top:0; left:0;
    background:rgba(0, 0, 0, 0.6);
    justify-content:center;
    align-items:center;
    z-index: 9999;
}

.SA-modal-content {
    background: linear-gradient(180deg, #2c3e50, #1f2a36);
    padding:10px;
    border-radius:14px;
    width:990px;
    max-height:90vh;
    overflow:auto;
    border:1px solid rgba(250, 12, 12, 0.04);
    color: #ffffff;
    margin-left: 10%;
    margin-bottom: 10px;
}

.SA-modal-content td{
    font-weight: bold;
    color: #000000;
}
.SA-modal table { width:100%; border-collapse:collapse; margin-top:15px; }
.SA-modal th, .SA-modal td { padding:8px; border-bottom:1px solid #ddd; }
.SA-close-btn { float:right; cursor:pointer; color:#f97316; font-weight:bold; }

/* header/body split for modals */
.SA-modal-content .sa-modal-header {
    position: flex;
    top: 0;
    background: transparent;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-bottom: 0px;
    z-index: 2;
    border-bottom: 1px solid rgba(255,255,255,0.2);
}
.SA-modal-content .sa-modal-body {
    margin-top: 8px;
}

/* accent helpers */
.SA-accent-blue { color: #4f7bd6; }
.SA-accent-beige { color: #f5dec2; }

/* responsive tweaks for SA layout */
@media (max-width: 900px) {
  .SA-main { grid-template-columns: 1fr; }
  #stockChart { height: 50vh; }
}
@media (min-width: 1536px) {
  #stockChart { height: 60vh; }
}
@media (min-width: 1920px) {
  #stockChart { max-height: 951px; }
}

.SA-pagination {
    display:flex;
    justify-content:center;
    gap:6px;
    margin-top:12px;
    flex-wrap:wrap;
}

.SA-pagination button {
    padding:6px 10px;
    border:none;
    border-radius:6px;
    cursor:pointer;
    background:#222;
    color:white;
    font-size:14px;
    background: rgb(26, 76, 85);
}

.SA-pagination button:hover {
    background: rgb(17, 114, 129);
}

.SA-pagination button.active {
    background:#3b82f6;
}
/* --------- SA modal controls: unified buttons & inputs --------- */
.SA-modal-content .sa-controls { display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin:10px 0 14px; }
.SA-modal-content .sa-controls .sa-btn { cursor:pointer; border: none; padding:8px 12px; border-radius:8px; font-weight:600; color:#fff; background: linear-gradient(180deg,#1976d2,#0b61b1); box-shadow: 0 2px 6px rgba(11,97,177,0.18); transition: transform .12s ease, box-shadow .12s ease; }
.SA-modal-content .sa-controls .sa-btn:hover { transform: translateY(-2px); box-shadow: 0 6px 14px rgba(11,97,177,0.18); }
.SA-modal-content .sa-controls .sa-btn.secondary { background: linear-gradient(180deg,#6b7280,#4b5563); }
.SA-modal-content .sa-btn.danger { background: linear-gradient(180deg,#ef5350,#d32f2f); }
.SA-modal-content .sa-input {
    padding:8px 10px; border-radius:8px; border:1px solid #c6d3df; min-width:160px; background:rgba(255,255,255,0.95);
}
.SA-modal-content input[type="date"], .SA-modal-content input[type="text"], .SA-modal-content select {
    padding:8px 10px; border-radius:8px; border:1px solid #c6d3df; background:#fff; font-size:14px;
}
.SA-modal-content input[type="date"]:focus, .SA-modal-content input[type="text"]:focus, .SA-modal-content select:focus {
    outline: 3px solid rgba(79,123,214,0.12);
}
.SA-modal-content .sel-row { width:18px; height:18px; accent-color:#1976d2; }
.SA-modal-content .SA-close-btn { background:transparent; border:none; color:#f97316; font-weight:700; padding:6px 10px; border-radius:6px; cursor:pointer; }

/* Align print/export buttons with primary controls */
.SA-modal-content .sa-controls .sa-btn.print { background: linear-gradient(180deg,#0b944a,#08763a); }

/* Pagination buttons inside modal (consistent with SA-pagination) */
.SA-modal-content .SA-pagination button { padding:6px 10px; border-radius:6px; background: rgb(26,76,85); color:#fff; border:none; cursor:pointer; }
.SA-modal-content .SA-pagination button:hover { background: rgb(17,114,129); }
.SA-modal-content .SA-pagination button.active { background:#3b82f6; }


@media (min-width: 1366px) and (max-width: 366px) {
.SA-cards {  
    grid-template-columns: repeat(4, 1fr);
    max-width: 20px;
}


}
</style>
</head>
<body class="background_img <?= $_SESSION['role']; ?>">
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

  

<a href="request_page.php" class="sidebar-link">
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
    const currentPage = window.location.pathname.split('/').pop() || 'request_page.php';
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


<script>


document.addEventListener('DOMContentLoaded', () => {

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



<!-- MAIN CONTENT -->
<div class="main-content">

<div class="SA-dashboard">



<h2 style="font-size:50px; color:background: #1f2a36; margin-top:10px; margin-bottom: 5px">Stock Analysis Dashboard</h2>

<div class="SA-cards">
    <div class="SA-card" onclick="openModal('inventoryModal')">
        <img src="images/StockAnalysis/Inventory.png" alt="Inventory Image" style="width:50px; height:50px; background: rgb(101, 206, 255);; padding:7px; border-radius:25%;"">
        <div>
            <p>Inventory</p>
            <h1 style="color: rgb(101, 206, 255);"><?= $totalItems ?></h1>
        </div>
    </div>

    <div class="SA-card" onclick="openModal('requestModal')">
        <img src="images/StockAnalysis/Request.png" alt="Requests Image" style="width:50px; height:50px; background: #86fd82; padding:7px; border-radius:25%;">
        <div>
            <p>Requests</p>
            <h1 style="color:#00ff5e;"><?= $totalRequests7 ?></h1>
        </div>
    </div>

    <div class="SA-card" onclick="openModal('lowModal')">
        <img src="images/StockAnalysis/Low.png" alt="Low Stock Image" style="width:50px; height:50px; background: rgb(255, 205, 113); padding:7px; border-radius:25%;"">
        <div>
            <p>Low Stock</p>
            <h1 style="color:darkorange;"><?= $lowStock ?></h1>
        </div>
    </div>

    <div class="SA-card" onclick="openModal('outModal')">
        <img src="images/StockAnalysis/Out.png" alt="Out of Stock Image" style="width:50px; height:50px; background: #ff4b45; padding:7px; border-radius:25%;"">
        <div>
            <p>Out of Stock</p>
            <h1 style="color:red;"><?= $outStock ?></h1>
        </div>
    </div>
</div>

<div class="SA-main">

</div>


<div class="SA-chart-panel"  style="width:97.2%; overflow-x:auto;">
    <h3 style="color:white; font-size:26px; margin-top:-5px; margin-bottom:5px">Stock Overview</h3>
     <canvas id="stockChart" style="width:100%; height:100%; max-width:100vw; max-height:54vh;"></canvas>
    
  
</div>
</div>
</div>

<!-- ===== MODALS ===== -->
<div class="SA-modal" id="lowModal">
    <div class="SA-modal-content">
        <div class="sa-modal-header">
            <h3>Low Stock Items</h3>
            <span class="SA-close-btn" onclick="closeModal('lowModal')">X</span>
        </div>
        <div class="sa-modal-body">
            <div class="sa-controls">
                <input type="text" id="lowSearch" class="sa-input" placeholder="Search..." oninput="filterTable('lowModal','lowSearch')">
                <label style="display:flex; align-items:center; gap:8px;"><input type="checkbox" id="lowSelectAll" class="sel-row-toggle" onchange="toggleSelectAll('lowModal', this.checked)"> Select All</label>
                <button class="btn sa-btn print" onclick="printModalTable('lowModal', true)">Print Selected</button>
                <button class="btn sa-btn secondary" onclick="printModalTable('lowModal', false)">Print All</button>
            </div>

            <table id="lowTable">
                <tr>
                    <th></th>
                    <th>Item</th>
                    <th>Variant</th>
                    <th>Gender</th>
                    <th>Qty</th>
                </tr>
                <?php if (count($lowStockItems) === 0): ?>
                <tr><td colspan="5" style="text-align:center; color:orange; font-style:italic;">No low stock items</td></tr>
                <?php else: ?>
                    <?php foreach($lowStockItems as $idx => $item): ?>
                    <tr>
                        <td><input type="checkbox" class="sel-row" data-modal="lowModal"></td>
                        <td><?= htmlspecialchars($item['item']) ?></td>
                        <td><?= htmlspecialchars($item['variant'] ?: '-') ?></td>
                        <td><?= htmlspecialchars($item['gender']) ?></td>
                        <td style="color:orange; font-weight:bold;">
                                <?= $item['qty'] ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </table>
            <div class="SA-pagination" id="lowModal-pagination"></div>
        </div>
    </div>
</div>

<div class="SA-modal" id="outModal">
    <div class="SA-modal-content">
        <div class="sa-modal-header">
            <h3>Out of Stock Items</h3>
            <span class="SA-close-btn" onclick="closeModal('outModal')">X</span>
        </div>
        <div class="sa-modal-body">
            <div class="sa-controls">
                <input type="text" id="outSearch" class="sa-input" placeholder="Search..." oninput="filterTable('outModal','outSearch')">
                <label style="display:flex; align-items:center; gap:8px;"><input type="checkbox" id="outSelectAll" class="sel-row-toggle" onchange="toggleSelectAll('outModal', this.checked)"> Select All</label>
                <button class="btn sa-btn print" onclick="printModalTable('outModal', true)">Print Selected</button>
                <button class="btn sa-btn secondary" onclick="printModalTable('outModal', false)">Print All</button>
            </div>

            <table id="outTable">
                <tr>
                    <th></th>
                    <th>Item</th>
                    <th>Variant</th>
                    <th>Gender</th>
                </tr>
                <?php if (count($outStockItems) === 0): ?>
                <tr><td colspan="4" style="text-align:center; color:red; font-style:italic;">No out of stock items</td></tr>
                <?php else: ?>
                    <?php foreach($outStockItems as $item): ?>
                    <tr>
                        <td><input type="checkbox" class="sel-row" data-modal="outModal"></td>
                        <td><?= htmlspecialchars($item['item']) ?></td>
                        <td><?= htmlspecialchars($item['variant'] ?: '-') ?></td>
                        <td><?= htmlspecialchars($item['gender']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </table>
            <div class="SA-pagination" id="outModal-pagination"></div>
        </div>
    </div>
</div>

<!-- Request Modal -->
<div class="SA-modal" id="requestModal">
    <div class="SA-modal-content">
        <div class="sa-modal-header">
            <h3>Requests (Last 7 Days)</h3>
            <span class="SA-close-btn" onclick="closeModal('requestModal')">X</span>
        </div>
        <div class="sa-modal-body">
            <div class="sa-controls">
                <input type="text" id="reqSearch" class="sa-input" placeholder="Search..." oninput="filterTable('requestModal','reqSearch')">
                <label style="display:flex; align-items:center; gap:8px;"><input type="checkbox" id="reqSelectAll" class="sel-row-toggle" onchange="toggleSelectAll('requestModal', this.checked)"> Select All</label>
                <button class="btn sa-btn print" onclick="printModalTable('requestModal', true)">Print Selected</button>
                <button class="btn sa-btn secondary" onclick="printModalTable('requestModal', false)">Print All</button>
            </div>
            <!-- weeks filter print -->
            <div class="sa-controls">
                <label style="display:flex; align-items:center; gap:8px;">From:
                    <input type="date" id="requestModal-from" class="sa-input">
                </label>

                <label style="display:flex; align-items:center; gap:8px;">To:
                    <input type="date" id="requestModal-to" class="sa-input">
                </label>

                <button class="btn sa-btn print" onclick="printDateRange('requestModal')">Print Date Range</button>
            </div>
            <table id="requestTable">
                <tr>
                    <th></th>
                    <th>Item (Variant)</th>
                    <th>Receipt #</th>
                    <th>Amount</th>
                    <th>Date</th>
                </tr>
                <?php if (count($requestRows) === 0): ?>
                <tr><td colspan="5" style="text-align:center; color:#888; font-style:italic;">No requests in last 7 days</td></tr>
                <?php else: ?>
                    <?php foreach($requestRows as $row): ?>
                    <tr>
                        <td><input type="checkbox" class="sel-row" data-modal="requestModal"></td>
                        <td><?= htmlspecialchars($row['item']) ?> (<?= htmlspecialchars($row['variant']) ?>)</td>
                        <td><?= htmlspecialchars($row['receipt']) ?></td>
                        <td><?= $row['amount'] !== '' ? '₱'.number_format($row['amount'],2) : '-' ?></td>
                        <td><?= htmlspecialchars($row['date']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </table>
            <div class="SA-pagination" id="requestModal-pagination"></div>
        </div>
    </div>
</div>

<!-- Inventory Modal -->
<div class="SA-modal" id="inventoryModal">
    <div class="SA-modal-content">
        <div class="sa-modal-header">
            <h3>Inventory Items</h3>
            <span class="SA-close-btn" onclick="closeModal('inventoryModal')">X</span>
        </div>
        <div class="sa-modal-body">
            <div class="sa-controls">
                <input type="text" id="invSearch" class="sa-input" placeholder="Search..." oninput="filterTable('inventoryModal','invSearch')">
                <label style="display:flex; align-items:center; gap:8px;"><input type="checkbox" id="invSelectAll" class="sel-row-toggle" onchange="toggleSelectAll('inventoryModal', this.checked)"> Select All</label>
                <button class="btn sa-btn print" onclick="printModalTable('inventoryModal', true)">Print Selected</button>
                <button class="btn sa-btn secondary" onclick="printModalTable('inventoryModal', false)">Print All</button>
            </div>
            <!-- date range filter print -->
            <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin-bottom:10px;">
                <label>From:
                    <input type="date" id="inventoryModal-from" style="padding:4px;">
                </label>

                <label>To:
                    <input type="date" id="inventoryModal-to" style="padding:4px;">
                </label>

                <button class="btn sa-btn print" onclick="printDateRange('inventoryModal')">
                    Print Date Range
                </button>
            </div>
            <table id="inventoryTable">
                <tr>
                    <th></th>
                    <th>Item (Variant)</th>
                    <th>Qty</th>
                    <th>Price</th>
                    <th>Date</th>
                </tr>
                <?php if (count($allInventoryItems) === 0): ?>
                <tr><td colspan="5" style="text-align:center; color:#888; font-style:italic;">No inventory items</td></tr>
                <?php else: ?>
                    <?php foreach($allInventoryItems as $item): ?>
                    <tr>
                        <td><input type="checkbox" class="sel-row" data-modal="inventoryModal"></td>
                        <td><?= htmlspecialchars($item['item']) ?> (<?= htmlspecialchars($item['variant']) ?>)</td>
                        <td><?= htmlspecialchars($item['qty']) ?></td>
                        <td>₱<?= number_format($item['price'], 2) ?></td>
                        <td><?= date('m/d/Y', strtotime($item['date_added'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </table>
            <div class="SA-pagination" id="inventoryModal-pagination"></div>
        </div>
    </div>
</div>

<script>
function openModal(id){
    document.getElementById(id).style.display="flex";
    setupPagination(id);
}
function closeModal(id){ document.getElementById(id).style.display="none"; }

// filter table rows in a modal
function filterTable(modalId, inputId) {
  const modal = document.getElementById(modalId);
  const filter = document.getElementById(inputId).value.toLowerCase();
  const table = modal.querySelector('table');
  if (!table) return;

  const allRows = Array.from(table.rows).slice(1);
const rows = allRows.filter(row => !row.classList.contains('filtered-out'));

  rows.forEach(row => {
    const text = row.textContent.toLowerCase();
    if (text.includes(filter)) {
      row.classList.remove('filtered-out');
    } else {
      row.classList.add('filtered-out');
      row.style.display = 'none';
    }
  });

  setupPagination(modalId);
}
// export table within modal to CSV file
function exportTableToCSV(modalId, filename) {
  const modal = document.getElementById(modalId);
  const table = modal.querySelector('table');
  if (!table) return;
  let csv = [];
  Array.from(table.rows).forEach(row => {
    const cols = Array.from(row.cells).map(cell => '"' + cell.textContent.replace(/"/g,'""') + '"');
    csv.push(cols.join(','));
  });
  const blob = new Blob([csv.join("\n")], { type: 'text/csv' });
  const link = document.createElement('a');
  link.href = URL.createObjectURL(blob);
  link.download = filename;
  link.click();
}

// Check/Uncheck all visible checkboxes in the modal
function toggleSelectAll(modalId, isChecked) {
    const modal = document.getElementById(modalId);
    const checkboxes = modal.querySelectorAll('.sel-row');
    checkboxes.forEach(cb => {
        const row = cb.closest('tr');
        // Only select rows that aren't hidden by the search filter
        if (row.style.display !== 'none') {
            cb.checked = isChecked;
        }
    });
}

const ROWS_PER_PAGE = 7;

function setupPagination(modalId) {
    const modal = document.getElementById(modalId);
    const table = modal.querySelector('table');
    const paginationContainer = document.getElementById(modalId + "-pagination");

    if (!table || !paginationContainer) return;

    const rows = Array.from(table.rows).slice(1); // skip header
    const totalPages = Math.ceil(rows.length / ROWS_PER_PAGE);
    let currentPage = 1;

    // helper to update navigation button disabled states
    function updateNavState() {
        if (firstBtn) firstBtn.disabled = currentPage === 1;
        if (prevBtn) prevBtn.disabled = currentPage === 1;
        if (nextBtn) nextBtn.disabled = currentPage === totalPages;
        if (lastBtn) lastBtn.disabled = currentPage === totalPages;
    }

    function showPage(page) {
        if (page < 1) page = 1;
        if (page > totalPages) page = totalPages;
        currentPage = page;

        rows.forEach((row, index) => {
            const start = (currentPage - 1) * ROWS_PER_PAGE;
            const end = start + ROWS_PER_PAGE;
            row.style.display = (index >= start && index < end) ? '' : 'none';
        });

        // mark active on numeric buttons (skip arrows)
        Array.from(paginationContainer.querySelectorAll('button.page-num')).forEach(btn =>
            btn.classList.remove('active')
        );
        paginationContainer.querySelector(`button.page-num[data-page="${currentPage}"]`)?.classList.add('active');

        updateNavState();
    }

    paginationContainer.innerHTML = '';

    // create nav controls
    const firstBtn = document.createElement('button');
    firstBtn.textContent = '«';
    firstBtn.addEventListener('click', () => showPage(1));
    paginationContainer.appendChild(firstBtn);

    const prevBtn = document.createElement('button');
    prevBtn.textContent = '‹';
    prevBtn.addEventListener('click', () => showPage(currentPage - 1));
    paginationContainer.appendChild(prevBtn);

    // container element for numeric buttons
    const numContainer = document.createElement('span');
    numContainer.id = modalId + '-num-buttons';
    paginationContainer.appendChild(numContainer);

    const nextBtn = document.createElement('button');
    nextBtn.textContent = '›';
    nextBtn.addEventListener('click', () => showPage(currentPage + 1));
    paginationContainer.appendChild(nextBtn);

    const lastBtn = document.createElement('button');
    lastBtn.textContent = '»';
    lastBtn.addEventListener('click', () => showPage(totalPages));
    paginationContainer.appendChild(lastBtn);

    // helper to render numeric buttons based on currentPage
    function renderPageButtons() {
        const maxButtons = 10;
        const container = document.getElementById(modalId + '-num-buttons');
        container.innerHTML = '';

        let startPage = Math.max(1, currentPage - Math.floor(maxButtons / 2));
        let endPage = Math.min(totalPages, startPage + maxButtons - 1);
        if (endPage - startPage + 1 < maxButtons) {
            startPage = Math.max(1, endPage - maxButtons + 1);
        }

        // show ellipsis if there are skipped pages at beginning
        if (startPage > 1) {
            const dot = document.createElement('button');
            dot.textContent = '...';
            dot.disabled = true;
            container.appendChild(dot);
        }

        for (let i = startPage; i <= endPage; i++) {
            const btn = document.createElement('button');
            btn.textContent = i;
            btn.classList.add('page-num');
            btn.setAttribute('data-page', i);
            btn.addEventListener('click', () => showPage(i));
            if (i === currentPage) btn.classList.add('active');
            container.appendChild(btn);
        }

        // ellipsis at end
        if (endPage < totalPages) {
            const dot = document.createElement('button');
            dot.textContent = '...';
            dot.disabled = true;
            container.appendChild(dot);
        }
    }

    if (totalPages > 0) showPage(1);
}

// ----- NEW: Hidden Iframe Print Logic -----
function printModalTable(modalId, selectedOnly) {
    const modal = document.getElementById(modalId);
    const table = modal.querySelector('table');
    if (!table) return;

    // quick check: are there any rows at all that are not filtered out?
    const availableRows = Array.from(table.rows).slice(1)
        .filter(r => !r.classList.contains('filtered-out'));

    if (availableRows.length === 0) {
        alert("Cannot print: the table contains no data.");
        return;
    }

    // Get the title from the modal header
    const title = modal.querySelector('h3').innerText;

    // Create a new clean table for printing
    const printTable = document.createElement('table');
    
    // Add Header (skipping the first column which is the checkbox)
    const thead = document.createElement('thead');
    const headerRow = table.rows[0].cloneNode(true);
    if(headerRow.cells.length > 0) headerRow.deleteCell(0); 
    thead.appendChild(headerRow);
    printTable.appendChild(thead);

    // Add Body
    const tbody = document.createElement('tbody');
    let hasRows = false;

    for (let i = 1; i < table.rows.length; i++) {
        const row = table.rows[i];
        
        // skip rows hidden by search filtering only; pagination-hidden rows
        // should still be printed so we clear their display style later
        if (row.classList.contains('filtered-out')) continue;

        // If 'Print Selected' is clicked, check if the row's checkbox is ticked
        if (selectedOnly) {
            const checkbox = row.querySelector('.sel-row');
            if (checkbox && !checkbox.checked) continue;
        }

        const newRow = row.cloneNode(true);
        // clear any pagination display style so hidden rows become visible
        newRow.style.display = '';

        // Remove the checkbox column
        if(newRow.cells.length > 0) newRow.deleteCell(0);
        
        // Strip inline text colors (like orange text) for clean white paper printing
        Array.from(newRow.cells).forEach(cell => {
             cell.style.color = 'black'; 
        });

        tbody.appendChild(newRow);
        hasRows = true;
    }

    if (!hasRows) {
        const msg = selectedOnly ?
            "No rows selected to print." :
            "Cannot print: the table contains no data.";
        alert(msg);
        return;
    }

    printTable.appendChild(tbody);

    // Create a hidden iframe
    const iframe = document.createElement('iframe');
    iframe.style.position = 'absolute';
    iframe.style.width = '0px';
    iframe.style.height = '0px';
    iframe.style.border = 'none';
    iframe.style.top = '-1000px';
    document.body.appendChild(iframe);

    // Write the content to the iframe
    const iframeDoc = iframe.contentWindow.document;
    iframeDoc.open();
    iframeDoc.write(`
        <html>
        <head>
            <title>Print Document</title>
            <style>
                body { font-family: Arial, sans-serif; padding: 20px; color: black; background: white; }
                h2 { text-align: center; margin-bottom: 20px;}
                table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
                th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
                th { background-color: #f4f4f4; font-weight: bold; }
                .footer { text-align: right; font-size: 12px; color: #555; margin-top: 30px; }
            </style>
        </head>
        <body>
            <h2>${title}</h2>
            ${printTable.outerHTML}
            <div class="footer">Printed on: ${new Date().toLocaleDateString('en-US', { year: 'numeric', month: '2-digit', day: '2-digit' })}</div>
        </body>
        </html>
    `);
    iframeDoc.close();

    // Focus the iframe and trigger the print dialog
    iframe.contentWindow.focus();
    
    // Slight delay ensures the browser parses the HTML/CSS before printing
    setTimeout(() => {
        iframe.contentWindow.print();
        
        // Clean up the DOM by removing the hidden iframe after the dialog opens
        setTimeout(() => {
            document.body.removeChild(iframe);
        }, 1000);
    }, 250);
}

function printDateRange(modalId) {

    const fromInput = document.getElementById(modalId + '-from');
    const toInput   = document.getElementById(modalId + '-to');

    if (!fromInput || !toInput) return;

    if (!fromInput.value || !toInput.value) {
        alert("Please select both From and To dates.");
        return;
    }

    const fromDate = new Date(fromInput.value);
    const toDate   = new Date(toInput.value);

    if (fromDate > toDate) {
        alert("From date cannot be later than To date.");
        return;
    }

    const modal = document.getElementById(modalId);
    const table = modal.querySelector('table');
    if (!table) return;

    const rows = Array.from(table.rows).slice(1);
    let found = false;

    rows.forEach(row => {

        // assume date is last column
        const dateCell = row.cells[row.cells.length - 1];
        if (!dateCell) return;

        const rowDate = new Date(dateCell.textContent.trim());

        const checkbox = row.querySelector('.sel-row');
        if (!checkbox) return;

        if (!isNaN(rowDate) && rowDate >= fromDate && rowDate <= toDate) {
            checkbox.checked = true;
            found = true;
        } else {
            checkbox.checked = false;
        }

    });

    if (!found) {
        alert("No records found in selected date range.");
        return;
    }

    printModalTable(modalId, true);
}

new Chart(document.getElementById('stockChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($stockLabels) ?>,
        datasets: [{
            data: <?= json_encode($stockData) ?>,
            backgroundColor: '#3b82f6',
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        aspectRatio: 2,
        plugins: {
            legend: { display: false }
        },
       scales: {
    x: {
        ticks: {
            color: '#000',
            font: {
                size: 16,
                weight: 'bold'
            },
            maxRotation: 45,
            minRotation: 45
        }
    },
    y: {
        beginAtZero: true,
        ticks: {
            color: '#000',
            font: {
                size: 16,
                weight: 'bold'
            }
        }
    }
}

    }
});


</script>
      </div>
</body>
</html>