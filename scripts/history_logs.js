// ✅ Wrap everything in an IIFE to avoid global variable conflicts
(() => {

const historyTableBody = document.querySelector('#history-table tbody');
const searchInput = document.getElementById('history-search');
const actionFilter = document.getElementById('action-filter');
const tableFilter = document.getElementById('table-filter');

const prevBtn = document.getElementById('prev-page');
const nextBtn = document.getElementById('next-page');
const pageInfo = document.getElementById('page-info');

const modal = document.getElementById('history-logs-detail-modal');
const modalJson = document.getElementById('history-logs-detail-json');
const modalClose = document.getElementById('history-logs-detail-close');

let currentPage = 1;
const logsPerPage = 10;
let allLogs = [];

/** Escape HTML to prevent XSS when injecting values into table. */
function escapeHtml(unsafe) {
  if (unsafe === null || unsafe === undefined) return '';
  return String(unsafe)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');
}

/** Flatten an object/array into {key, value} lines like key.subkey.index: value */
function flattenToLines(obj, prefix = '') {
  const lines = [];
  function recurse(value, currentKey) {
    if (value === null || typeof value === 'string' || typeof value === 'number' || typeof value === 'boolean') {
      lines.push({ key: currentKey, value: value === null ? '' : String(value) });
      return;
    }
    if (Array.isArray(value)) {
      value.forEach((item, idx) => recurse(item, currentKey ? `${currentKey}.${idx}` : String(idx)));
      return;
    }
    if (typeof value === 'object') {
      for (const k of Object.keys(value)) {
        recurse(value[k], currentKey ? `${currentKey}.${k}` : k);
      }
      return;
    }
  }
  recurse(obj, prefix);
  return lines;
}

function buildDetailsHtmlFromParsed(parsed) {
  const lines = flattenToLines(parsed, '');
  const parts = [];
  parts.push('<div class="details-block">');
  parts.push('<div class="details-title">Details:</div>');

  const preferredPrefixes = ['performed_by', 'item', 'category', 'image', 'title', 'subject', 'grade', 'grade_level'];
  const used = new Set();

  function pushMatching(prefix) {
    for (let i = 0; i < lines.length; i++) {
      if (used.has(i)) continue;
      const entry = lines[i];
      if (entry.key === prefix || entry.key.startsWith(prefix + '.')) {
        parts.push(`<div class="details-line"><span class="details-bullet">•</span> ${escapeHtml(entry.key)}: ${escapeHtml(entry.value)}</div>`);
        used.add(i);
      }
    }
  }

  if (lines.some(l => l.key.startsWith('performed_by'))) {
    pushMatching('performed_by');
  }
  preferredPrefixes.forEach(p => { if (p !== 'performed_by') pushMatching(p); });

  for (let i = 0; i < lines.length; i++) {
    if (used.has(i)) continue;
    parts.push(`<div class="details-line"><span class="details-bullet">•</span> ${escapeHtml(lines[i].key)}: ${escapeHtml(lines[i].value)}</div>`);
    used.add(i);
  }

  parts.push('</div>');
  return parts.join('');
}

function parseDetails(detailsRaw) {
  if (detailsRaw === null || detailsRaw === undefined) return { parsed: null, raw: '' };
  if (typeof detailsRaw === 'object') return { parsed: detailsRaw, raw: JSON.stringify(detailsRaw) };

  const trimmed = String(detailsRaw).trim();
  if (trimmed.startsWith('{') || trimmed.startsWith('[')) {
    try {
      const parsed = JSON.parse(trimmed);
      return { parsed, raw: trimmed };
    } catch {
      return { parsed: null, raw: trimmed };
    }
  }
  return { parsed: null, raw: trimmed };
}

function createRow(log) {
  let badgeClass = 'history-badge';
  let icon = '📄'; 
  const action = log.action?.toLowerCase() || '';

  if (action.includes('add')) { badgeClass += ' badge-add'; icon = '➕'; }
  else if (action.includes('edit')) { badgeClass += ' badge-edit'; icon = '📝'; }
  else if (action.includes('delete')) { badgeClass += ' badge-delete'; icon = '🗑️'; }
  else if (action.includes('login')) { badgeClass += ' badge-login'; icon = '🔑'; }

  const formattedDate = new Date(log.created_at).toLocaleString(undefined, {
    dateStyle: 'medium',
    timeStyle: 'short'
  });

  const tr = document.createElement('tr');
  // Removed the first <td> that contained log.id
  tr.innerHTML = `
    <td>${log.full_name || 'System'}</td>
    <td>
      <span class="${badgeClass}">
        <span style="margin-right: 4px;">${icon}</span> ${log.action}
      </span>
    </td>
    <td style="color: #64748b; font-size: 0.85rem;">${log.table_name}</td>
    <td>${log.record_id || '-'}</td>
    <td style="text-align: center;">
      <button class="view-details-btn" 
              data-details="${log.details_raw?.replace(/"/g, '&quot;') || 'No details'}">
        🔍 VIEW
      </button>
    </td>
    <td style="color: #64748b; font-size: 0.85rem;">${formattedDate}</td>
  `;
  return tr;
}

function attachDetailsButtonEvents() {
  document.querySelectorAll('.view-details-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const details = btn.getAttribute('data-details') || '';
      openDetailsModal(details);
    });
  });
}

