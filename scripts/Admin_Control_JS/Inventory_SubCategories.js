// Namespaced internal state to avoid global conflicts with other scripts
let AC_currentSubCategoryId = null;
let AC_allGradeLevels = [];
let AC_allAssignedGrades = [];
let AC_gradeMode = 'main-only'; // 'main-only' or 'with-subs'

const presetToggleEl = document.getElementById('ACPresetToggle');
if (presetToggleEl) presetToggleEl.disabled = true;

function ACInventoryOpenModal() {
    document.getElementById('ACInventoryModal').style.display = 'flex';
    AC_loadGradeLevels();
    AC_loadSubCategories();
}

function ACInventoryCloseModal() {
    document.getElementById('ACInventoryModal').style.display = 'none';
    const presetToggleEl = document.getElementById('ACPresetToggle');
    if (presetToggleEl) presetToggleEl.disabled = true;
}

// ==========================
// SHOW ALERT MESSAGE
// ==========================
function showAlert(message, type = 'success', panelId = 'ACAlertRight') {
    const alertDiv = document.getElementById(panelId);
    const alertClass = type === 'success' ? 'success' : 'error';
    alertDiv.innerHTML = `<div class="alert ${alertClass}">${message}</div>`;
    setTimeout(() => { alertDiv.innerHTML = ''; }, 4000);
}

// ==========================
// VALIDATE GRADE SELECTION
// ==========================
function validateGradeSelection() {
    // No UI, always valid
    return true;
}

// ==========================
// TOGGLE Preset
// ==========================
function togglePreset() {
    if (!AC_currentSubCategoryId) {
    showAlert('Select a sub-category first', 'error', 'ACAlertRight');

    const presetToggleEl = document.getElementById('ACPresetToggle');
    if (presetToggleEl) {
        presetToggleEl.checked = false;
        presetToggleEl.disabled = true; // ← disable it here
    }

    return;
}


    const isPreset = document.getElementById('ACPresetToggle').checked ? 1 : 0;
    const formData = new FormData();
    formData.append('action', 'set_preset');
    formData.append('sub_category_id', AC_currentSubCategoryId);
    formData.append('is_preset', isPreset);

    fetch('php/admin_inventory_management.php', { method: 'POST', body: formData })
      .then(res => res.json())
      .then(data => {
        if (data.status === 'success') {
          showAlert('Preset updated', 'success', 'ACAlertRight');
          // update DOM element
          const el = document.querySelector(`[data-id="${currentSubCategoryId}"]`);
          if (el) {
            el.dataset.isPreset = isPreset ? '1' : '0';
            const nameDiv = el.querySelector('.AC-Inventory-item-name');
            const actionsDiv = el.querySelector('.AC-Inventory-actions');

            // Update badge
            if (isPreset) {
              if (!nameDiv.querySelector('.AC-Inventory-preset')) {
                nameDiv.insertAdjacentHTML('beforeend', ' <span class="AC-Inventory-preset">PRESET</span>');
              }
              // remove delete button if present
              const delBtn = actionsDiv.querySelector('.AC-Inventory-delete');
              if (delBtn) delBtn.remove();
            } else {
              const badge = nameDiv.querySelector('.AC-Inventory-preset');
              if (badge) badge.remove();
              // ensure delete button exists
              if (!actionsDiv.querySelector('.AC-Inventory-delete')) {
                actionsDiv.insertAdjacentHTML('beforeend', `<button class="AC-Inventory-btn AC-Inventory-delete" onclick="deleteSubCategory(event, ${currentSubCategoryId})">Delete</button>`);
              }
            }
          }
        } else {
          showAlert(data.message || 'Failed to update preset', 'error', 'ACAlertRight');
          // revert checkbox
          document.getElementById('ACPresetToggle').checked = !isPreset;
        }
      })
      .catch(() => {
        showAlert('Network error while updating preset', 'error', 'ACAlertRight');
        document.getElementById('ACPresetToggle').checked = !isPreset;
      });
}


// ==========================
// TOGGLE GRADE MODE
// ==========================
function toggleGradeMode() {
    AC_gradeMode = document.getElementById('ACGradeModeToggle').checked ? 'with-subs' : 'main-only';
}

