function updateReceiptCounter() {
  const newNumber = document.getElementById('newReceiptNumber').value;

  if (!newNumber || newNumber < 1) {
    showToast("Please enter a valid receipt number", false);
    return;
  }

  fetch('php/Admin_Control/receipt_counter.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded'
    },
    body: 'last_number=' + encodeURIComponent(newNumber)
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      showToast(`Receipt starting number set to ${data.last_number}`, true);
      document.getElementById('newReceiptNumber').value = '';
    } else {
      showToast(data.message, false);
    }
  })
  .catch(() => {
    showToast("Update failed", false);
  });
}

/* =========================
   SIMPLE TOAST FUNCTION
========================= */
function showToast(message, success = true) {
  const toast = document.getElementById('receiptToast');
  toast.textContent = message;
  toast.className = 'toast_ReceiptCounter show ' + (success ? 'success' : 'error');

  setTimeout(() => {
    toast.className = 'toast_ReceiptCounter';
  }, 3000);
}