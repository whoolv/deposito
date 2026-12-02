<?php
// ============================================================
//  DEPÓSITO MANAGER — Bootstrap
// ============================================================

// ── Localiza a raiz do projeto ───────────────────────────
$_ROOT = __DIR__;
for ($i = 0; $i < 5; $i++) {
    if (file_exists($_ROOT . '/config/database.php')) break;
    $_ROOT = dirname($_ROOT);
}
define('ROOT_DIR', $_ROOT);

// ── Se config/database.php não existe, cria um padrão e redireciona ─
if (!file_exists(ROOT_DIR . '/config/database.php')) {
    $default_cfg = ROOT_DIR . '/config/database.php';
    $config_dir  = ROOT_DIR . '/config';

    // Garante que a pasta config existe
    if (!is_dir($config_dir)) {
        @mkdir($config_dir, 0755, true);
    }

    // Cria um database.php com credenciais padrão
    $template = '<?php' . "\n"
        . "define('DB_HOST', 'localhost');\n"
        . "define('DB_USER', 'root');\n"
        . "define('DB_PASS', '');\n"
        . "define('DB_NAME', 'deposito_manager');\n"
        . "define('DB_CHARSET', 'utf8mb4');\n\n"
        . "function getDB(): PDO {\n"
        . "    static \$pdo = null;\n"
        . "    if (\$pdo === null) {\n"
        . "        \$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;\n"
        . "        \$options = [\n"
        . "            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,\n"
        . "            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,\n"
        . "            PDO::ATTR_EMULATE_PREPARES   => false,\n"
        . "        ];\n"
        . "        try {\n"
        . "            \$pdo = new PDO(\$dsn, DB_USER, DB_PASS, \$options);\n"
        . "        } catch (PDOException \$e) {\n"
        . "            die(json_encode(['error' => 'Erro de conexão: ' . \$e->getMessage()]));\n"
        . "        }\n"
        . "    }\n"
        . "    return \$pdo;\n"
        . "}\n";

    if (@file_put_contents($default_cfg, $template) !== false) {
        // Arquivo criado — redireciona para o setup
        $base = rtrim(str_replace(
            str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']),
            '',
            str_replace('\\', '/', ROOT_DIR)
        ), '/');
        header('Location: ' . $base . '/setup.php');
        exit;
    }

    // Se não conseguiu criar o arquivo (sem permissão), mostra ajuda clara
    $setup_url = str_replace(
        str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']),
        '',
        str_replace('\\', '/', ROOT_DIR)
    ) . '/setup.php';
    die('<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8">
    <title>Depósito Manager — Configuração</title>
    <style>body{font-family:system-ui;background:#0f172a;color:#f1f5f9;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
    .box{background:#1e293b;border-radius:14px;padding:40px;max-width:500px;text-align:center}
    h2{margin-bottom:12px}p{color:#94a3b8;line-height:1.6}
    code{background:#0f172a;padding:2px 8px;border-radius:4px;color:#60a5fa}
    .btn{display:inline-block;margin-top:20px;padding:12px 28px;background:#1a56db;color:#fff;border-radius:8px;text-decoration:none;font-weight:700}</style>
    </head><body><div class="box">
    <div style="font-size:2.5rem;margin-bottom:16px">⚙️</div>
    <h2>Configuração necessária</h2>
    <p>O arquivo <code>config/database.php</code> não foi encontrado e não foi possível criá-lo automaticamente.</p>
    <p style="margin-top:12px">Acesse o instalador para configurar o sistema:</p>
    <a href="' . htmlspecialchars($setup_url) . '" class="btn">Abrir Instalador →</a>
    </div></body></html>');
}

require_once ROOT_DIR . '/config/database.php';
require_once ROOT_DIR . '/config/auth.php';
