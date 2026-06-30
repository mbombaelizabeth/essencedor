<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole(['super_admin']);
$pageTitle = 'Roles & RBAC';
$pdo = db();
$roles = $pdo->query("SELECT r.*, COUNT(u.user_id) AS ucnt FROM roles r LEFT JOIN users u ON u.role_id=r.role_id GROUP BY r.role_id ORDER BY r.role_id")->fetchAll();
include __DIR__ . '/../../includes/admin-header.php';

$perms = ['can_manage_users'=>'Manage Users','can_manage_listings'=>'Manage Listings','can_manage_roles'=>'Manage Roles','can_view_reports'=>'View Reports','can_manage_settings'=>'System Settings'];
$bcls  = ['super_admin'=>'super','admin'=>'admin','moderator'=>'mod','seller'=>'seller','buyer'=>'buyer'];
?>
<div class="page-hrow">
  <div><div class="page-title">Roles &amp; RBAC</div><div class="page-sub">Manage role permissions across the platform</div></div>
  <button class="btn btn-gold" data-modal="createRoleModal">+ New Role</button>
</div>

<div class="alert alert-warn" style="margin-bottom:16px;">
  <svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
  Permission changes apply immediately to all users with that role.
</div>

<!-- Role cards -->
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:14px;margin-bottom:20px;">
<?php foreach($roles as $role):
  $cl = ['super_admin'=>'#A78BFA','admin'=>'#F87171','moderator'=>'#60A5FA','seller'=>'#4ADE80','buyer'=>'#FBBF24'][$role['role_name']] ?? '#C9A84C';
?>
<div class="card" style="border-top:2px solid <?= $cl ?>;">
  <div class="card-hdr">
    <div style="display:flex;align-items:center;gap:10px;">
      <span class="badge badge-<?= $bcls[$role['role_name']]??'buyer' ?>"><?= e($role['role_name']) ?></span>
      <span style="font-size:0.68rem;color:var(--text-lt);"><?= $role['ucnt'] ?> user<?= $role['ucnt']!=1?'s':'' ?></span>
    </div>
    <?php if($role['role_name']!=='super_admin'): ?>
    <button class="btn btn-outline btn-xs" onclick="openEditRole(<?= $role['role_id'] ?>,'<?= e($role['role_name']) ?>',<?= (int)$role['can_manage_users'] ?>,<?= (int)$role['can_manage_listings'] ?>,<?= (int)$role['can_manage_roles'] ?>,<?= (int)$role['can_view_reports'] ?>,<?= (int)$role['can_manage_settings'] ?>)">Edit</button>
    <?php endif; ?>
  </div>
  <div class="card-body" style="padding:14px 16px;">
    <?php if($role['description']): ?><p style="font-size:0.74rem;color:var(--text-mid);margin-bottom:12px;"><?= e($role['description']) ?></p><?php endif; ?>
    <div style="display:flex;flex-direction:column;gap:6px;">
      <?php foreach($perms as $pk=>$pl): ?>
      <div style="display:flex;align-items:center;justify-content:space-between;padding:6px 8px;background:<?= $role[$pk]?'rgba(74,222,128,0.06)':'var(--bg)' ?>;border-radius:3px;">
        <span style="font-size:0.72rem;color:var(--text-mid);"><?= $pl ?></span>
        <?php if($role[$pk]): ?>
          <span style="color:var(--success);font-size:0.72rem;font-weight:700;">Allowed</span>
        <?php else: ?>
          <span style="color:var(--text-lt);font-size:0.72rem;">Denied</span>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php endforeach; ?>
</div>

<!-- Matrix table -->
<div class="card">
  <div class="card-hdr"><span class="card-title">Permission Matrix</span></div>
  <div style="overflow-x:auto;">
  <table class="tbl">
    <thead>
      <tr><th>Role</th><th>Users</th>
      <?php foreach($perms as $pl): ?><th><?= $pl ?></th><?php endforeach; ?>
      </tr>
    </thead>
    <tbody>
      <?php foreach($roles as $r): ?>
      <tr>
        <td><span class="badge badge-<?= $bcls[$r['role_name']]??'buyer' ?>"><?= e($r['role_name']) ?></span></td>
        <td style="text-align:center;font-size:0.78rem;"><?= $r['ucnt'] ?></td>
        <?php foreach(array_keys($perms) as $pk): ?>
        <td style="text-align:center;">
          <?= $r[$pk]
            ? '<span style="color:var(--success);font-weight:700;font-size:0.9rem;">\u2713</span>'
            : '<span style="color:var(--border);font-size:0.9rem;">\u2717</span>' ?>
        </td>
        <?php endforeach; ?>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<!-- Edit role modal -->
