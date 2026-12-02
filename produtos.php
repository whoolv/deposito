<?php
require_once __DIR__ . '/bootstrap.php';
requireLogin();

$db = getDB();
$msg = '';
$filter = $_GET['filter'] ?? '';

// Handle DELETE
if (isset($_GET['del']) && is_numeric($_GET['del'])) {
    csrfVerify();
    $db->prepare("UPDATE products SET active=0 WHERE id=?")->execute([$_GET['del']]);
    $msg = 'success:Produto desativado com sucesso.';
}
// Handle RESTORE
if (isset($_GET['restore']) && is_numeric($_GET['restore'])) {
    $db->prepare("UPDATE products SET active=1 WHERE id=?")->execute([$_GET['restore']]);
    $msg = 'success:Produto reativado com sucesso.';
}

// Handle ADD / EDIT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $id       = intval($_POST['id'] ?? 0);
    $name     = clean($_POST['name'] ?? '', 200);
    $cat_id   = intval($_POST['category_id'] ?? 0);
    $unit     = trim($_POST['unit'] ?? 'un');
    $min_stk  = intval($_POST['min_stock'] ?? 0);
    $cur_stk  = intval($_POST['current_stock'] ?? 0);
    $price    = floatval($_POST['last_price'] ?? 0);
    $notes    = clean($_POST['notes'] ?? '', 1000);

    if (!$name) {
        $msg = 'error:Nome do produto é obrigatório.';
    } else {
        if ($id) {
            $db->prepare("UPDATE products SET name=?,category_id=?,unit=?,purchase_unit=?,conversion_factor=?,min_stock=?,current_stock=?,last_price=?,notes=? WHERE id=?")
               ->execute([$name, $cat_id ?: null, $unit, $pu, $conv, $min_stk, $cur_stk, $price, $notes, $id]);
            $msg = 'success:Produto atualizado com sucesso.';
        } else {
            $db->prepare("INSERT INTO products(name,category_id,unit,purchase_unit,conversion_factor,min_stock,current_stock,last_price,notes) VALUES(?,?,?,?,?,?,?,?,?)")
               ->execute([$name, $cat_id ?: null, $unit, $pu, $conv, $min_stk, $cur_stk, $price, $notes]);
            $msg = 'success:Produto cadastrado com sucesso.';
        }
    }
}

// Fetch products — usa whitelist para evitar SQL injection
$allowed_filters = ['all' => 'p.active=1', 'critico' => 'p.active=1 AND p.current_stock<=p.min_stock', 'inativos' => 'p.active=0'];
$filter_key = in_array($filter, array_keys($allowed_filters)) ? $filter : 'all';
$where_clause = $allowed_filters[$filter_key];

