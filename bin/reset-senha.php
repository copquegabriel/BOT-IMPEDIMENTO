<?php
// Uso: php bin/reset-senha.php <usuario> <nova_senha>
// Para quando o administrador perde a senha e o código de recuperação.
require_once __DIR__ . '/../lib/core.php';
[$self, $un, $pw] = $argv + [null, null, null];
if (!$un || !$pw) { fwrite(STDERR, "Uso: php bin/reset-senha.php <usuario> <nova_senha>\n"); exit(1); }
$s = db()->prepare('SELECT id FROM users WHERE username=?'); $s->execute([$un]);
$id = $s->fetchColumn();
if (!$id) { fwrite(STDERR, "Usuário não encontrado.\n"); exit(1); }
db()->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
echo "Senha alterada. Novo código de recuperação: ", new_recovery((int)$id), PHP_EOL;