<div class="modal-back" id="editRoleModal">
  <div class="modal">
    <button class="modal-close">&times;</button>
    <div class="modal-title">Edit Role Permissions</div>
    <p class="modal-sub" id="editRoleName"></p>
    <form id="editRoleForm">
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <input type="hidden" name="role_id" id="editRoleId">
      <div class="perm-grid" style="margin-bottom:18px;">
        <label class="perm-item"><input type="checkbox" name="can_manage_users"    id="pr1"> Manage Users</label>
        <label class="perm-item"><input type="checkbox" name="can_manage_listings" id="pr2"> Manage Listings</label>
        <label class="perm-item"><input type="checkbox" name="can_manage_roles"    id="pr3"> Manage Roles</label>
        <label class="perm-item"><input type="checkbox" name="can_view_reports"    id="pr4"> View Reports</label>
        <label class="perm-item"><input type="checkbox" name="can_manage_settings" id="pr5"> System Settings</label>
      </div>
      <button type="submit" class="btn btn-gold btn-full">Save Permissions</button>
    </form>
  </div>
</div>

<!-- Create role modal -->
<div class="modal-back" id="createRoleModal">
  <div class="modal">
    <button class="modal-close">&times;</button>
    <div class="modal-title">Create New Role</div>
    <form id="createRoleForm">
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <div class="form-group"><label class="form-label">Role Name <span style="color:var(--text-lt);font-weight:300;text-transform:none;letter-spacing:0;">(lowercase + underscores)</span></label><input type="text" name="role_name" class="form-ctrl" required pattern="[a-z_]{2,50}" placeholder="e.g. content_reviewer"></div>
      <div class="form-group"><label class="form-label">Label</label><input type="text" name="label" class="form-ctrl" required placeholder="e.g. Content Reviewer"></div>
      <div class="form-group"><label class="form-label">Description</label><textarea name="description" class="form-ctrl" rows="2"></textarea></div>
      <div class="form-group">
        <label class="form-label">Permissions</label>
        <div class="perm-grid">
          <label class="perm-item"><input type="checkbox" name="can_manage_users"> Manage Users</label>
          <label class="perm-item"><input type="checkbox" name="can_manage_listings"> Manage Listings</label>
          <label class="perm-item"><input type="checkbox" name="can_manage_roles"> Manage Roles</label>
          <label class="perm-item"><input type="checkbox" name="can_view_reports"> View Reports</label>
          <label class="perm-item"><input type="checkbox" name="can_manage_settings"> System Settings</label>
        </div>
      </div>
      <button type="submit" class="btn btn-gold btn-full">Create Role</button>
    </form>
  </div>
</div>

<?php
$extraScripts = <<<JS
<script>
function openEditRole(id,name,mu,ml,mr,vr,ms){
  $('#editRoleId').val(id); $('#editRoleName').text('Role: '+name.replace(/_/g,' '));
  $('#pr1').prop('checked',mu==1); $('#pr2').prop('checked',ml==1);
  $('#pr3').prop('checked',mr==1); $('#pr4').prop('checked',vr==1);
  $('#pr5').prop('checked',ms==1); admOpenModal('editRoleModal');
}
$(function(){
  $('#editRoleForm').on('submit',function(e){
    e.preventDefault();
    const \$b=$(this).find('[type=submit]').prop('disabled',true).text('Saving\u2026');
    $.post(ADMIN.baseUrl+'/admin/api/roles/update.php',$(this).serialize())
     .done(r=>{ if(r.status==='success'){ admCloseModal('editRoleModal'); admToast('Permissions updated.','success'); setTimeout(()=>location.reload(),1100); } else admToast(r.message,'error'); })
     .always(()=>\$b.prop('disabled',false).text('Save Permissions'));
  });
  $('#createRoleForm').on('submit',function(e){
    e.preventDefault();
    const \$b=$(this).find('[type=submit]').prop('disabled',true).text('Creating\u2026');
    $.post(ADMIN.baseUrl+'/admin/api/roles/create.php',$(this).serialize())
     .done(r=>{ if(r.status==='success') location.reload(); else admToast(r.message,'error'); })
     .always(()=>\$b.prop('disabled',false).text('Create Role'));
  });
});
</script>
JS;
include __DIR__ . '/../includes/admin-footer.php';
?>
