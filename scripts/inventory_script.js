// ===========================
// Edit Item Image Preview Handler (Global)
// ===========================
// Dynamic Variant Image Preview Handler (Global)
// ===========================
function previewDynamicVariantImage(event, variantId) {
  const input = event.target;
  const preview = document.getElementById(`preview_${variantId}`);
  const content = document.getElementById(`content_${variantId}`);

  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = function(e) {
      if (preview) {
        preview.src = e.target.result;
        preview.style.display = 'block'; // Show the image
      }
      if (content) {
        content.style.display = 'none'; // Hide SVG and text
      }
    };
    reader.readAsDataURL(input.files[0]);
  } else {
    // Reset if no file is chosen
    if (preview) preview.style.display = 'none';
    if (content) content.style.display = 'flex';
  }
}

// ===========================
// Book Edit Image Preview Handler (Global)
// ===========================
function previewBookImage(event) {
  const input = event.target;
  const preview = document.getElementById('bookEditImagePreview');
  const content = document.getElementById('bookEditContent');

  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = function(e) {
      if (preview) {
        preview.src = e.target.result;
        preview.style.display = 'block'; // Show the image
      }
      if (content) {
        content.style.display = 'none'; // COMPLETELY HIDE the camera/text
      }
    };
    reader.onerror = function() {
      console.error("Error reading file");
    };
    reader.readAsDataURL(input.files[0]);
  } else {
    // Reset if no file is chosen
    if (preview) preview.style.display = 'none';
    if (content) content.style.display = 'flex';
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
        preview.style.display = 'block'; // Show the new image
      }
      if (content) {
        content.style.display = 'none'; // Hide the SVG and instructions
      }
    };
    reader.readAsDataURL(input.files[0]);
  } else {
    // Optional: Reset if no file is chosen
    if (preview) preview.style.display = 'none';
    if (content) content.style.display = 'flex';
  }
}
// Ensure Add Item button opens the modal
document.addEventListener('DOMContentLoaded', function() {
  var addItemBtn = document.getElementById('addItemBtn');
  if (addItemBtn) {
    addItemBtn.addEventListener('click', openAddItemModal);
  }

});
// Helper function to convert grade value to database format (e.g., "grade-1" → "1", "kindergarten" → "Kindergarten")
function convertGradeForDatabase(gradeValue) {
  if (!gradeValue) return '';
  
  if (gradeValue === 'kindergarten') return 'Kindergarten';
  
  if (gradeValue.startsWith('grade-')) {
    return gradeValue.replace('grade-', '');
  }
  
  // Normalize college codes (canonical: college-1 .. college-4).
  // Also accept legacy variants like '1st-year-college'.
  if (gradeValue.includes('college')) {
    const m = String(gradeValue).toLowerCase();
    if (m === 'college-1' || m === '1st-year-college') return '1st Year College';
    if (m === 'college-2' || m === '2nd-year-college') return '2nd Year College';
    if (m === 'college-3' || m === '3rd-year-college') return '3rd Year College';
    if (m === 'college-4' || m === '4th-year-college') return '4th Year College';
  }
  
  return gradeValue;
}

// ------------------------------------------------------------------
// CATEGORY HELPERS
// ------------------------------------------------------------------
// Convert various category representations (string name, numeric id, or
// inventory item object) into boolean flags. This lets the UI logic
// transition away from hardcoded text values like "book" / "uniform" and
// rely on the numeric `category_id` that the backend now requires.
function isBookCategory(input) {
  if (input == null) return false;
  if (typeof input === 'string') return input.toLowerCase() === 'book';
  if (typeof input === 'number') return input === 4;
  if (typeof input === 'object') {
    if (input.category_id !== undefined && input.category_id !== null) {
      return input.category_id === 4;
    }
    if (input.category !== undefined && input.category !== null) {
      return String(input.category).toLowerCase() === 'book';
    }
  }
  return false;
}

function isUniformCategory(input) {
  if (input == null) return false;
  if (typeof input === 'string') return input.toLowerCase() === 'uniform';
  if (typeof input === 'number') return input === 3;
  if (typeof input === 'object') {
    if (input.category_id !== undefined && input.category_id !== null) {
      return input.category_id === 3;
    }
    if (input.category !== undefined && input.category !== null) {
      return String(input.category).toLowerCase() === 'uniform';
    }
  }
  return false;
}

function normalizeVariantCategoryIdentifier(input) {
  if (input == null) return null;
  if (typeof input === 'object') {
    if (input.category_id !== undefined && input.category_id !== null) {
      return parseInt(input.category_id, 10);
    }
    if (input.category !== undefined && input.category !== null) {
      return String(input.category).trim().toLowerCase();
    }
    return null;
  }
  if (typeof input === 'string') {
    const normalized = input.trim().toLowerCase();
    return /^\d+$/.test(normalized) ? parseInt(normalized, 10) : normalized;
  }
  if (typeof input === 'number') {
    return input;
  }
  return null;
}

const VARIANT_LABELS_BY_CATEGORY_ID = {
  1: 'Types',
  2: 'Types',
  3: 'Types & Sizes',
  4: 'Books',
  5: 'Types'
};

const VARIANT_FIELD_LABELS_BY_CATEGORY_ID = {
  1: 'Type',
  2: 'Type',
  3: 'Type / Size',
  4: 'Book Title',
  5: 'Type'
};

function getVariantLabelByCategoryId(categoryId) {
  const normalized = normalizeVariantCategoryIdentifier(categoryId);
  if (typeof normalized === 'number') {
    return VARIANT_LABELS_BY_CATEGORY_ID[normalized] || 'Variants';
  }

  if (typeof normalized === 'string') {
    if (normalized === 'book') return VARIANT_LABELS_BY_CATEGORY_ID[4];
    if (normalized === 'uniform') return VARIANT_LABELS_BY_CATEGORY_ID[3];
    if (['misc', 'miscellaneous', 'school supplies', 'school accessories', 'accessories', 'supplies'].includes(normalized)) {
      return 'Types';
    }
  }

  return 'Variants';
}

function getVariantFieldLabelByCategoryId(categoryId) {
  const normalized = normalizeVariantCategoryIdentifier(categoryId);
  if (typeof normalized === 'number') {
    return VARIANT_FIELD_LABELS_BY_CATEGORY_ID[normalized] || 'Variant Name';
  }

  if (typeof normalized === 'string') {
    if (normalized === 'book') return VARIANT_FIELD_LABELS_BY_CATEGORY_ID[4];
    if (normalized === 'uniform') return VARIANT_FIELD_LABELS_BY_CATEGORY_ID[3];
    if (['misc', 'miscellaneous', 'school supplies', 'school accessories', 'accessories', 'supplies'].includes(normalized)) {
      return 'Type';
    }
  }

  return 'Variant Name';
}

function getVariantModalTitleByCategoryId(categoryId, itemName = '') {
  const label = getVariantLabelByCategoryId(categoryId);
  return itemName ? `${itemName} - ${label}` : `Add ${label}`;
}


// --- Save new variants from Add Variant Modal ---
async function saveNewVariants() {
  try {
    const formData = new FormData();
    const inventoryId = document.getElementById('editItemId')?.value;

    if (!inventoryId) {
      alert('❗ Invalid inventory item.');
      return;
    }

    formData.append('inventory_id', inventoryId);

    // 🔒 Always resolve parent item safely
    const item = inventoryData.find(i => i.id == inventoryId) || {};

    // ✅ ALWAYS send required fields
    const category = item.category || 'misc';
    formData.append('category', category);
    // also pass numeric id when available for new-variant operations
    if (item.category_id) {
      formData.append('category_id', item.category_id);
    }

    // helpers for branching
    const isBookItem = isBookCategory(item);
    const isUniformItem = isUniformCategory(item);

    const itemName = item.title || item.item || '';
    formData.append('item', itemName);

    const gradeLevel = Array.isArray(item.grade_level)
      ? item.grade_level.join(',')
      : (item.grade_level || '');
    formData.append('grade_level', gradeLevel);

    const variants = [];
    const variantCards = document.querySelectorAll(
      '#addVariantFields .inventory-variant-card'
    );

    /* ===============================
       BOOK HANDLING
    =============================== */
    if (isBookItem) {
      const bookTitle =
        item.title ||
        item.item ||
        document.getElementById('bookTitleInput')?.value?.trim() ||
        '';

      const bookSubject =
        variantCards[0]?.querySelector('.inventory-variant-subject')?.value?.trim() ||
        item.subject ||
        '';

      formData.append('book_title', bookTitle);
      formData.append('book_subject', bookSubject);
    }
    
    // ensure `variants` array entries send subject as the variant value for books
    variants.forEach(v => {
      if (isBookItem && v.subject) {
        v.variant = v.subject;
      }
    });
    /* ===============================
       VARIANT LOOP
    =============================== */
    variantCards.forEach((card, idx) => {
      const variantName =
        card.querySelector('.inventory-variant-name')?.value?.trim() ||
        `Variant ${idx + 1}`;

      const variantQty = parseInt(
        card.querySelector('.inventory-modal-variant-stock')?.value || '0',
        10
      ) || 0;

      const variantPrice = parseFloat(
        card.querySelector('.inventory-modal-variant-price')?.value || '0'
      ) || 0.0;

      const imageInput = card.querySelector(
        '.inventory-variant-image-input, .inventory-variant-image, input[type=file]'
      );
      const imageFile = imageInput?.files?.[0] || null;

      if (isBookItem) {
        const subject =
          card.querySelector('.inventory-variant-subject')?.value?.trim() || '';

        // send subject as the variant field so the server can write it
        variants.push({
          variant: subject,
          title: variantName,
          qty: variantQty,
          price: variantPrice,
          subject
        });

      } else {
        let gender =
          card.querySelector('.inventory-variant-gender')?.value || 'Male';
        if (!['Male', 'Female', 'Unisex'].includes(gender)) {
          gender = 'Male';
        }

        variants.push({
          variant: variantName,
          title: variantName,
          qty: variantQty,
          price: variantPrice,
          gender
        });
      }

      // ✅ Append image ONLY if it exists
      if (imageFile) {
        formData.append('variant_images[]', imageFile);
      }
    });

    formData.append('variants', JSON.stringify(variants));

    console.log('Submitting variants:', variants);

    /* ===============================
       SUBMIT TO BACKEND
    =============================== */
    const response = await fetch('php/add_inventory.php', {
      method: 'POST',
      body: formData
    });

    const result = await response.json();

    if (result?.status === 'success') {
      alert('✅ Variants added successfully!');
      closeAddVariantModal();
      closeVariantModal();
      await fetchInventory();
      renderInventory(currentPage);
    } else {
      console.error('❗ Server error:', result);
      alert(`❗ Error: ${result?.message || 'Unknown error'}`);
    }

  } catch (err) {
    console.error('❗ JS / Fetch error:', err);
    alert('❗ Unexpected error occurred while saving variants.');
  }
}




// ======================
// GLOBAL VARIABLES
// ======================
let inventoryData = [];
let categoriesList = []; // cache of {id,name} for dropdowns and lookups
let selectedLevel = "pre-elem";
let currentPage = 0;
// Number of rows to show per page; change to 10 (or any value) to adjust
const perPage = 5;

let editingItem = null;
let editingVariantIndex = null;
let newImageData = null;
/* ---------- FETCH INVENTORY ---------- */
// Fetch inventory from PHP backend

// ========================
// ADVANCED SEARCH TRACKING
// ========================
let searchMatchesCache = [];     // All items matching current search
let currentSearchMatchIndex = 0; // Track which match we're on
let lastSearchQuery = '';        // Track last search query

/**
 * ✅ Fuzzy matching algorithm
 * Returns similarity score (0-1) between two strings
 * Higher score = more similar
 */

function fuzzyMatch(query, text) {
  const q = query.toLowerCase();
  const t = text.toLowerCase();
  
  // Exact match gets highest score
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
  
  // Only return if query is at least 50% matched
  const matchPercentage = queryIndex / q.length;
  if (matchPercentage < 0.5) return 0;
  
  // Score based on how many characters matched and their position
  const positionBonus = (score / q.length) * (queryIndex / t.length);
  return Math.min(positionBonus, 0.9);
}

// === TAG & KEYWORD HELPERS ===
const MIN_WORD_LENGTH = 2;
function isPureNumber(word) { return /^[0-9]+$/.test(word); }
function isValidYear(word) { return /^[0-9]{4}$/.test(word); }
function isValidTag(word) { 
  if (isPureNumber(word)) return isValidYear(word); 
  return (word || '').length >= MIN_WORD_LENGTH;
}
function naturalSort(a, b) { return a.localeCompare(b, undefined, { numeric: true, sensitivity: 'base' }); }
function generateTags(itemName) {
  const normalized = String(itemName || '').replace(/[_\-\+]+/g, ' ');
  const words = normalized.split(/\s+/).filter(w => w.trim() !== '');
  const tags = new Set();
  words.forEach(w => {
    const u = w.toUpperCase();
    if (isValidTag(u)) tags.add(u);
  });
  return Array.from(tags);
}

/**
 * Return the lowercase category name for a select or input.
 * Accepts an element or an element id string.
 */
function getCategoryName(elOrId) {
  const el = typeof elOrId === 'string' ? document.getElementById(elOrId) : elOrId;
  if (!el) return '';
  if (el.tagName === 'SELECT') {
    return (el.selectedOptions[0]?.text || '').toLowerCase();
  }
  return (el.value || '').toLowerCase();
}

function updateKeywordDropdown() {
  const dd = document.getElementById('keywordFilter');
  if (!dd) return;
  const categoryVal = (document.getElementById('categoryFilter')?.value || 'ALL');
  const categoryId = categoryVal === 'ALL' ? null : parseInt(categoryVal);
  dd.innerHTML = '';
  dd.appendChild(new Option('All Keywords', 'ALL'));
  
  let items = inventoryData.filter(i => i.grade_levels && i.grade_levels.includes(selectedLevel));
  if (categoryId !== null) items = items.filter(i => i.category_id === categoryId);
  
  const counts = {};
  items.forEach(it => generateTags(it.item || '').forEach(t => counts[t] = (counts[t] || 0) + 1));
  
  const unique = new Set(Object.keys(counts).filter(t => counts[t] === 1));
  Object.keys(counts).filter(t => !unique.has(t)).sort(naturalSort).forEach(t => dd.appendChild(new Option(t, t)));
  
  const hasAllUnique = items.some(it => {
    const tags = generateTags(it.item || '');
    return tags.length && tags.every(t => counts[t] === 1);
  });
  if (hasAllUnique) dd.appendChild(new Option('Uncommon', 'UNCOMMON'));
}

// ------------------------------------------------------------------
// VARIANT-MODAL KEYWORD HELPERS
// ------------------------------------------------------------------
// These functions operate solely on the currently-open variant modal
// to prevent any namespace or behavior conflicts with the main
// inventory keyword logic.

function updateVariantKeywordDropdown() {
  const dd = document.getElementById('variantKeywordFilter');
  if (!dd) {
    console.warn('updateVariantKeywordDropdown: #variantKeywordFilter not found in DOM!');
    return;
  }
  
  console.log('updateVariantKeywordDropdown: Starting (editingItem id:', editingItem?.id, ', selectedVariantGender:', selectedVariantGender, ')');
  
  // gather raw variant names from the loaded editingItem (fallback safe)
  const variantsRaw = (editingItem && editingItem.variants) ? editingItem.variants : [];
  const variants = Array.isArray(variantsRaw) ? variantsRaw : [];
  
  console.log('updateVariantKeywordDropdown: variants array:', variants);

  dd.innerHTML = '';
  dd.appendChild(new Option('All Keywords', 'ALL'));
  dd.style.minWidth = dd.style.minWidth || '180px';
  dd.style.padding = dd.style.padding || '6px 8px';
  dd.title = 'Filter variants by keyword';

  // List of keywords to exclude (from category keywords)
  const excludeKeywords = new Set(
    Object.keys(VARIANT_KEYWORD_CATEGORIES).map(k => k.toUpperCase())
  );
  console.log('updateVariantKeywordDropdown: Excluding category keywords:', Array.from(excludeKeywords));

  // Filter variants based on the currently selected tab
  let filteredVariants = variants;
  const isKeywordTab = selectedVariantGender && (selectedVariantGender === 'Shirts' || selectedVariantGender === 'Pants');
  
  if (isKeywordTab) {
    // Filter to variants matching the keyword category tab
    filteredVariants = variants.filter(v => {
      const category = getVariantKeywordCategory(v.variant || v.name || v.title || '');
      return category === selectedVariantGender;
    });
    console.log(`updateVariantKeywordDropdown: Filtered to ${filteredVariants.length} variants matching "${selectedVariantGender}" keyword tab`);
  } else if (selectedVariantGender && selectedVariantGender !== 'All') {
    // Filter to variants matching the gender tab
    filteredVariants = variants.filter(v => (v.gender || 'Unisex').toLowerCase() === selectedVariantGender.toLowerCase());
    console.log(`updateVariantKeywordDropdown: Filtered to ${filteredVariants.length} variants matching "${selectedVariantGender}" gender tab`);
  }

  const counts = {};
  filteredVariants.forEach((v, idx) => {
    const name = (v.variant || v.name || v.title || '').toString();
    console.log(`  Variant[${idx}]: raw name = "${name}" (variant=${v.variant}, name=${v.name}, title=${v.title})`);
    if (!name) {
      console.log(`  → Skipped (empty name)`);
      return;
    }
    // split into words and count each valid tag
    const normalized = name.replace(/[_\-\+]+/g, ' ');
    const words = normalized.split(/\s+/).filter(w => w.trim() !== '');
    console.log(`  → Normalized: "${normalized}", words: [${words.join(', ')}]`);
    words.forEach(w => {
      const t = w.toUpperCase();
      const valid = isValidTag(t);
      console.log(`    - "${w}" → "${t}" (valid=${valid}, excluded=${excludeKeywords.has(t)})`);
      // Skip if it's a category keyword or not valid
      if (valid && !excludeKeywords.has(t)) {
        counts[t] = (counts[t] || 0) + 1;
      }
    });
  });

  console.log('updateVariantKeywordDropdown: Final counts (after exclusion):', counts);

  // append all tags (sorted) so dropdown always shows meaningful keywords
  const tags = Object.keys(counts).sort(naturalSort);
  console.log('updateVariantKeywordDropdown: Sorted tags to add:', tags);
  tags.forEach(t => {
    const opt = new Option(t, t);
    dd.appendChild(opt);
    console.log(`  Added option: text="${t}", value="${t}"`);
  });

  // No placeholder for empty state - dropdown will just show "All Keywords"

  // Final summary
  const allOptions = Array.from(dd.options).map(o => ({text: o.text, value: o.value}));
  console.log('updateVariantKeywordDropdown: FINAL OPTIONS:', allOptions);
}