// ==========================
// LOAD GRADE LEVELS (once)
// ==========================
function AC_loadGradeLevels() {
    fetch('php/admin_inventory_management.php?action=fetch_grades')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                AC_allGradeLevels = data.grade_levels;
            } else {
                console.error('Error loading grade levels:', data.message);
            }
        })
        .catch(err => console.error('Fetch error:', err));
}

// ==========================
// LOAD SUB-CATEGORIES
// ==========================
function AC_loadSubCategories() {
    const categoryEl = document.getElementById('ACCategorySelect');
    const category = categoryEl ? categoryEl.value : '';

    const url = 'php/admin_inventory_management.php?action=fetch_sub_categories&category=' + encodeURIComponent(category);
    console.log('AC_loadSubCategories - url:', url, 'category:', category);

    fetch(url, { method: 'GET' })
        .then(res => {
            console.log('AC_loadSubCategories - response status:', res.status, res.statusText);
            return res.text();
        })
        .then(text => {
            console.log('AC_loadSubCategories - response text:', text);
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error('AC_loadSubCategories - invalid JSON from server:', e);
                showAlert('Server returned invalid response. Check PHP error log.', 'error', 'ACAlertLeft');
                return;
            }

            if (data.status !== 'success') {
                showAlert('Error loading sub-categories: ' + (data.message || 'Unknown'), 'error', 'ACAlertLeft');
                return;
            }

            const subCategoryList = document.getElementById('ACSubCategoryList');
            subCategoryList.innerHTML = '';
            AC_allAssignedGrades = data.assigned || [];

            if (!Array.isArray(data.sub_categories) || data.sub_categories.length === 0) {
                subCategoryList.innerHTML = '<p style="color: #999; padding: 10px;">No sub-categories found</p>';
                return;
            }

            data.sub_categories.forEach(sub => {
                const div = document.createElement('div');
                div.className = 'AC-Inventory-item';
                div.dataset.id = sub.id;
                div.dataset.name = sub.name;
                div.dataset.isPreset = sub.is_preset ? '1' : '0';
                div.innerHTML = `
                    <div class="AC-Inventory-item-name">
                        ${sub.name} ${sub.is_preset ? '<span class="AC-Inventory-preset">PRESET</span>' : ''}
                    </div>
                    <div class="AC-Inventory-actions">
                        <button class="AC-Inventory-btn AC-Inventory-edit" onclick="editSubCategory(event, ${sub.id})">Edit</button>
                        ${!sub.is_preset ? `<button class="AC-Inventory-btn AC-Inventory-delete" onclick="deleteSubCategory(event, ${sub.id})">Delete</button>` : ''}
                    </div>
                `;
                div.addEventListener('click', (e) => {
                    if (e.target.tagName !== 'BUTTON') {
                        selectSubCategory(sub.id, sub.name);
                    }
                });
                subCategoryList.appendChild(div);
            });
        })
        .catch(err => {
            console.error('AC_loadSubCategories - fetch error:', err);
            showAlert('Error: ' + err.message, 'error', 'ACAlertLeft');
        });
}

// ==========================
// SELECT SUB-CATEGORY
// ==========================
function selectSubCategory(id, name) {
    AC_currentSubCategoryId = id;
    document.getElementById('ACEditingName').textContent = name;
    

    // Update active styling
    document.querySelectorAll('.AC-Inventory-item').forEach(el => el.classList.remove('active'));
    const el = document.querySelector(`[data-id="${id}"]`);
    if (el) el.classList.add('active');

    // Set preset toggle based on data attribute
        const presetToggle = document.getElementById('ACPresetToggle');
        if (presetToggle) {
            presetToggle.disabled = false;
            presetToggle.checked = el && el.dataset.isPreset === '1';
        }

    // Set grade mode toggle based on assigned grades
    const gradeToggle = document.getElementById('ACGradeModeToggle');
    if (gradeToggle) {
        // Get assigned grades for this sub-category
        const assignedForThis = AC_allAssignedGrades.filter(ag => ag.sub_category_id == id).map(ag => ag.grade_level_id);
        
        // Check if only main grades (1-5) are assigned
        const mainGrades = [1, 2, 3, 4, 5];
        const isMainOnly = assignedForThis.length > 0 && assignedForThis.every(gid => mainGrades.includes(gid)) && assignedForThis.length <= mainGrades.length;
        
        AC_gradeMode = isMainOnly ? 'main-only' : 'with-subs';
        gradeToggle.checked = AC_gradeMode === 'with-subs';
    }
}

