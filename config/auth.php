<?php
// ============================================================
//  DEPÓSITO MANAGER — Autenticação + Segurança
// ============================================================

// ── 1. Sessão hardened ──────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');      // JS não acessa o cookie
    ini_set('session.cookie_samesite', 'Strict'); // bloqueia CSRF cross-site
    ini_set('session.use_strict_mode', '1');      // rejeita session IDs externos
    ini_set('session.gc_maxlifetime', '7200');    // 2h de inatividade
    session_start();
}

// ── 2. Fuso horário Brasil ───────────────────────────────
date_default_timezone_set('America/Sao_Paulo');

// ── 3. Headers de segurança HTTP ────────────────────────
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; "
         . "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; "
         . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://fonts.gstatic.com; "
         . "font-src 'self' https://fonts.gstatic.com; "
         . "img-src 'self' data:; "
         . "connect-src 'self';");
}

// ── 4. Base URL auto-detect ──────────────────────────────
if (!defined('BASE')) {
    $docRoot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
    $selfDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_FILENAME']));
    $relative = rtrim(str_replace($docRoot, '', $selfDir), '/');
    define('BASE', str_replace('\\', '/', $relative));
}

// ── 5. CSRF Protection ───────────────────────────────────
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

function csrfVerify(): void {
    $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
    if (!hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        die('<h2>Erro 403 — Token de segurança inválido.</h2><p>Recarregue a página e tente novamente.</p>');
    }
}

// ── 6. Login rate limiting (via sessão) ──────────────────
function checkLoginRateLimit(): bool {
    $now     = time();
    $window  = 300;  // 5 minutos
    $maxTries = 5;

    if (empty($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = [];
    }
    // Remove tentativas fora da janela
    $_SESSION['login_attempts'] = array_filter(
        $_SESSION['login_attempts'],
        fn($t) => ($now - $t) < $window
    );

    return count($_SESSION['login_attempts']) < $maxTries;
}

function recordLoginAttempt(): void {
    $_SESSION['login_attempts'][] = time();
}

function loginAttemptsLeft(): int {
    $now    = time();
    $window = 300;
    $tries  = array_filter($_SESSION['login_attempts'] ?? [], fn($t) => ($now - $t) < $window);
    return max(0, 5 - count($tries));
}

function loginBlockedUntil(): int {
    if (empty($_SESSION['login_attempts'])) return 0;
    return min($_SESSION['login_attempts']) + 300;
}

// ── 7. Auth guards ───────────────────────────────────────
function requireLogin(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . BASE . '/index.php');
        exit;
    }
    // Timeout de inatividade: 2 horas
    if (!empty($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > 7200) {
        session_unset();
        session_destroy();
        header('Location: ' . BASE . '/index.php?timeout=1');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

function requireAdmin(): void {
    requireLogin();
    if ($_SESSION['user_role'] !== 'admin') {
        header('Location: ' . BASE . '/dashboard.php');
        exit;
    }
}

// ── 8. Utilitários ───────────────────────────────────────
function isLoggedIn(): bool {
    return !empty($_SESSION['user_id']);
}

function currentUser(): array {
    return [
        'id'     => (int)($_SESSION['user_id']   ?? 0),
        'name'   => $_SESSION['user_name']  ?? '',
        'role'   => $_SESSION['user_role']  ?? 'user',
        'avatar' => $_SESSION['user_avatar'] ?? '#1a56db',
    ];
}

function activePage(string $page): string {
    return basename($_SERVER['PHP_SELF'], '.php') === $page ? 'active' : '';
}

// Sanitiza string: strip tags + limit length
function clean(string $val, int $max = 500): string {
    return mb_substr(trim(strip_tags($val)), 0, $max);
}

// json_encode seguro para uso em blocos <script>
function jsonSafe(mixed $data): string {
    return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
}
