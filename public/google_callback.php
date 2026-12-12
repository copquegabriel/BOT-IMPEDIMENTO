<?php
require_once __DIR__ . '/../lib/core.php';
start_session();

function fail(string $m): never { $_SESSION['login_err'] = $m; header('Location: /login.php'); exit; }
function http_json(string $url, ?array $post = null, ?string $bearer = null): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
    if ($post) curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($post)]);
    if ($bearer) curl_setopt($ch, CURLOPT_HTTPHEADER, ["Authorization: Bearer $bearer"]);
    $r = curl_exec($ch);
    return is_string($r) ? (json_decode($r, true) ?: []) : [];
}

if (!google_enabled()) fail('Login com Google não está configurado.');
if (isset($_GET['error'])) fail('Login com Google cancelado.');
$state = $_SESSION['gstate'] ?? ''; unset($_SESSION['gstate']);
if (!$state || !hash_equals($state, $_GET['state'] ?? '') || empty($_GET['code'])) fail('Sessão de login expirada. Tente de novo.');

$tok = http_json('https://oauth2.googleapis.com/token', [
    'code' => $_GET['code'], 'client_id' => setting('google_id'), 'client_secret' => setting('google_secret'),
    'redirect_uri' => google_redirect(), 'grant_type' => 'authorization_code',
]);
if (empty($tok['access_token'])) fail('O Google recusou o login (' . ($tok['error_description'] ?? $tok['error'] ?? 'sem resposta') . ').');
$info = http_json('https://openidconnect.googleapis.com/v1/userinfo', null, $tok['access_token']);
$email = strtolower($info['email'] ?? '');
if (!$email || empty($info['email_verified'])) fail('Não foi possível confirmar o e-mail da conta Google.');

$s = db()->prepare('SELECT * FROM users WHERE lower(email)=?'); $s->execute([$email]);
$row = $s->fetch();
if (!$row) {
    if (!setting('google_open')) fail("O e-mail $email não tem acesso. Peça ao administrador para cadastrá-lo.");
    $un = $email;
    db()->prepare("INSERT INTO users(username,password,role,created_at,email) VALUES(?,?,'user',?,?)")
        ->execute([$un, password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), date('c'), $email]);
    $s->execute([$email]); $row = $s->fetch();
}
session_regenerate_id(true);
$_SESSION['u'] = ['id' => $row['id'], 'username' => $row['username'], 'role' => $row['role']];
header('Location: /');
