<?php
// Núcleo leve: banco SQLite, sessão, helpers e estatísticas.
date_default_timezone_set('America/Sao_Paulo');
const ROOT = __DIR__ . '/..';

const LEAGUES = [
    39  => ['Premier League', 'Inglaterra', 'eu'],
    140 => ['La Liga', 'Espanha', 'eu'],
    135 => ['Serie A', 'Itália', 'eu'],
    78  => ['Bundesliga', 'Alemanha', 'eu'],
    61  => ['Ligue 1', 'França', 'eu'],
    71  => ['Brasileirão Série A', 'Brasil', 'yr'],
    253 => ['MLS', 'Estados Unidos', 'yr'],
];

function db(): PDO {
    static $p;
    if ($p) return $p;
    if (!is_dir(ROOT . '/data')) mkdir(ROOT . '/data', 0777, true);
    $p = new PDO('sqlite:' . ROOT . '/data/app.db');
    $p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $p->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $p->exec("CREATE TABLE IF NOT EXISTS users(id INTEGER PRIMARY KEY, username TEXT UNIQUE, password TEXT, role TEXT DEFAULT 'user', created_at TEXT);
    CREATE TABLE IF NOT EXISTS settings(k TEXT PRIMARY KEY, v TEXT);
    CREATE TABLE IF NOT EXISTS fixtures(
        id INTEGER PRIMARY KEY, league_id INTEGER, ts INTEGER, day TEXT, status TEXT,
        home_id INTEGER, home TEXT, home_logo TEXT, away_id INTEGER, away TEXT, away_logo TEXT,
        home_goals INTEGER, away_goals INTEGER, home_off INTEGER, away_off INTEGER, stats_done INTEGER DEFAULT 0);
    CREATE INDEX IF NOT EXISTS fx_day ON fixtures(day);
    CREATE INDEX IF NOT EXISTS fx_ts ON fixtures(ts);");
    $cols = array_column($p->query('PRAGMA table_info(users)')->fetchAll(), 'name');
    if (!in_array('recovery', $cols, true)) $p->exec('ALTER TABLE users ADD COLUMN recovery TEXT');
    if (!in_array('email', $cols, true)) $p->exec('ALTER TABLE users ADD COLUMN email TEXT');
    return $p;
}

function setting(string $k, $default = '') {
    $s = db()->prepare('SELECT v FROM settings WHERE k=?'); $s->execute([$k]);
    $v = $s->fetchColumn();
    return $v === false ? $default : $v;
}
function set_setting(string $k, $v): void {
    db()->prepare('INSERT INTO settings(k,v) VALUES(?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v')->execute([$k, (string)$v]);
}

// ---------- sessão / auth (segurança simples, de propósito) ----------
function start_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['lifetime' => 60 * 60 * 24 * 30, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }
}
function user(): ?array { start_session(); return $_SESSION['u'] ?? null; }
function require_login(bool $admin = false): array {
    $u = user();
    if (!$u) { header('Location: /login.php'); exit; }
    if ($admin && $u['role'] !== 'admin') { http_response_code(403); exit('Acesso restrito ao administrador.'); }
    return $u;
}
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/** Gera um novo código de recuperação (mostrado uma única vez; guardamos só o hash). */
function new_recovery(int $uid): string {
    $code = strtoupper(implode('-', str_split(bin2hex(random_bytes(6)), 4)));
    db()->prepare('UPDATE users SET recovery=? WHERE id=?')->execute([password_hash($code, PASSWORD_DEFAULT), $uid]);
    return $code;
}
function norm_code(string $c): string { return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $c)); }
function check_recovery(array $row, string $code): bool {
    if (empty($row['recovery'])) return false;
    $n = norm_code($code);
    $fmt = implode('-', str_split($n, 4));
    return password_verify($fmt, $row['recovery']);
}

function google_redirect(): string {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/google_callback.php';
}
function google_enabled(): bool { return setting('google_id') !== '' && setting('google_secret') !== ''; }

// ---------- estatísticas ----------
function season_for(int $leagueId): int {
    $y = (int)date('Y'); $m = (int)date('n');
    return LEAGUES[$leagueId][2] === 'eu' ? ($m >= 7 ? $y : $y - 1) : $y;
}

/** Média de impedimentos que cada time PROVOCA no adversário (últimos N jogos com estatística). */
function team_table(?int $n = null): array {
    $n = $n ?? (int)setting('last_games', 8);
    $rows = db()->query('SELECT * FROM fixtures WHERE stats_done=1 ORDER BY ts DESC')->fetchAll();
    $t = [];
    foreach ($rows as $r) {
        foreach ([['home', 'away'], ['away', 'home']] as [$me, $op]) {
            $id = $r[$me . '_id'];
            if (!isset($t[$id])) $t[$id] = ['id' => $id, 'name' => $r[$me], 'logo' => $r[$me . '_logo'], 'league' => $r['league_id'], 'games' => 0, 'caused' => 0, 'own' => 0];
            if ($t[$id]['games'] >= $n) continue;
            $t[$id]['games']++;
            $t[$id]['caused'] += (int)$r[$op . '_off'];
            $t[$id]['own'] += (int)$r[$me . '_off'];
        }
    }
    foreach ($t as &$x) {
        $x['avg'] = round($x['caused'] / $x['games'], 2);
        $x['own_avg'] = round($x['own'] / $x['games'], 2);
    }
    return $t;
}

function matches_for(string $day, ?int $league = null): array {
    $t = team_table();
    $q = 'SELECT * FROM fixtures WHERE day=?' . ($league ? ' AND league_id=' . (int)$league : '') . ' ORDER BY ts';
    $s = db()->prepare($q); $s->execute([$day]);
    $out = [];
    foreach ($s->fetchAll() as $f) {
        if (!isset(LEAGUES[$f['league_id']])) continue;
        $f['h'] = $t[$f['home_id']] ?? null;
        $f['a'] = $t[$f['away_id']] ?? null;
        $f['proj'] = ($f['h'] && $f['a']) ? round($f['h']['avg'] + $f['a']['avg'], 1) : null;
        $out[] = $f;
    }
    return $out;
}

function alerts(): array {
    $thr = (float)setting('threshold', 3.0);
    $out = [];
    foreach ([date('Y-m-d'), date('Y-m-d', strtotime('+1 day'))] as $d) {
        foreach (matches_for($d) as $f) {
            if ($f['ts'] < time() || !in_array($f['status'], ['NS', 'TBD'], true)) continue;
            foreach (['h' => 'home', 'a' => 'away'] as $k => $side) {
                $tm = $f[$k];
                if ($tm && $tm['avg'] >= $thr) {
                    $when = ($d === date('Y-m-d') ? 'Hoje' : 'Amanhã') . ' ' . date('H:i', $f['ts']);
                    $out[] = [
                        'key' => $f['id'] . '-' . $side,
                        'title' => "{$f[$side]} provoca {$tm['avg']} impedimentos por jogo",
                        'body' => "$when · {$f['home']} x {$f['away']} · " . LEAGUES[$f['league_id']][0],
                    ];
                }
            }
        }
    }
    return $out;
}