// ==========================
// ADD SUB-CATEGORY
// ==========================
function addSubCategory() {
    const name = document.getElementById('ACNewSubCategory').value.trim();
    const parent = document.getElementById('ACCategorySelect').value;

    if (!name) {
        showAlert('Please enter a sub-category name', 'error', 'ACAlertLeft');
        return;
    }

    const formData = new FormData();
    formData.append('action', 'add_sub_category');
    formData.append('name', name);
    formData.append('parent_category', parent);

    fetch('php/admin_inventory_management.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                showAlert('✅ Sub-category added successfully!', 'success', 'ACAlertLeft');
                document.getElementById('ACNewSubCategory').value = '';
                AC_loadSubCategories();
            } else {
                showAlert('❌ ' + data.message, 'error', 'ACAlertLeft');
            }
        })
        .catch(err => {
            console.error('Error:', err);
            showAlert('Error: ' + err.message, 'error', 'ACAlertLeft');
        });
}

// ==========================
// EDIT SUB-CATEGORY
// ==========================
function editSubCategory(event, id) {
    event.stopPropagation();
    const newName = prompt('Enter new name:');
    if (!newName || newName.trim() === '') return;

    const formData = new FormData();
    formData.append('action', 'edit_sub_category');
    formData.append('id', id);
    formData.append('name', newName.trim());

    fetch('php/admin_inventory_management.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                showAlert('✅ Sub-category updated!', 'success', 'ACAlertLeft');
                AC_loadSubCategories();
            } else {
                showAlert('❌ ' + data.message, 'error', 'ACAlertLeft');
            }
        })
        .catch(err => {
            console.error('Error:', err);
            showAlert('Error: ' + err.message, 'error', 'ACAlertLeft');
        });
}

// ==========================
// DELETE SUB-CATEGORY
// ==========================
function deleteSubCategory(event, id) {
    event.stopPropagation();
    if (!confirm('Are you sure you want to delete this sub-category?')) return;

    const formData = new FormData();
    formData.append('action', 'delete_sub_category');
    formData.append('id', id);

    fetch('php/admin_inventory_management.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                showAlert('✅ Sub-category deleted!', 'success', 'ACAlertLeft');
                if (AC_currentSubCategoryId === id) {
                    AC_currentSubCategoryId = null;
                    document.getElementById('ACEditingName').textContent = 'None';
                }
                AC_loadSubCategories();
            } else {
                showAlert('❌ ' + data.message, 'error', 'ACAlertLeft');
            }
        })
        .catch(err => {
            console.error('Error:', err);
            showAlert('Error: ' + err.message, 'error', 'ACAlertLeft');
        });
}

// ==========================
// SAVE GRADE LEVELS
// ==========================
function saveGrades() {
    if (!AC_currentSubCategoryId) {
        showAlert('Please select a sub-category first', 'error', 'ACAlertRight');
        return;
    }

    let gradeIds = [];
    if (gradeMode === 'main-only') {
        gradeIds = [1, 2, 3, 4, 5]; // All main grades
    } else {
        // All grades 1-22
        for (let i = 1; i <= 22; i++) {
            gradeIds.push(i);
        }
    }

    const formData = new FormData();
    formData.append('action', 'update_grades');
    formData.append('sub_category_id', AC_currentSubCategoryId);
    gradeIds.forEach(gid => formData.append('grade_level_ids[]', gid));

    fetch('php/admin_inventory_management.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                showAlert('✅ Grades updated successfully!', 'success', 'ACAlertRight');
                AC_loadSubCategories();
            } else {
                showAlert('❌ ' + data.message, 'error', 'ACAlertRight');
            }
        })
        .catch(err => {
            console.error('Error:', err);
            showAlert('Error: ' + err.message, 'error', 'ACAlertRight');
        });
}