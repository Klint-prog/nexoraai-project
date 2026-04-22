<?php
// ============================================================
//  admin.php — NexoraAI · Admin
// ============================================================
session_start();
if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }

require_once 'db.php';
try { db_init(); } catch (RuntimeException $e) {
    die('<div style="font-family:monospace;background:#080808;color:#FF2D78;padding:2rem">DB Error: ' . htmlspecialchars($e->getMessage()) . '</div>');
}

if ($_SESSION['username'] !== 'admin') { header('Location: index.php'); exit; }

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $r = user_create($_POST['username'] ?? '', $_POST['password'] ?? '', $_POST['name'] ?? '');
        $r['ok'] ? ($msg = $r['msg']) : ($error = $r['msg']);
    }
    if ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) { user_toggle($id, (int)($_POST['active'] ?? 0)); $msg = 'Status atualizado.'; }
    }
    if ($action === 'reset_password') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) { $r = user_change_password($id, $_POST['new_password'] ?? ''); $r['ok'] ? ($msg = $r['msg']) : ($error = $r['msg']); }
    }
    if ($action === 'delete') {
        $r = user_delete((int)($_POST['id'] ?? 0), (int)$_SESSION['user_id']);
        $r['ok'] ? ($msg = $r['msg']) : ($error = $r['msg']);
    }
}

