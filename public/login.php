<?php
require_once __DIR__ . '/../lib/layout.php';
start_session();
$first = (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0;
$err = $_SESSION['login_err'] ?? ''; unset($_SESSION['login_err']);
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
      <?php if (!$first && google_enabled()): ?>
      <div class="or"><span>ou</span></div>
      <a class="btn sec block gbtn" href="/google_start.php"><svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.9 6.1C12.4 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.6 5.9c4.4-4.1 7-10.1 7-17.6z"/><path fill="#FBBC05" d="M10.5 28.7A14.5 14.5 0 0 1 9.5 24c0-1.6.3-3.2.8-4.7l-7.9-6.1A24 24 0 0 0 0 24c0 3.9.9 7.5 2.6 10.8l7.9-6.1z"/><path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.6-5.9c-2.1 1.4-4.9 2.3-8.3 2.3-6.3 0-11.6-4.1-13.5-9.8l-7.9 6.1C6.5 42.6 14.6 48 24 48z"/></svg>Entrar com Google</a>
      <?php endif; ?>
<?php auth_end();
