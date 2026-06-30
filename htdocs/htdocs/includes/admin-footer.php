<?php // admin/includes/admin-footer.php ?>
</div><!-- /page-body -->
</div><!-- /admin-main -->
</div><!-- /admin-wrap -->

<div class="toast-wrap" id="toastWrap"></div>

<!-- Confirm Modal -->
<div class="modal-back" id="confirmModal">
  <div class="modal" style="max-width:380px; text-align:center;">
    <button class="modal-close" onclick="admCloseModal('confirmModal')">&times;</button>
    <div style="width:40px;height:40px;border:1px solid rgba(251,191,36,0.3);display:flex;align-items:center;justify-content:center;margin:0 auto 14px;">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#FBBF24" stroke-width="1.8"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
    </div>
    <div class="modal-title" id="confTitle">Confirm Action</div>
    <p class="modal-sub" id="confMsg"></p>
    <div style="display:flex;gap:10px;justify-content:center;margin-top:16px;">
      <button class="btn btn-ghost btn-sm" onclick="admCloseModal('confirmModal')">Cancel</button>
      <button class="btn btn-danger btn-sm" id="confOk">Confirm</button>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
const ADMIN = {
  baseUrl:   '<?= SITE_URL ?>',
  csrfToken: $('meta[name="csrf"]').attr('content') || '',
};

function admToast(msg, type='info') {
  const sym = {success:'\u2713', error:'\u2717', info:'\u2139', warn:'\u26a0'};
  const $t = $('<div class="toast '+ type +'">'+ (sym[type]||sym.info) +' '+ $('<div>').text(msg).html() +'</div>');
  $('#toastWrap').append($t);
  setTimeout(()=>$t.fadeOut(300,function(){$(this).remove();}), 4200);
}

function admOpenModal(id) { $('#'+id).addClass('open'); }
function admCloseModal(id) { id ? $('#'+id).removeClass('open') : $('.modal-back').removeClass('open'); }

function admConfirm(title, msg, cb) {
  $('#confTitle').text(title); $('#confMsg').text(msg);
  admOpenModal('confirmModal');
  $('#confOk').off('click').on('click', function(){ admCloseModal('confirmModal'); cb(); });
}

function admPost(path, data, onSuccess) {
  $.post(ADMIN.baseUrl + path, data)
   .done(r => {
     admToast(r.message, r.status==='success' ? 'success' : 'error');
     if (r.status==='success' && onSuccess) onSuccess(r);
   })
   .fail(() => admToast('Request failed.', 'error'));
}

$(function(){
  // Inline status select
  $(document).on('change', '.js-status-sel', function(){
    const uid=$(this).data('user'), val=$(this).val();
    admPost('/admin/api/users/update.php', {user_id:uid, status:val, csrf_token:ADMIN.csrfToken});
  });
  // Inline role select
  $(document).on('change', '.js-role-sel', function(){
    const uid=$(this).data('user'), val=$(this).val();
    admPost('/admin/api/users/update.php', {user_id:uid, role_id:val, csrf_token:ADMIN.csrfToken});
  });
  // Delete user
  $(document).on('click', '.js-del-user', function(){
    const id=$(this).data('id'), name=$(this).data('name');
    admConfirm('Delete '+name+'?', 'The account and all associated listings will be permanently removed.', ()=>{
      $.post(ADMIN.baseUrl+'/admin/api/users/delete.php', {user_id:id, csrf_token:ADMIN.csrfToken})
       .done(r=>{
         if(r.status==='success'){ $('#urow-'+id).fadeOut(280,function(){$(this).remove();}); admToast('User removed.','success'); }
         else admToast(r.message,'error');
       });
    });
  });
  // Approve listing
  $(document).on('click', '.js-approve', function(){
    const id=$(this).data('id');
    admPost('/admin/api/listings/update.php', {listing_id:id, status:'active', is_verified:1, csrf_token:ADMIN.csrfToken}, ()=>{
      $('#lrow-'+id).fadeOut(280, function(){$(this).remove();});
    });
  });
  // Reject listing
  $(document).on('click', '.js-reject', function(){
    const id=$(this).data('id');
    admConfirm('Reject Listing?', 'The seller will need to resubmit with corrections.', ()=>{
      admPost('/admin/api/listings/update.php', {listing_id:id, status:'rejected', csrf_token:ADMIN.csrfToken}, ()=>{
        $('#lrow-'+id).fadeOut(280, function(){$(this).remove();});
      });
    });
  });
  // Delete listing
  $(document).on('click', '.js-del-listing', function(){
    const id=$(this).data('id'), t=$(this).data('title');
    admConfirm('Delete Listing?', '"'+t+'" will be permanently removed.', ()=>{
      $.post(ADMIN.baseUrl+'/admin/api/listings/delete.php', {listing_id:id, csrf_token:ADMIN.csrfToken})
       .done(r=>{
         if(r.status==='success'){ $('#lrow-'+id).fadeOut(280,function(){$(this).remove();}); admToast('Listing deleted.','success'); }
         else admToast(r.message,'error');
       });
    });
  });
  // Listing inline status
  $(document).on('change', '.js-listing-sel', function(){
    const id=$(this).data('id'), val=$(this).val();
    admPost('/admin/api/listings/update.php', {listing_id:id, status:val, csrf_token:ADMIN.csrfToken});
  });
  // Modal triggers
  $(document).on('click', '[data-modal]', function(){ admOpenModal($(this).data('modal')); });
  $(document).on('click', '.modal-back', function(e){ if($(e.target).hasClass('modal-back')) admCloseModal(); });
  $(document).on('click', '.modal-close', function(){ admCloseModal(); });
  $(document).on('keydown', function(e){ if(e.key==='Escape') admCloseModal(); });
  // Quick search
  $('#adminQ').on('keypress', function(e){
    if(e.which===13){ const q=$(this).val().trim(); if(q) window.location=ADMIN.baseUrl+'/admin/pages/users.php?q='+encodeURIComponent(q); }
  });
});
</script>
<?= $extraScripts ?? '' ?>
</body>
</html>
