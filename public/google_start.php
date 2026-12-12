<?php
require_once __DIR__ . '/../lib/core.php';
start_session();
if (!google_enabled()) { header('Location: /login.php'); exit; }
$_SESSION['gstate'] = bin2hex(random_bytes(16));
header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
    'client_id' => setting('google_id'),
    'redirect_uri' => google_redirect(),
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'state' => $_SESSION['gstate'],
    'prompt' => 'select_account',
]));
