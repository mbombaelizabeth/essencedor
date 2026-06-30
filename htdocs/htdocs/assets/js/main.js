/**
 * Essence d'Or — Main JavaScript (jQuery 3)
 * Luxury Marketplace
 */

/* ── Global namespace ──────────────────────────────────────── */
const ED = {
    csrf:    $('meta[name="csrf"]').attr('content')    || '',
    baseUrl: $('meta[name="base-url"]').attr('content') || '',
};

/* ── Document Ready ────────────────────────────────────────── */
$(function () {

    /* Mobile nav toggle */
    $('.hamburger').on('click', function () {
        $('.mobile-nav').toggleClass('open');
        $('body').toggleClass('no-scroll');
        $(this).toggleClass('active');
    });
    $('.mobile-nav a').on('click', function () {
        $('.mobile-nav').removeClass('open');
        $('body').removeClass('no-scroll');
        $('.hamburger').removeClass('active');
    });

    /* User dropdown */
    $(document).on('click', function (e) {
        if (!$(e.target).closest('.nav-user').length) {
            $('.nav-dropdown').removeClass('open');
        }
    });
    $('.nav-avatar').on('click', function (e) {
        e.stopPropagation();
        $('.nav-dropdown').toggleClass('open');
    });

    /* Navbar opacity on scroll */
    $(window).on('scroll', function () {
        const past = $(this).scrollTop() > 60;
        $('.navbar').css('background', past ? 'rgba(12,10,6,0.99)' : 'rgba(12,10,6,0.96)');
    });

    /* Wishlist toggle (AJAX) */
    $(document).on('click', '.js-wish, .listing-card__wish', function (e) {
        e.preventDefault(); e.stopPropagation();
        if (!ED.csrf) { toast('Sign in to save items', 'error'); return; }

        const $btn = $(this);
        const id   = $btn.data('id');
        $btn.prop('disabled', true);

        $.ajax({
            url:         ED.baseUrl + '/api/wishlist/toggle.php',
            type:        'POST',
            contentType: 'application/json',
            data:        JSON.stringify({ listing_id: id, csrf_token: ED.csrf }),
            success(r) {
                if (r.status === 'success') {
                    $btn.toggleClass('active');
                    $btn.text($btn.hasClass('active') ? '\u2665' : '\u2661');
                    toast(r.message, 'success');
                    $('.wish-count').text(r.count > 0 ? r.count : '').toggle(r.count > 0);
                } else {
                    toast(r.message, 'error');
                }
            },
            error() { toast('Something went wrong.', 'error'); },
            complete() { $btn.prop('disabled', false); },
        });
    });

    /* ── Live search ────────────────────────────────────────── */
    let st;
    $('#heroSearch, #browseSearch').on('input', function () {
        clearTimeout(st);
        const q = $(this).val().trim();
        if (q.length < 2) { $('#searchDropdown').hide(); return; }
        st = setTimeout(() => {
            $.getJSON(ED.baseUrl + '/api/listings/search.php', { q, limit: 6 }, function (r) {
                if (r.data && r.data.length) {
                    renderSearchDrop(r.data);
                } else {
                    $('#searchDropdown').html('<div class="sd-empty">No results found</div>').show();
                }
            });
        }, 300);
    });
    $(document).on('click', function (e) {
        if (!$(e.target).closest('.search-bar').length) $('#searchDropdown').hide();
    });

    function renderSearchDrop(items) {
        const html = items.map(i =>
            `<a class="sd-item" href="${ED.baseUrl}/pages/listing.php?id=${i.listing_id}">
                <div class="sd-title">${escHtml(i.title)}</div>
                <div class="sd-price">${escHtml(i.price_fmt)}</div>
             </a>`
        ).join('');
        $('#searchDropdown').html(html).show();
    }

    /* ── Filter chips ───────────────────────────────────────── */
    $(document).on('click', '.chip', function () {
        const $row = $(this).closest('.filter-row');
        $row.find('.chip').removeClass('active');
        $(this).addClass('active');
        const cat = $(this).data('cat') || '';
        const url = new URL(window.location.href);
        cat ? url.searchParams.set('cat', cat) : url.searchParams.delete('cat');
        url.searchParams.delete('page');
        window.location = url.toString();
    });

    /* ── Gallery thumbs ─────────────────────────────────────── */
    $(document).on('click', '.thumb', function () {
        const src = $(this).data('src');
        $('.thumb').removeClass('active');
        $(this).addClass('active');
        if (src) {
            $('#mainGalleryImg').attr('src', src).show();
            $('#mainGalleryPlaceholder').hide();
        }
    });

    /* ── Modal helpers ──────────────────────────────────────── */
    $(document).on('click', '[data-modal]', function () {
        openModal($(this).data('modal'));
    });
    $(document).on('click', '.modal-backdrop', function (e) {
        if ($(e.target).hasClass('modal-backdrop')) closeModal();
    });
    $(document).on('click', '.modal__close', closeModal);
    $(document).on('keydown', function (e) { if (e.key === 'Escape') closeModal(); });

    /* ── Login form ─────────────────────────────────────────── */
    $('#loginForm').on('submit', function (e) {
        e.preventDefault();
        const $f = $(this), $b = $f.find('[type=submit]');
        clearFormErrors($f);
        $b.prop('disabled', true).text('Signing in...');

        $.post(ED.baseUrl + '/api/auth/login.php', $f.serialize())
         .done(r => {
             r.status === 'success'
                 ? (window.location = r.redirect || ED.baseUrl + '/')
                 : showFormError($f, r.message);
         })
         .fail(() => showFormError($f, 'Request failed. Please try again.'))
         .always(() => $b.prop('disabled', false).text('Sign In'));
    });

    /* ── Register form ──────────────────────────────────────── */
    $('#registerForm').on('submit', function (e) {
        e.preventDefault();
        const $f = $(this), $b = $f.find('[type=submit]');
        clearFormErrors($f);
        if ($f.find('[name=password]').val() !== $f.find('[name=password_confirm]').val()) {
            showFormError($f, 'Passwords do not match.');
            return;
        }
        $b.prop('disabled', true).text('Creating account...');

        $.post(ED.baseUrl + '/api/auth/register.php', $f.serialize())
         .done(r => {
             r.status === 'success'
                 ? (window.location = r.redirect || ED.baseUrl + '/')
                 : showFormError($f, r.message);
         })
         .fail(() => showFormError($f, 'Registration failed.'))
         .always(() => $b.prop('disabled', false).text('Create Account'));
    });

    

    /* Category fields toggle */
    $('#category_id').on('change', function () {
        const perfumeCats = [1, 7];
        const isPerfume   = perfumeCats.includes(parseInt($(this).val()));
        $('.perfume-fields').toggle(isPerfume);
        $('.jewellery-fields').toggle(!isPerfume);
    }).trigger('change');

    /* Drag & drop upload */
    const $zone = $('.upload-zone');
    $zone.on('dragover dragenter', e => { e.preventDefault(); $zone.addClass('dragover'); })
         .on('dragleave drop', e  => { e.preventDefault(); $zone.removeClass('dragover'); });
    $zone.on('click', () => $('#imgInput').trigger('click'));
    $('#imgInput').on('change', function () {
        if (this.files.length) {
            $('.upload-zone__text').html(`<strong>${this.files.length} file(s) selected</strong>`);
        }
    });


    /* ── Message form ───────────────────────────────────────── */
$('#messageForm').on('submit', function (e) {
    e.preventDefault();
    e.stopImmediatePropagation();

    const $f   = $(this);
    const $b   = $f.find('[type=submit]');

    if ($b.prop('disabled')) return; // guard against double click

    $b.prop('disabled', true).text('Sending...');

    // serialize() already includes csrf_token from the hidden field
    $.post(ED.baseUrl + '/api/messages/send.php', $f.serialize())
     .done(r => {
         if (r.status === 'success') {
             toast('Message sent.', 'success');
             $f[0].reset();
             closeModal();
         } else {
             toast(r.message, 'error');
         }
     })
     .fail(() => toast('Send failed.', 'error'))
     .always(() => {
         $b.prop('disabled', false).text('Send Message');
     });
});

    /* ── Confirm receipt (escrow release) ───────────────────── */
    $(document).on('click', '.js-confirm-receipt', function () {
        const txnId = $(this).data('txn');
        openConfirm(
            'Confirm Receipt',
            'Confirming receipt will release the payment from escrow to the seller. This cannot be undone.',
            () => {
                $.post(ED.baseUrl + '/api/transactions/confirm-receipt.php', {
                    transaction_id: txnId, csrf_token: ED.csrf,
                }).done(r => {
                    if (r.status === 'success') {
                        toast('Receipt confirmed — payment released.', 'success');
                        setTimeout(() => location.reload(), 1400);
                    } else {
                        toast(r.message, 'error');
                    }
                });
            }
        );
    });

    /* ── Admin quick actions ────────────────────────────────── */
    $(document).on('change', '.js-status-sel', function () {
        adminPost('/admin/api/users/update.php', {
            user_id: $(this).data('user'), status: $(this).val(), csrf_token: ED.csrf,
        });
    });
    $(document).on('change', '.js-role-sel', function () {
        adminPost('/admin/api/users/update.php', {
            user_id: $(this).data('user'), role_id: $(this).val(), csrf_token: ED.csrf,
        });
    });
    $(document).on('click', '.js-del-user', function () {
        const id = $(this).data('id'), name = $(this).data('name');
        openConfirm(`Delete ${name}?`, 'This cannot be undone.', () => {
            $.post(ED.baseUrl + '/admin/api/users/delete.php', { user_id: id, csrf_token: ED.csrf })
             .done(r => {
                 if (r.status === 'success') {
                     $(`#urow-${id}`).fadeOut(300, function () { $(this).remove(); });
                     toast('User deleted.', 'success');
                 } else { toast(r.message, 'error'); }
             });
        });
    });
    $(document).on('click', '.js-approve-listing', function () {
        const id = $(this).data('id');
        $.post(ED.baseUrl + '/admin/api/listings/update.php', {
            listing_id: id, status: 'active', is_verified: 1, csrf_token: ED.csrf,
        }).done(r => {
            if (r.status === 'success') { $(`#lrow-${id}`).fadeOut(250, function(){ $(this).remove(); }); toast('Listing approved.', 'success'); }
            else toast(r.message, 'error');
        });
    });
    $(document).on('click', '.js-reject-listing', function () {
        const id = $(this).data('id');
        $.post(ED.baseUrl + '/admin/api/listings/update.php', {
            listing_id: id, status: 'rejected', csrf_token: ED.csrf,
        }).done(r => {
            if (r.status === 'success') { $(`#lrow-${id}`).fadeOut(250, function(){ $(this).remove(); }); toast('Listing rejected.', 'success'); }
            else toast(r.message, 'error');
        });
    });

}); /* end ready */