/**
 * Filter a list of variants by the selected keyword only.
 * Search input was intentionally removed to keep this simple.
 */
function filterVariantsList(variants) {
  const keyword = (document.getElementById('variantKeywordFilter')?.value || 'ALL');
  if (keyword && keyword !== 'ALL') {
    return variants.filter(v => {
      const variantName = (v.variant || v.name || v.title || '');
      return generateTags(variantName).includes(keyword);
    });
  }
  return variants;
}

// keyboard navigation & search helpers removed entirely –
// dropdown keywords handle the filtering, so no extras needed.


/**
 * ✅ Find all items matching search across all pages (fuzzy match)
 * Returns array of {itemId, itemName, pageNumber, score}
 */
function findAllSearchMatches(searchQuery) {
  if (!searchQuery) return [];
  
  const query = searchQuery.toLowerCase();
  
  // Filter by current grade level AND search query (fuzzy match)
  const filtered = inventoryData.filter(i => 
    i.grade_levels && i.grade_levels.includes(selectedLevel) &&
    fuzzyMatch(query, i.item) > 0  // ✅ Use fuzzy matching
  );
  
  // Score and sort matches by relevance
  const matches = filtered.map((item, filteredIndex) => {
    const pageNumber = Math.floor(filteredIndex / perPage);
    const score = fuzzyMatch(query, item.item);
    return {
      itemId: item.id,
      itemName: item.item,
      pageNumber: pageNumber,
      item: item,
      score: score
    };
  });
  
  // Sort by score descending (best matches first)
  matches.sort((a, b) => b.score - a.score);
  
  return matches;
}

/**
 * ✅ Navigate to next search match (with looping)
 */
function navigateToNextSearchMatch() {
  const searchInput = document.getElementById("searchInput");
  if (!searchInput) return;
  
  const query = searchInput.value.trim().toLowerCase();
  
  if (!query) {
    alert('Please enter a search term first.');
    return;
  }
  
  // Recalculate matches if query changed
  if (query !== lastSearchQuery) {
    searchMatchesCache = findAllSearchMatches(query);
    currentSearchMatchIndex = 0;
    lastSearchQuery = query;
  }
  
  // No matches found
  if (searchMatchesCache.length === 0) {
    alert(`❌ No items found for "${query}"`);
    return;
  }
  
  // Get current match
  const match = searchMatchesCache[currentSearchMatchIndex];
  
  // Navigate to the page
  currentPage = match.pageNumber;
  renderInventory(currentPage);
  
  // Highlight the found item
  highlightFoundItem(match.itemId);
  
  // Show feedback with match score
  const matchQuality = match.score >= 0.95 ? '🎯 Exact' : match.score >= 0.7 ? '✓ Good' : '≈ Fuzzy';
  console.log(`Found: ${match.itemName} (${currentSearchMatchIndex + 1} of ${searchMatchesCache.length}) [${matchQuality} match - ${(match.score * 100).toFixed(0)}%]`);
  
  // Move to next match for next Enter press (loop around at end)
  currentSearchMatchIndex = (currentSearchMatchIndex + 1) % searchMatchesCache.length;
}

/**
 * ✅ Highlight a found item with animation
 */
function highlightFoundItem(itemId) {
  // Remove previous highlights
  document.querySelectorAll('.inventory-card').forEach(card => {
    card.style.backgroundColor = '';
    card.style.boxShadow = '';
    card.style.transition = '';
  });
  
  // Find and highlight the new item
  setTimeout(() => {
    const itemCard = document.querySelector(`[data-item-id="${itemId}"]`);
    if (itemCard) {
      itemCard.style.backgroundColor = '#fffacd'; // Light yellow
      itemCard.style.boxShadow = '0 0 15px rgba(255, 193, 7, 0.8)';
      itemCard.style.transition = 'all 0.3s ease';
      
      // Scroll into view
      itemCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
      
      // Remove highlight after 3 seconds
      setTimeout(() => {
        itemCard.style.backgroundColor = '';
        itemCard.style.boxShadow = '';
      }, 3000);
    }
  }, 100);
}

async function fetchInventory() {
  try {
    const res = await fetch('php/fetch_inventory.php');
    const data = await res.json();

    if (data.status !== 'success') {
      alert('Failed to fetch inventory: ' + (data.message || 'Unknown error'));
      return;
    }

    // Map and normalize items as before
    inventoryData = data.data.map(item => {
      // Normalize grade levels arriving from various endpoints
      let gradeLevels = [];
      if (Array.isArray(item.grade_levels) && item.grade_levels.length) {
        gradeLevels = item.grade_levels.map(g => String(g).toLowerCase());
      } else if (typeof item.grade_levels === 'string' && item.grade_levels) {
        gradeLevels = [item.grade_levels.toLowerCase()];
      } else if (Array.isArray(item.grade_level) && item.grade_level.length) {
        gradeLevels = item.grade_level.map(g => String(g).toLowerCase());
      } else if (typeof item.grade_level === 'string' && item.grade_level) {
        gradeLevels = [item.grade_level.toLowerCase()];
      } else {
        gradeLevels = ['pre-elem'];
      }

      let grades = Array.isArray(gradeLevels) ? gradeLevels.slice() : (gradeLevels ? [String(gradeLevels)] : []);
      let grade = '';
      const baseCode = String(grades[0] || '').toLowerCase();
      if (baseCode) {
        if (baseCode === 'kindergarten') grade = 'kindergarten';
        else if (baseCode === 'pre-elem') grade = 'pre-elementary';
        else if (baseCode === 'elem') grade = 'elementary';
        else if (baseCode === 'jhs') grade = 'junior high school';
        else if (baseCode === 'shs') grade = 'senior high school';
        else if (baseCode === 'college') grade = 'college';
        else if (baseCode.startsWith('grade-')) grade = `grade-${baseCode.split('-')[1]}`;
        else if (baseCode.startsWith('college-')) grade = `college-${baseCode.split('-')[1]}`;
        else grade = baseCode;
      } else {
        const allowed = Array.isArray(item.sub_category_grade_levels) ? item.sub_category_grade_levels : [];
        grade = allowed.length ? String(allowed[0]).toLowerCase() : 'kindergarten';
      }

      const variants = (item.variants || []).map(v => ({
        variant_id: v.variant_id || 0,
        name: v.name || v.variant || v.title || 'Default',
        title: v.title || '',
        subject: v.subject || '',
        stock: Number(v.qty) || 0,
        price: parseFloat(v.price) || 0.00,
        gender: v.gender || 'Unisex',
        image: v.image || item.image,
        created_at: v.created_at || '',
        updated_at: v.updated_at || ''
      }));

      return {
        id: item.id,
        category_id: item.category_id ? parseInt(item.category_id) : 0,
        // normalize to lowercase for consistent comparisons
        category: (item.category || '').toLowerCase(),
        sub_category: item.sub_category || null,
        item: item.item || '',
        image: item.image || '../images/profileIcon.jpg',
        grade_levels: gradeLevels,
        grade,
        date_added: item.date_added || '',
        created_at: item.created_at || item.date_added || '',
        updated_at: item.updated_at || item.date_added || '',
        variants,
        stock_for_variant: item.stock_for_variant || {},
        variant_prices: item.variant_prices || {}
      };
    });

    // --- SORT BY CATEGORY using order from server-loaded list ---
    // prefer numeric id ordering (categoriesList contains ids)
    const categoryOrderId = {};
    if (categoriesList.length) {
        categoriesList.forEach((c, idx) => {
            categoryOrderId[c.id] = idx + 1;
        });
    } else {
        // fallback mapping roughly corresponds to previous name-based order
        categoryOrderId[3] = 1; // uniform assumed id 3
        categoryOrderId[1] = 2; // misc
        categoryOrderId[4] = 3; // book
    }
    inventoryData.sort((a, b) => {
      const aOrder = categoryOrderId[a.category_id] || 99;
      const bOrder = categoryOrderId[b.category_id] || 99;
      if (aOrder !== bOrder) return aOrder - bOrder;
      // Optional: secondary sort by item name
      return (a.item || '').localeCompare(b.item || '');
    });
    renderInventory(currentPage);
    // populate keyword dropdown after data loads
    try { updateKeywordDropdown(); } catch(e) {}

  } catch (e) {
    console.error(e);
    alert('Error fetching inventory: ' + (e.message || e));
  }
}

// load categories from backend and populate dropdowns
async function loadCategories() {
  try {
    const res = await fetch('php/get_categories.php', { credentials: 'same-origin' });
    const data = await res.json();
    if (data.status !== 'success') return;
    categoriesList = data.data.map(c => ({ id: c.id, name: c.name.toLowerCase() }));

    const filterEl = document.getElementById('categoryFilter');
    if (filterEl) {
      filterEl.innerHTML = '<option value="ALL">All categories</option>';
      categoriesList.forEach(c => filterEl.appendChild(new Option(c.name, c.id)));
    }

    const newSel = document.getElementById('newItemCategory');
    if (newSel && newSel.tagName === 'SELECT') {
      newSel.innerHTML = '<option value="">Select category</option>';
      categoriesList.forEach(c => newSel.appendChild(new Option(c.name, c.id)));
    }
  } catch (e) {
    console.error('Error loading categories', e);
  }
}


// Helper: format a date into "Month Day, Year" (e.g. December 26, 2025)
function formatDate(dateInput) {
  if (!dateInput) return '';
  try {
    const s = typeof dateInput === 'string' ? dateInput : String(dateInput);
    const dt = new Date(s);
    if (!isNaN(dt)) return dt.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
    const maybe = s.split('T')[0];
    const dt2 = new Date(maybe);
    if (!isNaN(dt2)) return dt2.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
  } catch (err) {
    // fallback to raw
  }
  return String(dateInput);
}

/* Image Viewer: open/close functions */
function openImageViewer(src) {
  const modal = document.getElementById('image_viewer_modal');
  if (!modal) return;
  const img = document.getElementById('imageViewerImg');
  if (img) img.src = src || '';
  modal.style.display = 'flex';
  document.body.style.overflow = 'hidden';
}
function closeImageViewer() {
  const modal = document.getElementById('image_viewer_modal');
  if (!modal) return;
  modal.style.display = 'none';
  const img = document.getElementById('imageViewerImg');
  if (img) img.src = '';
  document.body.style.overflow = '';
}
// Close when clicking outside the image
document.addEventListener('click', function(e) {
  const modal = document.getElementById('image_viewer_modal');
  if (!modal || modal.style.display !== 'flex') return;
  const img = document.getElementById('imageViewerImg');
  if (e.target === img) return; // clicking the image should NOT close
  if (modal.contains(e.target)) {
    closeImageViewer();
  }
});
// ESC key closes the viewer
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') closeImageViewer();
});

/* ---------- DROPDOWN HELPERS ---------- */

// Track which dropdown is currently open
let openDropdown = null;

// close every open dropdown
function closeAllDropdowns() {
  document.querySelectorAll('.dropdown-content').forEach(c => {
    c.style.display = 'none';
    c.style.position = '';
    c.style.top = '';
    c.style.left = '';
  });
  openDropdown = null;
}

// position a dropdown content element relative to a button, using fixed
// positioning so it can escape table/container boundaries.  Add a small
// gap and ensure the content is at least as wide as the button.
function positionDropdown(content, btn) {
  const rect = btn.getBoundingClientRect();
  // measure width even if currently hidden
  let wasHidden = false;
  if (content.style.display === 'none' || getComputedStyle(content).display === 'none') {
    wasHidden = true;
    content.style.visibility = 'hidden';
    content.style.display = 'block';
  }
  const dropdownWidth = content.offsetWidth;
  const btnWidth = btn.offsetWidth;
  if (wasHidden) {
    content.style.display = 'none';
    content.style.visibility = '';
  }

  content.style.position = 'fixed';
  const GAP = 6; // px space between button and menu
  content.style.top = rect.bottom + GAP + 'px';
  // compute final width (at least button width)
  const finalWidth = Math.max(dropdownWidth, btnWidth);
  content.style.width = finalWidth + 'px';
  // align right edge of dropdown with button's right edge
  content.style.left = (rect.right - finalWidth) + 'px';
  // keep z-index high so it floats above other elements
  content.style.zIndex = '1000';
}

// Close dropdown when clicking outside
document.addEventListener('click', function(e) {
  // Don't close if clicking inside the dropdown
  if (e.target.closest('.dropdown-content')) return;
  // Don't close if clicking the more button (it toggles)
  if (e.target.closest('.more-btn')) return;
  // Close all dropdowns
  closeAllDropdowns();
});

// Close dropdown on option selection
document.addEventListener('click', function(e) {
  // If clicking a button inside an open dropdown, close it after action executes
  if (openDropdown && openDropdown.contains(e.target) && e.target.tagName === 'BUTTON') {
    setTimeout(() => closeAllDropdowns(), 0);
  }
}, true); // Use capture phase to catch before onclick handlers


/* ---------- RENDER INVENTORY ---------- */
function renderInventory(page) {
  const table = document.getElementById("inventoryTable");
  const tbody = table.querySelector("tbody");
  const noItemsMsg = document.getElementById("noItemsMsg");
  tbody.innerHTML = "";

  // Search filter with fuzzy matching
  const searchVal = (document.getElementById("searchInput")?.value || "").toLowerCase();
  // Category filter
  const categoryVal = (document.getElementById("categoryFilter")?.value || "ALL");
  const categoryId = categoryVal === "ALL" ? null : parseInt(categoryVal);
  // Keyword filter
  const kwValRaw = (document.getElementById("keywordFilter")?.value || "ALL");
  const kwVal = kwValRaw === 'ALL' ? 'ALL' : kwValRaw.toUpperCase();
  
  const filtered = inventoryData.filter(i => {
    if (!i.grade_levels) return false;
    const isBook = isBookCategory(i);
    if (isBook) {
      const hasSelectedLevel = i.grade_levels.includes(selectedLevel) ||
        (selectedLevel === 'pre-elem' && i.grade_levels.includes('kindergarten'));
      const matchesSearch = searchVal === '' || fuzzyMatch(searchVal, i.item) > 0;
      const matchesCategory = categoryId === null || (i.category_id && i.category_id === categoryId);
      let matchesKeyword = true;
      if (kwVal !== 'ALL') {
        const tags = generateTags(i.item || '');
        if (kwVal === 'UNCOMMON') {
          const allTags = {};
          inventoryData.filter(x => x.grade_levels && x.grade_levels.includes(selectedLevel))
            .forEach(x => generateTags(x.item || '').forEach(t => allTags[t] = (allTags[t] || 0) + 1));
          matchesKeyword = tags.length && tags.every(t => allTags[t] === 1);
        } else {
          matchesKeyword = tags.includes(kwVal);
        }
      }
      return hasSelectedLevel && matchesSearch && matchesCategory && matchesKeyword;
    }
    const hasSelectedLevel = i.grade_levels.includes(selectedLevel) && selectedLevel !== 'kindergarten';
    const matchesSearch = searchVal === '' || fuzzyMatch(searchVal, i.item) > 0;
    const matchesCategory = categoryId === null || (i.category_id && i.category_id === categoryId);
    let matchesKeyword = true;
    if (kwVal !== 'ALL') {
      const tags = generateTags(i.item || '');
      if (kwVal === 'UNCOMMON') {
        const allTags = {};
        inventoryData.filter(x => x.grade_levels && x.grade_levels.includes(selectedLevel))
          .forEach(x => generateTags(x.item || '').forEach(t => allTags[t] = (allTags[t] || 0) + 1));
        matchesKeyword = tags.length && tags.every(t => allTags[t] === 1);
      } else {
        matchesKeyword = tags.includes(kwVal);
      }
    }
    return hasSelectedLevel && matchesSearch && matchesCategory && matchesKeyword;
  });
  const start = page * perPage;
  const pageItems = filtered.slice(start, start + perPage);

  // Show or hide empty message
  noItemsMsg.style.display = pageItems.length === 0 ? "block" : "none";

  pageItems.forEach(item => {
    const tr = document.createElement('tr');
   tr.innerHTML = `
    <td><img src="${item.image}" alt="${item.item}" class="inventory-thumb" onclick="openImageViewer('${item.image.replace(/'/g,"\\'")}')" style="cursor:pointer;" title="Click to enlarge"></td>
    <td>${item.item}</td>
    <td>${item.category}</td>
    <td>${formatDate(item.created_at)}</td>
    <td>${formatDate(item.updated_at)}</td>
    <td class="actions-cell">
        <button class="btn-icon edit" onclick="openItemEditModal(${item.id})" title="Edit Item">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
            </svg>
        </button>

        <button class="btn-icon variants" onclick="openVariantModal(${item.id})" title="View Variants">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                <polyline points="2 17 12 22 22 17"></polyline>
                <polyline points="2 12 12 17 22 12"></polyline>
            </svg>
        </button>

        <div class="more-dropdown">
            <button class="btn-icon more" title="More Options">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="5" r="1"></circle>
                    <circle cx="12" cy="12" r="1"></circle>
                    <circle cx="12" cy="19" r="1"></circle>
                </svg>
            </button>
            <div class="dropdown-content">
                <button onclick="openAddVariantModal(${item.id})">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 8px;">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    Add variant
                </button>
                <button onclick="deleteItem(${item.id})" style="color: #dc3545;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 8px;">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                        <line x1="10" y1="11" x2="10" y2="17"></line>
                        <line x1="14" y1="11" x2="14" y2="17"></line>
                    </svg>
                    Delete row
                </button>
            </div>
        </div>
    </td>`;
    tbody.appendChild(tr);

    // dropdown toggle - Updated to find the new .btn-icon.more class
const moreBtn = tr.querySelector('.btn-icon.more'); // Changed from .more-btn
if (moreBtn) {
    const content = tr.querySelector('.dropdown-content');
    if (!content) return;
    
    // Store reference to dropdown on button
    moreBtn.dropdownContent = content;
    
    moreBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        const dropdownContent = this.dropdownContent;
        if (!dropdownContent) return;

        const isOpen = (dropdownContent.style.display === 'block');
        closeAllDropdowns();

        if (!isOpen) {
            // Append to body to ensure it stays above all table borders
            if (dropdownContent.parentElement !== document.body) {
                document.body.appendChild(dropdownContent);
            }
            dropdownContent.style.display = 'block';
            
            // Call your positioning function
            if (typeof positionDropdown === 'function') {
                positionDropdown(dropdownContent, this);
            }
            
            openDropdown = dropdownContent;
        }
    });
}
  });

  // dropdowns may be visible after rendering; nothing else to adjust

  setupPagination(filtered);
}






