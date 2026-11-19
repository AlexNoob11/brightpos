<?php require 'config.php'; require_login(['admin']); $title='User Account Management';

if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check();
  $act=$_POST['act']??''; 
  $id=(int)($_POST['id']??0);
  try{
    if($act==='add'){
      if(strlen($_POST['password'])<8) throw new Exception('Password must be at least 8 characters.');
      $pdo->prepare("INSERT INTO users(username,password,full_name,role) VALUES(?,?,?,?)")->execute([trim($_POST['username']), password_hash($_POST['password'],PASSWORD_DEFAULT), trim($_POST['full_name']), $_POST['role']]);
      flash('User account created successfully.');
    }
    elseif($id===(int)$_SESSION['user']['id']) throw new Exception('You cannot modify your own account here.');
    elseif($act==='toggle'){
      $pdo->prepare("UPDATE users SET status=IF(status='active','disabled','active') WHERE id=?")->execute([$id]);
      flash('User status changed.');
    }
    elseif($act==='reset'){
      if(strlen($_POST['password'])<8) throw new Exception('Password must be at least 8 characters.');
      $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($_POST['password'],PASSWORD_DEFAULT),$id]);
      flash('User password reset successfully.');
    }
    elseif($act==='role'){
      $pdo->prepare("UPDATE users SET role=? WHERE id=?")->execute([$_POST['role'],$id]);
      flash('User role updated successfully.');
    }
  } catch(PDOException $x){
    flash('That username already exists.', 'err');
  } catch(Exception $x){
    flash($x->getMessage(), 'err');
  }
  header('Location: users.php'); exit;
}
$rows=$pdo->query("SELECT * FROM users ORDER BY id")->fetchAll();
include 'includes/header.php';?>

