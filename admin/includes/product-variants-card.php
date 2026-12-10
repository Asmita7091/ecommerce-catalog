<?php
/**
 * Shared Dress Colors & Category Sizes Selector Card for Admin Product Forms
 * Expects: $formData, $variantGenderId, $variantMainId, $variantSubId, $variantCustomSubId, $variantTitleId, $variantInputClass
 */
$sizeMatrix = get_product_size_matrix();
$fashionPalette = get_fashion_color_catalog();
$vInputClass = $variantInputClass ?? 'admin-form-control';
?>
<div class="admin-card">
  <div class="admin-card-header">
    <?php if ($vInputClass === 'admin-input'): ?>
      <h3><i class="fa-solid fa-palette" style="color:var(--admin-primary); margin-right:8px;"></i> Dress Color Theme &amp; Sizes</h3>
    <?php else: ?>
      <div class="admin-card-title">
        <i class="fa-solid fa-palette"></i>
        <span>Dress Color Theme &amp; Sizes</span>
      </div>
    <?php endif; ?>
  </div>
  <div class="admin-card-body">

    <!-- Dress Color Swatches Selector -->
    <div class="admin-form-group" style="margin-bottom: 1.25rem;">
      <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:6px;">
        <label class="<?= $vInputClass === 'admin-input' ? 'admin-label' : 'admin-form-label' ?>" for="variants-colors-input" style="margin-bottom:0;">
          Dress Color Theme &amp; Swatches
        </label>
        <button type="button" id="btn-auto-dress-colors" style="background:var(--admin-primary-light, #F0EBFB); color:var(--admin-primary); border:1px solid var(--admin-primary-border, #D8CCF6); border-radius:9999px; padding:3px 10px; font-size:12px; font-weight:600; cursor:pointer;">
          <i class="fa-solid fa-wand-magic-sparkles"></i> Auto-Match Dress Colors
        </button>
      </div>
      <input
        type="text"
        id="variants-colors-input"
        name="colors"
        class="<?= e($vInputClass) ?>"
        placeholder="#6D1D5A,#9E1B32,#047857"
        value="<?= e($formData['colors'] ?? '') ?>"
      >
      <div id="variants-selected-colors-preview" style="display:flex; flex-wrap:wrap; gap:6px; margin-top:8px;"></div>
      <div style="margin-top:8px; padding:8px 10px; background:#F8FAFC; border:1px solid var(--admin-border); border-radius:8px;">
        <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:6px;">
          <span style="font-size:12px; color:var(--admin-text-muted); font-weight:600;">Click swatches to add/remove (1st swatch sets page Color Theme):</span>
          <span style="display:inline-flex; align-items:center; gap:6px; font-size:12px;">
            <input type="color" id="variant-custom-color-picker" value="#6C4AB6" title="Pick custom color" style="width:26px; height:24px; border:none; padding:0; background:none; cursor:pointer;">
            <button type="button" id="btn-add-custom-color" style="font-size:11px; font-weight:600; padding:2px 8px; border-radius:6px; border:1px solid var(--admin-border); background:#FFFFFF; cursor:pointer;">+ Add Custom</button>
          </span>
        </div>
        <div id="variants-palette-dots" style="display:flex; flex-wrap:wrap; gap:6px;">
          <?php foreach ($fashionPalette as $hexCode => $hexName): ?>
            <button
              type="button"
              class="variant-palette-dot"
              data-hex="<?= e($hexCode) ?>"
              data-name="<?= e($hexName) ?>"
              title="<?= e($hexName) ?> (<?= e($hexCode) ?>)"
              style="width:24px; height:24px; border-radius:50%; background:<?= e($hexCode) ?>; border:2px solid rgba(15,23,42,0.18); cursor:pointer; padding:0; transition:transform 0.15s ease;"
            ></button>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Category-Matched Product Sizes Selector -->
    <div class="admin-form-group" style="margin-bottom:0;">
      <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:6px;">
        <label class="<?= $vInputClass === 'admin-input' ? 'admin-label' : 'admin-form-label' ?>" for="variants-sizes-input" style="margin-bottom:0;">
          Available Sizes
        </label>
        <button type="button" id="btn-apply-category-sizes" style="background:var(--admin-primary-light, #F0EBFB); color:var(--admin-primary); border:1px solid var(--admin-primary-border, #D8CCF6); border-radius:9999px; padding:3px 10px; font-size:12px; font-weight:600; cursor:pointer;">
          <i class="fa-solid fa-ruler-horizontal"></i> Fill Category Sizes
        </button>
      </div>
      <input
        type="text"
        id="variants-sizes-input"
        name="sizes"
        class="<?= e($vInputClass) ?>"
        placeholder="Auto-filled by category e.g. XS,S,M,L,XL,XXL or Free Size"
        value="<?= e($formData['sizes'] ?? '') ?>"
      >
      <div style="margin-top:8px; font-size:12px; color:var(--admin-text-muted);">
        <span id="variants-sizes-guide-label">Category sizes (click pills to toggle):</span>
        <div id="variants-size-pills" style="display:flex; flex-wrap:wrap; gap:6px; margin-top:6px;"></div>
      </div>
    </div>

  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const sizeMatrix = <?= json_encode($sizeMatrix, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  const fashionCatalog = <?= json_encode($fashionPalette, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

  const gEl = document.getElementById(<?= json_encode($variantGenderId) ?>);
  const mEl = document.getElementById(<?= json_encode($variantMainId) ?>);
  const sEl = document.getElementById(<?= json_encode($variantSubId) ?>);
  const cSubEl = document.getElementById(<?= json_encode($variantCustomSubId) ?>);
  const titleEl = document.getElementById(<?= json_encode($variantTitleId) ?>);

  const colorsInput = document.getElementById('variants-colors-input');
  const selectedPreview = document.getElementById('variants-selected-colors-preview');
  const paletteDots = document.querySelectorAll('.variant-palette-dot');
  const customPicker = document.getElementById('variant-custom-color-picker');
  const addCustomBtn = document.getElementById('btn-add-custom-color');
  const autoColorsBtn = document.getElementById('btn-auto-dress-colors');

  const sizesInput = document.getElementById('variants-sizes-input');
  const sizePillsWrap = document.getElementById('variants-size-pills');
  const sizeGuideLabel = document.getElementById('variants-sizes-guide-label');
  const applySizesBtn = document.getElementById('btn-apply-category-sizes');

  let lastAutoSizes = getCategorySizes().join(',');
  let sizesTouchedManually = <?= json_encode(!empty($formData['sizes'])) ?> && sizesInput.value.trim() !== '' && sizesInput.value.trim() !== lastAutoSizes;

  function parseList(val) {
    return (val || '').split(',').map(v => v.trim()).filter(Boolean);
  }

  function resolveCurrentSub() {
    if (!sEl) return '';
    return sEl.value === '__custom__' ? (cSubEl ? cSubEl.value.trim() : '') : sEl.value;
  }

  function getCategorySizes() {
    const g = gEl ? gEl.value : '';
    const m = mEl ? mEl.value : '';
    const s = resolveCurrentSub();
    if (sizeMatrix[g] && sizeMatrix[g][m] && sizeMatrix[g][m][s]) {
      return sizeMatrix[g][m][s];
    }
    const low = (s + ' ' + (titleEl ? titleEl.value : '')).toLowerCase();
    if (g === 'Girls' || g === 'Boys') return ['2-3Y', '3-4Y', '4-5Y', '5-6Y', '7-8Y', '9-10Y', '11-12Y'];
    if (g === 'Women') {
      if (low.includes('saree')) return ['Free Size'];
      if (low.includes('kurti')) return ['XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL'];
      if (low.includes('salwar') || low.includes('kurta set')) return ['S', 'M', 'L', 'XL', 'XXL', '3XL'];
      if (low.includes('jean') || low.includes('trouser')) return ['26', '28', '30', '32', '34', '36'];
      return ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
    }
    if (g === 'Men') {
      if (low.includes('formal')) return ['38', '39', '40', '42', '44', '46'];
      if (low.includes('coat') || low.includes('blazer')) return ['38', '40', '42', '44', '46', '48'];
      if (low.includes('jean') || low.includes('trouser')) return ['28', '30', '32', '34', '36', '38', '40'];
      if (low.includes('short')) return ['S', 'M', 'L', 'XL', 'XXL'];
      return ['S', 'M', 'L', 'XL', 'XXL', '3XL'];
    }
    return ['S', 'M', 'L', 'XL', 'XXL'];
  }

  function renderSizeUI(autoFillIfUntouched = false) {
    const expectedSizes = getCategorySizes();
    const expectedStr = expectedSizes.join(',');
    const currentTrim = sizesInput.value.trim();
    if (autoFillIfUntouched && (!sizesTouchedManually || currentTrim === '' || currentTrim === lastAutoSizes)) {
      sizesInput.value = expectedStr;
      lastAutoSizes = expectedStr;
      sizesTouchedManually = false;
    }
    const active = parseList(sizesInput.value);
    const activeSet = new Set(active);

    const g = gEl ? gEl.value : '';
    const s = resolveCurrentSub();
    if (sizeGuideLabel) {
      sizeGuideLabel.textContent = `Recommended sizes for ${g}${s ? ' › ' + s : ''} (click to toggle):`;
    }

    sizePillsWrap.innerHTML = '';
    const allDisplay = [...expectedSizes];
    active.forEach(a => { if (!allDisplay.includes(a)) allDisplay.push(a); });

    allDisplay.forEach(sz => {
      const btn = document.createElement('button');
      btn.type = 'button';
      const isOn = activeSet.has(sz);
      btn.textContent = sz;
      btn.style.cssText = isOn
        ? 'padding:3px 10px; border-radius:9999px; font-size:12px; font-weight:600; cursor:pointer; border:1px solid var(--admin-primary); background:var(--admin-primary); color:#FFFFFF;'
        : 'padding:3px 10px; border-radius:9999px; font-size:12px; font-weight:600; cursor:pointer; border:1px solid var(--admin-border); background:#FFFFFF; color:var(--admin-text);';
      btn.addEventListener('click', () => {
        sizesTouchedManually = true;
        const curr = parseList(sizesInput.value);
        const idx = curr.indexOf(sz);
        if (idx >= 0) curr.splice(idx, 1);
        else curr.push(sz);
        sizesInput.value = curr.join(',');
        renderSizeUI(false);
      });
      sizePillsWrap.appendChild(btn);
    });
  }

  function renderColorUI() {
    const active = parseList(colorsInput.value).map(c => c.toUpperCase());
    const activeSet = new Set(active);

    paletteDots.forEach(dot => {
      const hx = dot.getAttribute('data-hex').toUpperCase();
      dot.style.boxShadow = activeSet.has(hx) ? '0 0 0 2px #fff, 0 0 0 4px var(--admin-primary)' : 'none';
      dot.style.transform = activeSet.has(hx) ? 'scale(1.12)' : 'scale(1)';
    });

    selectedPreview.innerHTML = '';
    active.forEach((hx, idx) => {
      const chip = document.createElement('span');
      const label = fashionCatalog[hx] || hx;
      chip.style.cssText = 'display:inline-flex; align-items:center; gap:5px; padding:2px 8px; border-radius:9999px; background:#FFFFFF; border:1px solid var(--admin-border); font-size:11px; font-weight:600;';
      chip.innerHTML = `<span style="width:10px; height:10px; border-radius:50%; background:${hx}; border:1px solid rgba(0,0,0,0.2);"></span><span>${label}${idx === 0 ? ' (Theme)' : ''}</span>`;
      const rm = document.createElement('button');
      rm.type = 'button';
      rm.textContent = '×';
      rm.style.cssText = 'border:none; background:none; color:#64748B; cursor:pointer; font-size:13px; line-height:1; padding:0 2px;';
      rm.addEventListener('click', () => {
        const list = parseList(colorsInput.value).filter(x => x.toUpperCase() !== hx);
        colorsInput.value = list.join(',');
        renderColorUI();
      });
      chip.appendChild(rm);
      selectedPreview.appendChild(chip);
    });
  }

  function autoRecommendColors() {
    const sub = (resolveCurrentSub() + ' ' + (mEl ? mEl.value : '') + ' ' + (titleEl ? titleEl.value : '')).toLowerCase();
    const g = gEl ? gEl.value : '';
    let preset = ['#BE185D', '#047857', '#1E293B', '#D2B48C'];
    if (sub.includes('saree') || sub.includes('salwar') || sub.includes('kurta') || sub.includes('kurti') || sub.includes('ethnic')) {
      preset = ['#6D1D5A', '#9E1B32', '#047857', '#D4AF37'];
    } else if (sub.includes('jean') || sub.includes('denim')) {
      preset = ['#5B7FA6', '#1E40AF', '#1E293B', '#374151'];
    } else if (sub.includes('formal shirt')) {
      preset = ['#F8FAFC', '#38BDF8', '#1E293B', '#64748B'];
    } else if (sub.includes('coat') || sub.includes('jacket') || sub.includes('sweater') || sub.includes('hoodie') || sub.includes('winter')) {
      preset = ['#C19A6B', '#1E293B', '#374151', '#556B2F'];
    } else if (sub.includes('trouser') || sub.includes('jogger')) {
      preset = ['#1E293B', '#D2B48C', '#374151', '#556B2F'];
    } else if (g === 'Girls') {
      preset = ['#F472B6', '#A78BFA', '#38BDF8', '#EAB308'];
    } else if (g === 'Boys') {
      preset = ['#2563EB', '#FF666A', '#1E293B', '#047857'];
    }
    colorsInput.value = preset.join(',');
    renderColorUI();
  }

  paletteDots.forEach(dot => {
    dot.addEventListener('click', () => {
      const hx = dot.getAttribute('data-hex').toUpperCase();
      const list = parseList(colorsInput.value);
      const existsIdx = list.findIndex(x => x.toUpperCase() === hx);
      if (existsIdx >= 0) list.splice(existsIdx, 1);
      else list.push(hx);
      colorsInput.value = list.join(',');
      renderColorUI();
    });
  });

  if (addCustomBtn && customPicker) {
    addCustomBtn.addEventListener('click', () => {
      const hx = customPicker.value.toUpperCase();
      const list = parseList(colorsInput.value);
      if (!list.some(x => x.toUpperCase() === hx)) {
        list.push(hx);
        colorsInput.value = list.join(',');
        renderColorUI();
      }
    });
  }

  if (autoColorsBtn) {
    autoColorsBtn.addEventListener('click', autoRecommendColors);
  }

  if (applySizesBtn) {
    applySizesBtn.addEventListener('click', () => {
      sizesTouchedManually = false;
      renderSizeUI(true);
    });
  }

  colorsInput.addEventListener('input', renderColorUI);
  sizesInput.addEventListener('input', () => {
    sizesTouchedManually = true;
    renderSizeUI(false);
  });

  [gEl, mEl, sEl, cSubEl].forEach(el => {
    if (el) {
      el.addEventListener('change', () => setTimeout(() => renderSizeUI(true), 20));
    }
  });

  if (!colorsInput.value.trim()) {
    autoRecommendColors();
  } else {
    renderColorUI();
  }
  setTimeout(() => renderSizeUI(true), 40);
});
</script>
