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
            $first = false; $newId = (int)db()->lastInsertId();
        }
    }
    if (!$err) {
        $s = db()->prepare('SELECT * FROM users WHERE username=?'); $s->execute([$un]);
        $row = $s->fetch();
        if ($row && password_verify($pw, $row['password'])) {
            session_regenerate_id(true);
            $_SESSION['u'] = ['id' => $row['id'], 'username' => $row['username'], 'role' => $row['role']];
            if (!empty($newId)) { $_SESSION['code'] = new_recovery($newId); header('Location: /codigo.php'); exit; }
            header('Location: /'); exit;
        }
        $err = 'Usuário ou senha incorretos.';
    }
}
if (user()) { header('Location: /'); exit; }
auth_start($first ? 'Primeiro acesso' : 'Entrar', $first ? 'Criar acesso' : 'Entrar', $first ? 'Primeiro acesso. Este usuário será o administrador.' : 'Use seu usuário e senha.');
?>
      <?php if ($err): ?><div class="msg err"><?= h($err) ?></div><?php endif; ?>
      <?php if (!empty($_GET['ok'])): ?><div class="msg">Senha redefinida. Entre com a nova senha.</div><?php endif; ?>
      <form method="post" class="form">
        <label>Usuário<input name="username" autocomplete="username" required autofocus></label>
        <label><span class="lrow">Senha<?php if (!$first): ?><a href="/esqueci.php">Esqueci minha senha</a><?php endif; ?></span><input name="password" type="password" autocomplete="<?= $first ? 'new-password' : 'current-password' ?>" required></label>
        <button class="btn block"><?= $first ? 'Criar e entrar' : 'Entrar' ?></button>
      </form>
<?php auth_end();