function setupPagination(filtered) {
  const pagination = document.querySelector(".inventory-pagination");
  if (!pagination) return;

  pagination.innerHTML = "";

  const totalPages = Math.max(1, Math.ceil(filtered.length / perPage));

  // ⏮ First page
  const first = document.createElement("span");
  first.className = "item-pagination" + (currentPage === 0 ? " disabled" : "");
  first.innerHTML = "&laquo;";
  first.onclick = () => {
    if (currentPage !== 0) {
      currentPage = 0;
      renderInventory(currentPage);
    }
  };
  pagination.appendChild(first);

  // ◀ Previous page
  const prev = document.createElement("span");
  prev.className = "item-pagination" + (currentPage === 0 ? " disabled" : "");
  prev.innerHTML = "&lsaquo;";
  prev.onclick = () => {
    if (currentPage > 0) {
      currentPage--;
      renderInventory(currentPage);
    }
  };
  pagination.appendChild(prev);

  // 📄 Page indicator (1 / X)
  const info = document.createElement("span");
  info.className = "item-pagination active";
  info.textContent = `${currentPage + 1} / ${totalPages}`;
  pagination.appendChild(info);

  // ▶ Next page
  const next = document.createElement("span");
  next.className = "item-pagination" + (currentPage === totalPages - 1 ? " disabled" : "");
  next.innerHTML = "&rsaquo;";
  next.onclick = () => {
    if (currentPage < totalPages - 1) {
      currentPage++;
      renderInventory(currentPage);
    }
  };
  pagination.appendChild(next);

  // ⏭ Last page
  const last = document.createElement("span");
  last.className = "item-pagination" + (currentPage === totalPages - 1 ? " disabled" : "");
  last.innerHTML = "&raquo;";
  last.onclick = () => {
    if (currentPage !== totalPages - 1) {
      currentPage = totalPages - 1;
      renderInventory(currentPage);
    }
  };
  pagination.appendChild(last);
}

/* ---------- VIEW VARIANTS MODAL ---------- */
// current gender filter for the variant modal (used only for uniforms)
let selectedVariantGender = 'All';

function openVariantModal(id) {
  // Find item by id instead of title
  editingItem = inventoryData.find(i => i.id == id);
  if (!editingItem) return;

  console.debug('openVariantModal: editingItem loaded', editingItem);

  // Set modal title
  document.getElementById("variantModalTitle").innerText = getVariantModalTitleByCategoryId(editingItem, editingItem.item || editingItem.title);

  // Show modal
  const modal = document.getElementById("variant_modal");
  modal.style.display = "flex";
  modal.classList.add("show");

  // render gender tabs (if uniform)
  renderVariantGenderTabs();

  // reset variant search inputs
  const vk = document.getElementById('variantKeywordFilter');
  if (vk) vk.value = 'ALL';

  // refresh keyword dropdown for the newly selected item
  updateVariantKeywordDropdown();

  // Render its variants
  renderVariants();
}

// ------------------------------------------------------------------
// Keyword-category mapping for tab-based filtering (uniforms)
// ------------------------------------------------------------------
const VARIANT_KEYWORD_CATEGORIES = {
  'shirt': 'Shirts',
  'shirts': 'Shirts',
  'pants': 'Pants',
  'pant': 'Pants'
};

function getVariantKeywordCategory(variantName) {
  const normalized = (variantName || '').toLowerCase().trim();
  for (const [keyword, category] of Object.entries(VARIANT_KEYWORD_CATEGORIES)) {
    if (normalized.includes(keyword)) {
      return category;
    }
  }
  return null; // No keyword category match
}

// ------------------------------------------------------------------
// Gender tab helpers for variant modal (uniforms only)
// ------------------------------------------------------------------
function renderVariantGenderTabs() {
  const container = document.getElementById('variantGenderTabs');
  if (!container) return;

  // hide tabs when not operating on uniform
  if (!editingItem || !isUniformCategory(editingItem)) {
    container.innerHTML = '';
    selectedVariantGender = 'All';
    return;
  }

  const variants = editingItem.variants || [];
  const genders = variants.map(v => (v.gender || 'Unisex').toLowerCase());
  const uniqueGenders = Array.from(new Set(genders));

  // If all variants are unisex, try to show keyword-based tabs instead
  if (uniqueGenders.length === 1 && uniqueGenders[0] === 'unisex') {
    // Extract keyword categories from variant names
    const keywordCategories = variants
      .map(v => getVariantKeywordCategory(v.variant || v.name || v.title || ''))
      .filter(cat => cat !== null);
    
    const uniqueKeywordCategories = Array.from(new Set(keywordCategories));

    // ✅ NEW RESTRICTIONS:
    // 1. All variants must have a keyword (Shirts or Pants)
    // 2. Both "Shirts" and "Pants" categories must be present
    const allVariantsHaveKeyword = variants.every(v => 
      getVariantKeywordCategory(v.variant || v.name || v.title || '') !== null
    );
    const hasBothCategories = uniqueKeywordCategories.includes('Shirts') && 
                               uniqueKeywordCategories.includes('Pants');

    // Only show keyword tabs if all conditions met
    if (allVariantsHaveKeyword && hasBothCategories) {
      const sortedCategories = uniqueKeywordCategories.sort();
      container.innerHTML = sortedCategories.map((cat, idx) =>
        `<button type="button" class="gender-tab variant-gender-tab${idx === 0 ? ' active' : ''}" onclick="selectVariantGenderTab('${cat}', this)">${cat}</button>`
      ).join('');
      selectedVariantGender = sortedCategories[0];
      return;
    }

    // Conditions not met, hide tabs
    container.innerHTML = '';
    selectedVariantGender = 'All';
    return;
  }

  // Only show tabs for present gender(s) (excluding unisex)
  const genderTabs = uniqueGenders.filter(g => g !== 'unisex');

  // If no gendered variants (shouldn't happen), fallback to All
  if (genderTabs.length === 0) {
    container.innerHTML = '';
    selectedVariantGender = 'All';
    return;
  }

  // Capitalize gender tab labels
  const tabLabels = genderTabs.map(g => g.charAt(0).toUpperCase() + g.slice(1));

  // If both male and female, show both tabs. If only one, show only that tab.
  container.innerHTML = tabLabels.map(g =>
    `<button type="button" class="gender-tab variant-gender-tab${g === tabLabels[0] ? ' active' : ''}" onclick="selectVariantGenderTab('${g}', this)">${g}</button>`
  ).join('');
  selectedVariantGender = tabLabels[0];
}

function selectVariantGenderTab(g, btn) {
  selectedVariantGender = g;
  document.querySelectorAll('.variant-gender-tab').forEach(tab => tab.classList.remove('active'));
  btn.classList.add('active');
  
  // Reset keyword filter and update dropdown for new tab context
  const vk = document.getElementById('variantKeywordFilter');
  if (vk) vk.value = 'ALL';
  updateVariantKeywordDropdown();
  
  renderVariants();
}


let selectedVariantIndexes = [];

function renderVariants() {
  const grid = document.getElementById("variantGrid");
  // ensure a small toolbar exists above the grid for bulk actions
  const parent = grid?.parentElement || document.body;
  let toolbar = parent.querySelector('.variant-toolbar');
  if (!toolbar) {
    toolbar = document.createElement('div');
    toolbar.className = 'variant-toolbar';
    toolbar.style.display = 'flex';
    toolbar.style.alignItems = 'center';
    toolbar.style.justifyContent = 'flex-end';
    toolbar.style.gap = '8px';
    toolbar.style.marginBottom = '8px';

    // keyword dropdown label + select
    const label = document.createElement('label');
    label.style.display = 'flex';
    label.style.alignItems = 'center';
    label.style.gap = '6px';
    label.style.color = '#333';
    label.style.fontWeight = '600';
    label.style.fontSize = '14px';
    label.innerHTML = 'Keyword:';
    toolbar.appendChild(label);

    const keywordSelect = document.createElement('select');
    keywordSelect.id = 'variantKeywordFilter';
    keywordSelect.className = 'universal-select';
    keywordSelect.style.minWidth = '180px';
    keywordSelect.style.padding = '6px 8px';
    keywordSelect.style.fontSize = '14px';
    keywordSelect.style.color = '#333';
    keywordSelect.style.backgroundColor = '#fff';
    keywordSelect.style.border = '2px solid #333';
    keywordSelect.style.borderRadius = '4px';
    keywordSelect.addEventListener('change', renderVariants);
    label.appendChild(keywordSelect);

    const btn = document.createElement('button');
    btn.id = 'deleteSelectedVariantsBtn';
    btn.className = 'inventory-variant-btn';
    btn.style.background = '#f44336';
    btn.style.display = 'none';
    btn.title = 'Delete selected variants';
    btn.innerText = 'Delete (0)';
    btn.addEventListener('click', deleteSelectedVariants);
    toolbar.appendChild(btn);
    
    // Insert toolbar into DOM FIRST, then populate dropdown
    parent.insertBefore(toolbar, grid);
    console.log('Toolbar inserted into DOM. Now populating variant keyword dropdown (editingItem:', editingItem?.id, 'variants count:', editingItem?.variants?.length || 0, ')');
    updateVariantKeywordDropdown();
    
  } else if (!toolbar.querySelector('#deleteSelectedVariantsBtn')) {
    const btn = document.createElement('button');
    btn.id = 'deleteSelectedVariantsBtn';
    btn.className = 'inventory-variant-btn';
    btn.style.background = '#f44336';
    btn.style.display = 'none';
    btn.title = 'Delete selected variants';
    btn.innerText = 'Delete (0)';
    btn.addEventListener('click', deleteSelectedVariants);
    toolbar.appendChild(btn);
    
    // Dropdown may already exist so refresh keywords
    console.log('Updating existing dropdown (editingItem:', editingItem?.id, ')');
    updateVariantKeywordDropdown();
  }

  grid.innerHTML = "";
  selectedVariantIndexes = [];

  // defensive: normalize variants into an array of expected objects
  let variants = editingItem && editingItem.variants ? editingItem.variants : [];
  if (!Array.isArray(variants)) {
    try {
      variants = JSON.parse(variants);
    } catch (err) {
      // if it's an object-like map, convert to values
      if (typeof variants === 'object' && variants !== null) {
        variants = Object.values(variants);
      } else {
        variants = [];
      }
    }
  }

  // convert into consistent shape and preserve original indices
  variants = variants.map((v, originalIdx) => ({
    name: v.name || v.variant || v.title || 'Default',
    title: v.title || '',
    subject: v.subject || '',
    stock: (v.stock !== undefined) ? v.stock : (v.qty !== undefined ? v.qty : 0),
    price: (v.price !== undefined) ? parseFloat(v.price) : 0,
    gender: v.gender || v.gender || 'N/A',
    image: v.variant_image || v.image || editingItem.image || "../images/profileIcon.jpg",
    variant_id: v.variant_id || v.id || 0,
    _originalIndex: originalIdx
  }));

  // apply gender/keyword-category filter if uniform and a tab is active
  if (isUniformCategory(editingItem) && selectedVariantGender && selectedVariantGender !== 'All') {
    const genderLower = selectedVariantGender.toLowerCase();
    
    // Check if selectedVariantGender is a keyword category (Shirts, Pants, etc.)
    const isKeywordCategory = Object.values(VARIANT_KEYWORD_CATEGORIES).includes(selectedVariantGender);
    
    if (isKeywordCategory) {
      // Filter by keyword category
      variants = variants.filter(v => {
        const category = getVariantKeywordCategory(v.name);
        return category === selectedVariantGender;
      });
    } else {
      // Filter by gender
      variants = variants.filter(v => {
        const vGender = (v.gender || 'Unisex').toLowerCase();
        if (vGender === 'unisex') return true; // always show unisex
        return vGender === genderLower;
      });
    }
  }

  // apply search/keyword filtering
  variants = filterVariantsList(variants);

  variants.forEach((v, idx) => {
    const card = document.createElement("div");
    card.className = "inventory-variant";
    card.tabIndex = 0;
    card.setAttribute('data-idx', idx);
    card.setAttribute('data-original-idx', v._originalIndex);

    const isBookEdit = editingItem && isBookCategory(editingItem);
    const isUniformEdit = editingItem && isUniformCategory(editingItem);

    // build different inner content for books vs non-books
    if (isBookEdit) {
      card.innerHTML = `
        <img src="${v.image}" alt="${v.name}">
        <div  style="word-wrap: break-word; overflow-wrap: break-word; word-break: break-word; max-width: 100%; overflow: hidden;"><strong>${v.name}</strong></div>
        <div class="inventory-subject">Title: ${v.title || 'N/A'}</div>
        <div class="inventory-price">₱${(isNaN(v.price) ? 0 : v.price).toFixed(2)}</div>
        <div class="inventory-stock">Stock: ${v.stock}</div>
        <button class="inventory-variant-btn" 
          style="background:#f44336; margin-top:8px;" 
          onclick="deleteVariant(${editingItem.id}, ${v._originalIndex})" 
          aria-label="Delete Variant">×</button>
      `;
    } else {
      card.innerHTML = `
        <img src="${v.image}" alt="${v.name}">
        <div style="word-wrap: break-word; overflow-wrap: break-word; word-break: break-word; max-width: 100%; overflow: hidden;"><strong>${v.name}</strong></div>
        
        <div class="inventory-price">₱${(isNaN(v.price) ? 0 : v.price).toFixed(2)}</div>
        ${isUniformEdit ? `<div class="inventory-gender">Gender: ${v.gender || 'N/A'}</div>
        <div class="inventory-stock">Stock: ${v.stock}</div>` : ''}
        <button class="inventory-variant-btn" 
          style="background:#f44336; margin-top:8px;" 
          onclick="deleteVariant(${editingItem.id}, ${v._originalIndex})" 
          aria-label="Delete Variant">×</button>
      `;
    }
    // Click to select/deselect
    card.addEventListener('click', function(e) {
      if (e.target.tagName === 'BUTTON') return;
      const originalIdx = v._originalIndex;
      if (selectedVariantIndexes.includes(originalIdx)) {
        selectedVariantIndexes = selectedVariantIndexes.filter(i => i !== originalIdx);
        card.classList.remove('selected');
      } else {
        selectedVariantIndexes.push(originalIdx);
        card.classList.add('selected');
      }
      updateVariantToolbar();
    });
    // Double click to quick edit single
    card.addEventListener('dblclick', function(e) {
      if (e.target.tagName === 'BUTTON') return;
      selectedVariantIndexes = [v._originalIndex];
      openMultiEditVariantModal();
    });
    grid.appendChild(card);
  });
  // update toolbar state after initial render
  updateVariantToolbar();
}

function updateVariantToolbar() {
  const btn = document.getElementById('deleteSelectedVariantsBtn');
  if (!btn) return;
  if (selectedVariantIndexes.length > 0) {
    btn.style.display = 'inline-block';
    btn.innerText = `Delete (${selectedVariantIndexes.length})`;
  } else {
    btn.style.display = 'none';
    btn.innerText = 'Delete (0)';
  }
}

async function deleteSelectedVariants() {
  if (!editingItem) return;
  if (selectedVariantIndexes.length === 0) return;
  if (!confirm(`Delete ${selectedVariantIndexes.length} selected variant(s)?`)) return;

  const variantIds = Array.from(new Set(selectedVariantIndexes))
    .map(i => editingItem.variants[i])
    .filter(Boolean)
    .map(v => v.variant_id)
    .filter(Boolean);

  if (variantIds.length === 0) return alert('No valid variants selected.');

  try {
    const promises = variantIds.map(id => fetch('php/delete_inventory.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ variant_id: id })
    }).then(r => r.json()));

    const results = await Promise.all(promises);
    const failures = results.filter(r => r.status !== 'success');
    if (failures.length) {
      alert('Some deletes failed: ' + failures.map(f => f.message || 'failed').join('; '));
    } else {
      alert('✅ Selected variants deleted.');
    }
  } catch (e) {
    alert('Error deleting variants: ' + e.message);
  }

  // refresh inventory and reopen the variants modal for the same item
  await fetchInventory();
  openVariantModal(editingItem.id);
}

// Add Variant Modal logic
let addVariantForTitle = null;
function openAddVariantModal(id) {
  // Find the selected item by id
  const item = inventoryData.find(i => i.id === id) || editingItem;
  if (!item) return;

  // ✅ Set the hidden inventory ID for backend use
  document.getElementById("editItemId").value = item.id;

  // ✅ Open modal and reset variant fields
  const modal = document.getElementById("add_variant_modal");
  modal.style.display = "flex";
  modal.classList.add("show");
  document.getElementById("addVariantFields").innerHTML = "";
  document.getElementById("addVariantModalTitle").innerText = getVariantModalTitleByCategoryId(item);
  addVariantFieldToModal();
}

