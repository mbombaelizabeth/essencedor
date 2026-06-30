<?php
require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();
$pageTitle = 'User Management';
$pdo = db();

$q      = trim($_GET['q']      ?? '');
$role   = $_GET['role']   ?? '';
$status = $_GET['status'] ?? '';
$pg     = max(1,(int)($_GET['page']??1));
$lmt    = 15; $off = ($pg-1)*$lmt;

$where  = ['1=1']; $params = [];
if ($q)      { $where[]='(u.username LIKE ? OR u.email LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)'; $lk="%$q%"; $params=array_merge($params,[$lk,$lk,$lk,$lk]); }
if ($role)   { $where[]='r.role_name=?'; $params[]=$role; }
if ($status) { $where[]='u.status=?';    $params[]=$status; }
$ws  = implode(' AND ',$where);

$cS  = $pdo->prepare("SELECT COUNT(*) FROM users u JOIN roles r ON u.role_id=r.role_id WHERE $ws");
$cS->execute($params); $total=(int)$cS->fetchColumn();
$pages = max(1,ceil($total/$lmt));

$stmt = $pdo->prepare("SELECT u.*, r.role_name, r.role_id AS rid, r.label AS role_label FROM users u JOIN roles r ON u.role_id=r.role_id WHERE $ws ORDER BY u.created_at DESC LIMIT $lmt OFFSET $off");
$stmt->execute($params); $users = $stmt->fetchAll();

$allRoles = $pdo->query("SELECT * FROM roles ORDER BY role_id")->fetchAll();

include __DIR__ . '/../../includes/admin-header.php';
?>

<div class="page-hrow">
  <div><div class="page-title">User Management</div><div class="page-sub"><?= number_format($total) ?> users total</div></div>
  <?php if (canDo('can_manage_users')): ?>
  <button class="btn btn-gold" data-modal="createUserModal">+ Add User</button>
  <?php endif; ?>
</div>

<?php if (!empty($_GET['msg'])): ?>
<div class="alert alert-success" style="margin-bottom:16px;"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg> <?= e($_GET['msg']) ?></div>
<?php endif; ?>

