<?php
require_once 'includes/config.php';

// Sudah login → redirect
if (!empty($_SESSION['user_id'])) {
    header('Location: /kasirku/index.php'); exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['nama']      = $user['nama'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['role']      = $user['role'];
            header('Location: /kasirku/index.php'); exit;
        } else {
            $error = 'Username atau password salah.';
        }
    } else {
        $error = 'Isi username dan password terlebih dahulu.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login — KasirKu</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
  :root{--bg:#0f0f0f;--panel:#1a1a1a;--card:#222;--border:#2e2e2e;--accent:#f5c518;--text:#f0f0f0;--muted:#888;--red:#f87171;}
  *{margin:0;padding:0;box-sizing:border-box;}
  body{font-family:'Syne',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;display:flex;align-items:center;justify-content:center;}
  .box{background:var(--panel);border:1px solid var(--border);border-radius:20px;padding:44px 40px;width:380px;max-width:94vw;}
  .logo{font-size:2rem;font-weight:800;text-align:center;margin-bottom:6px;}
  .logo span{color:var(--accent);}
  .sub{text-align:center;color:var(--muted);font-size:.82rem;margin-bottom:32px;}
  label{font-size:.75rem;font-weight:700;color:var(--muted);display:block;margin-bottom:6px;letter-spacing:.5px;}
  input{width:100%;background:var(--card);border:1px solid var(--border);color:var(--text);border-radius:10px;padding:12px 14px;font-size:.9rem;font-family:'Syne',sans-serif;outline:none;transition:border-color .2s;margin-bottom:16px;}
  input:focus{border-color:var(--accent);}
  .error{background:#3b1c1c;border:1px solid var(--red);color:var(--red);padding:10px 14px;border-radius:8px;font-size:.8rem;margin-bottom:16px;}
  button{width:100%;background:var(--accent);color:#000;border:none;border-radius:12px;padding:14px;font-size:1rem;font-weight:800;font-family:'Syne',sans-serif;cursor:pointer;transition:all .15s;margin-top:4px;}
  button:hover{background:#ffe566;}
  .hint{text-align:center;font-size:.72rem;color:var(--muted);margin-top:20px;font-family:'DM Mono',monospace;}
</style>
</head>
<body>
<div class="box">
  <div class="logo">Kasir<span>Ku</span></div>
  <div class="sub">Sistem Kasir Digital</div>
  <?php if($error): ?><div class="error">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>
  <form method="POST">
    <label>USERNAME</label>
    <input type="text" name="username" placeholder="Masukkan username" autofocus value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
    <label>PASSWORD</label>
    <input type="password" name="password" placeholder="Masukkan password">
    <button type="submit">MASUK →</button>
  </form>
  <div class="hint">Default login: admin / password &nbsp;|&nbsp; kasir1 / password</div>
</div>
</body>
</html>
