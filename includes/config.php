<?php
/*
 * Configuração do site.
 * Em local (WAMP) estes valores funcionam sem alterações.
 * Num alojamento com PHP, altere os dados da base de dados.
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
// PAP_DB_NAME permite usar outra base de dados (ex.: para gerar a demo estática)
define('DB_NAME', getenv('PAP_DB_NAME') ?: 'josefinasilvaphotography');
define('DB_PORT', 3306);

// Nome mostrado no título das páginas e no rodapé
define('SITE_NOME', 'Josefina Silva Photography');

// Mostrar erros detalhados (true só em desenvolvimento)
define('MODO_DEBUG', true);