function closeAddVariantModal() {
  const modal = document.getElementById("add_variant_modal");
  if (modal) {
    modal.style.display = "none";
    modal.classList.remove("show");
  }
  addVariantForTitle = null;
}
function addVariantFieldToModal() {
  // Determine which container we're adding to and detect category robustly
  const isAddVariantOpen = document.getElementById('add_variant_modal')?.classList.contains('show')
    || document.getElementById('add_variant_modal')?.style.display === 'flex';
  const targetId = isAddVariantOpen ? 'addVariantFields' : 'newVariantContainer';
  const container = document.getElementById(targetId);

  if (!container) {
    console.error('Variant container not found:', targetId);
    return;
  }

  // Resolve category: prefer explicit new-item selector for Add Item modal,
  // otherwise use the selected item's id (`editItemId`) or `editingItem`.
  let categoryId = 0;
  let categoryName = 'uniform';
  if (targetId === 'newVariantContainer') {
    const catSelect = document.getElementById('newItemCategory');
    if (catSelect) {
      categoryId = parseInt(catSelect.value, 10) || 0;
      categoryName = catSelect.selectedOptions[0]?.text?.toLowerCase() || 'uniform';
    }
  } else {
    const editId = document.getElementById('editItemId')?.value;
    const item = editId ? inventoryData.find(i => String(i.id) === String(editId)) : (typeof editingItem !== 'undefined' ? editingItem : null);
    if (item) {
      categoryId = item.category_id || 0;
      categoryName = item.category ? String(item.category).toLowerCase() : (categoriesList.find(c => c.id === categoryId)?.name?.toLowerCase() || 'uniform');
    }
  }
  const categoryIdentifier = categoryId || categoryName;
  const variantNameLabel = getVariantFieldLabelByCategoryId(categoryId);

  const uid = 'vi_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
  const fileId = (targetId === 'addVariantFields' ? 'variantImageInput_' : 'newItemVariantImageInput_') + uid;
  const previewId = (targetId === 'addVariantFields' ? 'variantImagePreview_' : 'newItemVariantImagePreview_') + uid;

  const card = document.createElement('div');
  card.className = 'inventory-variant-card';
  card.style.position = 'relative';
  card.style.padding = '10px';
  card.style.marginBottom = '10px';

  // Determine if this category should show gender field
  const showGender = isUniformCategory(categoryIdentifier);

  // BOOK layout: show grade select only when adding variants to existing item
  if (isBookCategory(categoryIdentifier)) {
    card.innerHTML = `
      <button type="button" class="inventory-delete-x-btn">×</button>

      <label>Subject
        <input type="text" class="inventory-variant-subject" required>
      </label>

      <label>Book Title
        <input type="text" class="inventory-variant-name" required>
      </label>
      
      <label>Price (₱)
        <input type="number" class="inventory-modal-variant-price" step="0.01" min="0" value="0.00">
      </label>

      <label>Stock
        <input type="number" class="inventory-modal-variant-stock" min="0" value="0">
      </label>

      <div class="variant-image-wrapper">
        <span style="font-weight:500; font-size: 0.9em; color: #475569;">Variant Image</span>
        <label for="${fileId}" class="variant-image-dropzone" id="label_${uid}">
            <div class="dropzone-content" id="content_${uid}">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                    <circle cx="12" cy="13" r="4"></circle>
                </svg>
                <span>Click to select image</span>
            </div>
            <img id="${previewId}" class="variant-preview-img" style="display:none;">
        </label>
        <input type="file" id="${fileId}" accept="image/*" style="display:none;" 
            onchange="handleVariantImagePreview(this, '${previewId}', 'content_${uid}')">
      </div>
    `;
  } else {
    // NON-book layout: show gender only for uniform category
    const genderField = showGender ? `
      <label>Gender
        <select class="inventory-variant-gender">
          <option value="">Select Gender</option>
          <option value="Male">Male</option>
          <option value="Female">Female</option>
          <option value="Unisex">Unisex</option>
        </select>
      </label>
    ` : '';

    card.innerHTML = `
      <button type="button" class="inventory-delete-x-btn">×</button>

      <label>${variantNameLabel}
        <input type="text" class="inventory-variant-name" required>
      </label>

      <label>Stock
        <input type="number" class="inventory-modal-variant-stock" min="0" value="0">
      </label>

      <label>Price (₱)
        <input type="number" class="inventory-modal-variant-price" step="0.01" min="0" value="0.00">
      </label>

      ${genderField}

      <div class="variant-image-wrapper">
        <span style="font-weight:500; font-size: 0.9em; color: #475569;">Variant Image</span>
        <label for="${fileId}" class="variant-image-dropzone" id="label_${uid}">
            <div class="dropzone-content" id="content_${uid}">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                    <circle cx="12" cy="13" r="4"></circle>
                </svg>
                <span>Click to select image</span>
            </div>
            <img id="${previewId}" class="variant-preview-img" style="display:none;">
        </label>
        <input type="file" id="${fileId}" accept="image/*" style="display:none;" 
            onchange="handleVariantImagePreview(this, '${previewId}', 'content_${uid}')">
      </div>
    `;
  }

  container.appendChild(card);

  // wire remove button to remove the card and update controls
  const removeBtn = card.querySelector('.inventory-delete-x-btn');
  if (removeBtn) {
    removeBtn.onclick = () => {
      container.removeChild(card);
      if (container.id === 'newVariantContainer' && container.children.length === 0) {
        addVariantFieldToModal();
      }
      updateVariantControls(container);
    };
  }


  // image preview is now handled by handleVariantImagePreview
// ===========================
// Variant Image Preview Handler (Global)
// ===========================
// Attach to window to ensure global availability for dynamic HTML
window.handleVariantImagePreview = function(input, previewId, contentId) {
  const preview = document.getElementById(previewId);
  const content = document.getElementById(contentId);
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = function(e) {
      if (preview) {
        preview.src = e.target.result;
        preview.style.display = 'block'; // Show the image
      }
      if (content) {
        content.style.display = 'none'; // Hide the SVG and text
      }
    };
    reader.readAsDataURL(input.files[0]);
  }
};

  updateVariantControls(container);
}

/* ===========================
   MODAL MANAGEMENT
   =========================== */

/**
 * ✅ Open a modal by ID
 */
function openModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.add("show");
  } else {
    console.warn(`Modal with ID "${modalId}" not found.`);
  }
}

/**
 * ✅ Close a modal by ID
 */
function closeModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.remove("show");
  } else {
    console.warn(`Modal with ID "${modalId}" not found.`);
  }
}

/**
 * ✅ Close the variant modal specifically
 * This ensures any variant-related states are cleared if needed.
 */
function closeVariantModal() {
  const modal = document.getElementById("variant_modal");
  if (modal) {
    modal.style.display = "none"; // hide the modal
    modal.classList.remove("show"); // ensure ESC handler ignores it
  } else {
    console.warn("Variant modal not found.");
  }
  // reset gender filter when modal closes
  selectedVariantGender = 'All';
  const tabs = document.getElementById('variantGenderTabs');
  if (tabs) tabs.innerHTML = '';
}

/* ===========================
   ADD ITEM MODAL
   =========================== */

/**
 * ✅ Open the "Add Item" modal
 * Resets fields and prepares a blank variant
 */
function openAddItemModal() {
  const modal = document.getElementById("add_item_modal");
  const itemNameInput = document.getElementById("newItemName");

  // Reset item name
  itemNameInput.readOnly = false;
  itemNameInput.placeholder = "Enter item name";
  itemNameInput.value = "";

  // Default category: choose first option if available
  const categorySelect = document.getElementById("newItemCategory");
  if (categorySelect && categorySelect.options.length) {
    categorySelect.selectedIndex = 0;
  }
  handleCategoryChange();

  // Grade selection is now a multi-checkbox UI; it'll be rendered by `handleCategoryChange()`

  // Image reset
  var newItemImageInput = document.getElementById("newItemImageInput");
  if (newItemImageInput) newItemImageInput.value = "";
  var newItemImagePreview = document.getElementById("newItemImagePreview");
  if (newItemImagePreview) newItemImagePreview.style.display = "none";

  // Hide book-only fields
  if (document.getElementById('bookTitleInput')) document.getElementById('bookTitleInput').value = '';
  if (document.getElementById('bookSubjectInput')) document.getElementById('bookSubjectInput').value = '';
  if (document.getElementById('bookTitleLabel')) document.getElementById('bookTitleLabel').style.display = 'none';
  if (document.getElementById('bookSubjectLabel')) document.getElementById('bookSubjectLabel').style.display = 'none';
  if (document.getElementById('bookGradeLabel')) document.getElementById('bookGradeLabel').style.display = 'none';

  // Show Add Variant button (uniform default)
  document.getElementById('addVariantButton').style.display = 'inline-block';

  // Clear variants
  const container = document.getElementById('newVariantContainer');
  container.innerHTML = '';
  addVariantFieldToModal();

  // ✅ IMPORTANT: Sync UI with category
  handleCategoryChange();

  // Show modal
  modal.classList.add("show");
}


/**
 * ✅ Close the "Add Item" modal
 */
function closeAddItemModal() {
  closeModal("add_item_modal");
}


// ========================
// Show/hide remove buttons & image label
// ========================
function updateVariantControls(container) {
  const cards = container.querySelectorAll('.inventory-variant-card');

  cards.forEach((c) => {
    const removeBtn = c.querySelector('.inventory-delete-x-btn');
    const imageLabel = c.querySelector('.variant-image-label');

    if (cards.length <= 1) {
      // Hide remove button if only one variant
      if (removeBtn) removeBtn.style.display = 'none';

      // Only hide image label for newItem modal, not for add_variant_modal
      if (imageLabel) {
        imageLabel.style.display = (container.id === 'newVariantContainer') ? 'none' : 'block';
      }
    } else {
      if (removeBtn) removeBtn.style.display = 'inline-flex';
      if (imageLabel) imageLabel.style.display = 'block';
    }
  });
}

// Helper to return specific grade options (shown in dropdown)
function getGradeLevelOptions() {
  return [
    { value: 'kindergarten', label: 'Kindergarten' },
    { value: 'grade-1', label: 'Grade 1' },
    { value: 'grade-2', label: 'Grade 2' },
    { value: 'grade-3', label: 'Grade 3' },
    { value: 'grade-4', label: 'Grade 4' },
    { value: 'grade-5', label: 'Grade 5' },
    { value: 'grade-6', label: 'Grade 6' },
    { value: 'grade-7', label: 'Grade 7' },
    { value: 'grade-8', label: 'Grade 8' },
    { value: 'grade-9', label: 'Grade 9' },
    { value: 'grade-10', label: 'Grade 10' },
    { value: 'grade-11', label: 'Grade 11' },
    { value: 'grade-12', label: 'Grade 12' },
    { value: 'college-1', label: '1st Year College' },
    { value: 'college-2', label: '2nd Year College' },
    { value: 'college-3', label: '3rd Year College' },
    { value: 'college-4', label: '4th Year College' }
  ];
}

// Get filtered grade options based on level (pre-elem, elem, jhs, shs, college)
function getFilteredGradesByLevel(level) {
  const allGrades = getGradeLevelOptions();

  if (level === 'pre-elem') {
    return allGrades.filter(g => g.value === 'kindergarten');

  } else if (level === 'elem') {
    return allGrades.filter(
      g =>
        g.value.startsWith('grade-') &&
        parseInt(g.value.split('-')[1]) <= 6
    );

  } else if (level === 'jhs') {
    return allGrades.filter(
      g =>
        g.value.startsWith('grade-') &&
        parseInt(g.value.split('-')[1]) >= 7 &&
        parseInt(g.value.split('-')[1]) <= 10
    );

  } else if (level === 'shs') {
    return allGrades.filter(
      g =>
        g.value.startsWith('grade-') &&
        parseInt(g.value.split('-')[1]) >= 11 &&
        parseInt(g.value.split('-')[1]) <= 12
    );

  } else if (level === 'college') {
    const collegeGrades = allGrades.filter(g => g.value.includes('college'));
    collegeGrades.push(
      { value: 'college-1', label: '1st Year College' },
      { value: 'college-2', label: '2nd Year College' },
      { value: 'college-3', label: '3rd Year College' },
      { value: 'college-4', label: '4th Year College' }
    );

    return collegeGrades;
  }

  return allGrades;
}

// deprecated: single-select population (replaced by multi-grade UI)
function populateGradeLevelDropdown() {
  // Left as a no-op for backward-compatibility. Use `renderGradeSelection(category)` instead.
  return;
}

// When the modal-level grade changes, sync variant selects and update the item name
// deprecated: single-select change wiring removed in favor of multi-grade UI

// Map a specific grade (kindergarten/grade-1/.../4th-year-college) to broad grade_level
function mapGradeToLevel(gradeValue) {
  if (!gradeValue) return '';

  if (gradeValue === 'kindergarten') return 'pre-elem';

  if (gradeValue.startsWith('grade-')) {
    const num = parseInt(gradeValue.split('-')[1], 10);

    if (num >= 1 && num <= 6) return 'elem';
    if (num >= 7 && num <= 10) return 'jhs';   // ✅ Junior High School
    if (num >= 11 && num <= 12) return 'shs';  // ✅ Senior High School
  }

  if (
    gradeValue.endsWith('-year-college') ||
    gradeValue.includes('college')
  ) {
    return 'college';
  }

  return '';
}

// ==========================
// Multi-grade UI functions
// ==========================
function renderGradeSelection(category, containerId = 'gradeSelectionContainer') {
  const container = document.getElementById(containerId);
  if (!container) return;
  container.innerHTML = '';

  // ==========================================
  // BOOK CATEGORY: Main + Sub-grades (grouped)
  // ==========================================
  if (isBookCategory(category)) {
    const bookLevels = [
      { key: 'pre-elem', label: 'Pre-Elementary', grades: [ {v:'kindergarten', l:'Kindergarten'} ] },
      { key: 'elem', label: 'Elementary', grades: Array.from({length:6}, (_,i)=> ({v:`grade-${i+1}`, l:`Grade ${i+1}`})) },
      { key: 'jhs', label: 'Junior High', grades: Array.from({length:4}, (_,i)=> ({v:`grade-${i+7}`, l:`Grade ${i+7}`})) },
      { key: 'shs', label: 'Senior High', grades: [{v:'grade-11', l:'Grade 11'},{v:'grade-12', l:'Grade 12'}] },
      { key: 'college', label: 'College', grades: [ {v:'college-1', l:'1st Year'}, {v:'college-2', l:'2nd Year'}, {v:'college-3', l:'3rd Year'}, {v:'college-4', l:'4th Year'} ] }
    ];

    bookLevels.forEach(level => {
      const group = document.createElement('div');
      group.className = 'multi-grade-group';
      const hasSub = Array.isArray(level.grades) && level.grades.length > 0;
      
      group.innerHTML = `
        <div class="multi-grade-group-header">
          <label class="multi-grade-group-toggle-label">
            <input type="checkbox" class="multi-grade-group-toggle" data-key="${level.key}">
            <span class="multi-grade-group-title">${level.label}</span>
          </label>
          ${hasSub ? `<button type="button" class="multi-grade-group-collapse" aria-expanded="true">−</button>` : ''}
        </div>
        ${hasSub ? `<div class="multi-grade-group-items">
          ${level.grades.map(g => `
            <label class="multi-grade-group-item">
              <input type="checkbox" class="multi-grade-checkbox" value="${g.v}">
              <span class="multi-grade-item-label">${g.l}</span>
            </label>
          `).join('')}
        </div>` : ''}
      `;
      container.appendChild(group);
    });

    // ✅ BOOK: Auto-check sub-grades when main is checked
    container.querySelectorAll('.multi-grade-group-toggle').forEach(tg => {
      tg.addEventListener('change', () => {
        const group = tg.closest('.multi-grade-group');
        const items = group.querySelectorAll('.multi-grade-checkbox:not(.multi-grade-group-toggle)');
        
        if (items.length > 0) {
          items.forEach(cb => {
            const lbl = cb.closest('label') || cb.parentElement;
            const st = window.getComputedStyle(lbl);
            const allowed = !cb.disabled && st.display !== 'none';
            if (allowed) cb.checked = tg.checked;
            else if (!tg.checked) cb.checked = false;
          });
        }

        const itemsContainer = group.querySelector('.multi-grade-group-items');
        const collapseBtn = group.querySelector('.multi-grade-group-collapse');

        if (items.length > 0 && itemsContainer) {
          if (tg.checked) {
            itemsContainer.style.display = 'flex';
            if (collapseBtn) {
              collapseBtn.textContent = '−';
              collapseBtn.setAttribute('aria-expanded','true');
            }
          } else {
            itemsContainer.style.display = 'none';
            if (collapseBtn) {
              collapseBtn.textContent = '+';
              collapseBtn.setAttribute('aria-expanded','false');
            }
          }
        }

        updateGradeHeaderCount(group);
      });
    });
  }
  // ==========================================
  // UNIFORM, SCHOOL SUPPLIES, SCHOOL MATERIALS & MISCELLANEOUS: Main grades ONLY (no groups)
  // ==========================================
  else {
    const nonBookLevels = [
      { v: 'pre-elem', l: 'Pre-Elementary' },
      { v: 'elem', l: 'Elementary' },
      { v: 'jhs', l: 'Junior High School' },
      { v: 'shs', l: 'Senior High School' },
      { v: 'college', l: 'College' }
    ];

    // Create a single flat container (no accordion groups)
    const flatContainer = document.createElement('div');
    flatContainer.className = 'multi-grade-row';
    flatContainer.style.display = 'flex';
    flatContainer.style.flexWrap = 'wrap';
    flatContainer.style.gap = '10px';

    nonBookLevels.forEach(level => {
      const label = document.createElement('label');
      label.className = 'multi-grade-row-item';
      label.innerHTML = `
        <input type="checkbox" class="multi-grade-row-checkbox" value="${level.v}">
        <span class="multi-grade-item-label">${level.l}</span>
      `;
      flatContainer.appendChild(label);
    });

    container.appendChild(flatContainer);
  }

  // ==========================================
  // COLLAPSE BUTTON HANDLER (Book only)
  // ==========================================
  container.querySelectorAll('.multi-grade-group-collapse').forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      const group = btn.closest('.multi-grade-group');
      const items = group.querySelector('.multi-grade-group-items');
      if (!items) return;
      const expanded = window.getComputedStyle(items).display !== 'none';
      if (expanded) {
        items.style.display = 'none';
        btn.textContent = '+';
        btn.setAttribute('aria-expanded', 'false');
      } else {
        items.style.display = 'flex';
        btn.textContent = '−';
        btn.setAttribute('aria-expanded', 'true');
      }
    });
  });

  // ==========================================
  // CHECKBOX CHANGE HANDLER (All categories)
  // ==========================================
  container.querySelectorAll('.multi-grade-checkbox, .multi-grade-row-checkbox').forEach(cb => {
    cb.addEventListener('change', (e) => {
      const group = cb.closest('.multi-grade-group');
      
      if (group) {
        const isMainToggle = cb.classList.contains('multi-grade-group-toggle');
        if (!isMainToggle && cb.checked) {
          const mainToggle = group.querySelector('.multi-grade-group-toggle');
          if (mainToggle) mainToggle.checked = true;
        }
        updateGradeHeaderCount(group);
      }

      // Auto-generate book name if needed
      const subId = containerId === 'gradeSelectionContainer'
        ? 'newItemSubCategory'
        : 'editItemSubCategory';

      const catId = containerId === 'gradeSelectionContainer'
        ? 'newItemCategory'
        : 'editItemCategory';

      const catEl = document.getElementById(catId);
      
      if (getCategoryName(catEl) === 'book' && isBookWithPreset(subId, catId)) {
        autoGenerateBookItemName(containerId, subId);
      }
    });
  });
}

