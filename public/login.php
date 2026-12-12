<?php
require_once __DIR__ . '/../lib/layout.php';
start_session();
$first = (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0;
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $un = trim($_POST['username'] ?? ''); $pw = $_POST['password'] ?? '';
    if ($first) {
        if ($un === '' || strlen($pw) < 4) $err = 'Informe usuário e senha (mín. 4 caracteres).';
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
page_head('Entrar', false);
?>
<div class="login">
  <img src="/assets/icon.svg" width="72" alt="">
  <h1>Radar de Impedimentos</h1>
  <p class="muted"><?= $first ? 'Primeiro acesso: crie seu usuário e senha de administrador.' : 'Entre para ver os jogos de hoje e amanhã.' ?></p>
  <?php if ($err): ?><div class="alert"><?= h($err) ?></div><?php endif; ?>
  <form method="post" class="card">
    <label>Usuário<input name="username" autocomplete="username" required autofocus></label>
    <label>Senha<input name="password" type="password" autocomplete="<?= $first ? 'new-password' : 'current-password' ?>" required></label>
    <button class="btn block"><?= $first ? 'Criar acesso' : 'Entrar' ?></button>
  </form>
</div>
<?php page_foot();
