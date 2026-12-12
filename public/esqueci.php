<?php
require_once __DIR__ . '/../lib/layout.php';
start_session();
if (user()) { header('Location: /'); exit; }
$err = ''; $newCode = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $un = trim($_POST['username'] ?? ''); $code = $_POST['code'] ?? ''; $pw = $_POST['password'] ?? '';
    $s = db()->prepare('SELECT * FROM users WHERE username=?'); $s->execute([$un]);
    $row = $s->fetch();
    if (strlen($pw) < 4) $err = 'A nova senha precisa ter ao menos 4 caracteres.';
    elseif (!$row || !check_recovery($row, $code)) { usleep(400000); $err = 'Usuário ou código inválido.'; }
    else {
        db()->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($pw, PASSWORD_DEFAULT), $row['id']]);
        $newCode = new_recovery((int)$row['id']); // o código usado é descartado
    }
}
auth_start('Recuperar senha', 'Recuperar senha', 'Informe seu usuário, o código de recuperação e a nova senha.');
if ($newCode): ?>
      <div class="msg">Senha alterada. Seu código anterior foi substituído por este, anote:</div>
      <div class="code"><?= h($newCode) ?></div>
      <a class="btn block" style="margin-top:16px" href="/login.php?ok=1">Ir para o login</a>
<?php else: ?>
      <?php if ($err): ?><div class="msg err"><?= h($err) ?></div><?php endif; ?>
      <form method="post" class="form">
        <label>Usuário<input name="username" autocomplete="username" required autofocus></label>
        <label>Código de recuperação<input name="code" placeholder="XXXX-XXXX-XXXX" autocomplete="off" required></label>
        <label>Nova senha<input name="password" type="password" autocomplete="new-password" required></label>
        <button class="btn block">Redefinir senha</button>
      </form>
      <p class="small muted" style="margin-top:14px">Sem o código? Peça ao administrador em Usuários, ou rode <code>php bin/reset-senha.php usuario nova_senha</code> no servidor.</p>
      <p class="small"><a href="/login.php">Voltar ao login</a></p>
<?php endif; auth_end();
