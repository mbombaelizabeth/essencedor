<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$u = currentUser();
// Buyers can still access the page — show upgrade prompt
$canSell = in_array($u['role_name'], ['seller','admin','super_admin','moderator']);
$pageTitle = 'List a Piece';

$categories = db()->query("SELECT * FROM categories ORDER BY sort_order")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="container">
    <p class="eyebrow" style="margin-bottom:14px;">Seller Hub</p>
    <h1>List a <em><i>Piece</i></em></h1>
    <p style="color:var(--text-mid); font-size:0.86rem; margin-top:12px;">
      Every listing is reviewed before going live. Listing is free &mdash; a 3% commission applies on completed sales only.
    </p>
  </div>
</div>

<section class="sell-page">
  <div class="container">

    <?php if (!$canSell): ?>
    <div class="alert alert-warn" style="margin-bottom:32px;">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
      The current account is a Buyer account. To list items, contact support to upgrade to a Seller account.
    </div>
    <?php endif; ?>

    <div class="sell-grid">
      <!-- ── Form ── -->
      <div>
        <h3 style="font-size:1.5rem; margin-bottom:28px;">Create a <em><i>Listing</i></em></h3>

        <form id="createListingForm" enctype="multipart/form-data" novalidate <?= !$canSell ? 'style="pointer-events:none;opacity:0.5;"' : '' ?>>
          <?= csrfField() ?>

          <div class="form-group">
            <label class="form-label" for="category_id">Category <span style="color:var(--error);">*</span></label>
            <select id="category_id" name="category_id" class="form-control" required>
              <option value="">Select a category&hellip;</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= $c['category_id'] ?>"><?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="title">Listing Title <span style="color:var(--error);">*</span></label>
            <input type="text" id="title" name="title" class="form-control" required
                   maxlength="255" placeholder="e.g. Chanel No.5 EDP 100ml">
          </div>

          <div class="form-group">
            <label class="form-label" for="brand">Brand / Designer</label>
            <input type="text" id="brand" name="brand" class="form-control"
                   maxlength="100" placeholder="e.g. Chanel, Cartier, Tiffany & Co.">
          </div>

          <div class="form-row">
            <div class="form-group" style="margin-bottom:0;">
              <label class="form-label" for="price">Asking Price (ZAR) <span style="color:var(--error);">*</span></label>
              <input type="number" id="price" name="price" class="form-control" required
                     min="50" max="500000" step="0.01" placeholder="0.00">
            </div>
            <div class="form-group" style="margin-bottom:0;">
              <label class="form-label" for="condition_type">Condition <span style="color:var(--error);">*</span></label>
              <select id="condition_type" name="condition_type" class="form-control" required>
                <option value="new">New / Sealed</option>
                <option value="like_new">Like New</option>
                <option value="excellent" selected>Excellent</option>
                <option value="good">Good</option>
                <option value="fair">Fair</option>
              </select>
            </div>
          </div>

          <!-- Perfume-specific fields -->
          <div class="perfume-fields" style="display:none; margin-top:16px;">
            <div class="form-row">
              <div class="form-group" style="margin-bottom:0;">
                <label class="form-label" for="volume_ml">Volume (ml)</label>
                <input type="number" id="volume_ml" name="volume_ml" class="form-control"
                       min="1" max="1000" placeholder="e.g. 100">
              </div>
              <div class="form-group" style="margin-bottom:0;">
                <label class="form-label" for="fill_level">Fill Level (%)</label>
                <input type="number" id="fill_level" name="fill_level" class="form-control"
                       min="1" max="100" placeholder="e.g. 85">
                <span class="form-hint">Estimate how full the bottle is.</span>
              </div>
            </div>
            <div class="form-group" style="margin-top:16px;">
              <label style="display:flex; align-items:center; gap:10px; font-size:0.82rem; color:var(--text-mid); cursor:pointer;">
                <input type="checkbox" name="includes_box" value="1" style="accent-color:var(--gold);">
                Original box / packaging included
              </label>
            </div>
          </div>

          <!-- Jewellery-specific fields -->
          <div class="jewellery-fields" style="display:none; margin-top:16px;">
            <div class="form-row">
              <div class="form-group" style="margin-bottom:0;">
                <label class="form-label" for="material">Material / Metal</label>
                <input type="text" id="material" name="material" class="form-control"
                       maxlength="120" placeholder="e.g. 18K Yellow Gold, Sterling Silver">
              </div>
              <div class="form-group" style="margin-bottom:0;">
                <label class="form-label" for="weight_grams">Weight (grams)</label>
                <input type="number" id="weight_grams" name="weight_grams" class="form-control"
                       min="0.1" step="0.1" placeholder="e.g. 14.5">
              </div>
            </div>
          </div>
            
           <!-- Shipping Methods -->
