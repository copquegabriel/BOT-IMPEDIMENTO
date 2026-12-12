<?php
require_once __DIR__ . '/../lib/layout.php';
start_session();
$first = (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0;
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $un = trim($_POST['username'] ?? ''); $pw = $_POST['password'] ?? '';
    if ($first) {
        if ($un === '' || strlen($pw) < 4) $err = 'Informe usuário e senha (mínimo de 4 caracteres).';
        else {
            db()->prepare("INSERT INTO users(username,password,role,created_at) VALUES(?,?,'admin',?)")->execute([$un, password_hash($pw, PASSWORD_DEFAULT), date('c')]);
            $first = false;
        }
    }
    if (!$err) {
        $s = db()->prepare('SELECT * FROM users WHERE username=?'); $s->execute([$un]);
        $row = $s->fetch();
        if ($row && password_verify($pw, $row['password'])) {
            session_regenerate_id(true);
            $_SESSION['u'] = ['id' => $row['id'], 'username' => $row['username'], 'role' => $row['role']];
            header('Location: /'); exit;
        }
        $err = 'Usuário ou senha incorretos.';
    }
}
if (user()) { header('Location: /'); exit; }
page_head($first ? 'Primeiro acesso' : 'Entrar', false, true);
?>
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
      <h1><?= $first ? 'Criar acesso' : 'Entrar' ?></h1>
      <p><?= $first ? 'Primeiro acesso. Este usuário será o administrador.' : 'Use seu usuário e senha.' ?></p>
      <?php if ($err): ?><div class="msg err"><?= h($err) ?></div><?php endif; ?>
      <form method="post" class="form">
        <label>Usuário<input name="username" autocomplete="username" required autofocus></label>
        <label>Senha<input name="password" type="password" autocomplete="<?= $first ? 'new-password' : 'current-password' ?>" required></label>
        <button class="btn block"><?= $first ? 'Criar e entrar' : 'Entrar' ?></button>
      </form>
      <p class="small" style="margin-top:18px"><a href="/privacidade.php">Privacidade, termos e cookies</a></p>
    </div>
  </section>
</div>
<?php page_foot(false);
