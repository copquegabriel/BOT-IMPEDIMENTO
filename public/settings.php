<?php
require_once __DIR__ . '/../lib/layout.php';
require_login(true);
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    set_setting('api_key', trim($_POST['api_key'] ?? ''));
    set_setting('threshold', max(0.5, (float)str_replace(',', '.', $_POST['threshold'] ?? '3')));
    set_setting('last_games', max(3, min(20, (int)($_POST['last_games'] ?? 8))));
    set_setting('daily_cap', max(10, (int)($_POST['daily_cap'] ?? 90)));
    $msg = 'Configurações salvas.';
}
page_head('Config');
?>
<div class="ph"><h1>Configurações</h1></div>
<?php if ($msg): ?><div class="msg"><?= h($msg) ?></div><?php endif; ?>
<form method="post" class="form">
  <label>Chave API-Football <small>(<a href="https://dashboard.api-football.com/register" target="_blank" rel="noopener">obter</a>) — vazio = modo demonstração</small>
    <input name="api_key" value="<?= h(setting('api_key')) ?>" placeholder="x-apisports-key"></label>
  <label>Alerta quando o time provoca ≥ (impedimentos/jogo)<input name="threshold" value="<?= h(setting('threshold', 3.0)) ?>"></label>
  <label>Jogos considerados por time<input name="last_games" type="number" value="<?= h(setting('last_games', 8)) ?>"></label>
  <label>Teto de chamadas à API por dia<input name="daily_cap" type="number" value="<?= h(setting('daily_cap', 90)) ?>"></label>
  <div><button class="btn">Salvar</button></div>
</form>
<p class="muted small">Última atualização: <?= setting('last_sync') ? date('d/m/Y H:i', (int)setting('last_sync')) : 'nunca' ?> · Chamadas hoje: <?= (int)setting('calls_' . date('Ymd'), 0) ?></p>
<?php page_foot();