<div class="form-group" style="margin-top:20px;">
  <label class="form-label">Shipping Methods Offered <span style="color:var(--error);">*</span></label>
  <div style="display:flex; flex-direction:column; gap:10px; margin-top:8px;">
    <?php foreach (SHIPPING_RATES as $key => $rate): ?>
    <label style="display:flex; align-items:center; gap:12px; font-size:0.82rem; color:var(--text-mid); cursor:pointer; padding:12px 14px; border:1px solid var(--border-2); transition:border-color var(--trans);"
           onmouseover="this.style.borderColor='var(--gold)'" onmouseout="this.style.borderColor='var(--border-2)'">
      <input type="checkbox" name="shipping_methods[]" value="<?= $key ?>"
             style="accent-color:var(--gold);"
             <?= in_array($key, ['paxi','collection']) ? 'checked' : '' ?>>
      <div style="flex:1;">
        <span style="color:var(--text); font-weight:500;"><?= $rate['label'] ?></span>
        <span style="color:var(--text-lt); margin-left:8px; font-size:0.76rem;"><?= $rate['eta'] ?></span>
      </div>
      <span style="color:var(--gold); font-weight:600; font-family:var(--font-serif);">
        <?= $rate['price'] > 0 ? 'R' . number_format($rate['price']) : 'Free' ?>
      </span>
    </label>
    <?php endforeach; ?>
  </div>
  <span class="form-hint">Buyers will choose from the methods you select.</span>
</div> 

          <div class="form-group" style="margin-top:20px;">
            <label class="form-label" for="description">Description <span style="color:var(--error);">*</span></label>
            <textarea id="description" name="description" class="form-control" required
                      rows="7" maxlength="5000"
                      placeholder="Describe the item in detail. Include provenance, any flaws, what is included, and how it has been stored. Accurate descriptions build trust and lead to faster sales."></textarea>
            <span class="form-hint">Minimum 20 characters. Misleading descriptions result in account suspension.</span>
          </div>

          <div class="form-group">
            <label class="form-label">Photos</label>
            <div class="upload-zone" role="button" tabindex="0" aria-label="Upload photos">
              <div class="upload-zone__icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                  <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                  <polyline points="17 8 12 3 7 8"/>
                  <line x1="12" y1="3" x2="12" y2="15"/>
                </svg>
              </div>
              <p class="upload-zone__text">
                Drag and drop photos here or <strong style="color:var(--gold);">click to browse</strong><br>
                <small>JPG or PNG &middot; Max 5 MB each &middot; 4&ndash;8 photos recommended</small>
              </p>
              <input type="file" id="imgInput" name="images[]" multiple accept="image/jpeg,image/png" style="display:none;">
            </div>
            <span class="form-hint">Listings with 6 or more clear photos receive significantly more enquiries.</span>
          </div>

          <div style="border:1px solid var(--border-2); padding:16px 18px; margin-bottom:20px; font-size:0.78rem; color:var(--text-mid); line-height:1.7;">
            <strong style="display:block; color:var(--text); margin-bottom:6px; font-size:0.7rem; letter-spacing:0.1em; text-transform:uppercase;">Fee Summary</strong>
            Listing fee: <strong style="color:var(--gold);">Free</strong><br>
            Commission on sale: <strong style="color:var(--gold);">3% of final sale price</strong><br>
            Payment processed by: <strong style="color:var(--gold);">PayFast (escrow)</strong>
          </div>

          <button type="submit" class="btn btn-gold btn-full" style="padding:16px;">
            Submit Listing for Review
          </button>
          <p style="font-size:0.7rem; color:var(--text-lt); text-align:center; margin-top:10px;">
            Listings are reviewed within 24&ndash;48 hours before going live.
          </p>
        </form>
      </div>

      <!-- ── Info sidebar ── -->
      <div>
        <div class="info-sidebar">
          <div class="info-card">
            <h4>Listing Guidelines</h4>
            <p>Include the batch code for fragrances and all hallmarks or certificates for jewellery. Describe any imperfections accurately. Clear, well-lit photography from multiple angles is strongly encouraged.</p>
          </div>
          <div class="info-card">
            <h4>Review Process</h4>
            <p>Each submission is reviewed by the platform team before going live. Items with insufficient detail or images may be returned for amendment. The review process typically takes 24&ndash;48 hours.</p>
          </div>
          <div class="info-card">
            <h4>Commission &amp; Fees</h4>
            <p>Listing on the platform is completely free. A commission of <strong style="color:var(--gold);">3%</strong> of the agreed sale price is deducted upon a completed, confirmed transaction. There are no monthly charges or hidden fees.</p>
          </div>
          <div class="info-card">
            <h4>Escrow Payment</h4>
            <p>All sales are processed through PayFast secure escrow. Payment is held until the buyer confirms receipt of the item. Funds are then released to the seller automatically.</p>
          </div>
          <div class="info-card">
            <h4>Shipping Responsibility</h4>
            <p>Sellers are responsible for packaging and dispatching items within 3 business days of a confirmed sale. Tracking information must be shared through the platform messaging system.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>


