<?php
require_once __DIR__ . '/../lib/layout.php';
require_login();
$code = $_SESSION['code'] ?? null;
unset($_SESSION['code']);
if (!$code) { header('Location: /'); exit; }
auth_start('Código de recuperação', 'Guarde este código', 'Ele é a única forma de recuperar o acesso se você esquecer a senha. Aparece só desta vez.');
?>
      <div class="code"><?= h($code) ?></div>
      <p class="small muted" style="margin:10px 0 18px">Anote em um lugar seguro. Se perder, o administrador gera outro em Usuários.</p>
      <a class="btn block" href="/">Já anotei, continuar</a>
<?php auth_end();
