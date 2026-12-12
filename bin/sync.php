<?php
// Uso: php bin/sync.php   (agende no Agendador de Tarefas do Windows ou cron)
require_once __DIR__ . '/../lib/sync.php';
$r = run_sync();
echo implode(PHP_EOL, $r['log']), PHP_EOL;