function openDetailsModal(detailsRawString) {
  const { parsed, raw } = parseDetails(detailsRawString);
  modalJson.innerHTML = parsed ? buildDetailsHtmlFromParsed(parsed) : escapeHtml(raw);
  modal.style.display = 'flex';
}

function closeModal() {
  modal.style.display = 'none';
  modalJson.innerHTML = '';
}

function renderTable() {
  const start = (currentPage - 1) * logsPerPage;
  const pageLogs = allLogs.slice(start, start + logsPerPage);

  historyTableBody.innerHTML = '';
  if (pageLogs.length === 0) {
    historyTableBody.innerHTML = `<tr><td colspan="7" style="text-align:center; color:#777;">No logs found.</td></tr>`;
  } else {
    pageLogs.forEach(log => historyTableBody.appendChild(createRow(log)));
  }

  attachDetailsButtonEvents();

  const totalPages = Math.ceil(allLogs.length / logsPerPage);
  pageInfo.textContent = `Page ${currentPage} of ${totalPages || 1}`;
  prevBtn.disabled = currentPage === 1;
  nextBtn.disabled = currentPage >= totalPages;
}

function fetchHistoryLogs() {
  historyTableBody.innerHTML = `<tr><td colspan="7" style="text-align:center; color:#666;">⏳ Loading...</td></tr>`;

  const params = new URLSearchParams();
  if (searchInput.value.trim()) params.append('search', searchInput.value.trim());
  if (actionFilter.value) params.append('action', actionFilter.value);
  if (tableFilter.value) params.append('table', tableFilter.value);

  fetch('php/fetch_history_log.php?' + params.toString())
    .then(res => res.json())
    .then(data => {
      if (!data.success) throw new Error(data.error || 'Unknown backend error');
      allLogs = data.logs || [];
      currentPage = 1;
      renderTable();
    })
    .catch(err =>
      historyTableBody.innerHTML = `<tr><td colspan="7" style="text-align:center; color:red;">❌ Error loading logs (${escapeHtml(err.message)})</td></tr>`
    );
}

/* Modal close events */
modalClose.addEventListener('click', closeModal);
window.addEventListener('click', e => { if (e.target === modal) closeModal(); });
window.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

/* Pagination & search filter */
prevBtn.addEventListener('click', () => {
  if (currentPage > 1) {
    currentPage--;
    renderTable();
  }
});

nextBtn.addEventListener('click', () => {
  const totalPages = Math.ceil(allLogs.length / logsPerPage);
  if (currentPage < totalPages) {
    currentPage++;
    renderTable();
  }
});

[searchInput, actionFilter, tableFilter].forEach(el =>
  el.addEventListener('input', () => {
    clearTimeout(window.historySearchTimer);
    window.historySearchTimer = setTimeout(fetchHistoryLogs, 400);
  })
);

window.addEventListener('DOMContentLoaded', fetchHistoryLogs);

})(); // ✅ End of safe isolated script
