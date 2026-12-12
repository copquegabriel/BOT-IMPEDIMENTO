<?php
require_once __DIR__ . '/../lib/layout.php';
$u = require_login();
$tab = in_array($_GET['tab'] ?? '', ['amanha', 'ranking'], true) ? $_GET['tab'] : 'hoje';
$lg = (int)($_GET['liga'] ?? 0) ?: null;
$thr = (float)setting('threshold', 3.0);
$demo = trim((string)setting('api_key')) === '';
$empty = (int)db()->query('SELECT COUNT(*) FROM fixtures')->fetchColumn() === 0;
$last = (int)setting('last_sync', 0);
$admin = $u['role'] === 'admin';
$q = $lg ? "&liga=$lg" : '';

function fmt(float $v): string { return number_format($v, 1, ',', ''); }
function side(string $name, ?string $logo, ?array $st, float $thr): string {
    $img = $logo ? '<img src="' . h($logo) . '" alt="" loading="lazy">' : '<span class="nologo"></span>';
    $v = $st ? '<span class="v' . ($st['avg'] >= $thr ? ' hot' : '') . '" title="Média nos últimos ' . $st['games'] . ' jogos">' . fmt($st['avg']) . '</span>' : '<span class="v">–</span>';
    return '<div class="r">' . $img . '<span class="n">' . h($name) . '</span>' . $v . '</div>';
}

// dados do dia
$day = $tab === 'amanha' ? date('Y-m-d', strtotime('+1 day')) : date('Y-m-d');
$groups = []; $hits = 0; $total = 0;
if ($tab !== 'ranking' && !$empty) {
    foreach (matches_for($day, $lg) as $m) {
        $m['hit'] = $m['proj'] !== null && ($m['h']['avg'] >= $thr || $m['a']['avg'] >= $thr);
        $groups[$m['league_id']][] = $m; $total++; $hits += $m['hit'];
    }
}

page_head('Jogos');
?>
<div class="ph">
  <h1>Jogos</h1>
  <p><?= $last ? 'Dados atualizados em ' . date('d/m \à\s H:i', $last) : 'Sem dados carregados' ?><?= $demo && !$empty ? ' · <b>dados de demonstração</b>' : '' ?></p>
</div>

<div class="tabs">
  <a class="<?= $tab === 'hoje' ? 'on' : '' ?>" href="?tab=hoje<?= $q ?>">Hoje<span><?= date('d/m') ?></span></a>
  <a class="<?= $tab === 'amanha' ? 'on' : '' ?>" href="?tab=amanha<?= $q ?>">Amanhã<span><?= date('d/m', strtotime('+1 day')) ?></span></a>
  <a class="<?= $tab === 'ranking' ? 'on' : '' ?>" href="?tab=ranking">Ranking</a>
</div>

<div class="tools">
  <?php if ($tab !== 'ranking'): ?>
  <form method="get"><input type="hidden" name="tab" value="<?= h($tab) ?>">
    <select name="liga" onchange="this.form.submit()" aria-label="Liga">
      <option value="">Todas as ligas</option>
      <?php foreach (LEAGUES as $id => $L): ?><option value="<?= $id ?>" <?= $lg === $id ? 'selected' : '' ?>><?= h($L[0]) ?></option><?php endforeach; ?>
    </select>
  </form>
  <?php endif; ?>
  <span class="sp"></span>
  <button id="notif" class="btn sec" type="button"><?= icon('bell') ?><span class="lbl">Ativar alertas</span></button>
  <button id="install" class="btn sec" type="button" hidden><?= icon('install') ?><span class="lbl">Instalar app</span></button>
  <?php if ($admin): ?><button id="sync" class="btn" type="button"><?= icon('refresh') ?><span class="lbl">Atualizar dados</span></button><?php endif; ?>
</div>
<pre id="synclog" class="log" hidden></pre>

<?php if ($empty): ?>
  <p class="empty">Ainda não há dados. <?= $admin ? 'Use “Atualizar dados” para carregar (sem chave da API, o sistema carrega dados de demonstração).' : 'Peça ao administrador para atualizar.' ?></p>

<?php elseif ($tab === 'ranking'):
    $t = array_filter(team_table(), fn($x) => $x['games'] >= 3);
    uasort($t, fn($a, $b) => $b['avg'] <=> $a['avg']);
    $t = array_slice($t, 0, 40); $max = max(array_column($t, 'avg') ?: [1]); ?>
  <p class="muted small" style="margin:0">Média de impedimentos provocados no adversário, últimos <?= (int)setting('last_games', 8) ?> jogos de cada time.</p>
  <div class="tbl"><table>
    <tr><th>#</th><th>Time</th><th>Liga</th><th>Provoca</th><th class="r">Comete</th><th class="r">Jogos</th></tr>
    <?php $i = 0; foreach ($t as $x): $i++; ?>
      <tr><td class="muted num"><?= $i ?></td><td><?= h($x['name']) ?></td><td class="muted"><?= h(LEAGUES[$x['league']][0] ?? '') ?></td>
        <td><div class="bar-c"><span class="num" style="min-width:32px;font-weight:600"><?= fmt($x['avg']) ?></span><i style="width:<?= round($x['avg'] / $max * 90) ?>px"></i></div></td>
        <td class="r"><?= fmt($x['own_avg']) ?></td><td class="r"><?= $x['games'] ?></td></tr>
    <?php endforeach; ?>
  </table></div>

<?php elseif (!$groups): ?>
  <p class="empty">Nenhum jogo das ligas acompanhadas neste dia.</p>

<?php else: ?>
  <p class="muted small" style="margin:0"><?= $total ?> jogo<?= $total > 1 ? 's' : '' ?><?= $hits ? ' · ' . $hits . ' com time acima de ' . fmt($thr) . ' por jogo' : '' ?></p>
  <?php foreach ($groups as $lid => $ms): ?>
  <section class="lg">
    <div class="lg-h"><span><b><?= h(LEAGUES[$lid][0]) ?></b><?= h(LEAGUES[$lid][1]) ?></span><span>provoca / jogo</span></div>
    <?php foreach ($ms as $m): ?>
    <div class="row<?= $m['hit'] ? ' hit' : '' ?>">
      <div class="t"><?= date('H:i', $m['ts']) ?><?php if (!in_array($m['status'], ['NS', 'TBD'], true)): ?><i><?= h($m['status']) ?></i><?php endif; ?></div>
      <div class="tm"><?= side($m['home'], $m['home_logo'], $m['h'], $thr) ?><?= side($m['away'], $m['away_logo'], $m['a'], $thr) ?></div>
      <div class="p"><?php if ($m['proj'] !== null): ?><b><?= fmt($m['proj']) ?></b><span>projeção</span><?php else: ?><span>sem dados</span><?php endif; ?></div>
    </div>
    <?php endforeach; ?>
  </section>
  <?php endforeach; ?>
  <p class="note">Número em azul: time que provoca <?= fmt($thr) ?> ou mais impedimentos por jogo. A projeção soma as duas médias. Fonte: API-Football.</p>
<?php endif; ?>
<?php page_foot();
