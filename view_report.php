<?php
session_start();
if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
require_once 'db.php';
try { db_init(); } catch (RuntimeException $e) {
    die('<div style="font-family:monospace;background:#080808;color:#FF2D78;padding:2rem">DB: ' . htmlspecialchars($e->getMessage()) . '</div>');
}
$id  = (int)($_GET['id'] ?? 0);
$log = $id ? log_report_get($id) : null;
$is_admin = $_SESSION['username'] === 'admin';
if (!$log || (!$is_admin && $log['username'] !== $_SESSION['username'])) { header('Location: index.php'); exit; }
$has_data = !empty($log['analysis_json']);
$d        = $has_data ? json_decode($log['analysis_json'], true) : null;
$un = htmlspecialchars($_SESSION['user_name'] ?: $_SESSION['username']);
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Análise #<?php echo $id; ?> — NexoraAI</title>
  <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet"/>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
    <style>
    :root{--black:#080808;--gray9:#111111;--gray8:#1A1A1A;--gray7:#242424;--gray6:#2E2E2E;--gray5:#444444;--gray4:#888888;--gray3:#BBBBBB;--white:#F0F0F0;--ng:#39FF14;--ny:#FFE600;--np:#FF2D78;--nb:#00C3FF;--nl:#BF5FFF;--ngd:rgba(57,255,20,.12);--npd:rgba(255,45,120,.12);--bd:rgba(255,255,255,.07);--bd2:rgba(255,255,255,.14);--r:8px;--rl:12px;--fd:'Space Mono',monospace;--fb:'Space Grotesk',system-ui,sans-serif;}
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    body{font-family:var(--fb);background:var(--black);color:var(--white);min-height:100vh}
    body::before{content:'';position:fixed;inset:0;z-index:0;pointer-events:none;background:radial-gradient(ellipse 60% 40% at 20% 20%,rgba(57,255,20,.04) 0%,transparent 60%),radial-gradient(ellipse 50% 40% at 80% 80%,rgba(191,95,255,.05) 0%,transparent 60%)}
    .topbar{position:fixed;top:0;left:0;right:0;z-index:100;height:44px;background:rgba(8,8,8,.96);backdrop-filter:blur(12px);border-bottom:1px solid var(--bd);display:flex;align-items:center;justify-content:space-between;padding:0 1.5rem}
    .topbar::after{content:'';position:absolute;bottom:-1px;left:0;right:0;height:1px;background:linear-gradient(90deg,transparent,rgba(57,255,20,.3),transparent)}
    .tb-l{display:flex;align-items:center;gap:1rem}
    .tb-brand{font-family:var(--fd);font-size:13px;font-weight:700;color:var(--ng);letter-spacing:.1em;text-shadow:0 0 8px rgba(57,255,20,.5)}
    .tb-sep{color:var(--gray5);font-family:var(--fd)}
    .tb-page{font-size:12px;color:var(--gray4);font-family:var(--fd)}
    .tb-r{display:flex;align-items:center;gap:1rem}
    .t-user{font-size:12px;color:var(--gray4)}
    .t-link{font-size:11px;color:var(--gray5);text-decoration:none;border:1px solid var(--bd);border-radius:4px;padding:4px 10px;font-family:var(--fd);transition:all .15s}
    .t-link:hover{color:var(--ng);border-color:rgba(57,255,20,.3)}
    .wrap{position:relative;z-index:1;max-width:860px;margin:0 auto;padding:5rem 1.5rem 4rem}
    .log-meta{background:var(--gray9);border:1px solid var(--bd2);border-radius:var(--rl);padding:1rem 1.25rem;margin-bottom:1.5rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem}
    .lm-id{font-family:var(--fd);font-size:11px;color:var(--ng);font-weight:700}
    .lm-user{font-size:13px;color:var(--gray3)}
    .lm-user strong{color:var(--ng)}
    .lm-ts{font-family:var(--fd);font-size:11px;color:var(--gray4)}
    .pdf-btn{display:inline-flex;align-items:center;gap:6px;font-family:var(--fd);font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;background:transparent;color:var(--np);border:1px solid rgba(255,45,120,.35);border-radius:4px;padding:5px 12px;cursor:pointer;transition:all .15s}
    .pdf-btn:hover{background:rgba(255,45,120,.1);border-color:var(--np)}
    .pdf-btn:disabled{opacity:.45;cursor:not-allowed}
    .pdf-btn svg{width:13px;height:13px;flex-shrink:0}
    @keyframes spin{from{transform:rotate(0deg)}to{transform:rotate(360deg)}}
    @keyframes fadeUp{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}
    .result-card{background:var(--gray8);border:1px solid var(--bd2);border-radius:var(--rl);overflow:hidden;animation:fadeUp .4s ease}
    .rh{padding:1.25rem 1.5rem;border-bottom:1px solid var(--bd);display:flex;align-items:flex-start;justify-content:space-between;gap:1rem}
    .rh-agent{font-size:9px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--nb);margin-bottom:.3rem;font-family:var(--fd)}
    .rh-title{font-size:22px;font-weight:700;color:var(--white);line-height:1.1;letter-spacing:-.02em}
    .rh-ts{font-size:11px;color:var(--gray4);white-space:nowrap;flex-shrink:0;margin-top:.25rem;font-family:var(--fd)}
    .rb{padding:1.5rem}
    .rs{margin-bottom:1.5rem}
    .rs:last-child{margin-bottom:0}
    .rs-label{font-size:9px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--ny);margin-bottom:.6rem;font-family:var(--fd)}
    .rs-body{font-size:14px;font-weight:300;color:var(--white);line-height:1.75}
    .two-col{display:grid;grid-template-columns:1fr 1fr;gap:1.25rem}
    .point-list{list-style:none}
    .point-list li{display:flex;gap:8px;align-items:flex-start;font-size:13px;font-weight:300;color:var(--white);line-height:1.6;margin-bottom:6px}
    .point-list li::before{content:'—';font-size:12px;margin-top:1px;flex-shrink:0}
    .bull-list li::before{color:var(--ng)}
    .bear-list li::before{color:var(--np)}
    .tags{display:flex;gap:6px;flex-wrap:wrap;margin-top:.6rem}
    .tag{font-size:11px;padding:3px 9px;border-radius:3px;border:1px solid transparent}
    .tag.bull{background:var(--ngd);color:var(--ng);border-color:rgba(57,255,20,.25)}
    .tag.bear{background:var(--npd);color:var(--np);border-color:rgba(255,45,120,.25)}
    .tag.neutral{background:rgba(255,255,255,.04);color:var(--gray4);border-color:var(--bd)}
    .score-item{display:flex;align-items:center;gap:12px;margin-bottom:8px}
    .score-lbl{font-size:12px;font-weight:300;color:var(--gray4);min-width:80px}
    .score-track{flex:1;height:4px;background:var(--gray6);border-radius:2px;overflow:hidden}
    .score-fill{height:100%;border-radius:2px;transition:width .9s cubic-bezier(.2,.8,.4,1)}
    .score-fill.high{background:var(--ng)}
    .score-fill.med{background:var(--ny)}
    .score-fill.low{background:var(--np)}
    .score-val{font-size:13px;font-weight:500;color:var(--white);min-width:28px;text-align:right;font-family:var(--fd)}
    .rec-box{background:var(--gray7);border:1px solid rgba(57,255,20,.2);border-radius:var(--r);padding:1rem 1.25rem;font-size:14px;font-weight:300;line-height:1.75;color:var(--white);position:relative}
    .rec-box::before{content:'"';font-family:var(--fd);font-size:52px;color:var(--ng);opacity:.15;position:absolute;top:-6px;left:10px;line-height:1;pointer-events:none}
    .steps-list{list-style:none;counter-reset:step}
    .steps-list li{counter-increment:step;display:flex;gap:10px;align-items:flex-start;font-size:13px;font-weight:300;color:var(--white);line-height:1.6;margin-bottom:8px}
    .steps-list li::before{content:counter(step);font-family:var(--fd);font-size:14px;font-weight:700;color:var(--nl);min-width:16px;flex-shrink:0}
    .divider{height:1px;background:var(--bd);margin:1.25rem 0}
    .result-meta{padding:.85rem 1.5rem;border-top:1px solid var(--bd);display:flex;align-items:center;justify-content:space-between}
    .meta-txt{font-size:10px;color:var(--gray5)}
    .meta-logo{font-family:var(--fd);font-size:11px;color:var(--ng);text-shadow:0 0 6px rgba(57,255,20,.5)}
    @media(max-width:560px){.two-col{grid-template-columns:1fr}}
  </style>