function isBookWithPreset(subSelectId, categoryId) {
  const cat = document.getElementById(categoryId);
  if (!cat || getCategoryName(cat) !== 'book') return false;

  const sub = document.getElementById(subSelectId);
  const opt = sub?.selectedOptions?.[0];

  return opt?.dataset?.isPreset === '1';
}

function updateGradeHeaderCount(groupEl) {
  if (!groupEl) return;

  // Count only visible & enabled child checkboxes
  const childCheckboxes = Array.from(
    groupEl.querySelectorAll('.multi-grade-checkbox')
  );

  const visibleChildren = childCheckboxes.filter(cb => {
    const lbl = cb.closest('label') || cb.parentElement;
    if (!lbl) return false;
    const style = window.getComputedStyle(lbl);
    return style.display !== 'none' && !cb.disabled;
  });

  const checkedVisible = visibleChildren.filter(cb => cb.checked).length;

  // Update only the title span text
  const titleSpan = groupEl.querySelector('.multi-grade-group-title');
  if (titleSpan) {
    const base =
      titleSpan.dataset.base ||
      titleSpan.textContent.trim().split('(')[0].trim();

    titleSpan.dataset.base = base;

    // Show count ONLY if there are visible children AND at least one checked
    titleSpan.textContent =
      visibleChildren.length > 0 && checkedVisible > 0
        ? `${base} (${checkedVisible} selected)`
        : base;
  }

  // Synchronize main toggle ONLY when there are visible children
  const mainToggle = groupEl.querySelector('.multi-grade-group-toggle');
  if (mainToggle) {
    mainToggle.disabled = false;

    if (visibleChildren.length > 0) {
      mainToggle.checked = checkedVisible > 0;
    }
    // IMPORTANT: do NOT force mainToggle.checked = false
    // when there are zero visible children
  }
}

function getSelectedGrades(containerId = 'gradeSelectionContainer') {
  const results = [];
  const container = document.getElementById(containerId);
  if (!container) return results;

  // Determine category name (lowercase)
  let category = '';
  if (containerId === 'editGradeSelectionContainer') {
    category = getCategoryName(document.getElementById('editItemCategory'));
  } else if (containerId === 'editGradeSelectionContainerVariant') {
    // For the Edit Item & Variant modal, look at editItemVariantCategory
    const categoryInput = document.getElementById('editItemVariantCategory');
    if (categoryInput) {
      category = getCategoryName(categoryInput);
    } else if (editingItem && editingItem.category) {
      category = editingItem.category.toLowerCase();
    }
  } else if (containerId.includes('bookEdit')) {
    category = 'book';
  } else {
    category = getCategoryName(document.getElementById('newItemCategory'));
  }

  // ==========================================
  // BOOK: Include main + selected sub-grades
  // ==========================================
  if (isBookCategory(category)) {
    container.querySelectorAll('.multi-grade-group').forEach(group => {
      const mainToggle = group.querySelector('.multi-grade-group-toggle');
      const mainKey = mainToggle?.dataset?.key || '';

      const allChildCheckboxes = Array.from(
        group.querySelectorAll('.multi-grade-group-item .multi-grade-checkbox')
      );
      const visibleChildren = allChildCheckboxes.filter(cb => {
        const lbl = cb.closest('label') || cb.parentElement;
        if (!lbl) return false;
        const style = window.getComputedStyle(lbl);
        return style.display !== 'none' && !cb.disabled;
      });

      const childChecked = visibleChildren.filter(cb => cb.checked).map(cb => cb.value);
      const hasVisibleChildren = visibleChildren.length > 0;

      // Add main grade
      if (mainToggle && mainToggle.checked) {
        if (mainKey) results.push(mainKey);
      }

      // Add selected sub-grades
      if (childChecked.length > 0) {
        results.push(...childChecked);
      }
    });
  }
  // ==========================================
  // UNIFORM & MISC: Only main grades (flat)
  // ==========================================
  else {
    const mainCheckboxes = container.querySelectorAll('.multi-grade-row-checkbox');
    mainCheckboxes.forEach(cb => {
      if (cb.checked) {
        results.push(cb.value);
      }
    });
  }

  // Remove duplicates
  return Array.from(new Set(results));
}
function populateEditGradeSelection(item, containerIdOverride = null, subSelId = null) {
  if (!item) return;

  // Normalize category and grade_levels
  const category = item.category || 'misc';
  item.grade_levels = item.grade_levels || item.grades || []; // fallback if grades stored differently

  // Determine container for checkboxes
  const containerId = containerIdOverride || 'editGradeSelectionContainer';
  const container = document.getElementById(containerId);
  if (!container) return;

  // 1️⃣ Render fresh grade UI
  renderGradeSelection(category, containerId);

  // 2️⃣ Determine sub-category select element
  const subSel = document.getElementById(subSelId || 'editItemSubCategory');

  // 3️⃣ Helper: read allowed grades from selected sub-category
  const getAllowedSet = () => {
    const opt = subSel?.selectedOptions?.[0];
    const allowedRaw = opt?.dataset?.allowed || '';
    return new Set(
      allowedRaw.split(',').map(v => v.trim()).filter(Boolean)
    );
  };

  // 4️⃣ Pre-check item’s existing grades (before filtering)
  if (Array.isArray(item.grade_levels)) {
    item.grade_levels.forEach(code => {
      const cb = container.querySelector(`input[type="checkbox"][value="${code}"]`);
      if (cb) cb.checked = true;
    });
  }

  // 5️⃣ Apply sub-category filter AFTER pre-checking
  if (subSel) {
    applySubCategoryGradeFilter(subSel, containerId);
  }

  // 6️⃣ Mark allowed / invalid grades visually
  markAllowedAndInvalid(item, containerId);

  // 7️⃣ Update header counts
  container.querySelectorAll('.multi-grade-group')
    .forEach(group => updateGradeHeaderCount(group));

  // 8️⃣ Attach change handler once
  if (subSel && !subSel._editGradeFilterAttached) {
    subSel.addEventListener('change', () => {
      applySubCategoryGradeFilter(subSel, containerId);

      // Only update visuals; do NOT auto-check/uncheck grades
      markAllowedAndInvalid(item, containerId);

      container.querySelectorAll('.multi-grade-group')
        .forEach(group => updateGradeHeaderCount(group));
    });

    subSel._editGradeFilterAttached = true;
  }




  // small helper to mark allowed vs not allowed and to mark invalid selections
  function markAllowedAndInvalid(itemObj, cid) {
    const allowedSet = getAllowedSet();
    const cont = document.getElementById(cid);
    if (!cont) return;

    // clear previous markers
    cont.querySelectorAll('.multi-grade-item-label, .multi-grade-group-title').forEach(el => {
      el.classList.remove('grade-allowed', 'grade-not-allowed', 'grade-invalid');
      el.removeAttribute('title');
    });

    // mark allowed vs not-allowed according to allowedSet
    cont.querySelectorAll('.multi-grade-checkbox, .multi-grade-group-toggle').forEach(chk => {
      const label = chk.closest('label')?.querySelector('.multi-grade-item-label, .multi-grade-group-title') || chk.closest('label');
      const value = chk.classList.contains('multi-grade-group-toggle') ? (chk.dataset?.key || '') : chk.value;
      if (!label) return;
      if (allowedSet.size === 0 || allowedSet.has(value)) {
        label.classList.add('grade-allowed');
      } else {
        label.classList.add('grade-not-allowed');
        label.title = 'Not allowed by selected sub-category';
      }
    });

    // Now mark item-assigned grades and flag invalid ones
    const selectedCodes = Array.isArray(itemObj.grade_levels)
      ? itemObj.grade_levels
      : (String(itemObj.grade_level || '')).split(',').map(s => s.trim()).filter(Boolean);

    selectedCodes.forEach(code => {
      // try main toggle
      const main = cont.querySelector(`.multi-grade-group-toggle[data-key="${code}"]`);
      if (main) {
        const label = main.closest('label')?.querySelector('.multi-grade-group-title');
        if (label) {
          // mark selection visually
          main.checked = true;
          label.classList.add('grade-allowed'); // default; we will mark invalid below if needed
        }
        // ensure child items are expanded for visibility
        const group = main.closest('.multi-grade-group');
        const itemsContainer = group?.querySelector('.multi-grade-group-items');
        if (itemsContainer) itemsContainer.style.display = 'flex';
        updateGradeHeaderCount(group);
        return;
      }

      // try child checkbox
      const child = cont.querySelector(`.multi-grade-checkbox[value="${code}"]`);
      if (child) {
        const lbl = child.closest('label');
        const labelText = lbl?.querySelector('.multi-grade-item-label') || lbl;
        // Check it (if enabled). If disabled by subcat, mark invalid.
        if (!child.disabled && window.getComputedStyle(lbl).display !== 'none') {
          child.checked = true;
          if (labelText) labelText.classList.add('grade-allowed');
        } else {
          // mark invalid selection visually (user assigned but sub-category doesn't allow)
          if (labelText) {
            labelText.classList.add('grade-invalid');
            labelText.title = 'This grade is assigned to the item but is not allowed by the selected sub-category';
          }
        }
        // ensure its parent group reflects count
        const g = child.closest('.multi-grade-group');
        if (g) {
          const itemsContainer = g.querySelector('.multi-grade-group-items');
          if (itemsContainer) itemsContainer.style.display = 'flex';
          updateGradeHeaderCount(g);
        }
      }
    });
  }

  // After initial render, apply sub-category filter (so allowed/disallowed classes are correct)
  if (subSel) applySubCategoryGradeFilter(subSel, containerId);

  // After a short delay (allow DOM event listeners to attach), mark allowed/invalid and pre-check item grades
  setTimeout(() => {
    markAllowedAndInvalid(item, containerId);
  }, 60);
}

function handleCategoryChange() {
  const sel = document.getElementById('newItemCategory');
  const categoryId = parseInt(sel?.value) || 0;
  const categoryName = getCategoryName(sel);
  const isBook = isBookCategory(categoryId) || isBookCategory(categoryName);
  // Update sub-category list for the selected category id
  loadSubCategories(categoryId);
  const itemNameInput = document.getElementById('newItemName');
  const container = document.getElementById('newVariantContainer');
  const variantCards = container?.querySelectorAll('.inventory-variant');

  const gradeWrapper = document.getElementById('gradeSelectionWrapper'); // Multi-grade wrapper

  // ⚠️ Warn before clearing variants, but NOT when opening Add Item modal (which always resets)
  // Only show confirm if: not in Add Item modal (i.e., not when container is 'newVariantContainer' and modal is not just being opened)
  const isAddItemModal = container && container.id === 'newVariantContainer' && document.getElementById('add_item_modal')?.classList.contains('show');
  // No alert or confirm when changing category; just clear variants silently.

  /* =============================
     Item Name Behavior
  ============================== */
  if (isBook) {
    // Make editable only when sub-category is NOT a preset.
    updateBookNameEditability('newItemSubCategory', 'newItemName', 'gradeSelectionContainer');
    // Clear value when opening Add modal to avoid stale auto-generated names
    itemNameInput.value = '';
  } else {
    itemNameInput.readOnly = false;
    itemNameInput.placeholder = 'Enter item name';
    itemNameInput.value = '';
  }

  /* =============================
     Clear Variants
  ============================== */
  container.innerHTML = '';
  addVariantFieldToModal();

  /* =============================
     Toggle Level Selectors
  ============================== */
  // Render the multi-grade selection UI for the selected category
  if (gradeWrapper) gradeWrapper.style.display = 'block';
  renderGradeSelection(categoryName);
}

// Toggle book item name editability based on sub-category preset flag
function updateBookNameEditability(
  subSelectId = 'newItemSubCategory',
  itemNameId = 'newItemName',
  gradeContainerId = 'gradeSelectionContainer'
) {
  const subSel = document.getElementById(subSelectId);
  const itemNameInput = document.getElementById(itemNameId);
  if (!subSel || !itemNameInput) return;

  // Determine matching category select (Add vs Edit)
  const categoryId =
    subSelectId === 'newItemSubCategory'
      ? 'newItemCategory'
      : 'editItemCategory';

  const categoryEl = document.getElementById(categoryId);

  const isPreset =
    subSel.selectedOptions?.[0]?.dataset?.isPreset === '1';

  const isBook = isBookCategory(categoryEl);  // helper handles id or name

  // 🔒 ONLY lock + auto-generate for BOOK + PRESET
  if (isBook && isPreset) {
    itemNameInput.readOnly = true;
    itemNameInput.placeholder = '[Auto-generated from Grade]';

    autoGenerateBookItemName(
      gradeContainerId,
      subSelectId,
      itemNameId
    );
  } else {
    itemNameInput.readOnly = false;
    itemNameInput.placeholder = 'Enter item name';
  }
}


// Load sub-categories and attach allowed grade codes to option.dataset.allowed
async function loadSubCategories(category, selectId = 'newItemSubCategory') {
  const sel = document.getElementById(selectId);
  if (!sel) return;
  sel.innerHTML = '<option value="0">None</option>';
  try {
    const res = await fetch('php/get_sub_categories.php?category=' + encodeURIComponent(category));
    const data = await res.json();
    if (data && data.status === 'success') {
      data.data.forEach(sc => {
        const opt = document.createElement('option');
        opt.value = sc.id;
        opt.textContent = sc.name + (sc.is_preset ? ' (preset)' : '');
        opt.dataset.allowed = Array.isArray(sc.allowed_grades) ? sc.allowed_grades.join(',') : '';
        opt.dataset.isPreset = sc.is_preset ? '1' : '0';
        sel.appendChild(opt);
      });
    }
  } catch (e) {
    console.error('Error loading sub-categories:', e);
  }

  // helper: prefer the combined-modal name input if present, otherwise the single-edit name
  const resolvedEditNameId = document.getElementById('editItemVariantName') ? 'editItemVariantName' : 'editItemName';

  // apply filter when selection changes
  sel.addEventListener('change', () => {
    const containerForGrades = selectId === 'editItemSubCategory' ? 'editGradeSelectionContainer' : 'gradeSelectionContainer';
    applySubCategoryGradeFilter(sel, containerForGrades);

    if (selectId === 'newItemSubCategory') updateBookNameEditability('newItemSubCategory', 'newItemName', 'gradeSelectionContainer');
    else if (selectId === 'editItemSubCategory') updateBookNameEditability('editItemSubCategory', resolvedEditNameId, 'editGradeSelectionContainer');

    const catId = selectId === 'newItemSubCategory' ? 'newItemCategory' : 'editItemCategory';

    if (isBookWithPreset(selectId, catId)) {
      autoGenerateBookItemName(containerForGrades, selectId, resolvedEditNameId);
    }
  });

  // If a subcategory is already selected, apply its filter now
  if (sel.value && sel.value !== '0') {
    const containerForGrades = selectId === 'editItemSubCategory' ? 'editGradeSelectionContainer' : 'gradeSelectionContainer';
    applySubCategoryGradeFilter(sel, containerForGrades);
    if (selectId === 'newItemSubCategory') updateBookNameEditability('newItemSubCategory', 'newItemName', 'gradeSelectionContainer');
    else if (selectId === 'editItemSubCategory') updateBookNameEditability('editItemSubCategory', resolvedEditNameId, 'editGradeSelectionContainer');
  }
}

