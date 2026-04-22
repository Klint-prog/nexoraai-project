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
