<?php
require_once __DIR__ . '/core.php';

function icon(string $n): string {
    $p = [
        'bell'    => '<path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/>',
        'refresh' => '<path d="M21 12a9 9 0 1 1-3-6.7"/><path d="M21 4v5h-5"/>',
        'install' => '<path d="M12 4v11m0 0-4-4m4 4 4-4"/><path d="M5 20h14"/>',
    ][$n] ?? '';
    return '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">' . $p . '</svg>';
}

function page_head(string $title, bool $nav = true, bool $bare = false): void {
    $GLOBALS['bare'] = $bare;
    $u = user();
    $cur = basename($_SERVER['SCRIPT_NAME']);
    $on = fn($f) => $cur === $f ? ' class="on"' : '';
    ?><!DOCTYPE html>
<html lang="pt-BR"><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0b5ed7">
<title><?= h($title) ?> · Radar de Impedimentos</title>
<link rel="manifest" href="/manifest.json">
<link rel="icon" href="/assets/icon.svg">
<link rel="apple-touch-icon" href="/assets/icon.svg">
<link rel="stylesheet" href="/assets/style.css">
</head><body>
<?php if ($nav): ?>
<header class="top"><div class="wrap bar">
  <a class="brand" href="/"><img src="/assets/icon.svg" alt="">Radar de Impedimentos</a>
  <?php if ($u): ?>
  <nav>
    <a href="/"<?= $on('index.php') ?>>Jogos</a>
    <?php if ($u['role'] === 'admin'): ?><a href="/usuarios.php"<?= $on('usuarios.php') ?>>Usuários</a><a href="/settings.php"<?= $on('settings.php') ?>>Configurações</a><?php endif; ?>
    <a href="/logout.php">Sair</a>
  </nav>
  <?php endif; ?>
</div></header>
<?php endif; ?>
<?php if (!$bare): ?><main class="wrap"><?php endif; ?>
<?php }

function auth_start(string $title, string $h1, string $sub): void {
    page_head($title, false, true); ?>
<div class="auth">
  <aside class="auth-side">
    <a class="brand" href="/"><img src="/assets/icon.svg" alt="">Radar de Impedimentos</a>
    <div>
      <h2>Quais times fazem o adversário cair no impedimento.</h2>
      <p>Média de impedimentos provocados por time nos últimos jogos, com a agenda de hoje e de amanhã.</p>
      <p>Premier League, La Liga, Serie A, Bundesliga, Ligue 1, Brasileirão e MLS.</p>
    </div>
    <small>Copque Solutions IA</small>
  </aside>
  <section class="auth-main">
    <div class="auth-box">
      <h1><?= h($h1) ?></h1>
      <p><?= h($sub) ?></p>
<?php }

function auth_end(): void { ?>
      <p class="small" style="margin-top:18px"><a href="/privacidade.php">Privacidade, termos e cookies</a></p>
    </div>
  </section>
</div>
<?php page_foot(false); }

function page_foot(bool $footer = true): void { ?>
<?php if (empty($GLOBALS['bare'])): ?></main><?php endif; ?>
<?php if ($footer): ?>
<footer class="foot"><div class="wrap">
  <span>© <?= date('Y') ?> Copque Solutions IA</span>
  <a href="/privacidade.php">Privacidade, termos e cookies</a>
</div></footer>
<?php endif; ?>
<div id="cookie" class="cookie" hidden>
  <p>Usamos só cookie de sessão (para manter o login) e armazenamento local (preferências e alertas já exibidos). <a href="/privacidade.php">Saiba mais</a>.</p>
  <button id="cookie-ok" class="btn sec">Ok</button>
</div>
<script src="/assets/app.js"></script>
</body></html>
<?php }