// Hide/disable grade checkboxes not allowed by the selected sub-category
function applySubCategoryGradeFilter(
  selElement,
  containerId = 'gradeSelectionContainer'
) {
  if (!selElement) return;

  const container = document.getElementById(containerId);
  if (!container) return;

  const opt = selElement.selectedOptions?.[0];
  const allowedRaw = opt?.dataset?.allowed || '';
  const allowedSet = new Set(
    allowedRaw.split(',').map(v => v.trim()).filter(Boolean)
  );

  // Always include main/broad grade keys so main groups (Pre-Elementary..College
['pre-elem', 'elem', 'jhs', 'shs', 'college'].forEach(k => allowedSet.add(k));

  // -----------------------------
  // Book (detailed) checkboxes
  // -----------------------------
  container.querySelectorAll('.multi-grade-checkbox').forEach(cb => {
    const label = cb.closest('label') || cb.parentElement;
    if (!label) return;

    const isAllowed =
      allowedSet.size === 0 || allowedSet.has(cb.value);

    if (isAllowed) {
      label.style.display = '';
      cb.disabled = false;
    } else {
      cb.checked = false;
      cb.disabled = true;
      label.style.display = 'none';
    }
  });

  // -----------------------------
  // Non-book row-level checkboxes
  // -----------------------------
  const rowCheckboxes = container.querySelectorAll('.multi-grade-row-checkbox');
  if (rowCheckboxes.length) {
    if (allowedSet.size === 0) {
      rowCheckboxes.forEach(cb => {
        const lbl = cb.closest('label') || cb.parentElement;
        if (lbl) lbl.style.display = '';
        cb.disabled = false;
      });
    } else {
      const allowedLevels = new Set();

      allowedSet.forEach(v => {
        if (['pre-elem', 'elem', 'jhs', 'shs', 'college'].includes(v)) {
          allowedLevels.add(v);
        } else {
          const mapped = mapGradeToLevel(v);
          if (mapped) allowedLevels.add(mapped);
        }
      });

      rowCheckboxes.forEach(cb => {
        const lbl = cb.closest('label') || cb.parentElement;
        const lvl = cb.value;

        if (allowedLevels.has(lvl)) {
          if (lbl) lbl.style.display = '';
          cb.disabled = false;
        } else {
          cb.checked = false;
          cb.disabled = true;
          if (lbl) lbl.style.display = 'none';
        }
      });
    }
  }

  // -----------------------------
  // Group-level visibility & main toggle logic
  // -----------------------------
  container.querySelectorAll('.multi-grade-group').forEach(group => {
    const mainToggle = group.querySelector('.multi-grade-group-toggle');
    const mainKey = mainToggle?.dataset?.key || '';

    const childItems = Array.from(
      group.querySelectorAll('.multi-grade-group-item')
    );

    const hasVisibleChild = childItems.some(item => {
      const style = window.getComputedStyle(item).display;
      const cb = item.querySelector('input[type="checkbox"]');
      return style !== 'none' && cb && !cb.disabled;
    });

    if (allowedSet.size === 0) {
      // No restriction
      group.style.display = '';
      if (mainToggle) mainToggle.disabled = false;
    } else if (allowedSet.has(mainKey) || hasVisibleChild) {
      // Allowed via main OR children
      group.style.display = '';
      if (mainToggle) mainToggle.disabled = false;
    } else {
      // Fully disallowed
      group.style.display = 'none';
      if (mainToggle) {
        mainToggle.checked = false;
        mainToggle.disabled = true;
      }
    }

    // Keep header counts in sync
    updateGradeHeaderCount(group);
  });

  // -----------------------------
  // Collapse button visibility
  // -----------------------------
  container.querySelectorAll('.multi-grade-group').forEach(group => {
    const collapseBtn = group.querySelector('.multi-grade-group-collapse');
    if (!collapseBtn) return;

    const childItems = Array.from(
      group.querySelectorAll('.multi-grade-group-item')
    );

    const hasVisibleChild = childItems.some(item => {
      const style = window.getComputedStyle(item).display;
      return style !== 'none';
    });

    collapseBtn.style.display = hasVisibleChild ? '' : 'none';
  });

  // -----------------------------
  // Auto book name update
  // -----------------------------
  if (
    containerId === 'gradeSelectionContainer' &&
    getCategoryName('newItemCategory') === 'book'
  ) {
    autoGenerateBookItemName();
  }
}
function autoGenerateBookItemName(gradeContainerId = 'gradeSelectionContainer', subSelectId = null, itemNameId = null) {
  // Determine IDs based on container
  if (!subSelectId) {
    if (gradeContainerId === 'gradeSelectionContainer') {
      subSelectId = 'newItemSubCategory';
    } else if (gradeContainerId.includes('bookEdit')) {
      subSelectId = 'bookEditSubCategory';
    } else {
      subSelectId = 'editItemSubCategory';
    }
  }
  if (!itemNameId) {
    if (gradeContainerId === 'gradeSelectionContainer') {
      itemNameId = 'newItemName';
    } else if (gradeContainerId.includes('bookEdit')) {
      itemNameId = 'bookEditItemName';
    } else {
      itemNameId = 'editItemName';
    }
  }

  // For book edit modal, category is always 'book'; otherwise check the category element
  if (!gradeContainerId.includes('bookEdit')) {
    const categoryEl = document.getElementById(gradeContainerId === 'gradeSelectionContainer' ? 'newItemCategory' : 'editItemCategory');
    if (!categoryEl || getCategoryName(categoryEl) !== 'book') return;
  }

  const subSelect = document.getElementById(subSelectId);
  const selectedSub = subSelect?.selectedOptions?.[0];
  const isPreset = selectedSub?.dataset?.isPreset === '1';
  if (!isPreset) return;

  const itemNameInput = document.getElementById(itemNameId);
  if (!itemNameInput) return;

  const selectedGrades = getSelectedGrades(gradeContainerId);
  if (!selectedGrades || selectedGrades.length === 0) return;

  // ---------------------------
  // Categorize grades by level
  // ---------------------------
  const levelsMap = { preElem: [], elem: [], jhs: [], shs: [], college: [] };
  selectedGrades.forEach(code => {
    if (!code) return;

    if (code === 'kindergarten') levelsMap.preElem.push('Kindergarten');
    else if (code.startsWith('grade-')) {
      const n = parseInt(code.split('-')[1], 10);
      if (n >= 1 && n <= 6) levelsMap.elem.push(n);
      else if (n >= 7 && n <= 10) levelsMap.jhs.push(n);
      else if (n >= 11 && n <= 12) levelsMap.shs.push(n);
    }
    else if (code.includes('college')) {
      const m = code.match(/(\d+)/);
      if (m) levelsMap.college.push(parseInt(m[1], 10));
    }
  });

  // ---------------------------
  // Helper: format numeric ranges
  // e.g., [1,2,4,5] => "1–2,4–5"
  // ---------------------------
  function formatRanges(nums) {
    if (!nums || nums.length === 0) return '';
    nums = Array.from(new Set(nums)).sort((a, b) => a - b);
    const ranges = [];
    let start = nums[0], end = nums[0];
    for (let i = 1; i <= nums.length; i++) {
      if (nums[i] === end + 1) end = nums[i];
      else { ranges.push(start === end ? `${start}` : `${start}–${end}`); start = nums[i]; end = nums[i]; }
    }
    return ranges.join(',');
  }

  // ---------------------------
  // Helper: get school level name from key
  // ---------------------------
  const levelOrder = ['preElem', 'elem', 'jhs', 'shs', 'college'];
  const levelNamesMap = { preElem: 'Pre-Elementary', elem: 'Elementary', jhs: 'Junior High School', shs: 'Senior High School', college: 'College' };

  // ---------------------------
  // Build grade labels
  // ---------------------------
  const gradeLabels = [];
  if (levelsMap.preElem.length) gradeLabels.push('Kindergarten');
  if (levelsMap.elem.length) gradeLabels.push('Grade ' + formatRanges(levelsMap.elem));
  if (levelsMap.jhs.length) gradeLabels.push('Grade ' + formatRanges(levelsMap.jhs));
  if (levelsMap.shs.length) gradeLabels.push('Grade ' + formatRanges(levelsMap.shs));
  if (levelsMap.college.length) {
    const years = levelsMap.college.sort((a,b)=>a-b);
    gradeLabels.push(years.length === 1 ? `${years[0]}${getOrdinalSuffix(years[0])} Year` : `${years[0]}${getOrdinalSuffix(years[0])}-${years[years.length-1]}${getOrdinalSuffix(years[years.length-1])} Year`);
  }

  // ---------------------------
  // Build school level labels
  // Merge consecutive levels (e.g., Elementary → Junior → Senior High)
  // ---------------------------
  const selectedLevels = levelOrder.filter(lvl => levelsMap[lvl].length);
  const schoolLevels = [];
  let start = 0;
  while (start < selectedLevels.length) {
    let end = start;
    while (end+1 < selectedLevels.length && levelOrder.indexOf(selectedLevels[end+1]) - levelOrder.indexOf(selectedLevels[end]) === 1 && selectedLevels[end+1] !== 'college') {
      end++;
    }
    if (start === end) schoolLevels.push(levelNamesMap[selectedLevels[start]]);
    else schoolLevels.push(`${levelNamesMap[selectedLevels[start]]}–${levelNamesMap[selectedLevels[end]]}`);
    start = end + 1;
  }

  const gradeLabel = gradeLabels.length === 1 ? gradeLabels[0] : 'Various Grades';
  const schoolLevel = schoolLevels.length === 1 ? schoolLevels[0] : schoolLevels.join(' & ');

  itemNameInput.value = `${gradeLabel} – ${schoolLevel}`;
}


/* 🔢 Helper for ordinal suffix (1st, 2nd, 3rd, 4th, etc.) */
function getOrdinalSuffix(num) {
  num = parseInt(num, 10);
  if (num === 1) return 'st';
  if (num === 2) return 'nd';
  if (num === 3) return 'rd';
  return 'th';
}



/* Backwards-compat: keep addVariantField alias if other code calls it */
function addVariantField() { addVariantFieldToModal(); }

/* ======================
   CLICK OUTSIDE MODAL -> CLOSE
   (click on overlay closes the modal)
   ====================== */
window.addEventListener('click', function(e) {
  document.querySelectorAll('.inventory-modal.show').forEach(modal => {
    // Do NOT close the Add Item modal when clicking the backdrop
    if (modal.id === 'add_item_modal') return;
    // If clicked directly on modal overlay (not content) -> close
    if (e.target === modal) closeModal(modal.id);
  });
});

/* ======================
   DEBUG / Sanity checks (optional)
   - Run once to ensure containers exist
   ====================== */
(function modalSanity() {
  const needed = ['add_item_modal','newVariantContainer','add_variant_modal','addVariantFields'];
  needed.forEach(id => {
    const el = document.getElementById(id);
    if (!el) console.info('modal helper: element not found (that may be ok):', id);
  });
})();


document.querySelector('#add_item_modal .inventory-edit-form').addEventListener('submit', function(e) {
  e.preventDefault();
  saveItemAndVariants();
});

// click handler for the generic close buttons
// this keeps the markup simpler (no need for individual onclicks)
// and ensures the correct modal is closed even if the button is
// moved around in the DOM.
document.addEventListener('click', function(e) {
  if (e.target.classList.contains('inventory-close-btn')) {
    const modal = e.target.closest('.inventory-modal');
    if (modal && modal.id) {
      closeModal(modal.id);
    }
  }
});

// ESC key should dismiss any open modal (or the image viewer)
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') {
    // try regular inventory modals first; close the topmost one
    let openModals = document.querySelectorAll('.inventory-modal.show');
    if (openModals.length) {
      const modal = openModals[openModals.length - 1];
      closeModal(modal.id);
      return;
    }
    // fallback: some code paths show modals by changing display only
    const flexModal = Array.from(document.querySelectorAll('.inventory-modal'))
      .find(m => m.style.display === 'flex');
    if (flexModal && flexModal.id) {
      closeModal(flexModal.id);
      return;
    }
    // if still nothing, see if image viewer is open
    if (document.getElementById('image_viewer_modal')?.style.display === 'flex') {
      closeImageViewer();
    }
  }
});

// ======================
// ITEM & VARIANT EDIT MODAL
// ======================

function openBookEditModal(idOrTitle) {
  editingItem = inventoryData.find(i => i.id == idOrTitle);
  if (!editingItem) return;

  let modal = document.getElementById('book_edit_modal');
  if (!modal) {
    modal = document.createElement('div');
    modal.id = 'book_edit_modal';
    modal.className = 'inventory-modal';
    modal.innerHTML = `
    <button class="inventory-close-btn" onclick="closeBookEditModal()">×</button>
      <div class="inventory-modal-content" style="max-height:90vh; overflow-y:auto;">
        
        <h2>Edit Book</h2>

        <form onsubmit="event.preventDefault(); saveBookEdit();">

          <label>Item Name
            <input type="text" id="bookEditItemName">
          </label>

          <label>Category
            <input type="text" id="bookEditCategory" readonly>
          </label>

          <div class="grade-selection" id="bookEditGradeSelectionContainer">
            <label class="form-label">Grade / Levels</label>
            <div id="bookEditGradeSelectionContainerInner"></div>
          </div>

         <div class="variant-image-wrapper">
    <span style="font-weight:600; font-size: 0.85rem; color: #1e293b; display: block; margin-bottom: 8px; text-align: center;">Book Image</span>

    <label for="bookEditImageInput" class="variant-image-dropzone" id="bookEditDropzone">
        <div class="dropzone-content" id="bookEditContent">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                <circle cx="12" cy="13" r="4"></circle>
            </svg>
            <span style="font-size: 0.75rem; color: #64748b; margin-top: 8px; display: block;">Click to change image</span>
        </div>

        <img id="bookEditImagePreview" class="variant-preview-img" style="display:none; width: 100%; height: 100%; object-fit: contain; background: white;">
    </label>

    <input type="file" 
           id="bookEditImageInput" 
           accept="image/*" 
           style="display:none;" 
           onchange="previewBookImage(event)">
</div>
          <button type="submit" class="inventory-save-btn">Save Changes</button>
        </form>
      </div>
    `;
    document.body.appendChild(modal);
  }

  // Populate basics
  modal.querySelector('#bookEditItemName').value = editingItem.item || '';
  // display category name (lookup via id for consistency)
  const bookCatName = categoriesList.find(c => c.id === editingItem.category_id)?.name || editingItem.category || 'book';
  modal.querySelector('#bookEditCategory').value = bookCatName.charAt(0).toUpperCase() + bookCatName.slice(1);
  modal.querySelector('#bookEditImagePreview').src = editingItem.image || '';
  // keep category_id for save
  modal.dataset.categoryId = editingItem.category_id || 0;

  const gradeContainerId = 'bookEditGradeSelectionContainerInner';
  const itemNameInput = modal.querySelector('#bookEditItemName');

  // 1️⃣ Render grades (BOOK = main + sub grades 6-22 from grade_levels table)
  renderGradeSelection('book', gradeContainerId);

  // 2️⃣ Pre-check existing grades with proper setup
  if (Array.isArray(editingItem.grade_levels) && editingItem.grade_levels.length > 0) {
    const gradeContainer = document.getElementById(gradeContainerId);
    
    editingItem.grade_levels.forEach(code => {
      // First try to find as sub-grade
      let cb = gradeContainer.querySelector(`input[type="checkbox"][value="${code}"]`);
      if (cb) {
        cb.checked = true;
        // Ensure parent group is also expanded
        const group = cb.closest('.multi-grade-group');
        if (group) {
          const mainToggle = group.querySelector('.multi-grade-group-toggle');
          const itemsContainer = group.querySelector('.multi-grade-group-items');
          const collapseBtn = group.querySelector('.multi-grade-group-collapse');
          
          if (itemsContainer) itemsContainer.style.display = 'flex';
          if (collapseBtn) {
            collapseBtn.textContent = '−';
            collapseBtn.setAttribute('aria-expanded', 'true');
          }
        }
      }
    });
  }

  // 3️⃣ Update group header counts to show selected grades
  const gradeContainer = document.getElementById(gradeContainerId);
  if (gradeContainer) {
    gradeContainer.querySelectorAll('.multi-grade-group').forEach(group => {
      updateGradeHeaderCount(group);
    });
  }

  // 4️⃣ Image file change handler
  const imageInput = modal.querySelector('#bookEditImageInput');
  if (imageInput) {
    imageInput.addEventListener('change', function(e) {
      const file = e.target.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = ev => {
          modal.querySelector('#bookEditImagePreview').src = ev.target.result;
        };
        reader.readAsDataURL(file);
      }
    });
  }

  modal.style.display = 'flex';
}



function closeBookEditModal() {
  const modal = document.getElementById('book_edit_modal');
  if (modal) modal.style.display = 'none';
}

function saveBookEdit() {
  if (!editingItem) return;

  const modal = document.getElementById('book_edit_modal');
  if (!modal) return;

  const id = editingItem.id;
  const itemName = modal.querySelector('#bookEditItemName')?.value?.trim() || '';
  const imageFile = modal.querySelector('#bookEditImageInput')?.files?.[0] || null;

  if (!itemName) {
    alert('❗ Please fill in Item Name.');
    return;
  }

  // Collect selected grades from the modal
  const selectedGrades = getSelectedGrades('bookEditGradeSelectionContainerInner');
  if (!selectedGrades || selectedGrades.length === 0) {
    alert('❗ Please select at least one grade level.');
    return;
  }

  const formData = new FormData();
  formData.append('id', id);
  formData.append('item', itemName);
  // send numeric category_id instead of string
  formData.append('category_id', editingItem.category_id || modal.dataset.categoryId || 0);

  // Append all selected grades
  selectedGrades.forEach(g => formData.append('grade_levels[]', g));

  if (imageFile) {
    formData.append('image', imageFile);
  }

  try {
    fetch('php/edit_inventory.php', {
      method: 'POST',
      body: formData
    })
    .then(res => res.json())
    .then(data => {
      if (data && data.status === 'success') {
        alert('✅ Book updated successfully!');
        closeBookEditModal();
        fetchInventory(); // Refresh the inventory display
      } else {
        alert('❗ Failed to update book: ' + (data?.message || 'unknown error'));
      }
    })
    .catch(err => {
      alert('Error updating book: ' + err.message);
    });
  } catch (e) {
    alert('Error: ' + e.message);
  }
}

