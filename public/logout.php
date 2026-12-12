<?php
require_once __DIR__ . '/../lib/core.php';
start_session();
session_destroy();
header('Location: /login.php');