/* ── Helpers ────────────────────────────────────────────────── */

function toast(msg, type = 'info') {
    const sym = { success: '\u2713', error: '\u2717', info: '\u2139' };
    const $t = $(`<div class="toast ${type}">${sym[type] || sym.info} ${escHtml(msg)}</div>`);
    $('.toast-wrap').append($t);
    setTimeout(() => $t.fadeOut(300, function () { $(this).remove(); }), 4200);
}

function showFormError($form, msg) {
    $form.find('.form-err').html(
        `<div class="alert alert-error">${escHtml(msg)}</div>`
    );
}
function clearFormErrors($form) { $form.find('.form-err').html(''); }

function openModal(id) {
    $(`#${id}`).addClass('open');
    $('body').addClass('no-scroll');
}
function closeModal(id) {
    id ? $(`#${id}`).removeClass('open') : $('.modal-backdrop').removeClass('open');
    $('body').removeClass('no-scroll');
}

function openConfirm(title, msg, cb) {
    $('#confirmTitle').text(title);
    $('#confirmMsg').text(msg);
    openModal('confirmModal');
    $('#confirmOk').off('click').on('click', function () {
        closeModal('confirmModal');
        cb();
    });
}

function validateListing($f) {
    const title = $f.find('[name=title]').val().trim();
    const price  = parseFloat($f.find('[name=price]').val());
    const cat    = $f.find('[name=category_id]').val();
    if (!title)       { toast('Title is required.', 'error'); return false; }
    if (!(price > 0)) { toast('Enter a valid price.', 'error'); return false; }
    if (!cat)         { toast('Select a category.', 'error'); return false; }
    return true;
}

function adminPost(path, data) {
    $.post(ED.baseUrl + path, data)
     .done(r => toast(r.message, r.status === 'success' ? 'success' : 'error'))
     .fail(() => toast('Request failed.', 'error'));
}

function escHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

/* Prevent body scroll when modal open */
$('<style>.no-scroll{overflow:hidden}</style>').appendTo('head');