$users      = user_list();
$logs_list  = log_report_list(200);
$user_name  = htmlspecialchars($_SESSION['user_name'] ?: $_SESSION['username']);
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin — NexoraAI</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet"/>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
  <style>
    :root {
      --black:#080808;--gray9:#111111;--gray8:#1A1A1A;--gray7:#242424;
      --gray6:#2E2E2E;--gray5:#444444;--gray4:#888888;--gray3:#BBBBBB;--white:#F0F0F0;
      --neon-green:#39FF14;--neon-yellow:#FFE600;--neon-pink:#FF2D78;
      --neon-blue:#00C3FF;--neon-lilac:#BF5FFF;
      --neon-green-dim:rgba(57,255,20,.1);--neon-pink-dim:rgba(255,45,120,.1);
      --bd:rgba(255,255,255,.07);--bd2:rgba(255,255,255,.14);--bdg:rgba(57,255,20,.30);
      --r:8px;--rl:12px;
      --fd:'Space Mono',monospace;--fb:'Space Grotesk',system-ui,sans-serif;
    }
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{font-family:var(--fb);background:var(--black);color:var(--white);min-height:100vh}
    body::before{content:'';position:fixed;inset:0;z-index:0;pointer-events:none;
      background:radial-gradient(ellipse 60% 40% at 15% 15%,rgba(57,255,20,.04) 0%,transparent 60%),
                 radial-gradient(ellipse 50% 40% at 85% 85%,rgba(191,95,255,.05) 0%,transparent 60%)}

    .topbar{position:fixed;top:0;left:0;right:0;z-index:100;height:44px;
      background:rgba(8,8,8,.96);backdrop-filter:blur(12px);
      border-bottom:1px solid var(--bd);
      display:flex;align-items:center;justify-content:space-between;padding:0 1.5rem}
    .topbar::after{content:'';position:absolute;bottom:-1px;left:0;right:0;height:1px;
      background:linear-gradient(90deg,transparent,rgba(57,255,20,.3),transparent)}
    .tb-left{display:flex;align-items:center;gap:1rem}
    .tb-brand{font-family:var(--fd);font-size:13px;font-weight:700;color:var(--neon-green);
      letter-spacing:.1em;text-shadow:0 0 8px rgba(57,255,20,.5)}
    .tb-sep{color:var(--gray5);font-family:var(--fd)}
    .tb-page{font-size:12px;color:var(--gray4);font-family:var(--fd)}
    .tb-right{display:flex;align-items:center;gap:1rem}
    .tb-user{font-size:12px;font-weight:300;color:var(--gray4)}
    .t-link{font-size:11px;color:var(--gray5);text-decoration:none;
      border:1px solid var(--bd);border-radius:4px;padding:4px 10px;
      font-family:var(--fd);letter-spacing:.04em;transition:all .15s}
    .t-link:hover{color:var(--neon-green);border-color:var(--bdg)}

    .wrap{position:relative;z-index:1;max-width:960px;margin:0 auto;padding:5rem 1.5rem 4rem}

    .ph{margin-bottom:2.5rem;padding-bottom:1.5rem;border-bottom:1px solid var(--bd)}
    .ph-label{font-size:10px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;
      color:var(--neon-green);margin-bottom:.5rem;font-family:var(--fd)}
    .ph-title{font-size:30px;font-weight:700;color:var(--white);line-height:1.1;letter-spacing:-.02em}
    .ph-title em{font-style:normal;color:var(--neon-yellow)}
    .ph-sub{font-size:13px;font-weight:300;color:var(--gray4);margin-top:.4rem}

    .msg-box{border-radius:var(--r);padding:10px 14px;font-size:13px;margin-bottom:1.25rem;
      display:flex;align-items:center;gap:8px}
    .msg-box.ok {background:var(--neon-green-dim);border:1px solid rgba(57,255,20,.25);color:var(--neon-green)}
    .msg-box.ok::before{content:'✓';font-weight:700}
    .msg-box.err{background:var(--neon-pink-dim);border:1px solid rgba(255,45,120,.25);color:var(--neon-pink)}
    .msg-box.err::before{content:'✗';font-weight:700}

    .card{background:var(--gray9);border:1px solid var(--bd2);border-radius:var(--rl);
      margin-bottom:1.5rem;overflow:hidden}
    .card-hd{padding:.85rem 1.5rem;border-bottom:1px solid var(--bd);
      display:flex;align-items:center;justify-content:space-between}
    .card-title{font-size:10px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;
      color:var(--neon-yellow);font-family:var(--fd)}
    .card-body{padding:1.5rem}

    .form-grid{display:grid;grid-template-columns:1fr 1fr 1.4fr auto;gap:10px;align-items:end}
    .field label{display:block;font-size:10px;font-weight:700;letter-spacing:.1em;
      text-transform:uppercase;color:var(--gray4);margin-bottom:.4rem;font-family:var(--fd)}
    .field input{width:100%;height:40px;padding:0 12px;font-family:var(--fb);font-size:13px;
      font-weight:400;background:var(--gray8);color:var(--white);
      border:1px solid var(--bd2);border-radius:var(--r);outline:none;transition:border-color .2s}
    .field input::placeholder{color:var(--gray5)}
    .field input:focus{border-color:var(--neon-green)}

    .btn{height:40px;padding:0 18px;font-family:var(--fb);font-size:12px;font-weight:600;
      letter-spacing:.06em;text-transform:uppercase;
      border:none;border-radius:var(--r);cursor:pointer;transition:all .15s;white-space:nowrap}
    .btn:active{transform:scale(.97)}
    .btn-green{background:var(--neon-green);color:var(--black)}
    .btn-green:hover{background:#50FF30;box-shadow:0 0 16px rgba(57,255,20,.4)}
    .btn-ghost{background:transparent;color:var(--gray4);border:1px solid var(--bd2)}
    .btn-ghost:hover{color:var(--white);border-color:rgba(255,255,255,.25)}
    .btn-pink{background:transparent;color:var(--neon-pink);border:1px solid rgba(255,45,120,.3)}
    .btn-pink:hover{background:var(--neon-pink-dim)}
    .btn-blue{background:transparent;color:var(--neon-blue);border:1px solid rgba(0,195,255,.3)}
    .btn-blue:hover{background:rgba(0,195,255,.08)}
    .btn-sm{height:28px;padding:0 10px;font-size:10px}

    /* Tabela de usuários */
    .utb{width:100%;border-collapse:collapse}
    .utb th{font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;
      color:var(--neon-blue);text-align:left;padding:.65rem 1rem;
      border-bottom:1px solid rgba(0,195,255,.2);font-family:var(--fd)}
    .utb td{font-size:13px;font-weight:300;color:var(--white);
      padding:.8rem 1rem;border-bottom:1px solid var(--bd);vertical-align:middle}
    .utb tr:last-child td{border-bottom:none}
    .utb tr:hover td{background:rgba(255,255,255,.02)}

    .badge{font-size:10px;padding:2px 8px;border-radius:3px;font-family:var(--fd);font-weight:700;letter-spacing:.06em}
    .badge.on {background:var(--neon-green-dim);color:var(--neon-green);border:1px solid rgba(57,255,20,.25)}
    .badge.off{background:var(--neon-pink-dim);color:var(--neon-pink);border:1px solid rgba(255,45,120,.25)}

    .actions{display:flex;gap:6px;align-items:center;flex-wrap:wrap}

    /* Separador de seção */
    .section-sep{height:1px;background:var(--bd);margin:2.5rem 0}
    .section-heading{font-size:10px;font-weight:700;letter-spacing:.16em;text-transform:uppercase;
      color:var(--neon-blue);font-family:var(--fd);margin-bottom:1.25rem}

    /* Tabela de logs */
    .ltb{width:100%;border-collapse:collapse}
    .ltb th{font-size:9px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;
      color:var(--neon-yellow);text-align:left;padding:.55rem 1rem;
      border-bottom:1px solid rgba(255,230,0,.2);font-family:var(--fd);white-space:nowrap}
    .ltb td{font-size:11.5px;font-weight:300;color:var(--white);
      padding:.65rem 1rem;border-bottom:1px solid var(--bd);vertical-align:middle}
    .ltb tr:last-child td{border-bottom:none}
    .ltb tr:hover td{background:rgba(255,255,255,.02)}

    .sp-badge{font-size:9px;padding:2px 6px;border-radius:3px;
      font-family:var(--fd);font-weight:700;letter-spacing:.04em;white-space:nowrap}
    .sp-acoes     {background:rgba(57,255,20,.1);color:var(--neon-green);border:1px solid rgba(57,255,20,.2)}
    .sp-credito   {background:rgba(0,195,255,.1);color:var(--neon-blue);border:1px solid rgba(0,195,255,.2)}
    .sp-infra     {background:rgba(255,230,0,.1);color:var(--neon-yellow);border:1px solid rgba(255,230,0,.2)}
    .sp-juridico  {background:rgba(191,95,255,.1);color:var(--neon-lilac);border:1px solid rgba(191,95,255,.2)}
    .sp-relatorios{background:rgba(255,45,120,.1);color:var(--neon-pink);border:1px solid rgba(255,45,120,.2)}
    .sp-default   {background:rgba(255,255,255,.05);color:var(--gray4);border:1px solid var(--bd)}

    .pv-badge{font-size:9px;padding:2px 6px;border-radius:3px;
      font-family:var(--fd);font-weight:700;letter-spacing:.04em}
    .pv-anthropic {background:rgba(255,127,0,.1);color:#FF9940;border:1px solid rgba(255,127,0,.2)}
    .pv-openrouter{background:rgba(140,82,255,.1);color:#A855F7;border:1px solid rgba(140,82,255,.2)}
    .pv-gemini    {background:rgba(66,133,244,.1);color:#6AA3F5;border:1px solid rgba(66,133,244,.2)}
    .pv-default   {background:var(--gray8);color:var(--gray4);border:1px solid var(--bd)}

    .log-actions{display:flex;gap:5px;align-items:center}
    .log-empty{text-align:center;padding:2.5rem;color:var(--gray5);
      font-family:var(--fd);font-size:12px}

    /* Botões de ação do log */
    .btn-view-log{height:26px;padding:0 10px;font-family:var(--fd);font-size:9px;font-weight:700;
      letter-spacing:.05em;text-transform:uppercase;text-decoration:none;
      display:inline-flex;align-items:center;gap:4px;
      background:transparent;color:var(--neon-blue);
      border:1px solid rgba(0,195,255,.3);border-radius:4px;transition:all .15s}
    .btn-view-log:hover{background:rgba(0,195,255,.08)}
    .btn-pdf-log{height:26px;padding:0 10px;font-family:var(--fd);font-size:9px;font-weight:700;
      letter-spacing:.05em;text-transform:uppercase;
      display:inline-flex;align-items:center;gap:4px;
      background:transparent;color:var(--neon-pink);
      border:1px solid rgba(255,45,120,.3);border-radius:4px;cursor:pointer;transition:all .15s}
    .btn-pdf-log:hover{background:var(--neon-pink-dim)}
    .btn-pdf-log:disabled{opacity:.4;cursor:not-allowed}

    @keyframes spin{from{transform:rotate(0deg)}to{transform:rotate(360deg)}}

    /* Modal */
    .modal-bg{display:none;position:fixed;inset:0;z-index:200;
      background:rgba(8,8,8,.88);backdrop-filter:blur(4px);
      align-items:center;justify-content:center}
    .modal-bg.open{display:flex}
    .modal{background:var(--gray9);border:1px solid var(--bd2);border-radius:var(--rl);
      padding:1.75rem;width:100%;max-width:380px;position:relative}
    .modal::before{content:'';position:absolute;top:-1px;left:15%;right:15%;height:1px;
      background:var(--neon-lilac);box-shadow:0 0 10px rgba(191,95,255,.5)}
    .modal h3{font-size:18px;font-weight:600;color:var(--white);margin-bottom:1.25rem}
    .modal h3 em{font-style:normal;color:var(--neon-lilac)}
    .modal-actions{display:flex;gap:8px;margin-top:1.25rem;justify-content:flex-end}

    @media(max-width:640px){.form-grid{grid-template-columns:1fr}}
  </style>
</head>
<body>

<nav class="topbar">
  <div class="tb-left">
    <span class="tb-brand">NEXORAAI</span>
    <span class="tb-sep">/</span>
    <span class="tb-page">admin</span>
  </div>
  <div class="tb-right">
    <span class="tb-user"><?= $user_name ?></span>
    <a href="index.php"  class="t-link">← Workspace</a>
    <a href="#logs"       class="t-link">Logs</a>
    <a href="logout.php" class="t-link">Sair</a>
  </div>
</nav>

<div class="wrap">

  <div class="ph">
    <div class="ph-label">// painel administrativo</div>
    <h1 class="ph-title">Gestão de <em>Usuários</em></h1>
    <p class="ph-sub">Crie, ative, desative ou remova acessos ao workspace.</p>
  </div>

  <?php if ($msg):  ?><div class="msg-box ok" ><?= htmlspecialchars($msg)   ?></div><?php endif ?>
  <?php if ($error):?><div class="msg-box err"><?= htmlspecialchars($error) ?></div><?php endif ?>

  <!-- Criar usuário -->
  <div class="card">
    <div class="card-hd"><span class="card-title">// novo usuário</span></div>
    <div class="card-body">
      <form method="POST" action="admin.php" autocomplete="off">
        <input type="hidden" name="action" value="create"/>
        <div class="form-grid">
          <div class="field">
            <label for="cu">Usuário *</label>
            <input type="text" id="cu" name="username"
                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                   placeholder="ex: joao.silva" required minlength="3"/>
          </div>
          <div class="field">
            <label for="cp">Senha * <small style="opacity:.6">(mín. 6)</small></label>
            <input type="password" id="cp" name="password" placeholder="••••••••" required minlength="6"/>
          </div>
          <div class="field">
            <label for="cn">Nome completo</label>
            <input type="text" id="cn" name="name"
                   value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                   placeholder="ex: João Silva"/>
          </div>
          <div class="field">
            <label>&nbsp;</label>
            <button type="submit" class="btn btn-green">[ Criar ]</button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- Lista de usuários -->
  <div class="card">
    <div class="card-hd">
      <span class="card-title">// usuários cadastrados</span>
      <span style="font-size:11px;color:var(--gray4);font-family:var(--fd)"><?= count($users) ?> registros</span>
    </div>
    <table class="utb">
      <thead>
        <tr><th>#</th><th>Usuário</th><th>Nome</th><th>Status</th><th>Criado em</th><th>Ações</th></tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td style="color:var(--gray5);font-family:var(--fd);font-size:10px"><?= $u['id'] ?></td>
          <td style="font-weight:500;font-family:var(--fd);color:var(--neon-green);font-size:12px"><?= htmlspecialchars($u['username']) ?></td>
          <td style="color:var(--gray3)"><?= htmlspecialchars($u['name'] ?: '—') ?></td>
          <td><span class="badge <?= $u['active'] ? 'on' : 'off' ?>"><?= $u['active'] ? 'ATIVO' : 'INATIVO' ?></span></td>
          <td style="color:var(--gray5);font-size:11px;font-family:var(--fd)"><?= $u['created_at'] ?></td>
          <td>
            <div class="actions">
              <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                <form method="POST" action="admin.php" style="display:inline">
                  <input type="hidden" name="action" value="toggle"/>
                  <input type="hidden" name="id"     value="<?= $u['id'] ?>"/>
                  <input type="hidden" name="active" value="<?= $u['active'] ?>"/>
                  <button type="submit" class="btn btn-ghost btn-sm"><?= $u['active'] ? 'Desativar' : 'Ativar' ?></button>
                </form>
              <?php endif ?>
              <button type="button" class="btn btn-blue btn-sm"
                onclick="openReset(<?= $u['id'] ?>, '<?= htmlspecialchars($u['username'], ENT_QUOTES) ?>')">
                Reset senha
              </button>
              <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                <form method="POST" action="admin.php" style="display:inline"
                  onsubmit="return confirm('Remover <?= htmlspecialchars($u['username'], ENT_QUOTES) ?>?')">
                  <input type="hidden" name="action" value="delete"/>
                  <input type="hidden" name="id"     value="<?= $u['id'] ?>"/>
                  <button type="submit" class="btn btn-pink btn-sm">Remover</button>
                </form>
              <?php endif ?>
            </div>
          </td>
        </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </div>

  <!-- ── SEÇÃO DE LOGS ────────────────────────────────────────── -->
  <div class="section-sep" id="logs"></div>
  <div class="section-heading">// logs de relatórios gerados</div>

  <div class="card">
    <div class="card-hd">
      <span class="card-title">// histórico de PDFs</span>
      <span style="font-size:11px;color:var(--gray4);font-family:var(--fd)"><?= count($logs_list) ?> registros</span>
    </div>

    <?php if (empty($logs_list)): ?>
      <div class="log-empty">// nenhum relatório gerado ainda</div>
    <?php else: ?>
    <table class="ltb">
      <thead>
        <tr>
          <th>#</th>
          <th>Usuário</th>
          <th>Agente</th>
          <th>Título / Query</th>
          <th>Provedor</th>
          <th>Gerado em (SP)</th>
          <th>Ações</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($logs_list as $lg):
          // Badge do especialista
          $sl = strtolower($lg['specialist']);
          if (str_contains($sl, 'ação') || str_contains($sl, 'acoes') || str_contains($sl, 'ações'))
            $spk = 'acoes';
          elseif (str_contains($sl, 'crédit') || str_contains($sl, 'credit'))
            $spk = 'credito';
          elseif (str_contains($sl, 'infra'))
            $spk = 'infra';
          elseif (str_contains($sl, 'juríd') || str_contains($sl, 'compli'))
            $spk = 'juridico';
          elseif (str_contains($sl, 'relat') || str_contains($sl, 'redator'))
            $spk = 'relatorios';
          else
            $spk = 'default';

          // Badge do provedor
          $pl = strtolower($lg['provider']);
          if (str_contains($pl, 'anthropic'))   $pvk = 'anthropic';
          elseif (str_contains($pl, 'openrouter')) $pvk = 'openrouter';
          elseif (str_contains($pl, 'gemini'))   $pvk = 'gemini';
          else $pvk = 'default';

          $has_json = !empty($lg['analysis_json']);
        ?>
        <tr>
          <td style="color:var(--gray5);font-family:var(--fd);font-size:10px"><?= $lg['id'] ?></td>
          <td>
            <div style="font-family:var(--fd);font-size:11px;color:var(--neon-green)"><?= htmlspecialchars($lg['username']) ?></div>
            <?php if ($lg['user_name']): ?><div style="font-size:10px;color:var(--gray4)"><?= htmlspecialchars($lg['user_name']) ?></div><?php endif ?>
          </td>
          <td><span class="sp-badge sp-<?= $spk ?>"><?= htmlspecialchars(mb_strimwidth($lg['specialist'], 0, 20, '…')) ?></span></td>
          <td style="max-width:200px">
            <?php if ($lg['titulo'] && $lg['titulo'] !== $lg['query']): ?>
              <div style="font-size:12px;font-weight:500;color:var(--white);margin-bottom:2px"><?= htmlspecialchars(mb_strimwidth($lg['titulo'], 0, 45, '…')) ?></div>
            <?php endif ?>
            <div style="font-size:10.5px;color:var(--gray4);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:200px"><?= htmlspecialchars(mb_strimwidth($lg['query'], 0, 45, '…')) ?></div>
          </td>
          <td><span class="pv-badge pv-<?= $pvk ?>"><?= htmlspecialchars($lg['provider'] ?: '—') ?></span></td>
          <td style="font-family:var(--fd);font-size:10px;color:var(--gray3);white-space:nowrap"><?= htmlspecialchars($lg['generated_at'] ?: $lg['created_at']) ?></td>
          <td>
            <div class="log-actions">
              <?php if ($has_json): ?>
                <a href="view_report.php?id=<?= $lg['id'] ?>" class="btn-view-log" target="_blank">
                  <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                  Ver
                </a>
                <button class="btn-pdf-log" id="pdfbtn-<?= $lg['id'] ?>"
                  onclick="downloadLogPDF(<?= $lg['id'] ?>)">
                  <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                  PDF
                </button>
              <?php else: ?>
                <span style="font-size:10px;color:var(--gray5);font-family:var(--fd)">sem dados</span>
              <?php endif ?>
            </div>
          </td>
        </tr>
        <?php endforeach ?>
      </tbody>
    </table>
    <?php endif ?>
  </div>

</div>

<!-- Modal de reset de senha -->
<div class="modal-bg" id="resetModal">
  <div class="modal">
    <h3>Reset senha — <em id="resetUsername"></em></h3>
    <form method="POST" action="admin.php">
      <input type="hidden" name="action" value="reset_password"/>
      <input type="hidden" name="id" id="resetId" value=""/>
      <div style="margin-bottom:1rem">
        <div style="font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:var(--gray4);margin-bottom:.4rem;font-family:var(--fd)">// nova senha</div>
        <input type="password" name="new_password" id="resetPw" placeholder="mín. 6 caracteres"
               required minlength="6"
               style="width:100%;height:40px;padding:0 12px;font-family:var(--fb);font-size:13px;background:var(--gray8);color:var(--white);border:1px solid var(--bd2);border-radius:var(--r);outline:none"/>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-ghost btn-sm" onclick="closeReset()">Cancelar</button>
        <button type="submit" class="btn btn-green btn-sm">[ Salvar ]</button>
      </div>
    </form>
  </div>
</div>

<!-- Dados dos logs para PDF (JSON seguro via data-id) -->
<?php foreach ($logs_list as $lg): if (empty($lg['analysis_json'])) continue; ?>
<script id="logdata-<?= $lg['id'] ?>" type="application/json"><?= $lg['analysis_json'] ?></script>
<script>
(function() {
  var meta = {
    agent:        <?= json_encode($lg['specialist']) ?>,
    provider:     <?= json_encode($lg['provider']) ?>,
    generated_at: <?= json_encode($lg['generated_at'] ?: $lg['created_at']) ?>
  };
  window['logmeta_<?= $lg['id'] ?>'] = meta;
})();
</script>
<?php endforeach ?>

<script>
function openReset(id, uname) {
  document.getElementById('resetId').value = id;
  document.getElementById('resetUsername').textContent = uname;
  document.getElementById('resetPw').value = '';
  document.getElementById('resetModal').classList.add('open');
  setTimeout(function() { document.getElementById('resetPw').focus(); }, 60);
}
function closeReset() { document.getElementById('resetModal').classList.remove('open'); }
document.getElementById('resetModal').addEventListener('click', function(e) {
  if (e.target === this) closeReset();
});

function spNow() {
  return new Date().toLocaleString('pt-BR', {
    timeZone: 'America/Sao_Paulo',
    day:'2-digit', month:'2-digit', year:'numeric',
    hour:'2-digit', minute:'2-digit', second:'2-digit'
  });
}

async function downloadLogPDF(id) {
  var btn = document.getElementById('pdfbtn-' + id);
  if (!btn) return;

  var jsonEl = document.getElementById('logdata-' + id);
  if (!jsonEl) { alert('Dados não disponíveis para este log.'); return; }

  var d, meta;
  try {
    d    = JSON.parse(jsonEl.textContent);
    meta = window['logmeta_' + id] || {};
  } catch(e) {
    alert('Erro ao carregar dados do log.'); return;
  }

  var origHTML = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<svg style="animation:spin .8s linear infinite;width:10px;height:10px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>';

  // Usa o timestamp original do log
  var origSpNow = window.spNow;
  window.spNow = function() { return meta.generated_at || origSpNow(); };

  try {
    await buildPDF(d, meta.agent || '', meta.provider || '');
  } catch(e) {
    alert('Erro ao gerar PDF: ' + e.message);
  } finally {
    window.spNow = origSpNow;
    btn.disabled = false;
    btn.innerHTML = origHTML;
  }
}
</script>
<script>
// ============================================================
//  pdf_builder.js  —  NexoraAI
//  Requer: jsPDF 2.5.x  +  QRCode 1.5.x  +  spNow() global
//  buildPDF(dataObj, agentName, providerName) -> async, baixa o PDF
// ============================================================

async function buildPDF(d, agent, provider) {
  var jsPDF = window.jspdf.jsPDF;

  // Pre-gera QR codes
  var qrOpts = { width: 80, margin: 1, color: { dark: '#111111', light: '#ffffff' } };
  var qrMap = {};
  async function toQR(text) {
    try { return await QRCode.toDataURL(text, qrOpts); } catch (e) { return null; }
  }
  var steps  = d.proximos_passos  || [];
  var fontes = d.fontes_sugeridas || [];
  for (var i = 0; i < steps.length; i++) {
    qrMap['s' + i] = await toQR('https://www.google.com/search?q=' + encodeURIComponent(steps[i]));
  }
  for (var i = 0; i < fontes.length; i++) {
    var url = /^https?:\/\//i.test(fontes[i])
      ? fontes[i]
      : 'https://www.google.com/search?q=' + encodeURIComponent(fontes[i]);
    qrMap['f' + i] = await toQR(url);
  }

  // Setup
  var doc = new jsPDF({ unit: 'mm', format: 'a4', orientation: 'portrait' });
  var PW = 210, PH = 297, ML = 16, MR = 16;
  var CW = PW - ML - MR;
  var y = 14;

  // Paleta
  var BLACK  = [8,8,8],   DGRAY = [22,22,22], MGRAY = [80,80,80];
  var LGRAY  = [150,150,150], WHITE = [240,240,240];
  var GREEN  = [57,255,20],   YELLOW = [255,230,0];
  var PINK   = [255,45,120],  BLUE  = [0,195,255];
  var LILAC  = [191,95,255],  TRACK = [68,68,68];
  var RECBG  = [14,26,14],    ROWBG = [28,28,28];

  // Helpers
  function sf(sz, st, col) {
    doc.setFontSize(sz);
    doc.setFont('helvetica', st || 'normal');
    doc.setTextColor(col[0], col[1], col[2]);
  }
  function fc(c) { doc.setFillColor(c[0], c[1], c[2]); }
  function dc(c) { doc.setDrawColor(c[0], c[1], c[2]); }

  function checkPage(need) {
    if (y + (need || 10) > PH - 14) {
      doc.addPage();
      pageHeader();
      y = 30;
    }
  }

  function pageHeader() {
    fc(BLACK); doc.rect(0, 0, PW, 11, 'F');
    sf(6.5, 'bold', GREEN);   doc.text('NEXORAAI', ML, 7.5);
    sf(6.5, 'normal', LGRAY); doc.text(agent.toUpperCase(), ML + 22, 7.5);
    sf(6.5, 'normal', LGRAY); doc.text(spNow(), PW - MR, 7.5, { align: 'right' });
    fc(GREEN); doc.rect(0, 11, PW, 0.6, 'F');
  }

  function sLabel(label, col) {
    checkPage(9);
    sf(6.5, 'bold', col);
    doc.text('// ' + label.toUpperCase(), ML, y);
    y += 1.8;
    fc(col); doc.rect(ML, y, CW, 0.4, 'F');
    y += 4.5;
  }

  function bText(text, col) {
    if (!text) return;
    sf(9.5, 'normal', col || MGRAY);
    var lines = doc.splitTextToSize(String(text), CW);
    checkPage(lines.length * 5.2 + 2);
    doc.text(lines, ML, y);
    y += lines.length * 5.2 + 2;
  }

  function bItem(text, bc) {
    if (!text) return;
    var lines = doc.splitTextToSize(String(text), CW - 8);
    checkPage(lines.length * 5 + 2);
    sf(9.5, 'bold', bc); doc.text('\u2014', ML + 2, y);
    sf(9.5, 'normal', MGRAY); doc.text(lines, ML + 8, y);
    y += lines.length * 5 + 2;
  }

  function scoreBar(label, value, col) {
    checkPage(11);
    fc([26,26,26]); doc.rect(ML - 2, y - 4.5, CW + 4, 10, 'F');
    sf(9, 'normal', WHITE); doc.text(String(label), ML + 2, y);
    var bx = ML + 46, bw = CW - 62, bh = 5, by = y - 3.8;
    fc(TRACK); doc.rect(bx, by, bw, bh, 'F');
    var fw = Math.max(3, (value / 100) * bw);
    fc(col); doc.rect(bx, by, fw, bh, 'F');
    dc([100,100,100]); doc.setLineWidth(0.2); doc.rect(bx, by, bw, bh, 'D');
    sf(8.5, 'bold', col); doc.text(value + '/100', PW - MR - 2, y, { align: 'right' });
    y += 10;
  }

  function itemWithQR(text, idx, col, qrImg, isNumbered) {
    var qrSz   = 20;
    var textW  = CW - (qrImg ? qrSz + 8 : 8);
    var lines  = doc.splitTextToSize(String(text), textW - 10);
    var itemH  = Math.max(qrImg ? qrSz + 6 : 10, lines.length * 5.2 + 8);
    checkPage(itemH + 3);

    fc(ROWBG); dc([45,45,45]); doc.setLineWidth(0.2);
    doc.rect(ML, y - 3, CW, itemH, 'FD');
    fc(col); doc.rect(ML, y - 3, 3, itemH, 'F');

    sf(9, 'bold', col);
    doc.text(isNumbered ? String(idx) + '.' : '\u2014', ML + 6, y + 2);
    sf(9, 'normal', WHITE);
    doc.text(lines, ML + 12, y + 2);

    if (qrImg) {
      try {
        var qx = ML + CW - qrSz - 3;
        var qy2 = y - 1;
        doc.addImage(qrImg, 'PNG', qx, qy2, qrSz, qrSz);
        sf(5, 'normal', LGRAY);
        doc.text('escanear', qx + qrSz / 2, qy2 + qrSz + 3, { align: 'center' });
      } catch (e) { /* imagem inválida, pula */ }
    }
    y += itemH + 4;
  }

  // ── CONTEÚDO ───────────────────────────────────────────────

  pageHeader();
  y = 20;

  // Bloco título
  fc(DGRAY); doc.rect(ML - 4, y - 4, CW + 8, 30, 'F');
  fc(GREEN);  doc.rect(ML - 4, y - 4, 3, 30, 'F');
  sf(7, 'bold', GREEN);
  doc.text('// ' + agent.toUpperCase(), ML + 2, y + 1);
  y += 7;
  sf(15, 'bold', WHITE);
  var titleLines = doc.splitTextToSize(String(d.titulo || ''), CW - 4);
  doc.text(titleLines, ML + 2, y);
  y += titleLines.length * 7.5 + 2;
  sf(8, 'normal', LGRAY);
  doc.text(spNow() + '  \u00b7  S\u00e3o Paulo, BR', ML + 2, y);
  if (provider) {
    sf(8, 'normal', LGRAY);
    doc.text('via ' + provider, PW - MR, y, { align: 'right' });
  }
  y += 14;

  // Resumo Executivo
  sLabel('Resumo Executivo', BLUE);
  bText(d.resumo_executivo, MGRAY);

  // Métricas em badges
  var metricas = d.metricas || [];
  if (metricas.length > 0) {
    y += 3;
    var mx = ML;
    for (var i = 0; i < metricas.length; i++) {
      var m   = metricas[i];
      var col = m.tipo === 'bull' ? GREEN : m.tipo === 'bear' ? PINK : LGRAY;
      var tag = m.label + ': ' + m.valor;
      sf(7.5, 'bold', col);
      var tw = doc.getTextWidth(tag);
      fc([28,28,28]); dc(col); doc.setLineWidth(0.2);
      doc.rect(mx - 1, y - 3.8, tw + 8, 6.5, 'FD');
      doc.text(tag, mx + 3, y);
      mx += tw + 14;
      if (mx > PW - MR - 25) { mx = ML; y += 9; }
    }
    y += 10;
  }

  // Catalisadores
  sLabel('Catalisadores', GREEN);
  var pp = d.pontos_positivos || [];
  for (var i = 0; i < pp.length; i++) { bItem(pp[i], GREEN); }
  y += 3;

  // Riscos
  sLabel('Riscos & Aten\u00e7\u00e3o', PINK);
  var pn = d.pontos_negativos || [];
  for (var i = 0; i < pn.length; i++) { bItem(pn[i], PINK); }
  y += 3;

  // Scores
  sLabel('Scores Anal\u00edticos', LILAC);
  var scores = d.scores || [];
  for (var i = 0; i < scores.length; i++) {
    var s   = scores[i];
    var col = s.valor >= 65 ? GREEN : s.valor >= 40 ? YELLOW : PINK;
    scoreBar(s.label, s.valor, col);
  }
  y += 4;

  // Recomendação — calcula altura ANTES de desenhar
  sLabel('Recomenda\u00e7\u00e3o', GREEN);
  var recText  = String(d.recomendacao || '');
  var recLines = doc.splitTextToSize(recText, CW - 14);
  var recH     = recLines.length * 5.5 + 16;
  checkPage(recH + 8);
  fc(RECBG); dc(GREEN); doc.setLineWidth(0.4);
  doc.rect(ML, y, CW, recH, 'FD');
  fc(GREEN); doc.rect(ML, y, 3, recH, 'F');
  sf(9.5, 'normal', WHITE);
  doc.text(recLines, ML + 8, y + 8);
  y += recH + 6;

  // Próximos Passos com QR
  sLabel('Pr\u00f3ximos Passos', LILAC);
  for (var i = 0; i < steps.length; i++) {
    itemWithQR(steps[i], i + 1, LILAC, qrMap['s' + i], true);
  }
  y += 4;

  // Para Aprofundar com QR
  sLabel('Para Aprofundar', BLUE);
  for (var i = 0; i < fontes.length; i++) {
    itemWithQR(fontes[i], i + 1, BLUE, qrMap['f' + i], false);
  }

  // Rodapé em todas as páginas
  var total = doc.getNumberOfPages();
  for (var pg = 1; pg <= total; pg++) {
    doc.setPage(pg);
    fc(BLACK); doc.rect(0, PH - 10, PW, 10, 'F');
    fc(GREEN);  doc.rect(0, PH - 10, PW, 0.5, 'F');
    sf(6, 'normal', LGRAY);
    doc.text('Gerado por IA \u00b7 N\u00e3o constitui recomenda\u00e7\u00e3o regulamentada de investimento', ML, PH - 4);
    sf(6, 'bold', GREEN);
    doc.text('NexoraAI  \u00b7  ' + pg + '/' + total, PW - MR, PH - 4, { align: 'right' });
  }

  // Download
  var titulo  = String(d.titulo || 'analise');
  var safeName = titulo.replace(/[^a-zA-Z0-9]/g, '_').slice(0, 40);
  var dateStr  = new Date().toISOString().slice(0, 10);
  doc.save('NexoraAI_' + safeName + '_' + dateStr + '.pdf');
}

</script>
</body>
</html>
