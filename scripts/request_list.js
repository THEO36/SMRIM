/* ===============================
   Request List Module
================================ */
(() => {
  /* ===============================
     State
  ================================= */
  let requestsData = [];
  let currentPage = 1;
  const itemsPerPage = 10;

  /* ===============================
     Elements
  ================================= */
 let requestsBackdrop, openRequestsBtn, closeRequestsBtn, searchInput, dateModeSelect;
let filterSelect, requestsTableBody, paginationContainer;
let itemsBackdrop, closeItemsBtn, itemsTableBody;
let requesterBackdrop, closeRequesterBtn, requesterInfoBody;


  /* ===============================
     Initialize when DOM is ready
  ================================= */
document.addEventListener('DOMContentLoaded', () => {

  /* Requests Modal */
  requestsBackdrop = document.getElementById('requestsBackdrop');
  openRequestsBtn = document.getElementById('openRequestsBtn');
  closeRequestsBtn = document.getElementById('closeRequestsBtn');
  searchInput = document.getElementById('searchInput');
  dateModeSelect = document.getElementById('dateModeSelect');
  filterSelect = document.getElementById('filterSelect');
  requestsTableBody = document.getElementById('requestsTableBody');
  paginationContainer = document.getElementById('paginationContainer');

  /* Items Modal */
  itemsBackdrop = document.getElementById('itemsBackdrop');
  closeItemsBtn = document.getElementById('closeItemsBtn');
  itemsTableBody = document.getElementById('itemsTableBody');

  /* Requester Info Modal */
  requesterBackdrop = document.getElementById('requesterBackdrop');
  closeRequesterBtn = document.getElementById('closeRequesterBtn');
  requesterInfoBody = document.getElementById('requesterInfoBody');

  /* ===============================
     Close Buttons
  ================================= */

  if (closeRequestsBtn) {
    closeRequestsBtn.addEventListener('click', () => {
      requestsBackdrop.classList.remove('active');
    });
  }

  if (closeItemsBtn) {
    closeItemsBtn.addEventListener('click', () => {
      itemsBackdrop.classList.remove('active');
    });
  }

  if (closeRequesterBtn) {
    closeRequesterBtn.addEventListener('click', () => {
      requesterBackdrop.classList.remove('active');
    });
  }

  /* ===============================
     Attach Other Events
  ================================= */
  attachEventListeners();

});


  /* ===============================
     Attach Events
  ================================= */
function attachEventListeners() {

  if (openRequestsBtn) {
    openRequestsBtn.addEventListener('click', () => {
      requestsBackdrop.classList.add('active');
      fetchRequests(1);
    });
  }

  if (closeRequestsBtn) {
    closeRequestsBtn.addEventListener('click', () => {
      requestsBackdrop.classList.remove('active');
    });
  }

  if (closeItemsBtn) {
    closeItemsBtn.addEventListener('click', () => {
      itemsBackdrop.classList.remove('active');
    });
  }

  if (searchInput) {
    searchInput.addEventListener('input', () => {
      currentPage = 1;
      fetchRequests(1);
    });
  }

  if (filterSelect) {
    filterSelect.addEventListener('change', () => {

      const placeholders = {
        id: 'e.g., 5, 10, 25...',
        receipt_number: 'e.g., REC-001...',
        full_name: 'e.g., John Doe...',
        date_requested: 'Depends on date type selected'
      };

      searchInput.placeholder = 'Search: ' + placeholders[filterSelect.value];
      dateModeSelect.style.display =
        filterSelect.value === 'date_requested' ? 'inline-block' : 'none';

      currentPage = 1;
      fetchRequests(1);
    });
  }

  // =============================
  // SELECT ALL CHECKBOX
  // =============================
  const selectAll = document.getElementById('selectAllRequests');
  if (selectAll) {
    selectAll.addEventListener('change', function () {
      const checked = this.checked;
      document.querySelectorAll('.request-select')
        .forEach(cb => cb.checked = checked);
    });
  }

  // =============================
  // PRINT SELECTED BUTTON
  // =============================
  const printBtn = document.getElementById('printSelectedBtn');
  if (printBtn) {
    printBtn.addEventListener('click', async function () {

      const selectedIds = Array.from(
        document.querySelectorAll('.request-select:checked')
      ).map(cb => cb.getAttribute('data-id'));

      if (selectedIds.length === 0) {
        alert('Please select at least one receipt to print.');
        return;
      }

      try {
        const responses = await Promise.all(
  selectedIds.map(id =>
    fetch(`php/get_requests.php?request_id=${id}&info=1`)
      .then(res => res.json())
  )
);

// Handle both possible backend structures
const requests = responses
  .filter(r => r && r.request)
  .map(r => r.request);


if (!requests.length) {
  alert('No valid receipts found for printing.');
  return;
}

renderPrintLayout(requests);
window.print();

// Hide print layout after print dialog closes (both print and cancel)
window.addEventListener('afterprint', hideRMPrintLayout, { once: true });


      } catch (err) {
        alert('Error loading selected receipts.');
      }
    });
  }

  initStatusModalButtons();
}

function hideRMPrintLayout() {
  const printLayout = document.getElementById('RMPrintLayout');
  if (printLayout) {
    printLayout.style.display = 'none';
  }
}

  /* ===============================
     Helpers
  ================================= */
  function formatDateLong(dateString) {
    if (!dateString) return '—';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
  }

  function normalizeDateSearch(input, mode) {
    input = input.trim().toLowerCase();
    if (!input) return '';

    const months = {
      january: 'january', jan: 'january',
      february: 'february', feb: 'february',
      march: 'march', mar: 'march',
      april: 'april', apr: 'april',
      may: 'may',
      june: 'june', jun: 'june',
      july: 'july', jul: 'july',
      august: 'august', aug: 'august',
      september: 'september', sep: 'september',
      october: 'october', oct: 'october',
      november: 'november', nov: 'november',
      december: 'december', dec: 'december'
    };

    if (mode === 'day' && /^\d{1,2}$/.test(input)) {
      const day = parseInt(input);
      return (day >= 1 && day <= 31) ? day.toString() : '';
    }

    if (/^\d{4}$/.test(input)) return input;
    if (months[input]) return months[input];
    if (/^\d{4}-\d{2}$/.test(input)) return input;
    if (/^\d{4}-\d{2}-\d{2}$/.test(input)) return input;

    return input;
  }

  /* ===============================
     Fetch Requests
  ================================= */
  function fetchRequests(page = 1) {
    if (!searchInput || !filterSelect) return;

    let searchValue = searchInput.value.trim();
    if (filterSelect.value === 'date_requested') {
      searchValue = normalizeDateSearch(searchValue, dateModeSelect.value);
    }

    const params = new URLSearchParams({ page, filter: filterSelect.value, search: searchValue });

    fetch(`php/get_requests.php?${params}`)
      .then(res => res.json())
      .then(data => {
        requestsData = data.requests || [];
        currentPage = data.page || 1;
        renderRequestsTable();
        renderPagination(data.total || 0, data.limit || itemsPerPage);
      })
      .catch(() => {
        if (requestsTableBody) {
          requestsTableBody.innerHTML = '<tr><td colspan="6" class="requests-list-no-data">Error loading requests</td></tr>';
        }
      });
  }

  /* ===============================
     Render Requests Table
  ================================= */
function renderRequestsTable() {
  if (!requestsTableBody) return;
  requestsTableBody.innerHTML = '';

  if (!requestsData.length) {
    requestsTableBody.innerHTML =
      '<tr><td colspan="7" class="requests-list-no-data">No requests found</td></tr>';
    return;
  }

  requestsData.forEach(req => {
    const total = parseFloat(req.total || 0);
    const row = document.createElement('tr');

    // Create checkbox
    const checkbox = document.createElement('input');
    checkbox.type = 'checkbox';
    checkbox.className = 'request-select';
    checkbox.setAttribute('data-id', req.id); // IMPORTANT

    const checkboxTd = document.createElement('td');
    checkboxTd.appendChild(checkbox);

    // View Items Button
    const viewBtn = document.createElement('button');
    viewBtn.className = 'requests-list-action-btn';
    viewBtn.textContent = 'View Items';
    viewBtn.addEventListener('click', () => viewItems(req.id));

    // Requester Info Button
    const infoBtn = document.createElement('button');
    infoBtn.className = 'view-info-action-btn';
    infoBtn.textContent = 'View Info';
    infoBtn.addEventListener('click', () => viewRequesterInfo(req.id));

    row.innerHTML = `
      <td>${req.receipt_number || 'N/A'}</td>
      <td></td>
      <td>₱${total.toLocaleString(undefined, { minimumFractionDigits: 2 })}</td>
      <td>${formatDateLong(req.date_requested)}</td>
      <td></td>
      <td></td>
    `;

    // Insert checkbox at beginning
    row.insertBefore(checkboxTd, row.firstChild);

    // Status cell with modal trigger for pending
    const statusCell = row.children[5];
    if (req.status === 'pending') {
      const statusBtn = document.createElement('button');
      statusBtn.className = 'requests-list-action-btn pending-btn';
      statusBtn.textContent = 'Pending';
      statusBtn.addEventListener('click', () => openStatusActionModal(req));
      statusCell.appendChild(statusBtn);
    } else {
      statusCell.textContent = req.status;
    }

    // Action cell (View Items)
    row.children[6].appendChild(viewBtn);

    // Put info button in the requester info column
    row.children[2].appendChild(infoBtn);

    requestsTableBody.appendChild(row);
  });
}



  /* ===============================
     Pagination
  ================================= */
  function renderPagination(total, limit) {
    if (!paginationContainer) return;
    paginationContainer.innerHTML = '';
    const totalPages = Math.ceil(total / limit);

    const createBtn = (text, disabled, onClick) => {
      const btn = document.createElement('button');
      btn.textContent = text;
      btn.disabled = disabled;
      btn.addEventListener('click', onClick);
      return btn;
    };

    paginationContainer.appendChild(createBtn('<<', currentPage === 1, () => fetchRequests(1)));
    paginationContainer.appendChild(createBtn('<', currentPage === 1, () => fetchRequests(Math.max(1, currentPage - 1))));

    for (let i = 1; i <= totalPages; i++) {
      const btn = createBtn(i, false, () => fetchRequests(i));
      if (i === currentPage) btn.classList.add('active');
      paginationContainer.appendChild(btn);
    }

    paginationContainer.appendChild(createBtn('>', currentPage === totalPages, () => fetchRequests(Math.min(totalPages, currentPage + 1))));
    paginationContainer.appendChild(createBtn('>>', currentPage === totalPages, () => fetchRequests(totalPages)));
  }

  /* ===============================
     View Items
  ================================= */
  function viewItems(requestId) {
  if (!itemsBackdrop || !itemsTableBody) return;

  // Fetch request, including request_data
  fetch(`php/get_requests.php?request_id=${requestId}&info=1`)
    .then(res => res.json())
    .then(data => {
      const items = data.request?.request_data || [];
      renderItemsTable(items);
      itemsBackdrop.classList.add('active');
    })
    .catch(() => {
      itemsTableBody.innerHTML = '<tr><td colspan="6" class="requests-list-no-data">Error loading items</td></tr>';
      itemsBackdrop.classList.add('active');
    });
}


function viewRequesterInfo(requestId) {
  if (!requesterBackdrop) return;

  // Show loading state
const loading = document.getElementById("requesterLoading");
const studentContainer = document.getElementById("studentContainer");
const staffContainer = document.getElementById("staffContainer");

if (loading) loading.style.display = "block";
if (studentContainer) studentContainer.style.display = "none";
if (staffContainer) staffContainer.style.display = "none";

  requesterBackdrop.classList.add('active');

  fetch(`php/get_requests.php?request_id=${requestId}&info=1`)
    .then(res => res.json())
    .then(data => {
      if (data.request) {
        openRequesterModal(data.request);
      } else {
        requesterInfoBody.innerHTML =
          '<div class="requests-list-no-data">Requester not found</div>';
      }
    })
    .catch(() => {
      requesterInfoBody.innerHTML =
        '<div class="requests-list-no-data">Error loading requester info</div>';
    });
}




  /* ===============================
     Render Items Table
  ================================= */
  function renderItemsTable(items) {
    if (!itemsTableBody) return;
    itemsTableBody.innerHTML = '';

    if (!items.length) {
      itemsTableBody.innerHTML = '<tr><td colspan="6" class="requests-list-no-data">No items found</td></tr>';
      return;
    }

    items.forEach(item => {
      const qty = parseInt(item.qty || 0);
      const price = parseFloat(item.price || 0);
      const subtotal = qty * price;

      const row = document.createElement('tr');
      row.innerHTML = `
      <td>${item.item_name || 'N/A'}</td>
      <td>${item.type || 'N/A'}</td>
      <td>${item.variant || 'N/A'}</td>  <!-- fixed -->
      <td>${qty}</td>
      <td>₱${price.toFixed(2)}</td>
      <td>₱${subtotal.toFixed(2)}</td>
    `;

      itemsTableBody.appendChild(row);
    });
  }
  
 function openRequesterModal(data) {
  if (!data) return;

  const loading = document.getElementById("requesterLoading");
  const studentContainer = document.getElementById("studentContainer");
  const staffContainer = document.getElementById("staffContainer");

  if (loading) loading.style.display = "none";
  if (studentContainer) studentContainer.style.display = "none";
  if (staffContainer) staffContainer.style.display = "none";

  /* =========================
     STUDENT
  ========================== */
  if (data.requester_type === "student") {
    if (studentContainer) studentContainer.style.display = "block";

    document.getElementById("studentRequesterType").textContent = data.requester_type || "-";
    document.getElementById("studentFullName").textContent = data.full_name || "-";
    document.getElementById("studentSchoolId").textContent = data.school_id || "-";
    document.getElementById("studentEducationLevel").textContent = data.education_level || "-";
    document.getElementById("studentCourse").textContent = data.course || "-";
    document.getElementById("studentYear").textContent = data.year || "-";
  }

  /* =========================
     STAFF
  ========================== */
  else if (data.requester_type === "staff") {
    if (staffContainer) staffContainer.style.display = "block";

    document.getElementById("staffRequesterType").textContent = data.requester_type || "-";
    document.getElementById("staffFullName").textContent = data.full_name || "-";
    document.getElementById("staffSchoolId").textContent = data.school_id || "-";
    document.getElementById("staffDepartment").textContent = data.department || "-";
    document.getElementById("staffPosition").textContent = data.position || "-";
  }

  requesterBackdrop.classList.add("active");
}

function openStatusActionModal(request) {
  const modal = document.getElementById('statusActionModal');
  if (!modal) return;

  window.currentPendingRequest = request;
  window.receiptSubmitted = false;

  document.getElementById('statusModalRequestInfo').textContent =
    `${request.full_name || 'Unknown'} (${request.requester_type || 'Unknown'})`;

  const buttons = document.getElementById('statusModalButtons');
  const receiptArea = document.getElementById('receiptEntryArea');
  const receiptInput = document.getElementById('modalReceiptInput');

  if (buttons) buttons.style.display = 'block';
  if (receiptArea) receiptArea.style.display = 'none';
  if (receiptInput) receiptInput.value = '';

  // Pre-fill next receipt number from counter endpoint
  fetch('php/Admin_Control/receipt_counter.php')
    .then(res => res.json())
    .then(data => {
      if (receiptInput && data && data.success && data.next_number) {
        receiptInput.value = String(data.next_number);
      }
    })
    .catch(() => {
      // no-op, keep empty
    });

  modal.style.display = 'block';

  // Add click outside to close
  modal.addEventListener('click', (e) => {
    if (e.target === modal) {
      closeStatusActionModal();
    }
  });

  // Add event listener for the close button
  const closeButton = modal.querySelector('.AR-modal-close');
  if (closeButton) {
    closeButton.addEventListener('click', closeStatusActionModal);
  }
}

function closeStatusActionModal() {
  const modal = document.getElementById('statusActionModal');
  if (!modal) return;

  const receiptArea = document.getElementById('receiptEntryArea');
  // Only revert to pending if receipt entry area is showing AND receipt was NOT submitted
  if (receiptArea && receiptArea.style.display === 'block' && window.currentPendingRequest && !window.receiptSubmitted) {
    updateRequestStatus(window.currentPendingRequest.id, 'pending');
  }

  modal.style.display = 'none';
  window.currentPendingRequest = null;
  window.receiptSubmitted = false;
}

function initStatusModalButtons() {
  const acceptBtn = document.getElementById('modalAcceptBtn');
  const rejectBtn = document.getElementById('modalRejectBtn');
  const submitReceiptBtn = document.getElementById('modalSubmitReceiptBtn');

  if (acceptBtn) {
  acceptBtn.addEventListener('click', () => {
  if (!window.currentPendingRequest) return;

  document.getElementById('statusModalButtons').style.display = 'none';
  document.getElementById('receiptEntryArea').style.display = 'block';

  document.getElementById('modalReceiptInput')?.focus();
});
}

  if (rejectBtn) {
    rejectBtn.addEventListener('click', () => {
      if (!window.currentPendingRequest) return;
      if (!confirm('Reject this request and delete it?')) return;
      updateRequestStatus(window.currentPendingRequest.id, 'rejected');
    });
  }

  if (submitReceiptBtn) {
    submitReceiptBtn.addEventListener('click', () => {
      const receiptInput = document.getElementById('modalReceiptInput');
      if (!window.currentPendingRequest || !receiptInput) return;

      const receiptNo = receiptInput.value.trim();
      if (!receiptNo) {
        alert('Please enter a receipt number.');
        return;
      }

      window.receiptSubmitted = true;  // Mark receipt as submitted
      updateRequestStatus(window.currentPendingRequest.id, 'accepted', receiptNo);
    });
  }
}

function renderPrintLayout(requests) {
  if (!requests || requests.length === 0) return;

  const printLayout = document.getElementById('RMPrintLayout');
  printLayout.innerHTML = '';

  function esc(s) { return String(s == null ? 'N/A' : s); }

  let pageDiv = null;

  for (let i = 0; i < requests.length; i++) {

    // Create new page container every 2 receipts
    if (i % 2 === 0) {
      pageDiv = document.createElement('div');
      pageDiv.classList.add('print-page');
      printLayout.appendChild(pageDiv);
    }

    const req = requests[i];

    const receiptDiv = document.createElement('div');
    receiptDiv.classList.add('print-half');
    // Ensure printed text is left-aligned
    receiptDiv.style.textAlign = 'left';

    const infoTable = document.createElement('table');
    infoTable.className = 'print-grid';
    // Force left alignment for cells inside this table
    infoTable.style.textAlign = 'left';

    const receiptNo = esc(req.receipt_number || 'N/A');
    const requesterType = (req.requester_type || 'student').toLowerCase();

    if (requesterType === 'student') {
      // Determine label and format data based on education level
      const educationLevel = req.education_level || 'N/A';
      const yearGradeLabel = educationLevel === 'College' ? 'Course / Year' : 'Year / Grade';
      const yearGradeValue = educationLevel === 'College' ? `${esc(req.course)} - ${esc(req.year)}` : esc(req.year);
      
      infoTable.style.textAlign = 'left';
      infoTable.innerHTML = `
       <strong>Receipt # </strong>${receiptNo}
  
        <tr>
          <td><strong>Full Name: </strong>${esc(req.full_name)}</td>
          <td><strong>School ID: </strong>${esc(req.school_id)}</td>
        </tr>
        <tr>
          <td><strong>Education Level: </strong>${esc(educationLevel)}</td>
          <td><strong>${yearGradeLabel}: </strong>${yearGradeValue}</td>
        </tr>
      `;
    } else {
      infoTable.innerHTML = `
  
         <strong>Receipt # </strong>${receiptNo}
 
        <tr>
          <td><strong>Full Name: </strong>${esc(req.full_name)}</td>
          <td><strong>School ID: </strong>${esc(req.school_id)}</td>
        </tr>
        <tr>
          <td><strong>Department / Office: </strong>${esc(req.department)}</td>
          <td><strong>Position / Role: </strong>${esc(req.position)}</td>
        </tr>
      `;
    }

    receiptDiv.appendChild(infoTable);

    const itemsTable = document.createElement('table');
    itemsTable.className = 'print-grid';
    // Force left alignment for items table as well
    itemsTable.style.textAlign = 'left';
    itemsTable.innerHTML = `
  <thead>
    <tr>
      <th style="width:10%; color:black;">Qty</th>
      <th style="width:50%; color:black;">Complete Description / Specification</th>
      <th style="width:20%; color:black;">Unit Price</th>
      <th style="width:20%; color:black;">Amount</th>
    </tr>
  </thead>
  <tbody></tbody>
  <tfoot>
    <tr>
      <td colspan="3" class="total-cell">TOTAL</td>
      <td>${parseFloat(req.total || 0).toLocaleString('en-PH', { style: 'currency', currency: 'PHP' })}</td>
    </tr>
  </tfoot>
`;

    const tbody = itemsTable.querySelector('tbody');
    const items = Array.isArray(req.request_data) ? req.request_data : [];

    if (items.length === 0) {
      const nr = document.createElement('tr');
      nr.innerHTML = `<td>N/A</td><td>N/A</td><td>N/A</td><td>N/A</td>`;
      tbody.appendChild(nr);
    } else {
      items.forEach(item => {
        const qty = parseInt(item.qty || 0) || 'N/A';
        const subtotal = (isFinite(Number(item.price)) && !isNaN(qty))
          ? (qty * Number(item.price)).toFixed(2)
          : 'N/A';

        const row = document.createElement('tr');
        row.innerHTML = `
          <td>${esc(qty)}</td>
          <td>${esc(item.item_name)}${item.variant ? ' (' + esc(item.variant) + ')' : ''}</td>
          <td>${isFinite(Number(item.price)) ? '₱' + Number(item.price).toFixed(2) : 'N/A'}</td>
          <td>${isFinite(Number(subtotal)) ? '₱' + subtotal : 'N/A'}</td>
        `;
        tbody.appendChild(row);
      });
    }

    receiptDiv.appendChild(itemsTable);

    // Append receipt inside current page container
    pageDiv.appendChild(receiptDiv);
  }

  printLayout.style.display = 'block';
}

  /* =============================== */
  // Status update function
  window.updateRequestStatus = function(requestId, newStatus, receiptNo = null) {
    fetch('php/update_request_status.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ request_id: requestId, status: newStatus, receipt_no: receiptNo })
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        alert(`Request ${newStatus}.`);
        closeStatusActionModal();
        fetchRequests(currentPage);  // Refresh list
      } else {
        alert('Error: ' + data.message);
      }
    });
  };

})();
