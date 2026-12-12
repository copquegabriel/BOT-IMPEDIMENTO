<?php
// Coleta de dados (API-Football v3) + modo DEMO quando não há chave.
require_once __DIR__ . '/core.php';

function api_get(string $path, array $params): array {
    $key = trim((string)(getenv('APIFOOTBALL_KEY') ?: setting('api_key')));
    $ch = curl_init('https://v3.football.api-sports.io/' . $path . '?' . http_build_query($params));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_HTTPHEADER => ['x-apisports-key: ' . $key]]);
    $body = curl_exec($ch);
    if ($body === false) throw new RuntimeException('Falha de rede: ' . curl_error($ch));
    $j = json_decode($body, true);
    $k = 'calls_' . date('Ymd');
    set_setting($k, (int)setting($k, 0) + 1);
    if (!empty($j['errors'])) {
        $e = is_array($j['errors']) ? implode('; ', $j['errors']) : $j['errors'];
        throw new RuntimeException("API: $e");
    }
    return $j['response'] ?? [];
}

function upsert_fixture(array $f): void {
    $lid = $f['league']['id'];
    if (!isset(LEAGUES[$lid])) return;
    $ts = $f['fixture']['timestamp'];
    db()->prepare('INSERT INTO fixtures(id,league_id,ts,day,status,home_id,home,home_logo,away_id,away,away_logo,home_goals,away_goals)
      VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)
      ON CONFLICT(id) DO UPDATE SET ts=excluded.ts,day=excluded.day,status=excluded.status,home_goals=excluded.home_goals,away_goals=excluded.away_goals')
      ->execute([$f['fixture']['id'], $lid, $ts, date('Y-m-d', $ts), $f['fixture']['status']['short'],
        $f['teams']['home']['id'], $f['teams']['home']['name'], $f['teams']['home']['logo'],
        $f['teams']['away']['id'], $f['teams']['away']['name'], $f['teams']['away']['logo'],
        $f['goals']['home'], $f['goals']['away']]);
}

function run_sync(): array {
    $log = [];
    $demo = trim((string)(getenv('APIFOOTBALL_KEY') ?: setting('api_key'))) === '';
    if ($demo) { demo_seed(); return ['mode' => 'demo', 'log' => ['Sem chave de API: dados de DEMONSTRAÇÃO gerados.']]; }

    db()->exec('DELETE FROM fixtures WHERE id < 0'); // limpa demo
    $cap = (int)setting('daily_cap', 90);
    $used = fn() => (int)setting('calls_' . date('Ymd'), 0);
    try {
        // 1) jogos de hoje e amanhã (1 chamada por dia, todas as ligas)
        foreach ([date('Y-m-d'), date('Y-m-d', strtotime('+1 day'))] as $d) {
            $items = api_get('fixtures', ['date' => $d, 'timezone' => 'America/Sao_Paulo']);
            foreach ($items as $f) upsert_fixture($f);
            $log[] = "Jogos de $d: " . count($items) . ' no mundo todo (filtrando ligas principais).';
        }
        // 2) histórico finalizado por liga (1 chamada por liga)
        foreach (LEAGUES as $lid => $L) {
            if ($used() >= $cap) { $log[] = 'Limite diário atingido.'; break; }
            $items = api_get('fixtures', ['league' => $lid, 'season' => season_for($lid), 'status' => 'FT', 'timezone' => 'America/Sao_Paulo']);
            foreach ($items as $f) upsert_fixture($f);
            $log[] = "{$L[0]}: " . count($items) . ' jogos finalizados.';
        }
        // 3) estatísticas de impedimento dos jogos mais recentes ainda sem dados
        $pend = db()->query("SELECT id,home_id,away_id FROM fixtures WHERE status='FT' AND stats_done=0 AND id>0 ORDER BY ts DESC")->fetchAll();
        $n = 0;
        foreach ($pend as $p) {
            if ($used() >= $cap) break;
            $st = api_get('fixtures/statistics', ['fixture' => $p['id']]);
            $off = [];
            foreach ($st as $team) foreach ($team['statistics'] as $s)
                if ($s['type'] === 'Offsides') $off[$team['team']['id']] = (int)$s['value'];
            if (isset($off[$p['home_id']], $off[$p['away_id']])) {
                db()->prepare('UPDATE fixtures SET home_off=?,away_off=?,stats_done=1 WHERE id=?')->execute([$off[$p['home_id']], $off[$p['away_id']], $p['id']]);
                $n++;
            } else {
                db()->prepare('UPDATE fixtures SET stats_done=2 WHERE id=?')->execute([$p['id']]); // sem dado
            }
        }
        $log[] = "Estatísticas de impedimento baixadas: $n jogos (restam " . max(0, count($pend) - $n) . ').';
        $log[] = 'Chamadas hoje: ' . $used() . "/$cap.";
        set_setting('last_sync', time());
    } catch (Throwable $e) {
        $log[] = 'ERRO: ' . $e->getMessage();
    }
    return ['mode' => 'api', 'log' => $log];
}

