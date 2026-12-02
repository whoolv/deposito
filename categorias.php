<?php
require_once __DIR__ . '/bootstrap.php';
requireLogin();

$db  = getDB();
$msg = '';

if (isset($_GET['del']) && is_numeric($_GET['del'])) {
    csrfVerify();
    $count = $db->prepare("SELECT COUNT(*) FROM products WHERE category_id=?");
    $count->execute([$_GET['del']]);
    if ($count->fetchColumn() > 0) {
        $msg = 'error:Não é possível excluir uma categoria com produtos associados.';
    } else {
        $db->prepare("DELETE FROM categories WHERE id=?")->execute([$_GET['del']]);
        $msg = 'success:Categoria excluída.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();
    $id    = intval($_POST['id'] ?? 0);
    $name  = clean($_POST['name'] ?? '', 200);
    $color = $_POST['color'] ?? '#3B82F6';
    if (!$name) {
        $msg = 'error:Nome é obrigatório.';
    } else {
        if ($id) {
            $db->prepare("UPDATE categories SET name=?,color=? WHERE id=?")->execute([$name,$color,$id]);
            $msg = 'success:Categoria atualizada.';
        } else {
            $db->prepare("INSERT INTO categories(name,color) VALUES(?,?)")->execute([$name,$color]);
            $msg = 'success:Categoria criada.';
        }
    }
}

$cats = $db->query("
    SELECT c.*, COUNT(p.id) AS prod_count
    FROM categories c LEFT JOIN products p ON p.category_id=c.id
    GROUP BY c.id ORDER BY c.name
")->fetchAll();

[$msg_type, $msg_text] = $msg ? explode(':', $msg, 2) : ['', ''];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="csrf-token" content="<?= csrfToken() ?>"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Padrões — Depósito Manager</title>
  <link rel="stylesheet" href="<?= BASE ?>/css/style.css">
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>
<div class="main-wrap">
  <header class="topbar">
    <div class="topbar-left d-flex align-center gap-12">
      <button class="sidebar-toggle" id="sidebarToggle"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg></button>
      <div><h1>Padrões</h1><span>Gerenciar categorias</span></div>
    </div>
    <div class="topbar-right">
      <span class="date-badge" id="liveClock">carregando...</span>
      <button class="btn btn-primary btn-sm" onclick="openModal('modalCat')">+ Nova Categoria</button>
    </div>
  </header>
  <main class="page-content">
    <?php if ($msg_text): ?>
    <div class="alert alert-<?= $msg_type ?>" data-auto-dismiss="4000"><?= htmlspecialchars($msg_text) ?></div>
    <?php endif; ?>

    <div class="page-header">
      <div><h2>Padrões / Categorias</h2><p><?= count($cats) ?> categorias cadastradas</p></div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px">
      <?php foreach ($cats as $c): ?>
      <div class="card" style="border-top:4px solid <?= $c['color'] ?>">
        <div class="card-body" style="padding:16px">
          <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
            <span class="color-dot" style="background:<?= $c['color'] ?>;width:14px;height:14px;border-radius:4px"></span>
            <div class="d-flex gap-8">
              <button onclick="editCat(<?= htmlspecialchars(json_encode($c)) ?>)" class="btn btn-secondary btn-sm btn-icon">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
              </button>
              <?php if ($c['prod_count'] == 0): ?>
              <button onclick="confirmDelete('<?= BASE ?>/categorias.php?del=<?= $c['id'] ?>','<?= addslashes($c['name']) ?>')" class="btn btn-danger btn-sm btn-icon">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
              </button>
              <?php endif; ?>
            </div>
          </div>
          <div style="font-weight:700;font-size:.95rem"><?= htmlspecialchars($c['name']) ?></div>
          <div style="font-size:.78rem;color:var(--text-muted);margin-top:4px"><?= $c['prod_count'] ?> produto(s)</div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </main>
</div>

<div class="modal-overlay" id="modalCat">
  <div class="modal" style="max-width:380px">
    <div class="modal-header">
      <span class="modal-title" id="catModalTitle">Nova Categoria</span>
      <button class="modal-close" onclick="closeModal('modalCat')"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
    </div>
    <form method="POST">
        <?= csrfField() ?>
      <div class="modal-body">
        <input type="hidden" name="id" id="catId" value="0">
        <div class="form-group">
          <label class="form-label">Nome *</label>
          <input type="text" name="name" id="catName" class="form-control" placeholder="Ex: Alimentos Secos" required>
        </div>
        <div class="form-group">
          <label class="form-label">Cor</label>
          <div style="display:flex;gap:10px;align-items:center">
            <input type="color" name="color" id="catColor" value="#3B82F6" style="width:48px;height:38px;border:1px solid var(--border);border-radius:8px;cursor:pointer;padding:2px">
            <span style="font-size:.82rem;color:var(--text-muted)">Escolha uma cor para identificar a categoria</span>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('modalCat')">Cancelar</button>
        <button type="submit" class="btn btn-primary">Salvar</button>
      </div>
    </form>
  </div>
</div>

<div id="toastWrap" class="toast-wrap"></div>
<script src="<?= BASE ?>/js/main.js"></script>
<script>
function editCat(c) {
  document.getElementById('catModalTitle').textContent = 'Editar Categoria';
  document.getElementById('catId').value = c.id;
  document.getElementById('catName').value = c.name;
  document.getElementById('catColor').value = c.color;
  openModal('modalCat');
}
</script>
</body>
</html>