// --- ITEM + VARIANTS EDIT MODAL ---
function openEditItemVariantModal(id) {
  editingItem = inventoryData.find(i => i.id == id);
  if (!editingItem) return;

  const modal = document.getElementById('edit_item_variant_modal');
  if (!modal) return;

  // Set item name
  const itemNameInput = modal.querySelector('#editItemVariantName');
  itemNameInput.value = editingItem.item || editingItem.title || '';

  const categoryInput = modal.querySelector('#editItemVariantCategory');
  if (categoryInput) {
    // Look up category name from categoriesList using category_id
    const categoryName = categoriesList.find(c => c.id === editingItem.category_id)?.name || editingItem.category || 'misc';
    categoryInput.value = categoryName.charAt(0).toUpperCase() + categoryName.slice(1);
    categoryInput.disabled = true;
  }

  // Store category_id in modal data for later use
  modal.dataset.categoryId = editingItem.category_id || 0;

  // Reflect dynamic variant section text
  const editItemVariantSectionTitle = modal.querySelector('#editItemVariantSectionTitle');
  if (editItemVariantSectionTitle) {
    editItemVariantSectionTitle.innerText = getVariantLabelByCategoryId(editingItem);
  }

  // ✅ FIXED: Use consistent container IDs
  const gradeContainerId = 'editGradeSelectionContainerVariant';
  const gradeInnerContainerId = 'editGradeSelectionContainerInnerVariant';
  
  const variantContainer = modal.querySelector('#multiEditVariantFieldsVariant');
  const itemImagePreview = modal.querySelector('#editItemVariantImagePreview');
  const imageInput = modal.querySelector('#editItemVariantImageInput');

  // Helper: populate image, variants, and show modal
  function showModalWithContent() {
    // --- ITEM IMAGE ---
    itemImagePreview.src = editingItem.image || '';
    itemImagePreview.style.display = editingItem.image ? 'block' : 'none';
    if (imageInput) {
      imageInput.onchange = function(e) {
        const file = e.target.files[0];
        if (file) {
          const reader = new FileReader();
          reader.onload = ev => {
            itemImagePreview.src = ev.target.result;
            itemImagePreview.style.display = 'block';
          };
          reader.readAsDataURL(file);
        }
      };
    }

    // --- VARIANTS ---
    variantContainer.innerHTML = '';
    // Normalize variants for display
    let variants = Array.isArray(editingItem.variants) ? editingItem.variants : [];
    const isBookEdit = isBookCategory(editingItem);
    const isUniformEdit = isUniformCategory(editingItem);
    const variantNameLabel = getVariantFieldLabelByCategoryId(editingItem);
    variants = variants.map(v => ({
  name: v.variant || v.name || v.title || 'Default',
  title: v.title || '',
  subject: v.subject || '',
  stock: (v.stock !== undefined) ? v.stock : (v.qty !== undefined ? v.qty : 0),
  price: (v.price !== undefined) ? parseFloat(v.price) : 0,
  gender: v.gender || 'Unisex',
  image: v.variant_image || v.image || editingItem.image || '../images/profileIcon.jpg',
  variant_id: v.variant_id || v.id || 0
}));
variants.forEach((v, idx) => {
  const fs = document.createElement('fieldset');
  fs.style.border = "1px solid #ccc";
  fs.style.padding = "10px";
  fs.style.borderRadius = "6px";
  fs.style.marginBottom = "10px";
  fs.innerHTML = `<input type="hidden" class="inventory-edit-variant-id" value="${v.variant_id}">`;
  if (isBookEdit) {
    fs.innerHTML += `
      <label>Book Title
        <input type="text" class="inventory-edit-variant-title" value="${v.title || v.name || ''}" style="width:100%;" required>
      </label>
      <label>Subject
        <input type="text" class="inventory-edit-variant-subject" value="${v.subject || ''}" style="width:100%;" required>
      </label>
      <label>Qty
        <input type="number" class="inventory-edit-variant-qty" value="${v.stock}">
      </label>
      <label>Price (₱)
        <input type="number" class="inventory-edit-variant-price" step="0.01" value="${v.price}">
      </label>
    `;
  } else {
    const genderValue = v.gender || 'Unisex';
    const showGender = isUniformEdit;
    const genderField = showGender ? `
        <label style="flex:1;">Gender
          <select class="inventory-edit-variant-gender" style="width:100%;">
            <option value="Male" ${genderValue === 'Male' ? 'selected' : ''}>Male</option>
            <option value="Female" ${genderValue === 'Female' ? 'selected' : ''}>Female</option>
            <option value="Unisex" ${genderValue === 'Unisex' ? 'selected' : ''}>Unisex</option>
          </select>
        </label>
    ` : '';
    fs.innerHTML += `
      <div style="display:flex; gap:10px; align-items:center; margin-bottom:8px;">
        <label style="flex:1;">${variantNameLabel}
          <input type="text" class="inventory-edit-variant-name" value="${v.name || ''}" style="width:100%;">
        </label>
        ${genderField}
      </div>
      <label>Qty
        <input type="number" class="inventory-edit-variant-qty" value="${v.stock}">
      </label>
      <label>Price (₱)
        <input type="number" class="inventory-edit-variant-price" step="0.01" value="${v.price}">
      </label>
    `;
  }
  variantContainer.appendChild(fs);
});
    modal.style.display = 'flex';
  }

  // --- RENDER GRADE SELECTION (CATEGORY-AWARE) ---
  const gradeOuterContainer = modal.querySelector(`#${gradeContainerId}`);
  if (gradeOuterContainer) {
    const category = editingItem.category || 'misc';
    
    // 1️⃣ Render fresh grade UI (category-aware for BOOK category with sub-grades 6-22)
    renderGradeSelection(category, gradeContainerId);
    
    // 2️⃣ Pre-check existing grades and expand groups
    if (Array.isArray(editingItem.grade_levels) && editingItem.grade_levels.length > 0) {
      editingItem.grade_levels.forEach(code => {
        const cb = gradeOuterContainer.querySelector(`input[type="checkbox"][value="${code}"]`);
        if (cb) {
          cb.checked = true;
          
          // For book category: ensure parent group is expanded
          if (isBookCategory(category)) {
            const group = cb.closest('.multi-grade-group');
            if (group) {
              const itemsContainer = group.querySelector('.multi-grade-group-items');
              const collapseBtn = group.querySelector('.multi-grade-group-collapse');
              
              if (itemsContainer) itemsContainer.style.display = 'flex';
              if (collapseBtn) {
                collapseBtn.textContent = '−';
                collapseBtn.setAttribute('aria-expanded', 'true');
              }
            }
          }
        }
      });
    }
    
    // 3️⃣ Update group header counts if book (shows selected grades)
    if (isBookCategory(category)) {
      gradeOuterContainer.querySelectorAll('.multi-grade-group').forEach(group => {
        updateGradeHeaderCount(group);
      });
    }
  }

  // Show modal with content
  showModalWithContent();
}

// Close modal
function closeEditItemVariantModal() {
  const modal = document.getElementById('edit_item_variant_modal');
  if (modal) {
    modal.style.display = 'none';
    modal.classList.remove('show');
  }
}

async function saveItemVariantEdits() {
  const modal = document.getElementById('edit_item_variant_modal');
  if (!modal || !editingItem) return;

  const itemId = editingItem.id;
  const variantFields = modal.querySelectorAll('#multiEditVariantFieldsVariant fieldset');
  // --- SAVE VARIANTS ---
  for (let i = 0; i < variantFields.length; i++) {
    const fs = variantFields[i];
    const variantId = fs.querySelector('.inventory-edit-variant-id')?.value;
    const qty = fs.querySelector('.inventory-edit-variant-qty')?.value || 0;
    const price = fs.querySelector('.inventory-edit-variant-price')?.value || 0;
    const variantImageFile = fs.querySelector('input[type="file"]')?.files?.[0] || null;
    let variantName = '';
    let variantGender = '';
    let variantTitle = '';
    let variantSubject = '';
    const isBookEdit = isBookCategory(editingItem);
    const isUniformEdit = isUniformCategory(editingItem);

    if (isBookEdit) {
      variantTitle = fs.querySelector('.inventory-edit-variant-title')?.value?.trim() || 'Untitled';
      variantSubject = fs.querySelector('.inventory-edit-variant-subject')?.value?.trim() || '';
      variantName = variantTitle;
    } else {
      variantName = fs.querySelector('.inventory-edit-variant-name')?.value?.trim() || 'Default';
      variantGender = fs.querySelector('.inventory-edit-variant-gender')?.value || '';
    }
    const formDataVariant = new FormData();
    formDataVariant.append('edit_variant_only', '1');
    formDataVariant.append('variant_id', variantId);
    formDataVariant.append('inventory_id', itemId);
    formDataVariant.append('qty', qty);
    formDataVariant.append('price', price);
    if (isBookEdit) {
      formDataVariant.append('variant', variantTitle);
      formDataVariant.append('title', variantTitle);
      formDataVariant.append('subject', variantSubject);
    } else {
      formDataVariant.append('variant', variantName);
      formDataVariant.append('gender', variantGender);
    }
    if (variantImageFile) formDataVariant.append('variant_image', variantImageFile);
    try {
      const resVar = await fetch('php/edit_inventory.php', {
        method: 'POST',
        body: formDataVariant
      });
      const dataVar = await resVar.json();
      if (!dataVar || dataVar.status !== 'success') {
        alert('Failed to update variant: ' + (dataVar?.message || 'unknown'));
        return;
      }
    } catch (e) {
      alert('Error updating variant: ' + e);
      return;
    }
  }

  // --- SAVE ITEM FIELDS ---
  try {
    const itemForm = new FormData();

    itemForm.append('id', itemId);
    itemForm.append('category_id', modal.dataset.categoryId || editingItem.category_id || 0);

    // ✅ Grab all selected grades from the variant modal grade container
    const selectedGrades = getSelectedGrades('editGradeSelectionContainerVariant');
    if (!selectedGrades || !selectedGrades.length) {
      alert('❗ Please select at least one grade level.');
      return;
    }
    selectedGrades.forEach(g => itemForm.append('grade_levels[]', g));

    const itemName = modal.querySelector('#editItemVariantName')?.value?.trim() || '';
    if (itemName) itemForm.append('item', itemName);

    const imageInput = modal.querySelector('#editItemVariantImageInput');
    if (imageInput && imageInput.files.length > 0) itemForm.append('image', imageInput.files[0]);

    const resItem = await fetch('php/edit_inventory.php', {
      method: 'POST',
      body: itemForm
    });
    const dataItem = await resItem.json();
    if (!dataItem || dataItem.status !== 'success') {
      alert('Failed to update item: ' + (dataItem?.message || 'unknown'));
      return;
    }
  } catch (e) {
    alert('Error updating item: ' + e);
    return;
  }

  alert('✅ Item and variants updated successfully!');
  closeEditItemVariantModal();
  await fetchInventory();
  renderInventory(currentPage);
}

// Ensure the form or Save button triggers the new function (form has `onsubmit="event.preventDefault(); saveItemVariantEdits();"` in markup)


// --- OPEN ITEM EDIT MODAL ---
function openItemEditModal(id) {
  editingItem = inventoryData.find(i => i.id == id);
  if (!editingItem) return;

  const modal = document.getElementById('item_edit_modal');
  if (!modal) return;

  modal.querySelector('#editItemName').value = editingItem.item || '';
  
  const categoryInput = modal.querySelector('#editItemCategory');
  // Look up category name from categoriesList using category_id
  const categoryName = categoriesList.find(c => c.id === editingItem.category_id)?.name || editingItem.category || '';
  categoryInput.value = categoryName.charAt(0).toUpperCase() + categoryName.slice(1);
  categoryInput.disabled = true;

  // --- IMAGE PREVIEW LOGIC ---
  const imagePreview = modal.querySelector('#editItemImagePreview');
  if (imagePreview) {
    imagePreview.src = editingItem.image || '';
    imagePreview.style.display = editingItem.image ? 'block' : 'none';
  }
  const imageInput = modal.querySelector('#editItemImageInput');
  if (imageInput && imagePreview) {
    imageInput.value = '';
    imageInput.onchange = function(e) {
      const file = e.target.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = ev => {
          imagePreview.src = ev.target.result;
          imagePreview.style.display = 'block';
        };
        reader.readAsDataURL(file);
      }
    };
  }

  // --- RENDER CATEGORY-AWARE GRADE SELECTION ---
  const category = editingItem.category || 'misc';
  const gradeContainer = modal.querySelector('#editGradeSelectionContainer');
  
  // 1️⃣ Render grade selection UI based on item's current category
  renderGradeSelection(category, 'editGradeSelectionContainer');
  
  // 2️⃣ Pre-check existing grades
  if (Array.isArray(editingItem.grade_levels)) {
    editingItem.grade_levels.forEach(code => {
      const cb = gradeContainer.querySelector(`input[type="checkbox"][value="${code}"]`);
      if (cb) cb.checked = true;
    });
  }
  
  // 3️⃣ Update group header counts if book
  if (isBookCategory(category)) {
    gradeContainer.querySelectorAll('.multi-grade-group').forEach(group => {
      updateGradeHeaderCount(group);
    });
  }

  modal.dataset.itemId = editingItem.id;
  modal.style.display = 'flex';
  modal.classList.add('show');
}

function closeItemEditModal() {
  const modal = document.getElementById('item_edit_modal');
  if (modal) {
    modal.style.display = 'none';
    modal.classList.remove('show');
  }
}

async function saveItemEdits() {
  const modal = document.getElementById('item_edit_modal');
  if (!modal) return;

  const id = modal.dataset.itemId;
  const itemName = modal.querySelector('#editItemName').value.trim();
  const imageInput = modal.querySelector('#editItemImageInput');

  if (!itemName) {
    alert('❗ Please fill in Item Name.');
    return;
  }

  // Collect selected grades
  const selectedGrades = getSelectedGrades('editGradeSelectionContainer');
  if (!selectedGrades || selectedGrades.length === 0) {
    alert('❗ Please select at least one grade level.');
    return;
  }

  const formData = new FormData();
  formData.append('id', id);
  formData.append('item', itemName);
  formData.append('category_id', editingItem?.category_id || 0);
  // ⚠️ Do NOT update category - only update item name and grades

  // Append all selected grades
  selectedGrades.forEach(g => formData.append('grade_levels[]', g));

  // Only append image if a new file is selected
  if (imageInput && imageInput.files.length > 0 && imageInput.files[0]) {
    formData.append('image', imageInput.files[0]);
  }

  try {
    const response = await fetch('php/edit_inventory.php', {
      method: 'POST',
      body: formData,
    });

    const result = await response.json();
    if (result.status === 'success') {
      alert('✅ Item updated successfully!');
      fetchInventory();
      closeItemEditModal();
    } else {
      console.error('❗ Server error:', result);
      alert(`❗ Error: ${result.message}`);
    }
  } catch (err) {
    console.error('❗ Fetch/JS error:', err);
    alert('An unexpected error occurred while saving.');
  }
}



// ======================
// ITEM DELETION
// ======================
function deleteItem(id) {
  if (!confirm('Delete this item and all its variants?')) return;

  fetch('php/delete_inventory.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id: id }) // ✅ pass id directly
  })
    .then(res => res.json())
    .then(data => {
      if (typeof closeItemEditModal === 'function') closeItemEditModal();
      if (typeof closeVariantModal === 'function') closeVariantModal();
      if (typeof closeEditModal === 'function') closeEditModal();
      fetchInventory();
    })
    .catch(e => alert('Error deleting item: ' + e.message));
}

// ======================
// VARIANT DELETION
// ======================
function deleteVariant(itemId, variantIdx) {
  const item = inventoryData.find(i => i.id == itemId);
  if (!item) return;

  const variant = item.variants[variantIdx];
  if (!variant) return;

  if (!confirm('Delete this variant?')) return;

  fetch('php/delete_inventory.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ variant_id: variant.variant_id }) // ✅ use variant_id
  })
    .then(res => res.json())
    .then(data => {
      if (data.status === 'success') {
        // ✅ Close modals if they exist
        if (typeof closeVariantModal === 'function') closeVariantModal();
        if (typeof closeEditItemVariantModal === 'function') closeEditItemVariantModal();
        
        fetchInventory(); // Refresh
        alert('✅ Variant deleted successfully!');
      } else {
        alert('Delete variant failed: ' + data.message);
      }
    })
    .catch(e => alert('Error deleting variant: ' + e.message));
}



