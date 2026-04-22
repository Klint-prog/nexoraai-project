<?php
// ============================================================
//  setup.php — Inicialização única do banco de dados
//  Rode UMA VEZ, depois DELETE este arquivo.
//  A partir daí, gerencie usuários em admin.php
// ============================================================

require_once 'db.php';

// Cria pasta data/ se não existir
if (!is_dir(__DIR__ . '/data')) {
    mkdir(__DIR__ . '/data', 0755, true);
}

// Cria tabela
db_init();

// ── Credenciais do admin inicial ─────────────────────────────
//  Troque a senha antes de rodar!
$admin_user = 'admin';
$admin_pass = 'Drys@2025!';   // ← ALTERE ANTES DE RODAR
$admin_name = 'Administrador';
// ────────────────────────────────────────────────────────────

$criado = user_create($admin_user, $admin_pass, $admin_name);

?><!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Setup — Drýs Capital</title>
  <style>
    body  { font-family: monospace; background:#070B12; color:#F5F2EC; padding:3rem; }
    h1    { font-size:20px; color:#C4973A; margin-bottom:1.5rem; }
    .ok   { color:#2E8B5A; }
    .dup  { color:#D4AE60; }
    .warn { background:rgba(192,57,43,.13); border:1px solid rgba(192,57,43,.35); padding:1rem 1.25rem; border-radius:6px; margin-top:1.5rem; color:#E88080; line-height:1.7; }
    a     { color:#C4973A; }
  </style>
</head>
<body>
  <h1>Setup — Drýs Capital AI Agent</h1>

  <?php if ($criado): ?>
    <p class="ok">✓ Banco criado e usuário <strong><?= htmlspecialchars($admin_user) ?></strong> configurado.</p>
    <p style="margin-top:.75rem;color:#8A8E9A">Agora você pode fazer login e gerenciar novos usuários pelo painel admin.</p>
  <?php else: ?>
    <p class="dup">— Usuário <strong><?= htmlspecialchars($admin_user) ?></strong> já existe. Banco não foi alterado.</p>
  <?php endif; ?>

  <div class="warn">
    ⚠ <strong>DELETE este arquivo agora!</strong><br>
    Acesse <a href="login.php">login.php</a> para entrar.<br>
    Novos usuários são criados em <a href="admin.php">admin.php</a> — sem precisar de setup.
  </div>
</body>
</html>
