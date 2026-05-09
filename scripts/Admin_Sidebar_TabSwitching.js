let lastAllowedTab = null;

/* ======================
   ACCESS CONTROL
====================== */
function canAccessTab(tab) {
  if (!tab) return false;

  const allowedRoles = tab.dataset.roles
    ? tab.dataset.roles.split(',').map(r => r.trim())
    : [];

  const requiredPermission = tab.dataset.requiresPermission || null;

  // Role restriction
  if (allowedRoles.length && !allowedRoles.includes(USER_ROLE)) {
    return false;
  }

  // Inventory permission check
  if (requiredPermission === 'inventory') {
    // Admin & Dean ALWAYS allowed
    if (USER_ROLE === 'admin' || USER_ROLE === 'dean') {
      return true;
    }

    // Staff / Working Student need permission
    return Number(CAN_ACCESS_INVENTORY) === 1;
  }

  return true;
}


/* ======================
   OPEN TAB
====================== */
function openTab(evt, tabName) {
  evt?.preventDefault();

  const tabButton = evt?.currentTarget;
  if (!tabButton || !canAccessTab(tabButton)) {
    redirectToLastAllowedTab();
    return;
  }

  // Hide all tab contents
  document.querySelectorAll(".tabcontent").forEach(tab => {
    tab.style.display = "none";
  });

  // Remove active state
  document.querySelectorAll(".tablinks").forEach(btn => {
    btn.classList.remove("active");
  });

  // Show selected tab
  const tabContent = document.getElementById(tabName);
  if (!tabContent) return;

  tabContent.style.display = "block";
  tabButton.classList.add("active");

  // Save last allowed tab
  lastAllowedTab = tabButton;
  localStorage.setItem("lastAllowedTab", tabName);
  // also reflect in URL hash so refresh/returning works reliably
  if (history.replaceState) {
    history.replaceState(null, '', '#' + tabName);
  } else {
    location.hash = tabName;
  }
}

/* ======================
   REDIRECT FALLBACK
====================== */
function redirectToLastAllowedTab() {
  // Try last known allowed tab
  if (lastAllowedTab && canAccessTab(lastAllowedTab)) {
    lastAllowedTab.click();
    return;
  }

  // Try saved tab from localStorage
  const savedTabName = localStorage.getItem("lastAllowedTab");
  if (savedTabName) {
    const savedBtn = document.querySelector(
      `.tablinks[data-tab="${savedTabName}"]:not(.disabled)`
    );
    if (savedBtn && canAccessTab(savedBtn)) {
      savedBtn.click();
      return;
    }
  }

  // Final fallback: first allowed tab
  const firstAllowed = [...document.querySelectorAll(".tablinks")]
    .find(tab => canAccessTab(tab));

  if (firstAllowed) {
    firstAllowed.click();
  }
}

/* ======================
   INITIALIZE
====================== */
document.addEventListener("DOMContentLoaded", () => {
  const tabs = document.querySelectorAll(".tablinks");

  tabs.forEach(tab => {
    const tabName = tab.dataset.tab;

    if (!canAccessTab(tab)) {
      tab.style.display = 'none';
      tab.classList.add("disabled");
      tab.setAttribute("aria-disabled", "true");
      tab.style.opacity = "0.45";
      tab.title = "You don’t have permission to access this section";
    } else {
      tab.addEventListener("click", e => openTab(e, tabName));
    }
  });

  // 🔥 STEP 1: look for hash (preferred) or query param
  let requestedTab = null;
  if (location.hash) {
    requestedTab = location.hash.slice(1);
  }
  if (!requestedTab) {
    const urlParams = new URLSearchParams(window.location.search);
    requestedTab = urlParams.get("tab");
  }

  if (requestedTab) {
    const targetBtn = document.querySelector(
      `.tablinks[data-tab="${requestedTab}"]`
    );

    if (targetBtn && canAccessTab(targetBtn)) {
      targetBtn.click();
      return;
    }
  }

  // 🔥 STEP 2: Restore last saved tab
  const savedTabName = localStorage.getItem("lastAllowedTab");

  if (savedTabName) {
    const savedBtn = document.querySelector(
      `.tablinks[data-tab="${savedTabName}"]`
    );

    if (savedBtn && canAccessTab(savedBtn)) {
      savedBtn.click();
      return;
    }
  }

  // 🔥 STEP 3: Default to first allowed tab
  const firstAllowed = [...document.querySelectorAll(".tablinks")]
    .find(tab => canAccessTab(tab));

  if (firstAllowed) {
    firstAllowed.click();
  }
});