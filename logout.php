<?php
require_once __DIR__ . '/includes/bootstrap.php';

$_SESSION = [];
session_regenerate_id(true);
flash('sucesso', 'Sessão terminada. Até breve!');
redirecionar('Homepage.php');