// ======================
// VARIANT MODAL LOGIC
// ======================
function openMultiEditVariantModal() {
  if (!editingItem || !Array.isArray(editingItem.variants)) return;

  if (!selectedVariantIndexes.length) {
    alert('Please select at least one variant to edit.');
    return;
  }

  const editVariantModalTitle = document.getElementById('editVariantModalTitle');
  if (editVariantModalTitle) {
    editVariantModalTitle.innerText = getVariantModalTitleByCategoryId(editingItem, editingItem.item || editingItem.title);
  }

  const fieldsDiv = document.getElementById('multiEditVariantFields');
  fieldsDiv.innerHTML = '';
  const variantNameLabel = getVariantFieldLabelByCategoryId(editingItem);
  const isBook = isBookCategory(editingItem);

  if (isBook) {
    // ✅ GROUP VARIANTS BY EDUCATION LEVEL (Broader Categories)
    const variantsByLevel = {
      'pre-elem': { label: 'Pre-Elementary (Kindergarten)', variants: [] },
      'elem': { label: 'Elementary (Grades 1-6)', variants: [] },
      'jhs': { label: 'Junior High School (Grades 7-10)', variants: [] },
      'shs': { label: 'Senior High School (Grades 11-12)', variants: [] },
      'college': { label: 'College (1st-4th Year)', variants: [] }
    };

    // Collect variants by education level
    selectedVariantIndexes.forEach(idx => {
      const v = editingItem.variants[idx];
      const grade = editingItem.grade || 'kindergarten';
      const level = mapGradeToLevel(grade);
      const levelKey = level || 'pre-elem';
      
      if (variantsByLevel[levelKey]) {
        variantsByLevel[levelKey].variants.push({ variant: v, index: idx });
      }
    });

    // Create education level containers (in order)
    const levelOrder = ['pre-elem', 'elem', 'jhs', 'shs', 'college'];
    levelOrder.forEach(levelKey => {
      const levelData = variantsByLevel[levelKey];
      if (levelData.variants.length === 0) return; // Skip empty levels

      // Create level container
      const levelContainer = document.createElement('fieldset');
      levelContainer.style.marginBottom = '20px';
      levelContainer.style.border = "2px solid #2196F3";
      levelContainer.style.padding = "15px";
      levelContainer.style.borderRadius = "8px";
      levelContainer.style.backgroundColor = "#f9f9f9";

      const levelLegend = document.createElement('legend');
      levelLegend.style.fontSize = '16px';
      levelLegend.style.fontWeight = 'bold';
      levelLegend.style.color = '#2196F3';
      levelLegend.textContent = `📚 ${levelData.label}`;
      levelContainer.appendChild(levelLegend);

      // Add variants for this level
      levelData.variants.forEach(({ variant: v }) => {
        const fieldset = document.createElement('fieldset');
        fieldset.style.marginBottom = '15px';
        fieldset.style.border = "1px solid #ddd";
        fieldset.style.padding = "12px";
        fieldset.style.borderRadius = "6px";
        fieldset.style.backgroundColor = "#fff";

        const fieldsetHTML = `
          <legend class="inventory-edit-variant-legend">Edit: ${v.title || v.name || 'Book'}</legend>
          <input type="hidden" class="inventory-edit-variant-id" value="${v.variant_id}">


          <label class="inventory-edit-variant-label">Subject
            <input type="text" class="inventory-edit-variant-subject" value="${v.subject || ''}" required>
          </label>
          
          <label class="inventory-edit-variant-label">Book Title
            <input type="text" class="inventory-edit-variant-title" value="${v.title || ''}" required>
          </label>

          

          <label class="inventory-edit-variant-label">Price (₱)
            <input type="number" class="inventory-edit-variant-price" step="0.01" value="${v.price || 0}" required>
          </label>

          <label class="inventory-edit-variant-label">Stock
            <input type="number" class="inventory-edit-variant-stock" value="${v.stock || 0}" required>
          </label>

         <div class="variant-image-wrapper">
    <span style="font-weight:600; font-size: 0.85rem; color: #1e293b; display: block; margin-bottom: 8px; text-align: center;">Variant Image</span>

    <label for="variantImageInput_${v.variant_id}" class="variant-image-dropzone" id="dropzone_${v.variant_id}">
        <div class="dropzone-content" id="content_${v.variant_id}" style="${v.image ? 'display:none;' : 'display:flex;'}">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                <circle cx="12" cy="13" r="4"></circle>
            </svg>
            <span style="font-size: 0.75rem; color: #64748b; margin-top: 8px;">Click to change</span>
        </div>

        <img id="preview_${v.variant_id}" 
             class="variant-preview-img" 
             src="${v.image || ''}" 
             alt="Preview" 
             style="${v.image ? 'display:block;' : 'display:none;'}">
    </label>

    <input type="file" 
           id="variantImageInput_${v.variant_id}" 
           class="inventory-edit-variant-image-input" 
           accept="image/*" 
           style="display:none;" 
           onchange="previewDynamicVariantImage(event, '${v.variant_id}')">
</div>
        `;

        fieldset.innerHTML = fieldsetHTML;
        levelContainer.appendChild(fieldset);

        // Image preview logic
        const imageInput = fieldset.querySelector('.inventory-edit-variant-image-input');
        if (imageInput) {
          imageInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
              const reader = new FileReader();
              reader.onload = ev => {
                fieldset.querySelector('.inventory-edit-variant-image-preview').src = ev.target.result;
              };
              reader.readAsDataURL(file);
            }
          });
        }
      });

      fieldsDiv.appendChild(levelContainer);
    });
  } else {
    // NON-BOOK VARIANTS - display as before without grouping
    selectedVariantIndexes.forEach(idx => {
      const v = editingItem.variants[idx];

      const fieldset = document.createElement('fieldset');
      fieldset.style.marginBottom = '18px';
      fieldset.style.border = "1px solid #ccc";
      fieldset.style.padding = "15px";
      fieldset.style.borderRadius = "6px";

      const showGender = isUniformCategory(editingItem);
      const genderField = showGender ? `
        <label class="inventory-edit-variant-label">Gender
          <select class="inventory-edit-variant-gender">
            <option value="">Select Gender</option>
            <option value="Male" ${v.gender === 'Male' ? 'selected' : ''}>Male</option>
            <option value="Female" ${v.gender === 'Female' ? 'selected' : ''}>Female</option>
            <option value="Unisex" ${v.gender === 'Unisex' ? 'selected' : ''}>Unisex</option>
          </select>
        </label>
      ` : '';

      const fieldsetHTML = `
        <legend class="inventory-edit-variant-legend">Edit: ${v.name}</legend>
        <input type="hidden" class="inventory-edit-variant-id" value="${v.variant_id}">

        <label class="inventory-edit-variant-label">${variantNameLabel}
          <input type="text" class="inventory-edit-variant-name" value="${v.name}">
        </label>

        <label class="inventory-edit-variant-label">Stock
          <input type="number" class="inventory-edit-variant-stock" value="${v.stock}">
        </label>

        <label class="inventory-edit-variant-label">Price (₱)
          <input type="number" class="inventory-edit-variant-price" step="0.01" value="${v.price}">
        </label>

        ${genderField}

       <div class="variant-image-wrapper">
    <span style="font-weight:600; font-size: 0.85rem; color: #1e293b; display: block; margin-bottom: 8px; text-align: center;">Variant Image</span>

    <label for="variantImageInput_${v.variant_id}" class="variant-image-dropzone" id="dropzone_${v.variant_id}">
        <div class="dropzone-content" id="content_${v.variant_id}" style="${v.image ? 'display:none;' : 'display:flex;'}">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                <circle cx="12" cy="13" r="4"></circle>
            </svg>
            <span style="font-size: 0.75rem; color: #64748b; margin-top: 8px;">Click to change image</span>
        </div>

        <img id="preview_${v.variant_id}" 
             class="variant-preview-img" 
             src="${v.image || ''}" 
             style="${v.image ? 'display:block;' : 'display:none;'}">
    </label>

    <input type="file" 
           id="variantImageInput_${v.variant_id}" 
           class="inventory-edit-variant-image-input" 
           accept="image/*" 
           style="display:none;" 
           onchange="previewDynamicVariantImage(event, '${v.variant_id}')">
</div>
      
      `;

      fieldset.innerHTML = fieldsetHTML;
      fieldsDiv.appendChild(fieldset);

      // Image preview logic
      const imageInput = fieldset.querySelector('.inventory-edit-variant-image-input');
      if (imageInput) {
        imageInput.addEventListener('change', function(e) {
          const file = e.target.files[0];
          if (file) {
            const reader = new FileReader();
            reader.onload = ev => {
              fieldset.querySelector('.inventory-edit-variant-image-preview').src = ev.target.result;
            };
            reader.readAsDataURL(file);
          }
        });
      }
    });
  }

  // Show modal
  const evModal = document.getElementById('edit_variant_modal');
  evModal.style.display = 'flex';
  evModal.classList.add('show');
  // Ensure the inner content is visible (may have been hidden by closeEditVariantModal)
  const evContent = evModal.querySelector('.inventory-modal-content');
  if (evContent) evContent.style.display = '';
}

function closeEditItemVariantModal() {
  const modal = document.getElementById('edit_item_variant_modal');
  if (modal) modal.style.display = 'none';
}

function closeEditVariantModal() {
  const modal = document.getElementById('edit_variant_modal');
  if (!modal) return;
  // Hide the modal wrapper and remove the 'show' marker
  modal.style.display = 'none';
  modal.classList.remove('show');

  // Also hide the modal content if present to ensure the overlay/content state is cleared
  const content = modal.querySelector('.inventory-modal-content');
  if (content) content.style.display = 'none';
}

// --- SAVE VARIANT EDITS ---
async function saveVariantEdits() {
  // Ensure we have an editing item
  if (!editingItem) return;

  // If nothing explicitly selected, fall back to all variants
  if (!selectedVariantIndexes.length && Array.isArray(editingItem.variants)) {
    selectedVariantIndexes = editingItem.variants.map((_, i) => i);
  }

  const form = document.getElementById('multiEditVariantForm');
  if (!form) return;

  // collect fieldset inputs (hidden id inputs determine which variants are present)
  const variantFieldsets = Array.from(form.querySelectorAll('.inventory-edit-variant-id'));
  if (!variantFieldsets.length) {
    alert('No variants to update.');
    return;
  }

  const inventoryId = editingItem.id;
  const isBook = isBookCategory(editingItem);
  let failed = 0;

  // visual feedback: disable submit while saving
  const saveBtn = form.querySelector('button[type="submit"]');
  if (saveBtn) {
    saveBtn.disabled = true;
    saveBtn.dataset._orig = saveBtn.innerText;
    saveBtn.innerText = 'Saving...';
  }

  // Process each fieldset sequentially (keeps server happy and predictable)
  for (let i = 0; i < variantFieldsets.length; i++) {
    const idInput = variantFieldsets[i];
    const fs = idInput.closest('fieldset');
    if (!fs) {
      failed++;
      continue;
    }

    const formData = new FormData();
    const variantId = idInput.value;
    const qty = fs.querySelector('.inventory-edit-variant-stock')?.value ?? fs.querySelector('.inventory-edit-variant-qty')?.value ?? 0;
    const price = fs.querySelector('.inventory-edit-variant-price')?.value || 0;
    const imageFile = fs.querySelector('.inventory-edit-variant-image-input')?.files?.[0] || null;

    formData.append('edit_variant_only', '1');
    formData.append('variant_id', variantId);
    formData.append('inventory_id', inventoryId);
    formData.append('qty', qty);
    formData.append('price', price);

    if (isBook) {
      const titleInput = fs.querySelector('.inventory-edit-variant-title');
      const subjectInput = fs.querySelector('.inventory-edit-variant-subject');
      const title = titleInput?.value.trim() || '';
      const subject = subjectInput?.value.trim() || '';
      // when editing book variants the backend expects the subject value
      // to be saved in the `variant` column; use subject first.
      formData.append('variant', subject);
      formData.append('title', title);
      formData.append('subject', subject);
    } else {
      const name = fs.querySelector('.inventory-edit-variant-name')?.value.trim() || 'Default';
      const gender = fs.querySelector('.inventory-edit-variant-gender')?.value || '';
      formData.append('variant', name);
      formData.append('gender', gender || 'N/A');
    }

    if (imageFile) formData.append('variant_image', imageFile);

    try {
      const res = await fetch('php/edit_inventory.php', { method: 'POST', body: formData });
      const data = await res.json();
      if (!data || data.status !== 'success') {
        console.error('saveVariantEdits: server returned error', data);
        failed++;
      }
    } catch (err) {
      console.error('saveVariantEdits: fetch exception', err);
      failed++;
    }
  }

  // close only the edit-variant modal (leave the main variant modal open)
  closeEditVariantModal();

  // refresh inventory, reattach editingItem reference, and re-render variants view
  try {
    await fetchInventory();
    // re-resolve editingItem from refreshed inventoryData
    editingItem = inventoryData.find(it => it.id === inventoryId) || editingItem;
    try { updateVariantKeywordDropdown(); } catch (e) {}
    try { renderVariantGenderTabs(); } catch (e) {} // ✅ Refresh tabs after edits
    try { renderVariants(); } catch (e) {}
  } catch (e) {
    console.error('saveVariantEdits: refresh error', e);
  }

  if (failed) alert(`${failed} variant(s) failed to update.`);

  if (saveBtn) {
    saveBtn.disabled = false;
    saveBtn.innerText = saveBtn.dataset._orig || 'Save Changes';
    delete saveBtn.dataset._orig;
  }
}


// ======================
// SEARCH AND FILTER
// ======================
document.getElementById("searchInput").addEventListener("input", (e) => {
  // Reset on typing
  currentPage = 0;
  currentSearchMatchIndex = 0;
  searchMatchesCache = [];
  lastSearchQuery = '';
  renderInventory(currentPage);
});


document.getElementById("searchInput").addEventListener("keydown", (e) => {
  if (e.key === 'Enter') {
    e.preventDefault();
    navigateToNextSearchMatch();
  }
});

/* ---------- TABS ---------- */
function filterByLevel(level) {
  selectedLevel = level;
  currentPage = 0;
  document.querySelectorAll(".inventory-tab-btn").forEach(b => b.classList.remove("inventory-active"));
  event.target.classList.add("inventory-active");
  updateKeywordDropdown();
  renderInventory(currentPage);
}

function filterByCategory() {
  currentPage = 0;
  updateKeywordDropdown();
  renderInventory(currentPage);
}

function onKeywordFilterChange() {
  currentPage = 0;
  renderInventory(currentPage);
}

/* ---------- INIT ---------- */
// load categories first then inventory
async function initializeInventory() {
  await loadCategories();
  await fetchInventory();
}

document.addEventListener('DOMContentLoaded', function() {
  const s = document.getElementById('searchInput');
  if (s) {
    s.addEventListener('input', function() {
      currentPage = 0;
      updateKeywordDropdown();
      renderInventory(currentPage);
    });
  }
  const c = document.getElementById('categoryFilter');
  if (c) c.addEventListener('change', filterByCategory);
  const k = document.getElementById('keywordFilter');
  if (k) k.addEventListener('change', onKeywordFilterChange);

  // once DOM elements exist, load categories then inventory
  initializeInventory();
});
// Save item + variants
async function saveItemAndVariants() {
  try {
    const formData = new FormData();

    /* ======================
       ITEM FIELDS
       ====================== */
    const itemName       = document.getElementById('newItemName')?.value.trim();
    const categoryId     = parseInt(document.getElementById('newItemCategory')?.value) || 0;
    const categoryName   = document.getElementById('newItemCategory')?.selectedOptions[0]?.text || '';
    const selectedGrades = getSelectedGrades('gradeSelectionContainer');
    selectedGrades.forEach(g => formData.append('grade_levels[]', g));
    const itemImageInp   = document.getElementById('newItemImageInput');

    // Validation
    if (!itemName || !categoryId) {
      alert('❗ Please fill in Item Name and Category.');
      return;
    }
    if (!selectedGrades || !selectedGrades.length) {
      alert('❗ Please select at least one grade or level.');
      return;
    }

    /* ======================
       MAIN GRADE / FALLBACK
       ====================== */
    const mainGrade = selectedGrades[0]; // first selected grade as main

    /* ======================
       SUB-CATEGORY
       ====================== */
    let selectedSubCategory = document.getElementById('newItemSubCategory')?.value || '0';
    const newSubInput = document.getElementById('newItemSubCategoryInput')?.value?.trim() || '';
    if ((selectedSubCategory === '0' || !selectedSubCategory) && newSubInput) {
      const r = await addSubCategoryGeneric(newSubInput, categoryId);
      if (r?.status === 'success' && r.id) {
        selectedSubCategory = String(r.id);
      } else {
        alert('❗ Failed to create sub-category: ' + (r?.message || 'Unknown'));
        return;
      }
    }

    // Append item info
    formData.append('item', itemName);
    formData.append('category_id', categoryId);
    formData.append('category', categoryName); // keep for backwards compatibility
    formData.append('sub_category_id', selectedSubCategory);

    // Expand selections into codes the backend expects, respecting sub-category allowed set.
    const subSel = document.getElementById('newItemSubCategory');
    const opt = subSel?.selectedOptions?.[0];
       const allowedRaw = opt?.dataset?.allowed || '';
    const allowedSet = new Set((allowedRaw || '').split(',').filter(Boolean));

    const selected = selectedGrades; // ✅ Already correct: main + sub-grades OR just main
    const expanded = new Set();

    // ✅ SIMPLIFIED: Send grades exactly as selected, respecting sub-category restrictions
    const broadKeys = new Set(['pre-elem','elem','jhs','shs','college']);

    selected.forEach(code => {
      // If no sub-category restrictions, send code as-is
      if (allowedSet.size === 0) {
        expanded.add(code);
      } 
      // If code is in allowed list, send it
      else if (allowedSet.has(code)) {
        expanded.add(code);
      } 
      // If it's a specific grade code (e.g., grade-1) and its broad level is allowed, send it
      else if (!broadKeys.has(code) && allowedSet.has(mapGradeToLevel(code))) {
        expanded.add(code);
      }
      // If it's a broad key NOT directly allowed, expand only to ALLOWED child codes
      else if (broadKeys.has(code)) {
        const children = getFilteredGradesByLevel(code).map(g => g.value || g.v);
        children.forEach(c => { if (allowedSet.has(c)) expanded.add(c); });
      }
    });

    // Fallback: if nothing was allowed, just send the selected codes anyway
    // (let backend validate)
    if (expanded.size === 0) {
      selected.forEach(code => expanded.add(code));
    }

    // Debug logging
    console.debug('Submitting grades', { selected, allowedRaw, allowedSet: Array.from(allowedSet), expanded: Array.from(expanded) });

    // Append expanded list (codes) to FormData — PHP maps codes to grade_level IDs
    Array.from(expanded).forEach(code => formData.append('grade_levels[]', code));

    // Use first expanded grade as mainGrade if available
    const expandedArr = Array.from(expanded);
    if (expandedArr.length) {
      // override mainGrade for variant/book naming
      // (append earlier used mainGrade variable for variants below)
      // note: mainGrade declared as const above; redeclare for local usage
      // we'll use a wrapper variable for variants below
      var resolvedMainGrade = expandedArr[0];
    } else {
      var resolvedMainGrade = mainGrade;
    }

    if (itemImageInp && itemImageInp.files.length > 0) {
      formData.append('image', itemImageInp.files[0]);
    }

    /* ======================
       VARIANTS
       ====================== */
    const variants = [];
    const cards = document.querySelectorAll('#newVariantContainer .inventory-variant-card');

    if (cards.length === 0) {
      alert('❗ Please add at least one variant.');
      return;
    }

    cards.forEach((card, index) => {
      const qty = parseInt(card.querySelector('.inventory-modal-variant-stock')?.value || '0', 10) || 0;
      const price = parseFloat(card.querySelector('.inventory-modal-variant-price')?.value || '0') || 0;
      const fileInput = card.querySelector('input[type="file"]');
      const file = fileInput?.files?.[0] || null;

      const variantName = card.querySelector('.inventory-variant-name')?.value?.trim() || `Variant ${index + 1}`;
      const variantGender = card.querySelector('.inventory-variant-gender')?.value || '';
      const variantTitle = card.querySelector('.inventory-variant-title')?.value?.trim() || variantName;
      const variantSubject = card.querySelector('.inventory-variant-subject')?.value?.trim() || '';

      // only metadata in JSON
      variants.push({
        variant: variantName,
        title: variantTitle,
        subject: variantSubject,
        qty: qty,
        price: price,
gender: variantGender || 'N/A'
      });

      // append actual file to FormData so PHP sees it in $_FILES['variant_images']
      if (file) {
        formData.append('variant_images[]', file);
      }
    });

    formData.append('variants', JSON.stringify(variants));

    /* ======================
       SUBMIT
       ====================== */
    const response = await fetch('php/add_inventory.php', {
      method: 'POST',
      body: formData
    });

    if (!response.ok) {
      const txt = await response.text();
      throw new Error(txt || 'Server returned ' + response.status);
    }

    const contentType = response.headers.get('content-type') || '';
    let result;
    if (contentType.includes('application/json')) {
      result = await response.json();
    } else {
      const txt = await response.text();
      throw new Error('Invalid JSON response: ' + txt);
    }

    // Handle success/error
    if (result.status === 'success') {
      alert(`✅ ${result.message}`);
      closeAddItemModal();
      fetchInventory(); // refresh inventory table/grid
    } else {
      alert(`❗ ${result.message}`);
    }

  } catch (err) {
    console.error('Save error:', err);
    alert('❗ Unexpected error while saving. See console for details.');
  }
}