/** Dados fictícios só para testar o visual e as notificações. */
function demo_seed(): void {
    $teams = [
        39 => ['Arsenal', 'Chelsea', 'Liverpool', 'Man City', 'Tottenham', 'Newcastle'],
        140 => ['Real Madrid', 'Barcelona', 'Atlético', 'Sevilla', 'Villarreal', 'Betis'],
        135 => ['Inter', 'Milan', 'Juventus', 'Napoli', 'Roma', 'Lazio'],
        78 => ['Bayern', 'Dortmund', 'Leverkusen', 'Leipzig', 'Frankfurt', 'Stuttgart'],
        61 => ['PSG', 'Marseille', 'Lyon', 'Monaco', 'Lille', 'Nice'],
        71 => ['Flamengo', 'Palmeiras', 'Corinthians', 'São Paulo', 'Grêmio', 'Atlético-MG'],
        253 => ['Inter Miami', 'LA Galaxy', 'Seattle', 'LAFC', 'Atlanta', 'NY Red Bulls'],
    ];
    $pdo = db();
    $pdo->exec('DELETE FROM fixtures WHERE id < 0');
    $id = -1; $tid = -1000;
    $ins = $pdo->prepare('INSERT INTO fixtures(id,league_id,ts,day,status,home_id,home,home_logo,away_id,away,away_logo,home_goals,away_goals,home_off,away_off,stats_done) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    foreach ($teams as $lid => $names) {
        mt_srand(crc32("demo$lid"));
        $ids = []; $bias = [];
        foreach ($names as $nm) { $ids[$nm] = $tid--; $bias[$nm] = mt_rand(15, 50) / 10; }
        for ($g = 0; $g < 18; $g++) {
            $a = $names[array_rand($names)]; do { $b = $names[array_rand($names)]; } while ($b === $a);
            $ts = time() - 86400 * (2 + $g * 3);
            // time com viés alto "provoca" mais impedimentos no adversário
            $ins->execute([$id--, $lid, $ts, date('Y-m-d', $ts), 'FT', $ids[$a], $a, null, $ids[$b], $b, null, mt_rand(0, 3), mt_rand(0, 3),
                max(0, (int)round($bias[$b] + mt_rand(-15, 15) / 10)), max(0, (int)round($bias[$a] + mt_rand(-15, 15) / 10)), 1]);
        }
        mt_srand(crc32(date('Ymd') . $lid));
        foreach ([0, 1] as $off) {
            $a = $names[array_rand($names)]; do { $b = $names[array_rand($names)]; } while ($b === $a);
            $ts = strtotime(date('Y-m-d', strtotime("+$off day")) . ' ' . [14, 16, 17, 19, 21][mt_rand(0, 4)] . ':00');
            $ins->execute([$id--, $lid, $ts, date('Y-m-d', $ts), 'NS', $ids[$a], $a, null, $ids[$b], $b, null, null, null, null, null, 0]);
        }
    }
    set_setting('last_sync', time());
}
