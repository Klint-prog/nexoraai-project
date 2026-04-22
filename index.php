<?php
session_start();
if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
$user_name = htmlspecialchars($_SESSION['user_name'] ?: $_SESSION['username']);
$is_admin  = $_SESSION['username'] === 'admin';
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>NexoraAI — Multi-Agent Workspace</title>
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
      --neon-green-dim:rgba(57,255,20,.12);--neon-pink-dim:rgba(255,45,120,.12);
      --bd:rgba(255,255,255,.07);--bd2:rgba(255,255,255,.14);--bdg:rgba(57,255,20,.30);
      --r:8px;--rl:12px;
      --fd:'Space Mono',monospace;--fb:'Space Grotesk',system-ui,sans-serif;
    }
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    html{scroll-behavior:smooth}
    body{font-family:var(--fb);background:var(--black);color:var(--white);min-height:100vh;overflow-x:hidden}
    body::before{content:'';position:fixed;inset:0;z-index:0;pointer-events:none;
      background:radial-gradient(ellipse 60% 40% at 20% 20%,rgba(57,255,20,.04) 0%,transparent 60%),
                 radial-gradient(ellipse 50% 40% at 80% 80%,rgba(191,95,255,.05) 0%,transparent 60%)}

    /* Topbar */
    .topbar{position:fixed;top:0;left:0;right:0;z-index:100;height:44px;
      background:rgba(8,8,8,.96);backdrop-filter:blur(12px);
      border-bottom:1px solid var(--bd);
      display:flex;align-items:center;justify-content:space-between;padding:0 1.5rem}
    .topbar::after{content:'';position:absolute;bottom:-1px;left:0;right:0;height:1px;
      background:linear-gradient(90deg,transparent,rgba(57,255,20,.3),transparent)}
    .tb-brand{font-family:var(--fd);font-size:13px;font-weight:700;color:var(--neon-green);
      letter-spacing:.1em;text-shadow:0 0 8px rgba(57,255,20,.5)}
    .tb-right{display:flex;align-items:center;gap:1rem}
    .tb-user{font-size:12px;font-weight:300;color:var(--gray4)}
    .t-link{font-size:11px;color:var(--gray5);text-decoration:none;
      border:1px solid var(--bd);border-radius:4px;padding:4px 10px;
      font-family:var(--fd);letter-spacing:.04em;transition:all .15s}
    .t-link:hover{color:var(--neon-green);border-color:var(--bdg)}

    /* Layout */
    .wrap{position:relative;z-index:1;max-width:920px;margin:0 auto;padding:5rem 1.5rem 4rem}

    /* Page header */
    .ph{margin-bottom:2.5rem;padding-bottom:2rem;border-bottom:1px solid var(--bd)}
    .ph-label{font-size:10px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;
      color:var(--neon-green);margin-bottom:.5rem;font-family:var(--fd)}
    .ph-title{font-size:34px;font-weight:700;color:var(--white);line-height:1.1;letter-spacing:-.02em}
    .ph-title em{font-style:normal;color:var(--neon-yellow);text-shadow:0 0 10px rgba(255,230,0,.4)}
    .ph-sub{font-size:13px;font-weight:300;color:var(--gray4);margin-top:.4rem}

    /* Specialist grid */
    .spec-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:8px;margin-bottom:2rem}
    .spec-card{background:var(--gray8);border:1px solid var(--bd);border-radius:var(--rl);
      padding:1rem .9rem;cursor:pointer;transition:all .2s;text-align:left;
      display:flex;flex-direction:column;gap:.4rem}
    .spec-card:hover{border-color:var(--bd2);background:var(--gray7)}
    .spec-card.active{border-color:var(--neon-green);background:var(--gray7);
      box-shadow:0 0 16px rgba(57,255,20,.1)}
    .sc-icon{font-size:18px;line-height:1;margin-bottom:.15rem}
    .sc-name{font-size:13px;font-weight:600;color:var(--white);line-height:1.2}
    .spec-card.active .sc-name{color:var(--neon-green)}
    .sc-role{font-size:10px;font-weight:300;color:var(--gray4);line-height:1.4}

    /* Spec description bar */
    .spec-desc{background:var(--gray8);border:1px solid rgba(57,255,20,.2);border-radius:var(--r);
      padding:.75rem 1.1rem;margin-bottom:1.5rem;
      display:flex;align-items:center;gap:.75rem}
    .spec-desc-dot{width:6px;height:6px;border-radius:50%;background:var(--neon-green);
      box-shadow:0 0 6px var(--neon-green);flex-shrink:0}
    .spec-desc-txt{font-size:13px;font-weight:300;color:var(--gray4);line-height:1.5}
    .spec-desc-txt strong{font-weight:600;color:var(--neon-green)}

    /* Search */
    .search-block{background:var(--gray8);border:1px solid var(--bd2);border-radius:var(--rl);
      padding:1.25rem;margin-bottom:1rem}
    .s-label{font-size:10px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;
      color:var(--gray4);margin-bottom:.6rem;font-family:var(--fd)}
    .s-row{display:flex;gap:8px}
    .s-row input{flex:1;height:42px;padding:0 14px;font-family:var(--fb);font-size:14px;
      font-weight:300;background:var(--gray7);color:var(--white);
      border:1px solid var(--bd2);border-radius:var(--r);outline:none;transition:border-color .2s}
    .s-row input::placeholder{color:var(--gray5)}
    .s-row input:focus{border-color:var(--neon-green)}
    .run-btn{height:42px;padding:0 22px;font-family:var(--fb);font-size:13px;font-weight:600;
      letter-spacing:.06em;text-transform:uppercase;background:var(--neon-green);color:var(--black);
      border:none;border-radius:var(--r);cursor:pointer;white-space:nowrap;
      transition:background .15s,box-shadow .15s,transform .1s}
    .run-btn:hover:not(:disabled){background:#50FF30;box-shadow:0 0 16px rgba(57,255,20,.4)}
    .run-btn:active:not(:disabled){transform:scale(.98)}
    .run-btn:disabled{opacity:.45;cursor:not-allowed}

    /* Pills */
    .pills-label{font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;
      color:var(--gray5);margin-bottom:.5rem;font-family:var(--fd)}
    .pills{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:1.75rem}
    .pill{font-size:12px;font-weight:300;padding:5px 12px;border:1px solid var(--bd);
      border-radius:20px;color:var(--gray4);cursor:pointer;transition:all .15s}
    .pill:hover{border-color:var(--neon-pink);color:var(--neon-pink);
      box-shadow:0 0 8px rgba(255,45,120,.15)}

    /* Pipeline */
    .pipeline{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:1.75rem}
    .step{background:var(--gray8);border:1px solid var(--bd);border-radius:var(--r);
      padding:10px 14px;display:flex;align-items:center;gap:10px;transition:border-color .3s}
    .step.active{border-color:var(--neon-green);box-shadow:0 0 10px rgba(57,255,20,.12)}
    .step.done{border-color:rgba(57,255,20,.4)}
    .dot{width:7px;height:7px;border-radius:50%;background:var(--gray5);flex-shrink:0;transition:all .3s}
    .step.active .dot{background:var(--neon-green);box-shadow:0 0 8px var(--neon-green)}
    .step.done   .dot{background:var(--neon-green)}
    .step.error  .dot{background:var(--neon-pink)}
    .step-label{font-size:12px;font-weight:300;color:var(--gray4)}
    .step.active .step-label{color:var(--neon-green)}
    .step.done   .step-label{color:var(--white)}

    /* History */
    .hist-wrap{margin-bottom:1.25rem}
    .hist-label{font-size:10px;letter-spacing:.08em;text-transform:uppercase;color:var(--gray5);margin-bottom:.4rem;font-family:var(--fd)}
    .hist-row{display:flex;gap:6px;flex-wrap:wrap}
    .hist-item{font-size:11px;padding:3px 8px;border:1px solid var(--bd);border-radius:3px;
      color:var(--gray5);cursor:pointer;transition:all .15s;font-family:var(--fd)}
    .hist-item:hover{color:var(--neon-blue);border-color:var(--neon-blue)}

    /* Error */
    .error-box{background:var(--neon-pink-dim);border:1px solid rgba(255,45,120,.25);
      border-radius:var(--r);padding:12px 14px;font-size:13px;color:#E88080;margin-bottom:1.25rem}

    /* Empty */
    .empty{text-align:center;padding:5rem 1rem;color:var(--gray5);font-size:14px;font-weight:300}
    .empty-sym{font-family:var(--fd);font-size:52px;color:var(--gray7);display:block;margin-bottom:.75rem}

    /* Result card */
    .result-card{background:var(--gray8);border:1px solid var(--bd2);border-radius:var(--rl);
      overflow:hidden;animation:fadeUp .4s ease}
    @keyframes fadeUp{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}
    @keyframes spin{from{transform:rotate(0deg)}to{transform:rotate(360deg)}}

    .rh{padding:1.25rem 1.5rem;border-bottom:1px solid var(--bd);
      display:flex;align-items:flex-start;justify-content:space-between;gap:1rem}
    .rh-agent{font-size:9px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;
      color:var(--neon-blue);margin-bottom:.3rem;font-family:var(--fd)}
    .rh-title{font-size:24px;font-weight:700;color:var(--white);line-height:1.1;letter-spacing:-.02em}
    .rh-ts{font-size:11px;color:var(--gray4);white-space:nowrap;flex-shrink:0;
      margin-top:.25rem;font-family:var(--fd)}

    .rb{padding:1.5rem}
    .rs{margin-bottom:1.5rem}
    .rs:last-child{margin-bottom:0}
    .rs-label{font-size:9px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;
      color:var(--neon-yellow);margin-bottom:.6rem;font-family:var(--fd)}
    .rs-body{font-size:14px;font-weight:300;color:var(--white);line-height:1.75}
    .two-col{display:grid;grid-template-columns:1fr 1fr;gap:1.25rem}

    .point-list{list-style:none}
    .point-list li{display:flex;gap:8px;align-items:flex-start;font-size:13px;font-weight:300;
      color:var(--white);line-height:1.6;margin-bottom:6px}
    .point-list li::before{content:'—';font-size:12px;margin-top:1px;flex-shrink:0}
    .bull-list li::before{color:var(--neon-green)}
    .bear-list li::before{color:var(--neon-pink)}

    .tags{display:flex;gap:6px;flex-wrap:wrap;margin-top:.6rem}
    .tag{font-size:11px;font-weight:400;padding:3px 9px;border-radius:3px;border:1px solid transparent}
    .tag.bull{background:var(--neon-green-dim);color:var(--neon-green);border-color:rgba(57,255,20,.25)}
    .tag.bear{background:var(--neon-pink-dim);color:var(--neon-pink);border-color:rgba(255,45,120,.25)}
    .tag.neutral{background:rgba(255,255,255,.04);color:var(--gray4);border-color:var(--bd)}

    .score-item{display:flex;align-items:center;gap:12px;margin-bottom:8px}
    .score-lbl{font-size:12px;font-weight:300;color:var(--gray4);min-width:80px}
    .score-track{flex:1;height:4px;background:var(--gray6);border-radius:2px;overflow:hidden}
    .score-fill{height:100%;border-radius:2px;transition:width .9s cubic-bezier(.2,.8,.4,1)}
    .score-fill.high{background:var(--neon-green);box-shadow:0 0 6px rgba(57,255,20,.4)}
    .score-fill.med{background:var(--neon-yellow)}
    .score-fill.low{background:var(--neon-pink)}
    .score-val{font-size:13px;font-weight:500;color:var(--white);min-width:28px;
      text-align:right;font-family:var(--fd)}

    .rec-box{background:var(--gray7);border:1px solid rgba(57,255,20,.2);border-radius:var(--r);
      padding:1rem 1.25rem;font-size:14px;font-weight:300;line-height:1.75;color:var(--white);
      position:relative}
    .rec-box::before{content:'"';font-family:var(--fd);font-size:52px;color:var(--neon-green);
      opacity:.15;position:absolute;top:-6px;left:10px;line-height:1;pointer-events:none}

    .steps-list{list-style:none;counter-reset:step}
    .steps-list li{counter-increment:step;display:flex;gap:10px;align-items:flex-start;
      font-size:13px;font-weight:300;color:var(--white);line-height:1.6;margin-bottom:8px}
    .steps-list li::before{content:counter(step);font-family:var(--fd);font-size:14px;
      font-weight:700;color:var(--neon-lilac);min-width:16px;flex-shrink:0}

    .divider{height:1px;background:var(--bd);margin:1.25rem 0}

    .result-meta{padding:.85rem 1.5rem;border-top:1px solid var(--bd);
      display:flex;align-items:center;justify-content:space-between}
    .meta-txt{font-size:10px;color:var(--gray5);letter-spacing:.03em}
    .meta-logo{font-family:var(--fd);font-size:11px;color:var(--neon-green);
      letter-spacing:.12em;text-shadow:0 0 6px rgba(57,255,20,.5)}

    /* PDF button */
    .pdf-btn{display:inline-flex;align-items:center;gap:6px;
      font-family:var(--fd);font-size:10px;font-weight:700;letter-spacing:.08em;
      text-transform:uppercase;background:transparent;color:var(--neon-pink);
      border:1px solid rgba(255,45,120,.35);border-radius:4px;
      padding:5px 12px;cursor:pointer;transition:all .15s}
    .pdf-btn:hover{background:rgba(255,45,120,.1);box-shadow:0 0 10px rgba(255,45,120,.25);
      border-color:var(--neon-pink)}
    .pdf-btn:active{transform:scale(.97)}
    .pdf-btn:disabled{opacity:.45;cursor:not-allowed}
    .pdf-btn svg{width:13px;height:13px;flex-shrink:0}

    /* Log card */
    .log-card{background:var(--gray8);border:1px solid var(--bd2);border-radius:var(--rl);padding:1.5rem}
    .log-title{font-size:17px;font-weight:400;color:var(--gray4);margin-bottom:1rem}
    .log-title em{font-style:normal;color:var(--white)}
    .log-line{font-size:12px;font-weight:300;color:var(--gray5);line-height:2.1;font-family:var(--fd)}
    .log-line::before{content:'> ';color:var(--neon-green);font-weight:700}

    @media(max-width:700px){
      .spec-grid{grid-template-columns:repeat(3,1fr)}
      .two-col,.pipeline{grid-template-columns:1fr}
      .ph-title{font-size:26px}
      .s-row{flex-wrap:wrap}
      .run-btn{width:100%}
    }
    @media(max-width:420px){.spec-grid{grid-template-columns:1fr 1fr}}
  </style>
</head>
<body>

<nav class="topbar">
  <span class="tb-brand">NEXORAAI</span>
  <div class="tb-right">
    <span class="tb-user"><?= $user_name ?></span>
    <?php if ($is_admin): ?>
      <a href="admin.php" class="t-link">Admin</a>
    <?php endif ?>
    <a href="logout.php" class="t-link">Sair</a>
  </div>
</nav>

<div class="wrap">

  <div class="ph">
    <div class="ph-label">NexoraAI · AI Workspace</div>
    <h1 class="ph-title">Seus <em>Especialistas</em> em IA</h1>
    <p class="ph-sub">Selecione o agente, descreva a tarefa e receba análise especializada.</p>
  </div>

  <div class="spec-grid" id="specGrid">
    <div class="spec-card active" data-id="acoes" onclick="selectSpec('acoes')">
      <div class="sc-icon">📈</div>
      <div class="sc-name">Analista de Ações</div>
      <div class="sc-role">Renda variável, valuation, teses</div>
    </div>
    <div class="spec-card" data-id="credito" onclick="selectSpec('credito')">
      <div class="sc-icon">🏦</div>
      <div class="sc-name">Analista de Crédito</div>
      <div class="sc-role">Crédito privado, debêntures, FIDCs</div>
    </div>
    <div class="spec-card" data-id="infra" onclick="selectSpec('infra')">
      <div class="sc-icon">⚡</div>
      <div class="sc-name">Analista de Infra</div>
      <div class="sc-role">Energia, infraestrutura, concessões</div>
    </div>
    <div class="spec-card" data-id="juridico" onclick="selectSpec('juridico')">
      <div class="sc-icon">⚖️</div>
      <div class="sc-name">Jurídico & Compliance</div>
      <div class="sc-role">Contratos, CVM, ANBIMA</div>
    </div>
    <div class="spec-card" data-id="relatorios" onclick="selectSpec('relatorios')">
      <div class="sc-icon">📝</div>
      <div class="sc-name">Redator de Relatórios</div>
      <div class="sc-role">Cartas, relatórios, comunicados</div>
    </div>
  </div>

  <div class="spec-desc">
    <div class="spec-desc-dot"></div>
    <div class="spec-desc-txt" id="specDesc"></div>
  </div>

  <div class="search-block">
    <div class="s-label" id="searchLabel">O que você quer analisar?</div>
    <div class="s-row">
      <input type="text" id="query" placeholder=""/>
      <button class="run-btn" id="runBtn" onclick="runAgent()">Analisar →</button>
    </div>
  </div>

  <div class="pills-label">Atalhos rápidos</div>
  <div class="pills" id="pillsRow"></div>

  <div class="pipeline">
    <div class="step" id="s1"><div class="dot" id="d1"></div><span class="step-label" id="sl1">1 · Lendo contexto</span></div>
    <div class="step" id="s2"><div class="dot" id="d2"></div><span class="step-label" id="sl2">2 · Processando</span></div>
    <div class="step" id="s3"><div class="dot" id="d3"></div><span class="step-label" id="sl3">3 · Gerando análise</span></div>
  </div>

  <div id="histWrap" class="hist-wrap" style="display:none">
    <div class="hist-label">Histórico da sessão</div>
    <div class="hist-row" id="histRow"></div>
  </div>

  <div id="errorBox" class="error-box" style="display:none"></div>

  <div id="output">
    <div class="empty">
      <span class="empty-sym">></span>
      Selecione um especialista e descreva a tarefa
    </div>
  </div>

</div>

<script>
const API = 'api.php';
const sessionHistory = [];
let busy = false;
let currentSpec = 'acoes';
let lastAnalysis = null;

// Timestamp de São Paulo
function spNow() {
  return new Date().toLocaleString('pt-BR', {
    timeZone: 'America/Sao_Paulo',
    day: '2-digit', month: '2-digit', year: 'numeric',
    hour: '2-digit', minute: '2-digit', second: '2-digit'
  });
}

// Definição dos especialistas (dados de UI apenas — prompts ficam no servidor)
var SPECIALISTS = {
  acoes: {
    name: 'Analista de Ações',
    desc: '<strong>Analista de Ações:</strong> valuation por múltiplos e DCF, análise fundamentalista e teses de investimento em small e mid caps.',
    stepLabels: ['1 · Mapeando ativo', '2 · Calculando métricas', '3 · Montando tese'],
    placeholder: 'Ex: VALE3, comparar PETR4 vs PRIO3, tese small caps...',
    pills: ['VALE3', 'PETR4', 'PRIO3', 'ITUB4', 'WEGE3', 'RDOR3', 'small caps energia', 'tese B3SA3']
  },
  credito: {
    name: 'Analista de Crédito',
    desc: '<strong>Analista de Crédito:</strong> crédito privado, debêntures incentivadas, FIDCs e análise de risco de contraparte.',
    stepLabels: ['1 · Avaliando emissor', '2 · Analisando estrutura', '3 · Calculando risco'],
    placeholder: 'Ex: debênture CPFL, FIDC agro, spread CDI+2%, covenant...',
    pills: ['debêntures incentivadas', 'spread crédito privado', 'FIDC recebíveis', 'análise covenant', 'rating AA Brasil', 'CRI agronegócio', 'LCI vs CRI', 'Drys Shelter']
  },
  infra: {
    name: 'Analista de Infraestrutura',
    desc: '<strong>Analista de Infraestrutura:</strong> energia, saneamento, concessões, biometano e transição energética.',
    stepLabels: ['1 · Mapeando projeto', '2 · Analisando viabilidade', '3 · Projetando retorno'],
    placeholder: 'Ex: biometano, PCH, eólica, concessão rodovia, saneamento...',
    pills: ['biometano Brasil', 'energia eólica offshore', 'PCH potencial', 'saneamento privatização', 'debêntures infra', 'concessão aeroporto', 'geração distribuída', 'Renu Energia']
  },
  juridico: {
    name: 'Jurídico & Compliance',
    desc: '<strong>Jurídico & Compliance:</strong> regulação CVM e ANBIMA, contratos, PLDFT e compliance para fundos de investimento.',
    stepLabels: ['1 · Identificando escopo', '2 · Verificando normas', '3 · Sintetizando riscos'],
    placeholder: 'Ex: CVM Resolução 175, cláusula de covenant, PLDFT, compliance fundo...',
    pills: ['CVM Resolução 175', 'ANBIMA código fundos', 'vencimento antecipado', 'PLDFT gestoras', 'fato relevante', 'prospecto CRI', 'regulamento fundo', 'sigilo bancário']
  },
  relatorios: {
    name: 'Redator de Relatórios',
    desc: '<strong>Redator de Relatórios:</strong> transforma dados e análises em textos institucionais — cartas a cotistas, relatórios de gestão e comunicados.',
    stepLabels: ['1 · Estruturando conteúdo', '2 · Redigindo texto', '3 · Refinando tom'],
    placeholder: 'Ex: carta cotistas Q1, comentário fundo mensal, release resultado...',
    pills: ['carta cotistas trimestral', 'comentário de mercado', 'apresentação novo fundo', 'release semestral', 'nota sobre volatilidade', 'atualização portfólio', 'comunicado ao mercado', 'relatório anual']
  }
};

function selectSpec(id) {
  currentSpec = id;
  document.querySelectorAll('.spec-card').forEach(function(c) { c.classList.remove('active'); });
  document.querySelector('[data-id="' + id + '"]').classList.add('active');
  var sp = SPECIALISTS[id];
  document.getElementById('specDesc').innerHTML = sp.desc;
  document.getElementById('query').placeholder = sp.placeholder;
  document.getElementById('sl1').textContent = sp.stepLabels[0];
  document.getElementById('sl2').textContent = sp.stepLabels[1];
  document.getElementById('sl3').textContent = sp.stepLabels[2];
  renderPills(sp.pills);
  resetSteps();
  document.getElementById('output').innerHTML = '<div class="empty"><span class="empty-sym">></span>Selecione um especialista e descreva a tarefa</div>';
  document.getElementById('errorBox').style.display = 'none';
}

function renderPills(pills) {
  document.getElementById('pillsRow').innerHTML = pills.map(function(p) {
    return '<span class="pill" onclick="fill(\'' + p.replace(/'/g, "\\'") + '\')">' + p + '</span>';
  }).join('');
}

function fill(v) {
  document.getElementById('query').value = v;
  document.getElementById('query').focus();
}

function setStep(n, state) {
  document.getElementById('s' + n).className = 'step ' + (state || '');
  document.getElementById('d' + n).className = 'dot';
}
function resetSteps() { setStep(1,''); setStep(2,''); setStep(3,''); }

async function runAgent() {
  if (busy) return;
  var q  = document.getElementById('query').value.trim();
  var sp = SPECIALISTS[currentSpec];
  if (!q) return;

  busy = true;
  document.getElementById('runBtn').disabled = true;
  document.getElementById('runBtn').textContent = 'Processando...';
  document.getElementById('errorBox').style.display = 'none';
  resetSteps();
  setStep(1, 'active');

  var out = document.getElementById('output');
  out.innerHTML = '<div class="log-card"><div class="log-title">' + sp.name + ' — analisando: <em>' + q + '</em></div><div id="logLines"></div></div>';

  var msgs = [
    'Carregando contexto e base de conhecimento...',
    'Processando com system prompt especializado...',
    'Estruturando análise institucional...',
    'Finalizando recomendação...'
  ];
  var li = 0;
  var timer = setInterval(function() {
    var el = document.getElementById('logLines');
    if (li < msgs.length && el) {
      var div = document.createElement('div');
      div.className = 'log-line';
      div.textContent = msgs[li];
      el.appendChild(div);
      if (li === 1) { setStep(1,'done'); setStep(2,'active'); }
      if (li === 3) { setStep(2,'done'); setStep(3,'active'); }
      li++;
    }
  }, 700);

  try {
    var res = await fetch(API, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        specialist_id: currentSpec,
        messages: [{ role: 'user', content: 'Analise o seguinte como ' + sp.name + ': "' + q + '". Retorne JSON completo conforme schema.' }]
      })
    });
    clearInterval(timer);
    if (!res.ok) {
      var err = await res.json().catch(function() { return {}; });
      throw new Error(err.error && err.error.message ? err.error.message : 'Erro HTTP ' + res.status);
    }
    var data = await res.json();
    setStep(3, 'done');

    var raw   = (data.content || []).map(function(c) { return c.text || ''; }).join('');
    var clean = raw.replace(/```json|```/g, '').trim();
    var f = clean.indexOf('{'), l = clean.lastIndexOf('}');
    if (f !== -1 && l !== -1) clean = clean.slice(f, l + 1);

    var parsed = JSON.parse(clean);
    // Sobrescreve timestamp da IA com horário real de São Paulo
    parsed.timestamp = spNow();

    lastAnalysis = {
      data:     parsed,
      query:    q,
      agent:    sp.name,
      provider: data.provider || ''
    };

    render(parsed, q, sp.name);

    if (sessionHistory.indexOf(q) === -1) sessionHistory.unshift(q);
    if (sessionHistory.length > 8) sessionHistory.pop();
    updateHist();

  } catch (e) {
    clearInterval(timer);
    resetSteps();
    setStep(1, 'error');
    out.innerHTML = '<div class="empty"><span class="empty-sym">—</span>Erro ao processar. Tente novamente.</div>';
    var eb = document.getElementById('errorBox');
    eb.textContent = e.message;
    eb.style.display = 'block';
  } finally {
    busy = false;
    document.getElementById('runBtn').disabled = false;
    document.getElementById('runBtn').textContent = 'Analisar →';
  }
}

