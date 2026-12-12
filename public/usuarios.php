<?php
require_once __DIR__ . '/../lib/layout.php';
$me = require_login(true);
$msg = ''; $code = ''; $codeFor = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['a'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    $un = trim($_POST['username'] ?? ''); $em = strtolower(trim($_POST['email'] ?? '')) ?: null; $pw = $_POST['password'] ?? ''; $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'user';
    try {
        if ($a === 'create') {
            if ($un === '' || strlen($pw) < 4) throw new Exception('Usuário e senha (mín. 4) são obrigatórios.');
            db()->prepare('INSERT INTO users(username,password,role,created_at,email) VALUES(?,?,?,?,?)')->execute([$un, password_hash($pw, PASSWORD_DEFAULT), $role, date('c'), $em]);
            $code = new_recovery((int)db()->lastInsertId()); $codeFor = $un;
            $msg = 'Usuário criado.';
        } elseif ($a === 'update') {
            if ($un === '') throw new Exception('Usuário obrigatório.');
            db()->prepare('UPDATE users SET username=?, role=?, email=? WHERE id=?')->execute([$un, $role, $em, $id]);
            if ($pw !== '') db()->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
            $msg = 'Usuário atualizado.';
        } elseif ($a === 'code') {
            $s = db()->prepare('SELECT username FROM users WHERE id=?'); $s->execute([$id]);
            if ($n = $s->fetchColumn()) { $code = new_recovery($id); $codeFor = $n; $msg = 'Novo código gerado. O anterior deixou de valer.'; }
        } elseif ($a === 'delete') {
            if ($id === (int)$me['id']) throw new Exception('Você não pode excluir a si mesmo.');
            db()->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
            $msg = 'Usuário excluído.';
        }
    } catch (PDOException $e) { $msg = 'Erro: usuário já existe.'; }
    catch (Exception $e) { $msg = 'Erro: ' . $e->getMessage(); }
}
$edit = null;
if (isset($_GET['edit'])) { $s = db()->prepare('SELECT * FROM users WHERE id=?'); $s->execute([(int)$_GET['edit']]); $edit = $s->fetch() ?: null; }
$users = db()->query('SELECT * FROM users ORDER BY id')->fetchAll();
page_head('Usuários');
?>
<div class="ph"><h1>Usuários</h1></div>
<?php if ($msg): ?><div class="msg"><?= h($msg) ?></div><?php endif; ?>
<?php if ($code): ?><div class="msg">Código de recuperação de <b><?= h($codeFor) ?></b> (aparece só agora, anote e entregue ao usuário):<div class="code"><?= h($code) ?></div></div><?php endif; ?>
<form method="post" class="form wide">
  <input type="hidden" name="a" value="<?= $edit ? 'update' : 'create' ?>">
  <input type="hidden" name="id" value="<?= $edit['id'] ?? 0 ?>">
  <label>Usuário<input name="username" value="<?= h($edit['username'] ?? '') ?>" required></label>
  <label>Senha <?= $edit ? '<small>(vazio = manter)</small>' : '' ?><input name="password" type="password" <?= $edit ? '' : 'required' ?>></label>
  <label>E-mail Google <small>(opcional)</small><input name="email" type="email" value="<?= h($edit['email'] ?? '') ?>"></label>
  <label>Perfil<select name="role"><option value="user">Usuário</option><option value="admin" <?= ($edit['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrador</option></select></label>
  <div><button class="btn"><?= $edit ? 'Salvar' : 'Adicionar' ?></button> <?php if ($edit): ?><a class="btn sec" href="/usuarios.php">Cancelar</a><?php endif; ?></div>
</form>
<div class="tbl"><table>
  <tr><th>ID</th><th>Usuário</th><th>E-mail</th><th>Perfil</th><th>Criado</th><th></th></tr>
  <?php foreach ($users as $r): ?>
  <tr><td><?= $r['id'] ?></td><td><?= h($r['username']) ?></td><td class="muted"><?= h($r['email'] ?? '') ?></td><td><?= $r['role'] === 'admin' ? 'Admin' : 'Usuário' ?></td><td><?= h(substr($r['created_at'], 0, 10)) ?></td>
    <td class="act"><a href="?edit=<?= $r['id'] ?>">Editar</a>
      <form method="post" onsubmit="return confirm('Gerar novo código? O atual deixa de valer.')"><input type="hidden" name="a" value="code"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="linkb">Novo código</button></form>
      <?php if ($r['id'] != $me['id']): ?><form method="post" onsubmit="return confirm('Excluir este usuário?')"><input type="hidden" name="a" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="link">Excluir</button></form><?php endif; ?></td></tr>
  <?php endforeach; ?>
</table></div>
<?php page_foot();