$stmt_prod = $db->prepare("
    SELECT p.*, c.name AS cat_name, c.color AS cat_color,
           pp.direction AS pred_dir, pp.probability AS pred_prob,
           pp.confidence AS pred_conf, pp.analyzed_at AS pred_at
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    LEFT JOIN price_predictions pp ON pp.product_id = p.id
    WHERE $where_clause ORDER BY p.name ASC
");
$stmt_prod->execute();
$products = $stmt_prod->fetchAll();

$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Edit product
$edit = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit = $db->prepare("SELECT * FROM products WHERE id=?")->execute([$_GET['edit']]) 
        ? $db->prepare("SELECT * FROM products WHERE id=?")->execute([$_GET['edit']]) : null;
    $stmt = $db->prepare("SELECT * FROM products WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $edit = $stmt->fetch();
}

[$msg_type, $msg_text] = $msg ? explode(':', $msg, 2) : ['', ''];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="csrf-token" content="<?= csrfToken() ?>"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Produtos — Depósito Manager</title>
  <link rel="stylesheet" href="<?= BASE ?>/css/style.css">
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>
<div class="main-wrap">
  <header class="topbar">
    <div class="topbar-left d-flex align-center gap-12">
      <button class="sidebar-toggle" id="sidebarToggle"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg></button>
      <div><h1>Produtos</h1><span>Cadastro e gestão de produtos</span></div>
    </div>
    <div class="topbar-right">
      <span class="date-badge" id="liveClock">carregando...</span>
      <button class="btn btn-primary btn-sm" onclick="openModal('modalProd')">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Novo Produto
      </button>
    </div>
  </header>
  <main class="page-content">
    <?php if ($msg_text): ?>
    <div class="alert alert-<?= $msg_type ?>" data-auto-dismiss="4000"><?= htmlspecialchars($msg_text) ?></div>
    <?php endif; ?>

    <div class="page-header">
      <div>
        <h2>Produtos</h2>
        <p><?= count($products) ?> produto(s) encontrado(s)</p>
      </div>
      <div class="d-flex gap-8">
        <a href="<?= BASE ?>/produtos.php" class="btn btn-secondary btn-sm <?= $filter==='' ? 'btn-primary':'' ?>">Todos</a>
        <a href="<?= BASE ?>/produtos.php?filter=critico" class="btn btn-secondary btn-sm <?= $filter==='critico' ? '' : '' ?>" style="<?= $filter==='critico' ? 'background:var(--danger);color:#fff' : '' ?>">⚠ Críticos</a>
        <a href="<?= BASE ?>/produtos.php?filter=inativos" class="btn btn-secondary btn-sm" style="<?= $filter==='inativos' ? 'background:var(--text-muted);color:#fff':'' ?>">Inativos</a>
      </div>
    </div>

    <div class="card">
      <div class="card-header" style="padding-bottom:14px">
        <span class="card-title">Lista de Produtos</span>
        <div class="search-bar">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <input type="text" id="searchInput" class="form-control" placeholder="Buscar produto..." onkeyup="searchTable('searchInput','prodTable')" style="padding-left:36px">
        </div>
      </div>
      <div class="table-wrap">
        <?php if (empty($products)): ?>
          <div class="empty-state">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
            <p>Nenhum produto encontrado. <button onclick="openModal('modalProd')" style="background:none;border:none;color:var(--primary);cursor:pointer;font-weight:600">Cadastre o primeiro!</button></p>
          </div>
        <?php else: ?>
        <table id="prodTable">
          <thead>
            <tr>
              <th>Produto</th>
              <th>Categoria</th>
              <th>Unidade</th>
              <th>Estoque Atual</th>
              <th>Mínimo</th>
              <th>Último Preço</th>
              <th>Previsão de Preço</th>
              <th>Status</th>
              <th>Ações</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($products as $p): 
              $pct = $p['min_stock'] > 0 ? ($p['current_stock']/$p['min_stock']*100) : 100;
              $crit = $p['active'] && $p['current_stock'] <= $p['min_stock'];
            ?>
            <tr>
              <td style="font-weight:600"><?= htmlspecialchars($p['name']) ?></td>
              <td>
                <?php if ($p['cat_name']): ?>
                  <span class="badge" style="background:<?= $p['cat_color'] ?>22;color:<?= $p['cat_color'] ?>"><?= htmlspecialchars($p['cat_name']) ?></span>
                <?php else: ?><span class="text-muted">—</span><?php endif; ?>
              </td>
              <td>
                <span><?= htmlspecialchars($p['unit']) ?></span>
                <?php if (!empty($p['purchase_unit']) && floatval($p['conversion_factor'] ?? 1) != 1): ?>
                <br><span style="font-size:.65rem;padding:1px 6px;border-radius:8px;background:var(--primary-light);color:var(--primary);font-weight:700;display:inline-flex;align-items:center;gap:3px;margin-top:2px" title="Fator de conversão: 1 <?= htmlspecialchars($p['purchase_unit']) ?> = <?= number_format($p['conversion_factor'],4,'.','.') ?> <?= htmlspecialchars($p['unit']) ?>">
                  🔄 1 <?= htmlspecialchars($p['purchase_unit']) ?> = <?= number_format(floatval($p['conversion_factor']),2,',','.') ?> <?= htmlspecialchars($p['unit']) ?>
                </span>
                <?php endif; ?>
              </td>
              <td>
                <div class="stock-bar-wrap">
                  <div class="stock-bar">
                    <div class="stock-bar-fill" data-pct="<?= min($pct,100) ?>"></div>
                  </div>
                  <span style="font-size:.8rem;font-weight:700;<?= $crit ? 'color:var(--danger)':'' ?>"><?= $p['current_stock'] ?></span>
                </div>
              </td>
              <td><?= $p['min_stock'] ?></td>
              <td>R$ <?= number_format($p['last_price'],2,',','.') ?></td>
              <td>
                <?php
                  $pd = $p['pred_dir'] ?? null;
                  $pp = $p['pred_prob'] ?? null;
                  $pc = $p['pred_conf'] ?? null;
                  if ($pd): ?>
                <a href="<?= BASE ?>/predicao.php?id=<?= $p['id'] ?>"
                   style="text-decoration:none;display:inline-flex;align-items:center;gap:5px;
                          padding:4px 10px;border-radius:20px;font-size:.72rem;font-weight:700;
                          background:<?= $pd==='alta'?'rgba(239,68,68,.1)':($pd==='baixa'?'rgba(34,197,94,.1)':'rgba(59,130,246,.1)') ?>;
                          color:<?= $pd==='alta'?'#dc2626':($pd==='baixa'?'#16a34a':'#1d4ed8') ?>;
                          border:1px solid <?= $pd==='alta'?'rgba(239,68,68,.3)':($pd==='baixa'?'rgba(34,197,94,.3)':'rgba(59,130,246,.3)') ?>"
                   title="<?= number_format($pp,1) ?>% prob. de <?= $pd ?> — Clique para detalhes">
                  <?= $pd==='alta'?'📈':($pd==='baixa'?'📉':'➡️') ?>
                  <?= number_format($pp,0) ?>%
                  <span style="opacity:.7;font-size:.65rem"><?= $pd==='alta'?'ALTA':($pd==='baixa'?'BAIXA':'ESTÁVEL') ?></span>
                </a>
                <?php else: ?>
                <a href="<?= BASE ?>/predicao.php?id=<?= $p['id'] ?>"
                   style="text-decoration:none;display:inline-flex;align-items:center;gap:5px;
                          padding:4px 10px;border-radius:20px;font-size:.72rem;font-weight:600;
                          background:var(--bg);color:var(--text-muted);border:1px solid var(--border)">
                  🔍 Analisar
                </a>
                <?php endif; ?>
              </td>
              <td>
                <?php if (!$p['active']): ?>
                  <span class="badge badge-gray">Inativo</span>
                <?php elseif ($crit): ?>
                  <span class="badge badge-danger">⚠ Crítico</span>
                <?php else: ?>
                  <span class="badge badge-success">OK</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="d-flex gap-8">
                  <a href="<?= BASE ?>/produtos.php?edit=<?= $p['id'] ?>" class="btn btn-secondary btn-sm btn-icon" title="Editar" onclick="event.preventDefault();editProd(<?= htmlspecialchars(jsonSafe($p)) ?>)">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                  </a>
                  <?php if ($p['active']): ?>
                  <button onclick="confirmDelete('<?= BASE ?>/produtos.php?del=<?= $p['id'] ?>','<?= addslashes($p['name']) ?>')" class="btn btn-danger btn-sm btn-icon" title="Desativar">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                  </button>
                  <?php else: ?>
                  <a href="<?= BASE ?>/produtos.php?restore=<?= $p['id'] ?>" class="btn btn-success btn-sm btn-icon" title="Reativar">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                  </a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>

<!-- MODAL ADD/EDIT -->
<div class="modal-overlay" id="modalProd">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title" id="modalProdTitle">Novo Produto</span>
      <button class="modal-close" onclick="closeModal('modalProd')"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
    </div>
    <form method="POST">
        <?= csrfField() ?>
      <div class="modal-body">
        <input type="hidden" name="id" id="prodId" value="0">
        <div class="form-row cols-2">
          <div class="form-group" style="grid-column:1/-1">
            <label class="form-label">Nome do Produto *</label>
            <input type="text" name="name" id="prodName" class="form-control" placeholder="Ex: Arroz Branco 5kg" required>
          </div>
          <div class="form-group">
            <label class="form-label">Categoria</label>
            <select name="category_id" id="prodCat" class="form-control">
              <option value="">Sem categoria</option>
              <?php foreach ($categories as $c): ?>
              <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Unidade</label>
            <select name="unit" id="prodUnit" class="form-control">
              <option value="un">Unidade (un)</option>
              <option value="kg">Quilograma (kg)</option>
              <option value="g">Grama (g)</option>
              <option value="L">Litro (L)</option>
              <option value="ml">Mililitro (ml)</option>
              <option value="cx">Caixa (cx)</option>
              <option value="pct">Pacote (pct)</option>
              <option value="frd">Fardo (frd)</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Estoque Atual</label>
            <input type="number" name="current_stock" id="prodCurStk" class="form-control" value="0" min="0">
          </div>
          <div class="form-group">
            <label class="form-label">Estoque Mínimo</label>
            <input type="number" name="min_stock" id="prodMinStk" class="form-control" value="0" min="0">
          </div>
          <div class="form-group" style="grid-column:1/-1">
            <label class="form-label">Último Preço (R$)</label>
            <input type="number" name="last_price" id="prodPrice" class="form-control" value="0.00" step="0.01" min="0">
          </div>
          <div class="form-group" style="grid-column:1/-1">
            <label class="form-label">Observações</label>
            <textarea name="notes" id="prodNotes" class="form-control" placeholder="Notas sobre o produto..."></textarea>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('modalProd')">Cancelar</button>
        <button type="submit" class="btn btn-primary">Salvar Produto</button>
      </div>
    </form>
  </div>
</div>

<div id="toastWrap" class="toast-wrap"></div>
<script src="<?= BASE ?>/js/main.js"></script>
<script>
function editProd(p) {
  document.getElementById('modalProdTitle').textContent = 'Editar Produto';
  document.getElementById('prodId').value      = p.id;
  document.getElementById('prodName').value    = p.name;
  document.getElementById('prodCat').value     = p.category_id || '';
  document.getElementById('prodUnit').value    = p.unit || 'un';
  document.getElementById('prodCurStk').value  = p.current_stock || 0;
  document.getElementById('prodMinStk').value  = p.min_stock || 0;
  document.getElementById('prodPrice').value   = p.last_price || 0;
  document.getElementById('prodNotes').value   = p.notes || '';
  // Conversão — tolerante a colunas ainda não existentes no banco
  const puEl   = document.getElementById('prodPurchaseUnit');
  const convEl = document.getElementById('prodConvFactor');
  const refEl  = document.getElementById('prodUnitRef');
  if (puEl)   puEl.value   = p.purchase_unit || '';
  if (convEl) convEl.value = p.conversion_factor || 1;
  if (refEl)  refEl.value  = p.unit || 'un';
  if (typeof updateConvPreview === 'function') updateConvPreview();
  openModal('modalProd');
}
<?php if ($edit): ?>
editProd(<?= jsonSafe($edit) ?>);
<?php endif; ?>

function syncUnitRef() {
  // Sincroniza a unidade de referência com o select de estoque
  document.getElementById('prodUnit').value = document.getElementById('prodUnitRef').value;
  updateConvPreview();
}

function updateConvPreview() {
  const pu   = document.getElementById('prodPurchaseUnit').value.trim();
  const conv = parseFloat(document.getElementById('prodConvFactor').value) || 1;
  const unit = document.getElementById('prodUnit').value || 'un';
  const prev = document.getElementById('convPreview');
  if (prev) {
    if (pu && conv !== 1) {
      prev.innerHTML = `→ <strong>1 ${pu} = ${conv} ${unit}</strong>`;
      prev.style.color = 'var(--primary)';
    } else if (pu) {
      prev.innerHTML = `→ <strong>1 ${pu} = 1 ${unit}</strong>`;
      prev.style.color = 'var(--text-muted)';
    } else {
      prev.textContent = '(sem conversão)';
      prev.style.color = 'var(--text-muted)';
    }
  }
}

// Atualiza preview ao digitar
document.getElementById('prodPurchaseUnit')?.addEventListener('input', updateConvPreview);
document.getElementById('prodConvFactor')?.addEventListener('input', updateConvPreview);
</script>
</body>
</html>