function render(d, q, agentName) {
  var met  = (d.metricas || []).map(function(m) { return '<span class="tag ' + (m.tipo || 'neutral') + '">' + m.label + ': ' + m.valor + '</span>'; }).join('');
  var bull = (d.pontos_positivos || []).map(function(p) { return '<li>' + p + '</li>'; }).join('');
  var bear = (d.pontos_negativos || []).map(function(p) { return '<li>' + p + '</li>'; }).join('');
  var sc   = (d.scores || []).map(function(s) {
    var c = s.valor >= 65 ? 'high' : s.valor >= 40 ? 'med' : 'low';
    return '<div class="score-item"><span class="score-lbl">' + s.label + '</span><div class="score-track"><div class="score-fill ' + c + '" style="width:0%" data-w="' + s.valor + '%"></div></div><span class="score-val">' + s.valor + '</span></div>';
  }).join('');
  var nxt  = (d.proximos_passos || []).map(function(p) { return '<li>' + p + '</li>'; }).join('');
  var fts  = (d.fontes_sugeridas || []).map(function(f) { return '<span class="tag neutral">' + f + '</span>'; }).join('');

  document.getElementById('output').innerHTML =
    '<div class="result-card">' +
      '<div class="rh">' +
        '<div><div class="rh-agent">' + agentName + '</div><div class="rh-title">' + (d.titulo || q) + '</div></div>' +
        '<div class="rh-ts">' + (d.timestamp || '') + '</div>' +
      '</div>' +
      '<div class="rb">' +
        '<div class="rs"><div class="rs-label">Resumo executivo</div><div class="rs-body">' + (d.resumo_executivo || '') + '</div><div class="tags">' + met + '</div></div>' +
        '<div class="divider"></div>' +
        '<div class="two-col">' +
          '<div class="rs"><div class="rs-label">Catalisadores</div><ul class="point-list bull-list">' + bull + '</ul></div>' +
          '<div class="rs"><div class="rs-label">Riscos &amp; atenção</div><ul class="point-list bear-list">' + bear + '</ul></div>' +
        '</div>' +
        '<div class="divider"></div>' +
        '<div class="rs"><div class="rs-label">Scores</div>' + sc + '</div>' +
        '<div class="divider"></div>' +
        '<div class="rs"><div class="rs-label">Recomendação</div><div class="rec-box">' + (d.recomendacao || '') + '</div></div>' +
        '<div class="divider"></div>' +
        '<div class="two-col">' +
          '<div class="rs"><div class="rs-label">Próximos passos</div><ol class="steps-list">' + nxt + '</ol></div>' +
          '<div class="rs"><div class="rs-label">Para aprofundar</div><div class="tags">' + fts + '</div></div>' +
        '</div>' +
      '</div>' +
      '<div class="result-meta">' +
        '<span class="meta-txt">Gerado por IA · Não constitui recomendação regulamentada de investimento</span>' +
        '<div style="display:flex;align-items:center;gap:10px">' +
          '<button class="pdf-btn" id="pdfBtn" onclick="handlePDF()">' +
            '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>' +
            ' PDF' +
          '</button>' +
          '<span class="meta-logo">NexoraAI</span>' +
        '</div>' +
      '</div>' +
    '</div>';

  requestAnimationFrame(function() {
    setTimeout(function() {
      document.querySelectorAll('.score-fill[data-w]').forEach(function(el) { el.style.width = el.dataset.w; });
    }, 80);
  });
}