</head>
<body>
<nav class="topbar">
  <div class="tb-l">
    <span class="tb-brand">NEXORAAI</span>
    <span class="tb-sep">/</span>
    <span class="tb-page">view.report #<?php echo $id; ?></span>
  </div>
  <div class="tb-r">
    <span class="t-user"><?php echo $un; ?></span>
    <a href="admin.php#logs" class="t-link">&#8592; Logs</a>
    <a href="index.php"      class="t-link">Workspace</a>
  </div>
</nav>
<div class="wrap">
  <div class="log-meta">
    <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap">
      <span class="lm-id">#<?php echo $id; ?></span>
      <span class="lm-user">Por <strong><?php echo htmlspecialchars($log['username']); ?></strong><?php if ($log['user_name']) echo ' &mdash; ' . htmlspecialchars($log['user_name']); ?></span>
      <span class="lm-ts"><?php echo htmlspecialchars($log['generated_at'] ?: $log['created_at']); ?> &middot; S&atilde;o Paulo</span>
    </div>
    <?php if ($has_data): ?>
    <button class="pdf-btn" id="pdfBtn" onclick="handlePDF()">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
      Baixar PDF
    </button>
    <?php endif; ?>
  </div>
<?php if (!$has_data || !$d): ?>
  <div style="text-align:center;padding:4rem 1rem;color:var(--gray5);font-family:var(--fd)">// dados n&atilde;o dispon&iacute;veis</div>
