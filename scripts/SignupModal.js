/* =========================
   MODAL CONTROL
========================= */
const signUpModal = document.getElementById("signUpModal");
const signUpForm  = document.getElementById("signup-form");
const profilePreview = document.getElementById("profilePreview");

const passwordInput = document.getElementById("psw_signup");
const confirmInput = document.getElementById("psw-repeat");
const messageDiv = document.getElementById("passwordMessage");

function openSignUpModal() {
  signUpModal.style.display = "flex";
}

function closeSignUpModal() {
  signUpModal.style.display = "none";
  signUpForm.reset();
  profilePreview.src = "images/profileIcon.jpg";
  messageDiv.innerText = ""; // clear password message
}

window.addEventListener("click", (e) => {
  if (e.target === signUpModal) closeSignUpModal();
});

/* =========================
   PROFILE PREVIEW
========================= */
document.getElementById("profileImage").addEventListener("change", function () {
  const file = this.files[0];
  if (file) {
    const reader = new FileReader();
    reader.onload = (e) => {
      profilePreview.src = e.target.result;
    };
    reader.readAsDataURL(file);
  }
});

/* =========================
   ROLE-BASED FIELD SWITCH
========================= */
document.querySelectorAll("input[name='role']").forEach(radio => {
  radio.addEventListener("change", function () {
    const extraField = document.getElementById("extraField");
    const extraLabel = document.getElementById("extraLabel");
    const extraInput = document.getElementById("extraInput");

    if (this.value === "admin" || this.value === "staff") {
      extraLabel.textContent = "Employee ID";
      extraInput.placeholder = "Enter Employee ID";
      extraField.style.display = "block";
    } else {
      extraField.style.display = "none";
    }
  });
});

/* =========================
   LIMIT INPUT LENGTH
========================= */
function limitInput(el) {
  if (el.value.length > 10) el.value = el.value.slice(0, 10);
}

/* =========================
   PASSWORD VALIDATION
========================= */
function validatePassword() {
  const password = passwordInput.value;
  const confirmPassword = confirmInput.value;

  const hasUpper = /[A-Z]/.test(password);
  const hasLower = /[a-z]/.test(password);
  const hasNumber = /[0-9]/.test(password);
  const minLength = password.length >= 8;

  // 🚨 STRICT: Must pass ALL strength rules
  if (!minLength || !hasUpper || !hasLower || !hasNumber) {
    messageDiv.style.color = "red";
    messageDiv.innerText =
      "Password must be at least 8 characters and include uppercase, lowercase, and a number.";
    return false;
  }

  // 🚨 Only check match AFTER strength is valid
  if (password !== confirmPassword) {
    messageDiv.style.color = "red";
    messageDiv.innerText = "Passwords do not match.";
    return false;
  }

  // ✅ If both strong and matching
  messageDiv.style.color = "green";
  messageDiv.innerText = "Strong password ✔ Passwords match ✔";
  return true;
}

/* Live validation */
passwordInput.addEventListener("input", validatePassword);
confirmInput.addEventListener("input", validatePassword);

/* =========================
   AJAX FORM SUBMISSION
========================= */
signUpForm.addEventListener("submit", function (e) {
  e.preventDefault();

  const role = document.querySelector("input[name='role']:checked")?.value || "";

  if (!role) {
    alert("Please select a role.");
    return;
  }

  // 🔒 Password validation before submit
  if (!validatePassword()) {
    alert("Please fix password errors before submitting.");
    return;
  }

  const formData = new FormData();
  formData.append("username", document.getElementById("username_signup").value);
  formData.append("role", role);
  formData.append("id_number", document.getElementById("extraInput").value);
  formData.append("password", passwordInput.value);

  const profileFile = document.getElementById("profileImage").files[0];
  if (profileFile) formData.append("profile_image", profileFile);

  fetch("php/signup.php", {
    method: "POST",
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    if (data.status === "success") {
      alert(data.message);
      closeSignUpModal();

      if (typeof window.refreshUserList === "function") {
        window.refreshUserList();
      }
    } else {
      alert("Error: " + (data.message || "Something went wrong"));
    }
  })
  .catch(err => {
    console.error("AJAX Error:", err);
    alert("Error: " + err.message);
  });
});

/* =========================
   INIT FUNCTIONS
========================= */
function initSignUpScript() {
  console.log("✅ Sign-Up script initialized.");
}

function initInventoryScript() {
  const inventoryTab = document.getElementById('Inventory');
  if (!inventoryTab || inventoryTab.style.display === 'none') return;
  console.log("✅ Inventory script initialized.");
}

/* =========================
   TAB SWITCHING LOGIC
========================= */
function openTab(evt, tabName) {
  const tabcontent = document.getElementsByClassName("tabcontent");
  for (let i = 0; i < tabcontent.length; i++) {
    tabcontent[i].style.display = "none";
  }

  const tablinks = document.getElementsByClassName("tablinks");
  for (let i = 0; i < tablinks.length; i++) {
    tablinks[i].className = tablinks[i].className.replace(" active", "");
  }

  document.getElementById(tabName).style.display = "block";
  evt.currentTarget.className += " active";

  if (tabName === 'Staff') initSignUpScript();
  if (tabName === 'Inventory') initInventoryScript();
}

/* =========================
   DEFAULT TAB ON LOAD
========================= */
document.addEventListener("DOMContentLoaded", () => {
  const allTabs = document.querySelectorAll(".tabcontent");
  allTabs.forEach(tab => tab.style.display = "none");

  const defaultBtn = document.querySelector(".tablinks[onclick*='Staff']");
  if (defaultBtn) {
    defaultBtn.click();
    initSignUpScript();
  }
});