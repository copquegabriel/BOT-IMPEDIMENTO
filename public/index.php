<?php
require_once __DIR__ . '/../lib/layout.php';
$u = require_login();
$tab = $_GET['tab'] ?? 'hoje';
$lg = (int)($_GET['liga'] ?? 0) ?: null;
$thr = (float)setting('threshold', 3.0);
$demo = trim((string)setting('api_key')) === '';
$empty = (int)db()->query('SELECT COUNT(*) FROM fixtures')->fetchColumn() === 0;

function team_cell(string $name, ?string $logo, ?array $st, float $thr): string {
    $hot = $st && $st['avg'] >= $thr;
    $img = $logo ? '<img src="' . h($logo) . '" alt="" loading="lazy">' : '<span class="dot"></span>';
    $info = $st ? '<b class="' . ($hot ? 'hot' : '') . '">' . number_format($st['avg'], 1) . '</b> <small>provoca/jogo · ' . $st['games'] . ' jogos</small>'
                : '<small class="muted">sem dados ainda</small>';
    return "<div class='team'>$img<div><div class='nm'>" . h($name) . "</div><div>$info</div></div></div>";
}

page_head('Jogos');
?>
<div class="tabs">
  <a class="<?= $tab === 'hoje' ? 'on' : '' ?>" href="?tab=hoje<?= $lg ? "&liga=$lg" : '' ?>">Hoje <small><?= date('d/m') ?></small></a>
  <a class="<?= $tab === 'amanha' ? 'on' : '' ?>" href="?tab=amanha<?= $lg ? "&liga=$lg" : '' ?>">Amanhã <small><?= date('d/m', strtotime('+1 day')) ?></small></a>
  <a class="<?= $tab === 'ranking' ? 'on' : '' ?>" href="?tab=ranking">Ranking</a>
</div>

<div class="tools">
  <?php if ($tab !== 'ranking'): ?>
  <form method="get"><input type="hidden" name="tab" value="<?= h($tab) ?>">
    <select name="liga" onchange="this.form.submit()">
      <option value="">Todas as ligas</option>
      <?php foreach (LEAGUES as $id => $L): ?><option value="<?= $id ?>" <?= $lg === $id ? 'selected' : '' ?>><?= h($L[0]) ?> (<?= h($L[1]) ?>)</option><?php endforeach; ?>
    </select>
  </form>
  <?php endif; ?>
  <button id="notif" class="btn ghost" type="button">🔔 Ativar alertas</button>
  <button id="install" class="btn ghost" type="button" hidden>📲 Instalar app</button>
  <?php if ($u['role'] === 'admin'): ?><button id="sync" class="btn" type="button">↻ Atualizar dados</button><?php endif; ?>
</div>
<pre id="synclog" class="log" hidden></pre>

<?php if ($demo && !$empty): ?><div class="alert info">Modo DEMONSTRAÇÃO: dados fictícios. Cadastre sua chave da API em <a href="/settings.php">Config</a> para dados reais.</div><?php endif; ?>
<?php if ($empty): ?>
  <div class="card center"><p>Ainda não há dados.</p><?php if ($u['role'] === 'admin'): ?><p class="muted">Clique em <b>↻ Atualizar dados</b> (sem chave de API ele gera dados de demonstração).</p><?php endif; ?></div>
<?php elseif ($tab === 'ranking'):
    $t = team_table(); uasort($t, fn($a, $b) => $b['avg'] <=> $a['avg']);
    $t = array_filter($t, fn($x) => $x['games'] >= 3); ?>
  <p class="muted">Times que mais provocam impedimentos no adversário (média dos últimos <?= (int)setting('last_games', 8) ?> jogos).</p>
  <div class="card tbl"><table>
    <tr><th>#</th><th>Time</th><th>Liga</th><th>Provoca</th><th>Comete</th><th>Jogos</th></tr>
    <?php $i = 0; foreach (array_slice($t, 0, 40) as $x): $i++; ?>
      <tr><td><?= $i ?></td><td><?= h($x['name']) ?></td><td><?= h(LEAGUES[$x['league']][0] ?? '') ?></td>
      <td><b class="<?= $x['avg'] >= $thr ? 'hot' : '' ?>"><?= number_format($x['avg'], 2) ?></b></td><td><?= number_format($x['own_avg'], 2) ?></td><td><?= $x['games'] ?></td></tr>
    <?php endforeach; ?>
  </table></div>
<?php else:
    $day = $tab === 'amanha' ? date('Y-m-d', strtotime('+1 day')) : date('Y-m-d');
    $ms = matches_for($day, $lg);
    if (!$ms): ?><div class="card center"><p>Nenhum jogo das ligas principais neste dia.</p></div>
    <?php endif;
    $cur = null;
    foreach ($ms as $m):
        if ($cur !== $m['league_id']) { $cur = $m['league_id']; echo '<h2>' . h(LEAGUES[$cur][0]) . ' <small>' . h(LEAGUES[$cur][1]) . '</small></h2>'; }
        $hot = $m['proj'] !== null && ($m['h']['avg'] >= $thr || $m['a']['avg'] >= $thr); ?>
    <div class="card match <?= $hot ? 'alerted' : '' ?>">
      <div class="time"><?= date('H:i', $m['ts']) ?><?php if (!in_array($m['status'], ['NS', 'TBD'])): ?><small><?= h($m['status']) ?></small><?php endif; ?></div>
      <div class="teams">
        <?= team_cell($m['home'], $m['home_logo'], $m['h'], $thr) ?>
        <?= team_cell($m['away'], $m['away_logo'], $m['a'], $thr) ?>
      </div>
      <div class="proj"><?= $m['proj'] !== null ? '<b>' . number_format($m['proj'], 1) . '</b><small>impedimentos<br>projetados</small>' : '<small>—</small>' ?></div>
    </div>
<?php endforeach; endif; ?>
<p class="muted small">Destaque azul = time provoca ≥ <?= $thr ?> impedimentos/jogo (ajustável em Config). Dados: API-Football.</p>
<?php page_foot();