<?php else: ?>
  <div class="result-card">
    <div class="rh">
      <div>
        <div class="rh-agent"><?php echo htmlspecialchars($log['specialist']); ?></div>
        <div class="rh-title"><?php echo htmlspecialchars($d['titulo'] ?? $log['query']); ?></div>
      </div>
      <div class="rh-ts"><?php echo htmlspecialchars($log['generated_at'] ?: $log['created_at']); ?></div>
    </div>
    <div class="rb">
      <div class="rs">
        <div class="rs-label">Resumo Executivo</div>
        <div class="rs-body"><?php echo htmlspecialchars($d['resumo_executivo'] ?? ''); ?></div>
        <div class="tags">
          <?php foreach ($d['metricas'] ?? [] as $m): ?>
            <span class="tag <?php echo htmlspecialchars($m['tipo'] ?? 'neutral'); ?>"><?php echo htmlspecialchars($m['label']); ?>: <?php echo htmlspecialchars($m['valor']); ?></span>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="divider"></div>
      <div class="two-col">
        <div class="rs">
          <div class="rs-label">Catalisadores</div>
          <ul class="point-list bull-list">
            <?php foreach ($d['pontos_positivos'] ?? [] as $p): ?><li><?php echo htmlspecialchars($p); ?></li><?php endforeach; ?>
          </ul>
        </div>
        <div class="rs">
          <div class="rs-label">Riscos &amp; Aten&ccedil;&atilde;o</div>
          <ul class="point-list bear-list">
            <?php foreach ($d['pontos_negativos'] ?? [] as $p): ?><li><?php echo htmlspecialchars($p); ?></li><?php endforeach; ?>
          </ul>
        </div>
      </div>
      <div class="divider"></div>
      <div class="rs">
        <div class="rs-label">Scores Anal&iacute;ticos</div>
        <?php foreach ($d['scores'] ?? [] as $s):
          $sc = $s['valor'] >= 65 ? 'high' : ($s['valor'] >= 40 ? 'med' : 'low');
        ?>
        <div class="score-item">
          <span class="score-lbl"><?php echo htmlspecialchars($s['label']); ?></span>
          <div class="score-track"><div class="score-fill <?php echo $sc; ?>" style="width:0%" data-w="<?php echo (int)$s['valor']; ?>%"></div></div>
          <span class="score-val"><?php echo (int)$s['valor']; ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="divider"></div>
      <div class="rs">
        <div class="rs-label">Recomenda&ccedil;&atilde;o</div>
        <div class="rec-box"><?php echo htmlspecialchars($d['recomendacao'] ?? ''); ?></div>
      </div>
      <div class="divider"></div>
      <div class="two-col">
        <div class="rs">
          <div class="rs-label">Pr&oacute;ximos Passos</div>
          <ol class="steps-list">
            <?php foreach ($d['proximos_passos'] ?? [] as $p): ?><li><?php echo htmlspecialchars($p); ?></li><?php endforeach; ?>
          </ol>
        </div>
        <div class="rs">
          <div class="rs-label">Para Aprofundar</div>
          <div class="tags">
            <?php foreach ($d['fontes_sugeridas'] ?? [] as $f): ?><span class="tag neutral"><?php echo htmlspecialchars($f); ?></span><?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
    <div class="result-meta">
      <span class="meta-txt">An&aacute;lise salva &middot; Log #<?php echo $id; ?> &middot; N&atilde;o constitui recomenda&ccedil;&atilde;o regulamentada</span>
      <span class="meta-logo">NexoraAI</span>
    </div>
  </div>
<?php endif; ?>
</div>
<script id="rj" type="application/json"><?php echo $has_data ? $log['analysis_json'] : 'null'; ?></script>
<script>
var RA = <?php echo json_encode($log['specialist']); ?>;
var RP = <?php echo json_encode($log['provider']); ?>;
var RT = <?php echo json_encode($log['generated_at'] ?: $log['created_at']); ?>;
function spNow() { return RT || ''; }
requestAnimationFrame(function(){setTimeout(function(){document.querySelectorAll('.score-fill[data-w]').forEach(function(el){el.style.width=el.dataset.w;});},80);});
async function handlePDF(){
  var d;try{d=JSON.parse(document.getElementById('rj').textContent);}catch(e){alert('Dados invalidos');return;}
  if(!d)return;
  var btn=document.getElementById('pdfBtn');
  btn.disabled=true;btn.innerHTML='<svg style="animation:spin .8s linear infinite;width:13px;height:13px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg> Gerando...';
  try{await buildPDF(d,RA,RP);}catch(e){alert('Erro PDF: '+e.message);}
  finally{btn.disabled=false;btn.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg> Baixar PDF';}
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
