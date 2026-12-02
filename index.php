<?php
// ============================================================
//  DEPÓSITO MANAGER — Login
// ============================================================
require_once __DIR__ . '/bootstrap.php';

if (isLoggedIn()) {
    header('Location: ' . BASE . '/dashboard.php');
    exit;
}

$error   = '';
$timeout = isset($_GET['timeout']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ── CSRF ───────────────────────────────────────────
    csrfVerify();

    // ── Rate limiting ───────────────────────────────────
    if (!checkLoginRateLimit()) {
        $wait = max(0, loginBlockedUntil() - time());
        $error = "Muitas tentativas. Aguarde {$wait}s antes de tentar novamente.";
    } else {
        $username = clean($_POST['username'] ?? '', 50);
        $password = $_POST['password'] ?? '';

        if ($username && $password) {
            $db   = getDB();
            $stmt = $db->prepare("SELECT id, name, password, role, avatar_color FROM users WHERE username = ? AND active = 1 LIMIT 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            $valid = false;
            if ($user) {
                if (password_verify($password, $user['password'])) {
                    $valid = true;
                } elseif ($user['password'] === $password) {
                    // Converte plain text → hash seguro
                    $valid = true;
                    $db->prepare("UPDATE users SET password=? WHERE id=?")
                       ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
                }
            }

            if ($valid) {
                // ── Regenera sessão — previne session fixation ──
                session_regenerate_id(true);
                $_SESSION['user_id']       = $user['id'];
                $_SESSION['user_name']     = $user['name'];
                $_SESSION['user_role']     = $user['role'];
                $_SESSION['user_avatar']   = $user['avatar_color'];
                $_SESSION['last_activity'] = time();
                unset($_SESSION['login_attempts']);
                // Registra último login
                $db->prepare("UPDATE users SET last_login=NOW() WHERE id=?")
                   ->execute([$user['id']]);
                header('Location: ' . BASE . '/dashboard.php');
                exit;
            } else {
                recordLoginAttempt();
                $left  = loginAttemptsLeft();
                $error = 'Usuário ou senha incorretos.' . ($left < 4 ? " ({$left} tentativa(s) restante(s))" : '');
            }
        } else {
            $error = 'Preencha todos os campos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR" data-theme="">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — Depósito Manager</title>
  <link rel="stylesheet" href="<?= BASE ?>/css/style.css">
  <script>
    // Aplica tema antes de renderizar (sem flash)
    (function(){ const t=localStorage.getItem('dm_theme')||'light'; document.documentElement.setAttribute('data-theme',t); })();
  </script>
  <style>
    body { display:block; }
    .login-bg {
      min-height:100vh; display:flex; align-items:center; justify-content:center;
      background:#0f172a;
      background-image: radial-gradient(ellipse at 70% 30%, rgba(26,86,219,.25) 0%, transparent 60%),
                        radial-gradient(ellipse at 10% 80%, rgba(26,86,219,.12) 0%, transparent 50%);
    }
    .login-card { animation: fadeUp .4s ease; }
    @keyframes fadeUp { from{opacity:0;transform:translateY(18px)} to{opacity:1;transform:translateY(0)} }
    .pwd-wrap { position:relative; }
    .login-eye {
      position:absolute; right:12px; top:50%; transform:translateY(-50%);
      background:none; border:none; cursor:pointer; color:var(--text-muted);
      display:flex; align-items:center; padding:4px;
    }
    .version { font-size:.72rem; color:#475569; text-align:center; margin-top:20px; }
    .attempts-bar { height:4px; background:var(--border); border-radius:2px; margin-bottom:14px; overflow:hidden; }
    .attempts-fill { height:100%; border-radius:2px; transition:width .3s; }
  </style>
</head>
<body>
<div class="login-bg">
  <div style="width:100%;max-width:420px;padding:20px">
    <div class="login-card">
      <div class="login-logo">
        <div class="login-logo-icon">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
        </div>
        <div>
          <div class="login-title">DEPÓSITO</div>
          <div class="login-sub">MANAGER</div>
        </div>
      </div>

      <h2 class="login-heading">Bem-vindo de volta</h2>
      <p class="login-desc">Faça login para acessar o sistema.</p>

      <?php if ($timeout): ?>
      <div class="alert alert-warning" style="margin-bottom:14px">
        ⏱ Sessão encerrada por inatividade. Faça login novamente.
      </div>
      <?php endif; ?>

      <?php if ($error): ?>
      <div class="alert alert-danger" style="margin-bottom:14px">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <?= htmlspecialchars($error) ?>
      </div>
      <?php $left = loginAttemptsLeft(); if ($left < 5): ?>
      <div class="attempts-bar">
        <div class="attempts-fill" style="width:<?= ($left/5*100) ?>%;background:<?= $left<=1?'#ef4444':($left<=3?'#f59e0b':'#22c55e') ?>"></div>
      </div>
      <?php endif; ?>
      <?php endif; ?>

      <form method="POST" autocomplete="off">
        <?= csrfField() ?>
        <div class="form-group">
          <label class="form-label">Usuário</label>
          <input type="text" name="username" class="form-control"
            placeholder="seu usuário" maxlength="50"
            value="<?= htmlspecialchars(clean($_POST['username'] ?? '', 50)) ?>"
            autofocus required autocomplete="username">
        </div>
        <div class="form-group">
          <label class="form-label">Senha</label>
          <div class="pwd-wrap">
            <input type="password" name="password" id="pwdInput" class="form-control"
              placeholder="••••••••" maxlength="128" required
              style="padding-right:42px" autocomplete="current-password">
            <button type="button" class="login-eye" onclick="togglePwd()" tabindex="-1">
              <svg id="eyeOpen" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              <svg id="eyeClose" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
            </button>
          </div>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:11px">
          Entrar no Sistema
        </button>
      </form>
    </div>
    <p class="version">Depósito Manager v1.0 — Sistema de Gestão de Estoque</p>
  </div>
</div>
<script>
function togglePwd() {
  const i = document.getElementById('pwdInput');
  const o = document.getElementById('eyeOpen');
  const c = document.getElementById('eyeClose');
  if (i.type === 'password') {
    i.type = 'text'; o.style.display = 'none'; c.style.display = 'block';
  } else {
    i.type = 'password'; o.style.display = 'block'; c.style.display = 'none';
  }
}
</script>
</body>
</html>
