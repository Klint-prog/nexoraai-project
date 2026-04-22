<?php
// ============================================================
//  login.php — NexoraAI · Autenticação
// ============================================================
session_start();
if (!empty($_SESSION['user_id'])) { header('Location: index.php'); exit; }

require_once 'db.php';
try { db_init(); } catch (RuntimeException $e) {
    die('<div style="font-family:monospace;background:#080808;color:#FF2D78;padding:2rem">⚠ DB: ' . htmlspecialchars($e->getMessage()) . '</div>');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username === '' || $password === '') {
        $error = 'Preencha usuário e senha.';
    } else {
        $user = user_verify($username, $password);
        if ($user) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['user_name'] = $user['name'];
            header('Location: index.php'); exit;
        } else {
            sleep(1);
            $error = 'Usuário ou senha incorretos.';
        }
    }
}
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Login — NexoraAI</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet"/>
  <style>
    :root {
      --black:#080808; --gray9:#111111; --gray8:#1A1A1A; --gray7:#242424;
      --gray6:#2E2E2E; --gray5:#444444; --gray4:#888888; --white:#F0F0F0;
      --neon-green:#39FF14; --neon-yellow:#FFE600; --neon-pink:#FF2D78;
      --neon-blue:#00C3FF; --neon-lilac:#BF5FFF;
      --bd:rgba(255,255,255,.07); --bd2:rgba(255,255,255,.14);
      --bdg:rgba(57,255,20,.30);
      --r:8px; --rl:12px;
      --fd:'Space Mono',monospace; --fb:'Space Grotesk',system-ui,sans-serif;
    }
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{
      font-family:var(--fb); background:var(--black); color:var(--white);
      min-height:100vh; display:flex; align-items:center; justify-content:center; padding:1.5rem;
    }
    body::before{
      content:''; position:fixed; inset:0; z-index:0; pointer-events:none;
      background:
        radial-gradient(ellipse 60% 60% at 50% 0%, rgba(57,255,20,.05) 0%, transparent 65%),
        radial-gradient(ellipse 40% 40% at 80% 90%, rgba(191,95,255,.06) 0%, transparent 60%);
    }
    /* Scan-line effect */
    body::after{
      content:''; position:fixed; inset:0; z-index:0; pointer-events:none;
      background:repeating-linear-gradient(
        0deg, transparent, transparent 2px,
        rgba(0,0,0,.08) 2px, rgba(0,0,0,.08) 4px
      );
    }
    .card{
      position:relative; z-index:1;
      width:100%; max-width:380px;
      background:var(--gray9);
      border:1px solid var(--bd2); border-radius:var(--rl);
      padding:2.5rem 2rem;
    }
    /* Glowing top border */
    .card::before{
      content:''; position:absolute; top:-1px; left:10%; right:10%; height:1px;
      background:var(--neon-green);
      box-shadow:0 0 12px 2px rgba(57,255,20,.6);
    }

    /* Logo */
    .logo{text-align:center; margin-bottom:2rem}
    .logo-word{
      font-family:var(--fd); font-size:32px; font-weight:700;
      color:var(--neon-green); letter-spacing:.1em; display:block;
      text-shadow:0 0 20px rgba(57,255,20,.5), 0 0 40px rgba(57,255,20,.2);
    }
    .logo-sub{
      font-size:11px; font-weight:400; letter-spacing:.16em; text-transform:uppercase;
      color:var(--gray4); margin-top:.3rem; font-family:var(--fd);
    }
    .logo-line{
      width:40px; height:2px; background:var(--neon-green);
      margin:.9rem auto 0; box-shadow:0 0 8px var(--neon-green);
    }

    /* Form */
    .field{margin-bottom:1rem}
    .field label{
      display:block; font-size:10px; font-weight:500;
      letter-spacing:.14em; text-transform:uppercase;
      color:var(--gray4); margin-bottom:.45rem; font-family:var(--fd);
    }
    .field input{
      width:100%; height:42px; padding:0 14px;
      font-family:var(--fb); font-size:14px; font-weight:400;
      background:var(--gray8); color:var(--white);
      border:1px solid var(--bd2); border-radius:var(--r);
      outline:none; transition:border-color .2s, box-shadow .2s;
    }
    .field input::placeholder{color:var(--gray5)}
    .field input:focus{
      border-color:var(--neon-green);
      box-shadow:0 0 0 2px rgba(57,255,20,.12);
    }

    /* Error */
    .error-msg{
      background:rgba(255,45,120,.1); border:1px solid rgba(255,45,120,.3);
      border-radius:var(--r); padding:10px 14px;
      font-size:13px; color:var(--neon-pink); margin-bottom:1.25rem;
      display:flex; align-items:center; gap:8px;
    }
    .error-msg::before{content:'!'; font-family:var(--fd); font-weight:700}

    /* Button */
    .btn{
      width:100%; height:44px; margin-top:.5rem;
      font-family:var(--fb); font-size:14px; font-weight:600;
      letter-spacing:.06em; text-transform:uppercase;
      background:var(--neon-green); color:var(--black);
      border:none; border-radius:var(--r); cursor:pointer;
      transition:background .15s, box-shadow .15s, transform .1s;
    }
    .btn:hover{
      background:#50FF30;
      box-shadow:0 0 20px rgba(57,255,20,.5);
    }
    .btn:active{transform:scale(.98)}

    /* Footer */
    .foot-note{
      text-align:center; margin-top:1.75rem;
      font-size:11px; font-weight:300; color:var(--gray5); line-height:1.7;
      font-family:var(--fd); letter-spacing:.04em;
    }
    /* Terminal cursor blink */
    @keyframes blink{0%,100%{opacity:1}50%{opacity:0}}
    .cursor{display:inline-block; animation:blink 1s infinite; color:var(--neon-green)}
  </style>
</head>
<body>
  <div class="card">
    <div class="logo">
      <span class="logo-word">NEXORAAI<span class="cursor">_</span></span>
      <div class="logo-sub">Multi-Agent Workspace</div>
      <div class="logo-line"></div>
    </div>

    <?php if ($error): ?>
      <div class="error-msg"><?= htmlspecialchars($error) ?></div>
    <?php endif ?>

    <form method="POST" action="login.php" autocomplete="off">
      <div class="field">
        <label for="username">// Usuário</label>
        <input type="text" id="username" name="username"
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
               placeholder="seu_usuario" autofocus/>
      </div>
      <div class="field">
        <label for="password">// Senha</label>
        <input type="password" id="password" name="password" placeholder="••••••••"/>
      </div>
      <button class="btn" type="submit">[ ENTRAR ]</button>
    </form>

    <p class="foot-note">
      Acesso restrito · NexoraAI v1.0<br/>
      Problemas? Fale com o admin do sistema.
    </p>
  </div>
</body>
</html>
