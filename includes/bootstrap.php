<?php
/*
 * Ficheiro carregado no início de todas as páginas:
 * sessão, ligação à base de dados e funções auxiliares.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/../Ligar_BaseDados.php';

if (!MODO_DEBUG) {
    ini_set('display_errors', '0');
}

/* ---------- Saída segura ---------- */

// Escapa texto para HTML (evita XSS)
function e($texto)
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

// Acrescenta a data de modificação ao link de um CSS/JS para o browser
// descarregar sempre a versão mais recente depois de uma alteração
function asset($caminho, $pastaBase = null)
{
    $pastaBase = $pastaBase ?? dirname(__DIR__);
    $ficheiro = $pastaBase . '/' . $caminho;
    return is_file($ficheiro) ? $caminho . '?v=' . filemtime($ficheiro) : $caminho;
}

function redirecionar($url)
{
    header('Location: ' . $url);
    exit();
}

/* ---------- Sessão / permissões ---------- */

function esta_logado()
{
    return isset($_SESSION['user_id']);
}

function e_admin()
{
    return isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === 'admin';
}

function exigir_login()
{
    if (!esta_logado()) {
        flash('erro', 'Tem de fazer login para aceder a essa página.');
        redirecionar('Login.php');
    }
}

// Usado nas páginas da pasta admin/
function exigir_admin()
{
    if (!e_admin()) {
        flash('erro', 'Acesso reservado ao administrador.');
        redirecionar(esta_logado() ? '../Homepage.php' : '../Login.php');
    }
}

/* ---------- Mensagens (alertas) entre páginas ---------- */

function flash($tipo, $mensagem)
{
    $_SESSION['flash'] = ['tipo' => $tipo, 'mensagem' => $mensagem];
}

function obter_flash()
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Proteção CSRF nos formulários ---------- */

function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_campo()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verificar()
{
    $enviado = $_POST['csrf_token'] ?? '';
    if (!is_string($enviado) || !hash_equals(csrf_token(), $enviado)) {
        http_response_code(400);
        exit('Pedido inválido (sessão expirada). Volte atrás e recarregue a página.');
    }
}

function e_post()
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/* ---------- Validações ---------- */

function telefone_valido($telefone)
{
    return (bool) preg_match('/^\d{9}$/', $telefone);
}

// Horas disponíveis para reservas (10:00 às 19:00)
function horas_disponiveis()
{
    $horas = [];
    for ($h = 10; $h <= 19; $h++) {
        $horas[] = sprintf('%02d:00', $h);
    }
    return $horas;
}