<style>
  /* Modern 2026 User Management Styles */
  .card-form {
    background: var(--card-bg, #fff);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius, 14px);
    padding: 26px;
    box-shadow: var(--shadow, 0 4px 20px -2px rgba(99, 102, 241, 0.06));
    margin-bottom: 24px;
  }
  .card-form h3 {
    margin: 0 0 16px;
    font-size: 17px;
    font-weight: 700;
    color: var(--dark, #0f172a);
  }

  .form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 16px;
    align-items: flex-end;
  }
  .form-grid div {
    display: flex;
    flex-direction: column;
    gap: 6px;
  }
  .form-grid label {
    font-size: 12.5px;
    font-weight: 700;
    color: var(--slate, #64748b);
    text-transform: uppercase;
    letter-spacing: 0.04em;
  }
  .form-grid input, .form-grid select {
    padding: 9px 12px;
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius-sm, 8px);
    font: inherit;
    font-size: 13.5px;
    background: #fff;
    color: var(--dark, #0f172a);
    outline: none;
    transition: border-color .15s;
  }
  .form-grid input:focus, .form-grid select:focus {
    border-color: var(--primary, #6366f1);
    box-shadow: 0 0 0 3px rgba(99,102,241,0.15);
  }

  .btn-submit {
    padding: 10px 20px;
    background: var(--primary, #6366f1);
    color: #fff;
    border: 0;
    border-radius: var(--radius-sm, 8px);
    font-weight: 600;
    font-size: 13.5px;
    cursor: pointer;
    box-shadow: 0 2px 4px rgba(99,102,241,0.2);
    transition: background .15s;
    height: 41px;
  }
  .btn-submit:hover { background: var(--primary-hover, #4f46e5); }

  /* Report Card & Tables */
  .report-card {
    background: var(--card-bg, #fff);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius, 14px);
    padding: 24px;
    box-shadow: var(--shadow, 0 4px 20px -2px rgba(99, 102, 241, 0.06));
    margin-bottom: 24px;
  }
  .report-card h3 {
    margin: 0 0 16px;
    font-size: 16px;
    font-weight: 700;
    color: var(--dark, #0f172a);
  }

  .modern-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13.5px;
  }
  .modern-table th {
    padding: 10px 12px;
    border-bottom: 2px solid var(--border, #e2e8f0);
    text-align: left;
    color: var(--slate, #64748b);
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.05em;
  }
  .modern-table td {
    padding: 12px;
    border-bottom: 1px solid #f1f5f9;
    color: var(--dark, #0f172a);
    vertical-align: middle;
  }
  .modern-table tr:last-child td { border-bottom: none; }
  
  .badge {
    background: #dcfce7;
    color: #166534;
    font-weight: 700;
    font-size: 11px;
    padding: 4px 10px;
    border-radius: 6px;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    display: inline-block;
  }
  .badge.off { background: #fee2e2; color: #ef4444; }

  .btn-sm {
    padding: 6px 12px;
    border-radius: 6px;
    font-weight: 600;
    font-size: 12px;
    cursor: pointer;
    border: 0;
    transition: all .15s;
  }
  .btn-primary-sm { background: var(--primary, #6366f1); color: #fff; }
  .btn-primary-sm:hover { background: var(--primary-hover, #4f46e5); }
  .btn-sec-sm { background: #f1f5f9; color: var(--dark, #0f172a); border: 1px solid var(--border, #e2e8f0); }
  .btn-sec-sm:hover { background: #e2e8f0; }

  .inline-flex {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
  }
</style>

<!-- Create User Form -->
<form method="post" class="card-form">
  <?=csrf_field()?>
  <input type="hidden" name="act" value="add">
  <h3>Create New User Account</h3>
  
  <div class="form-grid">
    <div>
      <label for="a">Full Name *</label>
      <input id="a" name="full_name" required placeholder="Your Name">
    </div>
    <div>
      <label for="b">Username *</label>
      <input id="b" name="username" required placeholder="Username">
    </div>
    <div>
      <label for="c">Password (8+ chars) *</label>
      <input id="c" type="password" name="password" required minlength="8" placeholder="••••••••">
    </div>
    <div>
      <label for="d">System Role *</label>
      <select id="d" name="role">
        <option value="cashier">Cashier</option>
        <option value="hr">HR</option>
        <option value="admin">Admin</option>
      </select>
    </div>
    <div>
      <button class="btn-submit">Create Account</button>
    </div>
  </div>
</form>

<!-- Users List Table -->
<div class="report-card">
  <h3>System User Accounts</h3>
  <div style="overflow-x:auto;">
    <table class="modern-table">
      <tr>
        <th>User Profile</th>
        <th>Role</th>
        <th>Status</th>
        <th>Actions & Credentials</th>
      </tr>
      <?php foreach($rows as $r):
        $me = $r['id'] == $_SESSION['user']['id'];
      ?>
      <tr>
        <td>
          <b style="color:var(--dark);"><?=e($r['full_name'])?></b>
          <small style="display:block; color:var(--slate); font-size:11.5px;"><?=e($r['username'])?></small>
        </td>
        <td>
          <?php if($me): ?>
            <span style="font-weight:600; text-transform:capitalize;"><?=e($r['role'])?></span>
          <?php else: ?>
            <form method="post" class="inline-flex">
              <?=csrf_field()?>
              <input type="hidden" name="act" value="role">
              <input type="hidden" name="id" value="<?=$r['id']?>">
              <select name="role" aria-label="Role" style="padding:5px 8px; font-size:12.5px; border-radius:6px; border:1px solid var(--border);">
                <?php foreach(['admin','hr','cashier'] as $o) echo '<option'.($o===$r['role']?' selected':'').'>'.ucfirst($o).'</option>'; ?>
              </select>
              <button class="btn-sm btn-sec-sm">Set</button>
            </form>
          <?php endif; ?>
        </td>
        <td>
          <span class="badge<?=$r['status']=='active'?'':' off'?>"><?=e($r['status'])?></span>
        </td>
        <td>
          <?php if($me): ?>
            <span style="color: var(--slate); font-size: 13px; font-style: italic;">(Current Account)</span>
          <?php else: ?>
            <div class="inline-flex">
              <!-- Toggle Status -->
              <form method="post">
                <?=csrf_field()?>
                <input type="hidden" name="act" value="toggle">
                <input type="hidden" name="id" value="<?=$r['id']?>">
                <button class="btn-sm btn-sec-sm"><?=$r['status']=='active'?'Disable':'Enable'?></button>
              </form>

              <!-- Reset Password -->
              <form method="post" class="inline-flex">
                <?=csrf_field()?>
                <input type="hidden" name="act" value="reset">
                <input type="hidden" name="id" value="<?=$r['id']?>">
                <input type="password" name="password" minlength="8" placeholder="New password" aria-label="New password" style="width:130px; padding:5px 8px; font-size:12.5px; border-radius:6px; border:1px solid var(--border);">
                <button class="btn-sm btn-primary-sm">Reset</button>
              </form>
            </div>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>

<?php include 'includes/footer.php';?>