<!-- Filter bar -->
<form method="GET" class="filter-bar" style="margin-bottom:16px;">
  <div>
    <div class="form-label" style="margin-bottom:3px;">Search</div>
    <input type="text" name="q" value="<?= e($q) ?>" class="form-ctrl" placeholder="Name, email, username&hellip;" style="width:210px;">
  </div>
  <div>
    <div class="form-label" style="margin-bottom:3px;">Role</div>
    <select name="role" class="form-ctrl">
      <option value="">All Roles</option>
      <?php foreach ($allRoles as $r): ?>
        <option value="<?= $r['role_name'] ?>" <?= $role===$r['role_name']?'selected':'' ?>><?= e($r['label']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div>
    <div class="form-label" style="margin-bottom:3px;">Status</div>
    <select name="status" class="form-ctrl">
      <option value="">All</option>
      <option value="active"    <?= $status==='active'?'selected':'' ?>>Active</option>
      <option value="suspended" <?= $status==='suspended'?'selected':'' ?>>Suspended</option>
      <option value="banned"    <?= $status==='banned'?'selected':'' ?>>Banned</option>
    </select>
  </div>
  <div style="align-self:flex-end; display:flex; gap:8px;">
    <button type="submit" class="btn btn-gold btn-sm">Filter</button>
    <a href="users.php" class="btn btn-ghost btn-sm">Clear</a>
  </div>
</form>

<div class="card">
  <div style="overflow-x:auto;">
  <table class="tbl">
    <thead>
      <tr><th>User</th><th>Email</th><th>Role</th><th>Status</th><th>Sales</th><th>Joined</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php foreach ($users as $u):
        $rc = ['super_admin'=>'super','admin'=>'admin','moderator'=>'mod','seller'=>'seller','buyer'=>'buyer'][$u['role_name']] ?? 'buyer';
      ?>
      <tr id="urow-<?= $u['user_id'] ?>">
        <td>
          <div style="display:flex;align-items:center;gap:8px;">
            <div class="av"><?= strtoupper(substr($u['first_name'],0,1).substr($u['last_name'],0,1)) ?></div>
            <div>
              <div style="font-weight:600;font-size:0.8rem;"><?= e($u['first_name'].' '.$u['last_name']) ?></div>
              <div style="font-size:0.66rem;color:var(--text-lt);">@<?= e($u['username']) ?></div>
            </div>
          </div>
        </td>
        <td style="font-size:0.74rem;color:var(--text-mid);"><?= e($u['email']) ?></td>
        <td>
          <?php if (canDo('can_manage_roles') && $u['role_name'] !== 'super_admin'): ?>
          <select class="inline-sel js-role-sel" data-user="<?= $u['user_id'] ?>">
            <?php foreach ($allRoles as $r): ?>
              <option value="<?= $r['role_id'] ?>" <?= $r['role_id']==$u['rid']?'selected':'' ?>><?= e($r['label']) ?></option>
            <?php endforeach; ?>
          </select>
          <?php else: ?>
            <span class="badge badge-<?= $rc ?>"><?= $u['role_name'] ?></span>
          <?php endif; ?>
        </td>
        <td>
          <?php if (canDo('can_manage_users') && $u['role_name'] !== 'super_admin'): ?>
          <select class="inline-sel js-status-sel" data-user="<?= $u['user_id'] ?>">
            <option value="active"    <?= $u['status']==='active'?'selected':'' ?>>Active</option>
            <option value="suspended" <?= $u['status']==='suspended'?'selected':'' ?>>Suspended</option>
            <option value="banned"    <?= $u['status']==='banned'?'selected':'' ?>>Banned</option>
          </select>
          <?php else: ?>
            <span class="badge badge-<?= $u['status'] ?>"><?= $u['status'] ?></span>
          <?php endif; ?>
        </td>
        <td style="font-size:0.8rem;text-align:center;"><?= $u['total_sales'] ?></td>
        <td style="font-size:0.68rem;color:var(--text-lt);"><?= date('d M Y',strtotime($u['created_at'])) ?></td>
        <td>
          <div style="display:flex;gap:4px;">
            <?php if (canDo('can_manage_users') && $u['user_id'] != currentUser()['user_id'] && $u['role_name'] !== 'super_admin'): ?>
            <button class="btn btn-outline btn-xs"
                    onclick="openEditUser(<?= $u['user_id'] ?>,'<?= addslashes(e($u['first_name'])) ?>','<?= addslashes(e($u['last_name'])) ?>','<?= addslashes(e($u['email'])) ?>','<?= $u['rid'] ?>','<?= $u['status'] ?>','<?= addslashes(e($u['location']??'')) ?>')">
              Edit
            </button>
            <button class="btn btn-danger btn-xs js-del-user" data-id="<?= $u['user_id'] ?>" data-name="<?= e($u['first_name']) ?>">Delete</button>
            <?php endif; ?>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($users)): ?>
        <tr><td colspan="7" style="text-align:center;padding:32px;color:var(--text-lt);">No users match the filters.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  </div>
  <?php if ($pages > 1): ?>
  <nav class="pg">
    <?php for($i=1;$i<=$pages;$i++): ?>
      <a href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>" <?= $i===$pg?'class="cur"':'' ?>><?= $i ?></a>
    <?php endfor; ?>
  </nav>
  <?php endif; ?>
</div>

