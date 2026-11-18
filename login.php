<?php require 'config.php';

$isEmp = IS_EMP;                       // decided in config.php from ?type=
$type  = $isEmp ? 'employee' : 'staff';
$err   = '';

// Already signed in for THIS role? Go to that dashboard (plain visits only)
if($_SERVER['REQUEST_METHOD'] !== 'POST'){
  if(!$isEmp && !empty($_SESSION['user']))     { header('Location: dashboard.php');          exit; }
  if($isEmp  && !empty($_SESSION['employee'])) { header('Location: employee/employee_dashboard.php'); exit; } // <--- Updated path
}

$left = max(0, ($_SESSION['lock_until'] ?? 0) - time());

if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check();
  if($left > 0){
    $err = "Too many failed attempts. Try again in {$left} seconds.";
  } else {
    $id = trim($_POST['username'] ?? '');
    $pw = $_POST['password'] ?? '';
    $ok = false;

    if(!$isEmp){
      $s = $pdo->prepare("SELECT * FROM users WHERE username=? AND status='active'");
      $s->execute([$id]); $u = $s->fetch();
      if($u && password_verify($pw, $u['password'])){
        session_regenerate_id(true);
        $_SESSION['user'] = ['id'=>$u['id'],'username'=>$u['username'],'full_name'=>$u['full_name'],'role'=>$u['role']];
        $ok = 'dashboard.php';
      }
    } else {
      $email = strtolower($id);
      if(filter_var($email, FILTER_VALIDATE_EMAIL)){
        $s = $pdo->prepare("SELECT * FROM employees WHERE email=? AND status='active' AND password IS NOT NULL");
        $s->execute([$email]); $m = $s->fetch();
        if($m && password_verify($pw, $m['password'])){
          session_regenerate_id(true);
          $_SESSION['employee'] = ['id'=>$m['id'],'emp_code'=>$m['emp_code'],'email'=>$m['email'],'name'=>$m['first_name'].' '.$m['last_name']];
          $ok = 'employee/employee_dashboard.php'; // <--- Updated path
        }
      }
    }

    if($ok){ unset($_SESSION['fails'],$_SESSION['lock_until']); header("Location: $ok"); exit; }

    $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
    if($_SESSION['fails'] >= 5){ $_SESSION['lock_until'] = time() + 60; $_SESSION['fails'] = 0; }
    $err = 'Invalid ' . ($isEmp ? 'email' : 'username') . ' or password.';
    usleep(400000);
  }
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Sign in · <?=APP_NAME?></title><link rel="stylesheet" href="assets/style.css">
<style>
body{background:linear-gradient(135deg,#141a2e 0%,#312e81 55%,#4f46e5 100%)}
.login{width:400px}.login .card{padding:32px;box-shadow:0 20px 50px rgba(0,0,0,.35);border:0}
.logo{width:54px;height:54px;border-radius:14px;background:linear-gradient(135deg,#4f46e5,#818cf8);color:#fff;font-size:26px;display:grid;place-items:center;margin:0 auto 10px}
.login h1{margin:0;font-size:24px}.sub{text-align:center;color:var(--mut);margin:2px 0 20px;font-size:14px}
.tabs{display:grid;grid-template-columns:1fr 1fr;background:#eef0f8;border-radius:10px;padding:4px;margin-bottom:8px}
.tabs a{text-align:center;padding:9px;border-radius:8px;text-decoration:none;color:var(--mut);font-weight:600;font-size:14px}
.tabs a.on{background:#fff;color:var(--pri2);box-shadow:0 1px 4px rgba(0,0,0,.12)}
.pw{position:relative}.pw input{padding-right:64px}
.pw button{position:absolute;right:6px;top:50%;transform:translateY(-50%);background:none;color:var(--pri);padding:6px 8px;font-size:13px}
.pw button:hover{background:#eef0f8}
.foot{text-align:center;color:#c7cbe8;font-size:12px;margin-top:16px}
</style></head>
<body><div class="login"><div class="card">
  <div class="logo" aria-hidden="true">◆</div>
  <h1 style="text-align:center"><?=APP_NAME?></h1>
  <p class="sub"><?=$isEmp ? 'Employee portal — view your profile and payslips' : 'Staff sign in — admin, HR and cashier'?></p>

  <div class="tabs" role="tablist" aria-label="Sign in type">
    <a href="login.php?type=staff"    role="tab" aria-selected="<?=$isEmp?'false':'true'?>" class="<?=$isEmp?'':'on'?>">Admin</a>
    <a href="login.php?type=employee" role="tab" aria-selected="<?=$isEmp?'true':'false'?>" class="<?=$isEmp?'on':''?>">Employee</a>
  </div>

  <?php if($err) echo "<div class='alert err' role='alert' style='margin-top:12px'>".e($err)."</div>"; ?>

  <form method="post" action="login.php?type=<?=$type?>" autocomplete="on">
    <?=csrf_field()?>
    <input type="hidden" name="type" value="<?=$type?>">
    <label for="u"><?=$isEmp ? 'Email address' : 'Username'?></label>
    <?php if($isEmp): ?>
      <input id="u" name="username" type="email" required autofocus autocomplete="email" inputmode="email"
             placeholder="you@company.com" value="<?=e($_POST['username'] ?? '')?>">
    <?php else: ?>
      <input id="u" name="username" required autofocus autocomplete="username"
             placeholder="Enter your username" value="<?=e($_POST['username'] ?? '')?>">
    <?php endif; ?>
    <label for="p">Password</label>
    <div class="pw">
      <input id="p" type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
      <button type="button" id="tg" aria-label="Show password">Show</button>
    </div>
    <br><button style="width:100%;padding:12px">Sign in</button>
  </form>
</div>
<div class="foot">© <?=date('Y')?> <?=APP_NAME?></div></div>
<script>
const p=document.getElementById('p'),t=document.getElementById('tg');
t.onclick=()=>{const s=p.type==='password';p.type=s?'text':'password';t.textContent=s?'Hide':'Show';t.setAttribute('aria-label',s?'Hide password':'Show password')};
</script></body></html>