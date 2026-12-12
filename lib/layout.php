<?php
require_once __DIR__ . '/core.php';

function page_head(string $title, bool $nav = true): void {
    $u = user();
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
    <a href="/">Jogos</a>
    <?php if ($u['role'] === 'admin'): ?><a href="/usuarios.php">Usuários</a><a href="/settings.php">Config</a><?php endif; ?>
    <a href="/logout.php">Sair (<?= h($u['username']) ?>)</a>
  </nav>
  <?php endif; ?>
</div></header>
<?php endif; ?>
<main class="wrap">
<?php }

function page_foot(): void { ?>
</main>
<footer class="foot"><div class="wrap">
  <span>© <?= date('Y') ?> <strong>Copque Solutions IA</strong></span>
  <span><a href="/privacidade.php">Privacidade, Termos e Cookies</a></span>
</div></footer>
<div id="cookie" class="cookie" hidden>
  <p>Usamos apenas cookies essenciais (sessão de login) e armazenamento local (preferências e alertas). Veja a <a href="/privacidade.php">política</a>.</p>
  <button id="cookie-ok" class="btn">Entendi</button>
</div>
<script src="/assets/app.js"></script>
</body></html>
<?php }
