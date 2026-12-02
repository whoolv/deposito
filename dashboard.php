<?php
require_once __DIR__ . '/bootstrap.php';
requireLogin();

$db = getDB();

// ——— Stats ———
$gasto_mes = $db->query("SELECT COALESCE(SUM(total_price),0) AS v FROM purchases WHERE MONTH(purchase_date)=MONTH(NOW()) AND YEAR(purchase_date)=YEAR(NOW())")->fetch()['v'];
$gasto_ant = $db->query("SELECT COALESCE(SUM(total_price),0) AS v FROM purchases WHERE MONTH(purchase_date)=MONTH(NOW()-INTERVAL 1 MONTH) AND YEAR(purchase_date)=YEAR(NOW()-INTERVAL 1 MONTH)")->fetch()['v'];
$prods_ativos = $db->query("SELECT COUNT(*) AS v FROM products WHERE active=1")->fetch()['v'];
$cats_count   = $db->query("SELECT COUNT(*) AS v FROM categories")->fetch()['v'];
$estoque_crit = $db->query("SELECT COUNT(*) AS v FROM products WHERE active=1 AND current_stock <= min_stock")->fetch()['v'];
$total_compras= $db->query("SELECT COUNT(*) AS v FROM purchases")->fetch()['v'];

$diff_pct = $gasto_ant > 0 ? (($gasto_mes - $gasto_ant) / $gasto_ant * 100) : 0;