<script>
(function () {
  const zone  = document.querySelector('.upload-zone');
  const input = document.getElementById('imgInput');
  if (!zone || !input) return;

  // Click / keyboard → open file picker
  zone.addEventListener('click', () => input.click());
  zone.addEventListener('keydown', e => {
    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); input.click(); }
  });

  // Drag-and-drop support
  zone.addEventListener('dragover',  e => { e.preventDefault(); zone.classList.add('drag-over'); });
  zone.addEventListener('dragleave', ()  => zone.classList.remove('drag-over'));
  zone.addEventListener('drop', e => {
    e.preventDefault();
    zone.classList.remove('drag-over');
    const dt = new DataTransfer();
    [...e.dataTransfer.files].forEach(f => dt.items.add(f));
    input.files = dt.files;
    input.dispatchEvent(new Event('change'));
  });

  // Thumbnail previews on selection
  input.addEventListener('change', () => {
    let preview = document.getElementById('imgPreview');
    if (!preview) {
      preview = document.createElement('div');
      preview.id = 'imgPreview';
      preview.style.cssText = 'display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;';
      zone.insertAdjacentElement('afterend', preview);
    }
    preview.innerHTML = '';
    [...input.files].slice(0, 8).forEach(f => {
      if (!f.type.startsWith('image/')) return;
      const reader = new FileReader();
      reader.onload = ev => {
        const wrap = document.createElement('div');
        wrap.style.cssText = 'position:relative;width:80px;height:80px;';
        const img = document.createElement('img');
        img.src = ev.target.result;
        img.style.cssText = 'width:80px;height:80px;object-fit:cover;border:1px solid var(--border);display:block;';
        wrap.appendChild(img);
        preview.appendChild(wrap);
      };
      reader.readAsDataURL(f);
    });
  });
    (function () {
  const zone  = document.querySelector('.upload-zone');
  const input = document.getElementById('imgInput');
  if (!zone || !input) return;

  // Click / keyboard → open file picker
  zone.addEventListener('click', () => input.click());
  zone.addEventListener('keydown', e => {
    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); input.click(); }
  });

  // Drag-and-drop support
  zone.addEventListener('dragover',  e => { e.preventDefault(); zone.classList.add('drag-over'); });
  zone.addEventListener('dragleave', ()  => zone.classList.remove('drag-over'));
  zone.addEventListener('drop', e => {
    e.preventDefault();
    zone.classList.remove('drag-over');
    const dt = new DataTransfer();
    [...e.dataTransfer.files].forEach(f => dt.items.add(f));
    input.files = dt.files;
    input.dispatchEvent(new Event('change'));
  });

  // Thumbnail previews on selection
  input.addEventListener('change', () => {
    let preview = document.getElementById('imgPreview');
    if (!preview) {
      preview = document.createElement('div');
      preview.id = 'imgPreview';
      preview.style.cssText = 'display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;';
      zone.insertAdjacentElement('afterend', preview);
    }
    preview.innerHTML = '';
    [...input.files].slice(0, 8).forEach(f => {
      if (!f.type.startsWith('image/')) return;
      const reader = new FileReader();
      reader.onload = ev => {
        const wrap = document.createElement('div');
        wrap.style.cssText = 'position:relative;width:80px;height:80px;';
        const img = document.createElement('img');
        img.src = ev.target.result;
        img.style.cssText = 'width:80px;height:80px;object-fit:cover;border:1px solid var(--border);display:block;';
        wrap.appendChild(img);
        preview.appendChild(wrap);
      };
      reader.readAsDataURL(f);
    });
  });

  // ── Form submission via FormData (required to send files) ──
  const form = document.getElementById('createListingForm');
  if (!form) return;

 let _submitting = false;
form.addEventListener('submit', function (e) {
    e.preventDefault();
    e.stopImmediatePropagation();
    if (_submitting) return;
    _submitting = true;

    const btn = form.querySelector('[type=submit]');
    btn.disabled    = true;
    btn.textContent = 'Submitting\u2026';

    
    const fd = new FormData(form);

    fetch(ED.baseUrl + '/api/listings/create.php', {
      method : 'POST',
      body   : fd
      // Do NOT set Content-Type header — browser sets multipart/form-data automatically
    })
    .then(r => r.json())
    .then(r => {
      if (r.status === 'success') {
        form.innerHTML = `
          <div style="text-align:center; padding:48px 20px;">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none"
                 stroke="var(--gold)" stroke-width="1.4" style="margin-bottom:18px;">
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
              <polyline points="22 4 12 14.01 9 11.01"/>
            </svg>
            <h3 style="margin-bottom:10px;">Listing Submitted</h3>
            <p style="color:var(--text-mid); font-size:0.84rem; margin-bottom:24px;">${r.message}</p>
            <a href="${ED.baseUrl}/pages/browse.php" class="btn btn-gold">Back to Browse</a>
          </div>`;
      } else {
        if (typeof toast === 'function') toast(r.message || 'Submission failed.', 'error');
        btn.disabled    = false;
        btn.textContent = 'Submit Listing for Review';
      }
    })
    .catch(() => {
      if (typeof toast === 'function') toast('Submission failed \u2014 please try again.', 'error');
      btn.disabled    = false;
      btn.textContent = 'Submit Listing for Review';
        _submitting = false;
    });
  });

})();
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
