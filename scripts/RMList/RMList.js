function printRMListModal() {
  const printLayout = document.getElementById('RMPrintLayout');
  if (!printLayout) return;

  printLayout.innerHTML = '';

  // Use captured data if available, otherwise try to read from DOM
  const capturedData = window.printDataCapture || {};
  const receipt = capturedData.receipt || document.getElementById('RMListReceiptNo')?.innerText || 'N/A';
  const requesterType = capturedData.requesterType || document.querySelector('input[name="requesterType"]:checked')?.value || 'student';

  let fullName, schoolId, education, courseYear;
  let staffName, department, position;

  if (requesterType === 'student') {
    fullName = capturedData.fullName || document.getElementById('RMListFullName')?.innerText || 'N/A';
    schoolId = capturedData.schoolId || document.getElementById('RMListSchoolId')?.innerText || 'N/A';
    education = capturedData.education || document.getElementById('RMListEducationLevel')?.innerText || 'N/A';
    courseYear = capturedData.courseYear || document.getElementById('RMListCourse')?.innerText || 'N/A';
  } else {
    staffName = capturedData.staffName || document.getElementById('RMListStaffName')?.innerText || 'N/A';
    staffSchoolId = capturedData.staffSchoolId || document.getElementById('RMListStaffSchoolId')?.innerText || 'N/A';
    department = capturedData.department || document.getElementById('RMListDepartment')?.innerText || 'N/A';
    position = capturedData.position || document.getElementById('RMListPosition')?.innerText || 'N/A';
  }

  // Create container
  const receiptDiv = document.createElement('div');
  receiptDiv.className = 'print-half';
  // Ensure printed text is left-aligned
  receiptDiv.style.textAlign = 'left';

  // Title
  const title = document.createElement('h2');
  title.className = 'print-title';
  title.innerText = 'Request Slip';
  receiptDiv.appendChild(title);

  // Info Table
  const infoTable = document.createElement('table');
  infoTable.className = 'print-grid';
  // Force left alignment for cells inside this table
  infoTable.style.textAlign = 'left';
  const infoBody = document.createElement('tbody');

  if (requesterType === 'student') {
    infoBody.innerHTML = `
      <tr>
        <td><strong>Full Name: </strong>${escapeHtml(fullName)}</td>
        <td><strong>School ID: </strong>${escapeHtml(schoolId)}</td>
      </tr>
      <tr>
        <td><strong>Education Level:</strong> ${escapeHtml(education)}</td>
        <td><strong>${education === 'College' ? 'Course / Year' : 'Year / Grade'}: </strong>${escapeHtml(courseYear)}</td>
      </tr>
    `;
  } else {
    infoBody.innerHTML = `
      <tr>
        <td><strong>Full Name: </strong>${escapeHtml(staffName)}</td>
        <td><strong>School ID: </strong>${escapeHtml(staffSchoolId)}</td>
      </tr>
      <tr>
        <td><strong>Department: </strong>${escapeHtml(department)}</td>
        <td><strong>Position: </strong>${escapeHtml(position)}</td>
      </tr>
    `;
  }

  infoTable.appendChild(infoBody);
  receiptDiv.appendChild(infoTable);

  // Items Table
  const itemsTable = document.createElement('table');
  itemsTable.className = 'print-grid';
  // Force left alignment for items table as well
  itemsTable.style.textAlign = 'left';
  itemsTable.innerHTML = `
    <thead>
      <tr>
        <th style="color:black;">Qty</th>
        <th style="color:black;">Description</th>
        <th style="color:black;">Unit Price</th>
        <th style="color:black;">Amount</th>
      </tr>
    </thead>
    <tbody></tbody>
    <tfoot>
      <tr>
        <td colspan="3" class="total-cell">TOTAL</td>
        <td>${escapeHtml(document.getElementById('RMListTotal')?.innerText || 'N/A')}</td>
      </tr>
    </tfoot>
  `;

  const printBody = itemsTable.querySelector('tbody');
  const originalRows = document.querySelectorAll('#RMListTableBody tr');

  if (originalRows.length === 0) {
    printBody.innerHTML = `<tr><td>N/A</td><td>N/A</td><td>N/A</td><td>N/A</td></tr>`;
  } else {
    originalRows.forEach(row => {
      const cells = row.querySelectorAll('td');
      let qty = cells[0]?.innerText || '';
      if (!qty && cells[0]?.querySelector('input')) qty = cells[0].querySelector('input').value;
      const desc = cells[1]?.innerText || 'N/A';
      const price = cells[2]?.innerText || 'N/A';
      const amount = cells[3]?.innerText || 'N/A';
      printBody.innerHTML += `
        <tr>
          <td>${escapeHtml(qty)}</td>
          <td>${escapeHtml(desc)}</td>
          <td>${escapeHtml(price)}</td>
          <td>${escapeHtml(amount)}</td>
        </tr>
      `;
    });
  }

  receiptDiv.appendChild(itemsTable);
  printLayout.appendChild(receiptDiv);

  // Just print — CSS handles everything
   setTimeout(() => {
    window.print();
  }, 150);
  
  // Clear captured data after use
  window.printDataCapture = null;
}

// small helper to avoid inserting raw HTML from page text
function escapeHtml(str) {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

function hidePrintLayout() {
  const printLayout = document.getElementById('RMPrintLayout');
  if (printLayout) {
    printLayout.style.display = 'none';
  }
}

// flag used by the main sendRequest function to know when to trigger printing
window.shouldPrintReceipt = false;

function sendAndPrintRMList() {
  // Capture values BEFORE closing the modal
  const requesterType = document.querySelector('input[name="requesterType"]:checked')?.value || 'student';
  
  let capturedData = {
    receipt: document.getElementById('RMListReceiptNo')?.innerText || '', // no receipt yet
    requesterType: requesterType
  };
  
  if (requesterType === 'student') {
    capturedData.fullName = document.getElementById('RMListFullName')?.innerText || 'N/A';
    capturedData.schoolId = document.getElementById('RMListSchoolId')?.innerText || 'N/A';
    capturedData.education = document.getElementById('RMListEducationLevel')?.innerText || 'N/A';
    capturedData.courseYear = document.getElementById('RMListCourse')?.innerText || 'N/A';
  } else {
    capturedData.staffName = document.getElementById('RMListStaffName')?.innerText || 'N/A';
    capturedData.staffSchoolId = document.getElementById('RMListStaffSchoolId')?.innerText || 'N/A';
    capturedData.department = document.getElementById('RMListDepartment')?.innerText || 'N/A';
    capturedData.position = document.getElementById('RMListPosition')?.innerText || 'N/A';
  }
  
  // Store globally for use in printRMListModal
  window.printDataCapture = capturedData;
  // indicate that we should print after the request completes successfully
  window.shouldPrintReceipt = true;
  
  confirmSendRequest(); // Sends the request and closes modal
  // printing will be handled by sendRequest after the server response
}

function generateRequestId() {
  return 'REQ-' + Date.now() + '-' + Math.random().toString(36).substr(2, 5).toUpperCase();
}

// Call this when opening the modal
function openRMListModal() {
  // Request is new/pending here: no receipt number yet.
  const receiptSpan = document.getElementById('RMListReceiptNo');
  if (receiptSpan) {
    receiptSpan.textContent = '';
  }
  renderRMListTable();
  document.getElementById('RMListModal').style.display = 'block';
}