<!-- Create user modal -->
<?php if (canDo('can_manage_users')): ?>
<div class="modal-back" id="createUserModal">
  <div class="modal">
    <button class="modal-close">&times;</button>
    <div class="modal-title">Add New User</div>
    <p class="modal-sub">Create a user account with a specific role assignment.</p>
    <form id="createUserForm">
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="form-group"><label class="form-label">First Name</label><input type="text" name="first_name" class="form-ctrl" required></div>
        <div class="form-group"><label class="form-label">Last Name</label><input type="text" name="last_name" class="form-ctrl" required></div>
      </div>
      <div class="form-group"><label class="form-label">Username</label><input type="text" name="username" class="form-ctrl" required pattern="[a-zA-Z0-9_]{3,60}"></div>
      <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-ctrl" required></div>
      <div class="form-group">
        <label class="form-label">Role</label>
        <select name="role_id" class="form-ctrl">
          <?php foreach ($allRoles as $r): ?>
            <option value="<?= $r['role_id'] ?>"><?= e($r['label']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label class="form-label">Password</label><input type="password" name="password" class="form-ctrl" required minlength="8"></div>
      <button type="submit" class="btn btn-gold btn-full">Create User</button>
    </form>
  </div>
</div>

<!-- Edit user modal -->
<div class="modal-back" id="editUserModal">
  <div class="modal">
    <button class="modal-close">&times;</button>
    <div class="modal-title">Edit User</div>
    <p class="modal-sub" id="editUserSub"></p>
    <form id="editUserForm">
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <input type="hidden" name="user_id"    id="editUID">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="form-group"><label class="form-label">First Name</label><input type="text" name="first_name" id="eFirst" class="form-ctrl" required></div>
        <div class="form-group"><label class="form-label">Last Name</label><input type="text" name="last_name" id="eLast" class="form-ctrl" required></div>
      </div>
      <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" id="eEmail" class="form-ctrl" required></div>
      <div class="form-group"><label class="form-label">Location</label><input type="text" name="location" id="eLoc" class="form-ctrl" placeholder="City, Province"></div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="form-group">
          <label class="form-label">Role</label>
          <select name="role_id" id="eRole" class="form-ctrl">
            <?php foreach ($allRoles as $r): ?>
              <option value="<?= $r['role_id'] ?>"><?= e($r['label']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Status</label>
          <select name="status" id="eStatus" class="form-ctrl">
            <option value="active">Active</option>
            <option value="suspended">Suspended</option>
            <option value="banned">Banned</option>
          </select>
        </div>
      </div>
      <div class="form-group"><label class="form-label">New Password <span style="font-weight:400;text-transform:none;letter-spacing:0;color:var(--text-lt);">(leave blank to keep)</span></label><input type="password" name="new_password" class="form-ctrl" minlength="8"></div>
      <button type="submit" class="btn btn-gold btn-full">Save Changes</button>
    </form>
  </div>
</div>
<?php endif; ?>

<?php
$extraScripts = <<<JS
<script>
function openEditUser(id,first,last,email,roleId,status,loc){
  $('#editUID').val(id); $('#eFirst').val(first); $('#eLast').val(last);
  $('#eEmail').val(email); $('#eRole').val(roleId); $('#eStatus').val(status); $('#eLoc').val(loc);
  $('#editUserSub').text('Editing: '+first+' '+last);
  admOpenModal('editUserModal');
}
$(function(){
  $('#createUserForm').on('submit',function(e){
    e.preventDefault();
    const \$b=$(this).find('[type=submit]').prop('disabled',true).text('Creating\u2026');
    $.post(ADMIN.baseUrl+'/admin/api/users/create.php',$(this).serialize())
     .done(r=>{ if(r.status==='success'){ location.reload(); } else admToast(r.message,'error'); })
     .always(()=>\$b.prop('disabled',false).text('Create User'));
  });
  $('#editUserForm').on('submit',function(e){
    e.preventDefault();
    const \$b=$(this).find('[type=submit]').prop('disabled',true).text('Saving\u2026');
    $.post(ADMIN.baseUrl+'/admin/api/users/update.php',$(this).serialize())
     .done(r=>{ if(r.status==='success'){ admCloseModal('editUserModal'); admToast('User updated.','success'); setTimeout(()=>location.reload(),1200); } else admToast(r.message,'error'); })
     .always(()=>\$b.prop('disabled',false).text('Save Changes'));
  });
});
</script>
JS;
include __DIR__ . '/../../includes/admin-footer.php';
?>