async function handlePDF() {
  if (!lastAnalysis) return;
  var btn = document.getElementById('pdfBtn');
  btn.disabled = true;
  btn.innerHTML = '<svg style="animation:spin .8s linear infinite;width:13px;height:13px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg> Gerando...';
  try {
    await buildPDF(lastAnalysis.data, lastAnalysis.agent, lastAnalysis.provider);
    // Loga no servidor após download bem-sucedido
    fetch('log_report.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        specialist:    lastAnalysis.agent,
        titulo:        lastAnalysis.data.titulo || lastAnalysis.query,
        query:         lastAnalysis.query,
        provider:      lastAnalysis.provider || '',
        generated_at:  lastAnalysis.data.timestamp || spNow(),
        analysis_data: lastAnalysis.data
      })
    }).catch(function() {});
  } catch (e) {
    alert('Erro ao gerar PDF:\n' + e.message);
  } finally {
    btn.disabled = false;
    btn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg> PDF';
  }
}

function updateHist() {
  if (!sessionHistory.length) return;
  document.getElementById('histWrap').style.display = 'block';
  document.getElementById('histRow').innerHTML = sessionHistory.map(function(h) {
    return '<span class="hist-item" onclick="fill(\'' + h.replace(/'/g, "\\'") + '\')">' + h + '</span>';
  }).join('');
}

document.getElementById('query').addEventListener('keydown', function(e) {
  if (e.key === 'Enter') runAgent();
});

selectSpec('acoes');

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