// ——— Last 12 months spending ———
$monthly = $db->query("
  SELECT DATE_FORMAT(purchase_date,'%b/%y') AS mes,
         MONTH(purchase_date) AS m_num,
         YEAR(purchase_date)  AS ano,
         SUM(total_price) AS total
  FROM purchases
  WHERE purchase_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
  GROUP BY YEAR(purchase_date), MONTH(purchase_date)
  ORDER BY ano ASC, m_num ASC
")->fetchAll();

// ——— By category ———
$by_cat = $db->query("
  SELECT c.name, c.color, SUM(p.total_price) AS total
  FROM purchases p
  JOIN products pr ON pr.id = p.product_id
  JOIN categories c ON c.id = pr.category_id
  WHERE p.purchase_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
  GROUP BY c.id ORDER BY total DESC LIMIT 6
")->fetchAll();

// ——— Recent purchases ———
$recent = $db->query("
  SELECT p.id, pr.name AS produto, p.quantity, p.unit_price, p.total_price,
         p.purchase_date, c.name AS categoria, c.color
  FROM purchases p
  JOIN products pr ON pr.id = p.product_id
  LEFT JOIN categories c ON c.id = pr.category_id
  ORDER BY p.created_at DESC LIMIT 5
")->fetchAll();

// ——— Critical stock ———
$crit_prods = $db->query("
  SELECT p.name, p.current_stock, p.min_stock, c.name AS cat, c.color
  FROM products p LEFT JOIN categories c ON c.id = p.category_id
  WHERE p.active=1 AND p.current_stock <= p.min_stock ORDER BY p.current_stock ASC LIMIT 5
")->fetchAll();

// ——— News ———
$news = $db->query("SELECT * FROM news ORDER BY published_at DESC LIMIT 3")->fetchAll();

// ——— Indicators ———
$indicators = $db->query("SELECT * FROM indicators ORDER BY id LIMIT 4")->fetchAll();

$title = "Dashboard";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="csrf-token" content="<?= csrfToken() ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — Depósito Manager</title>
  <link rel="stylesheet" href="<?= BASE ?>/css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<div class="main-wrap">
  <header class="topbar">
    <div class="topbar-left d-flex align-center gap-12">
      <button class="sidebar-toggle" id="sidebarToggle">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
      <div>
        <h1>Dashboard — Depósito Manager</h1>
        <span>Visão geral • Análises • Previsões</span>
      </div>
    </div>
    <div class="topbar-right">
      <span class="date-badge" id="liveClock">carregando...</span>
      <a href="<?= BASE ?>/compras_add.php" class="btn btn-primary btn-sm">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Registrar Compra
      </a>
    </div>
  </header>

  <main class="page-content">
    <div class="page-header">
      <div>
        <h2>DASHBOARD</h2>
        <p>Visão geral • Análises • Previsões</p>
      </div>
    </div>

    <!-- STAT CARDS -->
    <div class="stats-grid">
      <div class="stat-card blue">
        <div class="stat-icon"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 14H9V8h2v8zm4 0h-2V8h2v8z"/></svg></div>
        <div class="stat-label">Gasto Este Mês</div>
        <div class="stat-value">R$ <?= number_format($gasto_mes, 2, ',', '.') ?></div>
        <div class="stat-sub">
          <?php if ($diff_pct == 0): ?>— igual ao mês anterior
          <?php elseif ($diff_pct > 0): ?><span class="text-danger">▲ <?= number_format(abs($diff_pct),1) ?>% em relação ao mês anterior</span>
          <?php else: ?><span class="text-success">▼ <?= number_format(abs($diff_pct),1) ?>% em relação ao mês anterior</span>
          <?php endif; ?>
        </div>
      </div>
      <div class="stat-card teal">
        <div class="stat-icon"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M20 7l-8-4-8 4m16 0v10l-8 4-8-4V7m8 4l8-4M12 11L4 7"/></svg></div>
        <div class="stat-label">Produtos Ativos</div>
        <div class="stat-value"><?= $prods_ativos ?></div>
        <div class="stat-sub"><?= $cats_count ?> categorias cadastradas</div>
      </div>
      <div class="stat-card orange">
        <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg></div>
        <div class="stat-label">Estoque Crítico</div>
        <div class="stat-value"><?= $estoque_crit ?></div>
        <div class="stat-sub">
          <?= $estoque_crit == 0 ? '✓ Todos acima do mínimo' : $estoque_crit . ' produto(s) abaixo do mínimo' ?>
        </div>
      </div>
      <div class="stat-card green">
        <div class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg></div>
        <div class="stat-label">Total de Compras</div>
        <div class="stat-value"><?= $total_compras ?></div>
        <div class="stat-sub"><?= $total_compras == 0 ? 'Nenhuma compra registrada' : 'compras registradas' ?></div>
      </div>
    </div>

    <!-- NEWS + INDICATORS ROW -->
    <?php if (!empty($news) || !empty($indicators)): ?>
    <div class="gap-row" style="flex-wrap:wrap;margin-bottom:24px;">
      <?php if (!empty($news)): $n = $news[0]; ?>
      <div class="news-alert flex-1" style="min-width:260px">
        <div class="news-alert-icon">⚠️</div>
        <div style="flex:1">
          <?php
            $total_impact = array_sum(array_column($news, 'impact_percent'));
            $scenario_label = $total_impact > 2 ? 'Cenário de risco' : ($total_impact > 0.5 ? 'Cenário estável' : 'Cenário favorável');
          ?>
          <div style="font-size:.82rem;font-weight:700;margin-bottom:4px">
            <?= $scenario_label ?> — Ajuste estimado:
            <span style="color:var(--danger);font-weight:800">+<?= number_format($total_impact,1) ?>%</span>
          </div>
          <div style="font-size:.8rem;color:var(--text-muted)">
            📰 <?= htmlspecialchars(mb_substr($n['title'], 0, 90)) ?>...
            <span style="color:var(--danger);font-weight:600">↑↑ Alta provável</span>
          </div>
        </div>
        <a href="<?= BASE ?>/noticias.php" class="btn btn-secondary btn-sm" style="white-space:nowrap">Ver notícias</a>
      </div>
      <?php endif; ?>

      <!-- Indicadores dinâmicos (atualizados via JS) -->
      <div class="indicator-card" id="ind-dolar" style="min-width:130px;transition:all .3s">
        <div>
          <div class="ind-label">💵 Dólar (R$)</div>
          <div class="ind-value" id="ind-dolar-val"><?php foreach($indicators as $i) if($i['name']==='Dólar (R$)') { echo 'R$ '.number_format($i['value'],2,',','.'); break; } ?></div>
          <div class="ind-change" id="ind-dolar-chg">...</div>
        </div>
      </div>
      <div class="indicator-card" id="ind-ipca" style="min-width:130px;transition:all .3s">
        <div>
          <div class="ind-label">📊 IPCA (% mês)</div>
          <div class="ind-value" id="ind-ipca-val"><?php foreach($indicators as $i) if($i['name']==='IPCA (% mês)') { echo number_format($i['value'],2,',','.').'%'; break; } ?></div>
          <div class="ind-change" id="ind-ipca-chg">...</div>
        </div>
      </div>

      <a href="<?= BASE ?>/previsoes.php" class="btn btn-primary" style="align-self:center;white-space:nowrap">Ver Previsões →</a>
    </div>
    <?php endif; ?>

    <!-- CHARTS ROW -->
    <div class="gap-row" style="align-items:stretch">
      <div class="card flex-1" style="min-width:300px">
        <div class="card-header">
          <span class="card-title">EVOLUÇÃO DE GASTOS</span>
          <span style="font-size:.78rem;color:var(--text-muted)">Últimos 12 meses (R$)</span>
        </div>
        <div class="card-body">
          <div class="chart-container" style="height:220px">
            <canvas id="chartGastos"></canvas>
          </div>
        </div>
      </div>
      <div class="card" style="min-width:240px;max-width:300px">
        <div class="card-header">
          <span class="card-title">POR CATEGORIA</span>
          <span style="font-size:.78rem;color:var(--text-muted)">Distribuição dos gastos</span>
        </div>
        <div class="card-body">
          <?php if (empty($by_cat)): ?>
            <div class="empty-state" style="padding:30px 10px">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg>
              <p>Nenhum dado ainda</p>
            </div>
          <?php else: ?>
            <div class="chart-container" style="height:150px;margin-bottom:14px">
              <canvas id="chartCat"></canvas>
            </div>
            <div style="display:flex;flex-direction:column;gap:6px">
              <?php
                $total_cat = array_sum(array_column($by_cat,'total'));
                foreach ($by_cat as $c):
                  $pct = $total_cat > 0 ? ($c['total']/$total_cat*100) : 0;
              ?>
              <div style="display:flex;align-items:center;gap:8px;font-size:.78rem">
                <span class="color-dot" style="background:<?= $c['color'] ?>"></span>
                <span style="flex:1"><?= htmlspecialchars($c['name']) ?></span>
                <span style="color:var(--text-muted)"><?= number_format($pct,0) ?>%</span>
              </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- RECENT + CRITICAL -->
    <div class="gap-row" style="align-items:flex-start;margin-top:0">
      <div class="card flex-1">
        <div class="card-header" style="padding-bottom:14px">
          <span class="card-title">Compras Recentes</span>
          <a href="<?= BASE ?>/historico.php" style="font-size:.8rem;color:var(--primary);text-decoration:none;font-weight:600">Ver tudo →</a>
        </div>
        <div class="table-wrap">
          <?php if (empty($recent)): ?>
            <div class="empty-state"><p>Nenhuma compra registrada ainda.</p></div>
          <?php else: ?>
          <table>
            <thead><tr><th>Produto</th><th>Categoria</th><th>Qtd</th><th>Total</th><th>Data</th></tr></thead>
            <tbody>
              <?php foreach ($recent as $r): ?>
              <tr>
                <td style="font-weight:600"><?= htmlspecialchars($r['produto']) ?></td>
                <td>
                  <?php if ($r['categoria']): ?>
                    <span class="badge badge-info" style="background:<?= $r['color'] ?>22;color:<?= $r['color'] ?>"><?= htmlspecialchars($r['categoria']) ?></span>
                  <?php endif; ?>
                </td>
                <td><?= $r['quantity'] ?></td>
                <td style="font-weight:700">R$ <?= number_format($r['total_price'],2,',','.') ?></td>
                <td class="text-muted" style="font-size:.8rem"><?= date('d/m/Y', strtotime($r['purchase_date'])) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php endif; ?>
        </div>
      </div>

      <?php if (!empty($crit_prods)): ?>
      <div class="card" style="min-width:260px;max-width:300px">
        <div class="card-header" style="padding-bottom:14px">
          <span class="card-title" style="color:var(--danger)">⚠ Estoque Crítico</span>
        </div>
        <div class="card-body" style="padding-top:10px">
          <?php foreach ($crit_prods as $p): ?>
          <div style="margin-bottom:14px">
            <div style="font-size:.82rem;font-weight:600;margin-bottom:4px"><?= htmlspecialchars($p['name']) ?></div>
            <div class="stock-bar-wrap">
              <div class="stock-bar">
                <?php $pct = $p['min_stock'] > 0 ? ($p['current_stock']/$p['min_stock']*100) : 0; ?>
                <div class="stock-bar-fill" data-pct="<?= $pct ?>"></div>
              </div>
              <span style="font-size:.75rem;white-space:nowrap;color:var(--danger);font-weight:700"><?= $p['current_stock'] ?>/<?= $p['min_stock'] ?></span>
            </div>
          </div>
          <?php endforeach; ?>
          <a href="<?= BASE ?>/produtos.php?filter=critico" class="btn btn-danger btn-sm" style="width:100%;justify-content:center">Ver todos críticos</a>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </main>
</div>

<div id="toastWrap" class="toast-wrap"></div>
<!-- Live news ticker -->
<div id="newsTickerWrap" style="display:none;position:fixed;bottom:0;left:var(--sidebar-width);right:0;z-index:80;background:var(--sidebar-bg);color:#fff;padding:8px 24px;font-size:.8rem;display:flex;align-items:center;gap:12px;border-top:2px solid var(--primary)">
  <span style="background:var(--primary);padding:2px 10px;border-radius:20px;font-weight:700;font-size:.72rem;flex-shrink:0">📡 AO VIVO</span>
  <div id="newsTicker" style="flex:1;overflow:hidden;white-space:nowrap"></div>
  <button onclick="document.getElementById('newsTickerWrap').style.display='none'" style="background:none;border:none;color:#94a3b8;cursor:pointer;font-size:1rem">✕</button>
</div>
<script src="<?= BASE ?>/js/main.js"></script>
<script>
// Chart - Evolução de Gastos
const monthlyData = <?= jsonSafe($monthly) ?>;
const labels = monthlyData.map(m => m.mes);
const valores = monthlyData.map(m => parseFloat(m.total));
const ctxG = document.getElementById('chartGastos');
if (ctxG) {
  new Chart(ctxG, {
    type: 'bar',
    data: {
      labels: labels.length ? labels : ['Sem dados'],
      datasets: [{
        label: 'Gastos (R$)',
        data: valores.length ? valores : [0],
        backgroundColor: 'rgba(26,86,219,.15)',
        borderColor: '#1a56db',
        borderWidth: 2,
        borderRadius: 6,
        hoverBackgroundColor: 'rgba(26,86,219,.3)',
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        y: { grid: { color: 'rgba(0,0,0,.05)' }, ticks: { callback: v => 'R$ ' + v.toLocaleString('pt-BR') } },
        x: { grid: { display: false } }
      }
    }
  });
}

// Chart - Por categoria
const catData = <?= jsonSafe($by_cat) ?>;
const ctxC = document.getElementById('chartCat');
if (ctxC && catData.length) {
  new Chart(ctxC, {
    type: 'doughnut',
    data: {
      labels: catData.map(c => c.name),
      datasets: [{
        data: catData.map(c => parseFloat(c.total)),
        backgroundColor: catData.map(c => c.color),
        borderWidth: 2,
        borderColor: '#fff',
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      cutout: '65%',
    }
  });
}
</script>
<script>
// ============================================================
//  DEPÓSITO MANAGER — Indicadores + Notícias em Tempo Real
// ============================================================
const BASE_URL = '<?= BASE ?>';
let tickerIndex = 0;
let tickerItems = [];

// ── Formata variação ────────────────────────────────────
function fmtChange(pct, dir) {
  const arrow = dir === 'up' ? '▲' : '▼';
  const cls   = dir === 'up' ? 'up' : 'down';
  return `<span class="ind-change ${cls}" style="font-size:.75rem">${arrow} ${Math.abs(pct).toFixed(2).replace('.',',')}%</span>`;
}

// ── Pisca o card quando atualiza ────────────────────────
function flash(id) {
  const el = document.getElementById(id);
  if (!el) return;
  el.style.background = 'var(--primary-light)';
  setTimeout(() => el.style.background = '', 800);
}

// ── Atualiza indicadores no DOM ─────────────────────────
function updateIndicators(data) {
  if (!data.success || !data.indicators.length) return;

  data.indicators.forEach(ind => {
    if (ind.name === 'Dólar (R$)') {
      const valEl = document.getElementById('ind-dolar-val');
      const chgEl = document.getElementById('ind-dolar-chg');
      if (valEl && valEl.textContent !== ind.display) {
        valEl.textContent = ind.display;
        chgEl.innerHTML   = fmtChange(ind.change_percent, ind.direction);
        flash('ind-dolar');
      } else if (valEl) {
        chgEl.innerHTML = fmtChange(ind.change_percent, ind.direction);
      }
    }
    if (ind.name === 'IPCA (% mês)') {
      const valEl = document.getElementById('ind-ipca-val');
      const chgEl = document.getElementById('ind-ipca-chg');
      if (valEl) {
        valEl.textContent = ind.display;
        chgEl.innerHTML   = fmtChange(ind.change_percent, ind.direction);
      }
    }
  });

  // Atualiza timestamp
  const ts = document.getElementById('ind-updated');
  if (ts) ts.textContent = '🕒 Atualizado: ' + data.fetched_at;
}

// ── Ticker de notícias ──────────────────────────────────
function runTicker() {
  if (!tickerItems.length) return;
  const el = document.getElementById('newsTicker');
  if (!el) return;
  const item = tickerItems[tickerIndex % tickerItems.length];
  el.style.opacity = '0';
  el.style.transform = 'translateY(6px)';
  el.style.transition = 'all .3s';
  setTimeout(() => {
    el.innerHTML = `${item.icon || '📰'} <strong>${item.source}:</strong> ${item.title} <a href="${item.link || '#'}" target="_blank" style="color:var(--primary-light);font-size:.75rem">[ver]</a>`;
    el.style.opacity = '1';
    el.style.transform = 'translateY(0)';
  }, 300);
  tickerIndex++;
}

// ── Atualiza alerta do dashboard ─────────────────────────
function updateNewsAlert(data) {
  if (!data.success || !data.news.length) return;
  tickerItems = data.news.filter(n => n.impact === 'alta');
  if (!tickerItems.length) tickerItems = data.news.slice(0, 5);

  const wrap = document.getElementById('newsTickerWrap');
  if (wrap && tickerItems.length) {
    wrap.style.display = 'flex';
    runTicker();
  }

  // Atualiza bloco de alerta no dashboard
  const alertTitle = document.getElementById('news-alert-title');
  const alertDesc  = document.getElementById('news-alert-desc');
  if (alertTitle && data.news[0]) {
    alertTitle.textContent = data.news[0].title;
  }
  if (alertDesc && data.news[1]) {
    alertDesc.textContent = data.news[1].title;
  }
}

// ── Fetch real-time data ─────────────────────────────────
async function fetchRealtime() {
  try {
    const [indRes, newsRes] = await Promise.all([
      fetch(BASE_URL + '/ajax/indicadores.php').then(r => r.json()).catch(() => null),
      fetch(BASE_URL + '/ajax/noticias.php').then(r => r.json()).catch(() => null),
    ]);
    if (indRes)  updateIndicators(indRes);
    if (newsRes) updateNewsAlert(newsRes);
  } catch(e) {
    console.warn('Realtime fetch error:', e);
  }
}

// ── Inicia ──────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  fetchRealtime();                          // Imediato
  setInterval(fetchRealtime, 15 * 60000);  // A cada 15 min
  setInterval(runTicker, 6000);            // Troca notícia a cada 6s
});
</script>
</body>
</html>
