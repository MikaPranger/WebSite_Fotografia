<?php
/*
 * Cabeçalho comum do back-office.
 * Antes do include: $pageTitle (título) e opcionalmente $extraJs (array).
 */
$pageTitle = $pageTitle ?? 'Back-Office';
$paginaAtual = basename($_SERVER['PHP_SELF']);
$extraJs = $extraJs ?? [];

$naoLidas = (int) $con->query("SELECT COUNT(*) FROM mensagens WHERE lida = 0")->fetch_row()[0];
$pendentes = (int) $con->query("SELECT COUNT(*) FROM reservas WHERE status = 'pendente' AND ativo = 1 AND data_reserva >= CURDATE()")->fetch_row()[0];

$menuAdmin = [
    'dashboard.php'    => ['📊', 'Painel', 0],
    'reservas.php'     => ['📅', 'Reservas', $pendentes],
    'utilizadores.php' => ['👤', 'Utilizadores', 0],
    'servicos.php'     => ['📷', 'Serviços', 0],
    'galeria.php'      => ['🖼️', 'Galeria', 0],
    'mensagens.php'    => ['✉️', 'Mensagens', $naoLidas],
];
// Páginas de edição ficam com o item "pai" ativo no menu
$pai = [
    'editar_reserva.php' => 'reservas.php',
    'editar_utilizador.php' => 'utilizadores.php',
    'editar_servico.php' => 'servicos.php',
][$paginaAtual] ?? $paginaAtual;
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo e($pageTitle); ?> — Back-Office</title>
    <link rel="icon" type="image/png" href="../imagens/favicon.png">
    <link rel="stylesheet" href="<?php echo e(asset('css/admin.css', dirname(__DIR__))); ?>">
    <script src="<?php echo e(asset('js/admin.js', dirname(__DIR__))); ?>" defer></script>
    <?php foreach ($extraJs as $js): ?>
        <script src="<?php echo e(asset($js, dirname(__DIR__))); ?>" defer></script>
    <?php endforeach; ?>
</head>
<body>
<div class="admin-layout">
    <aside class="admin-sidebar" id="admin-sidebar">
        <a href="dashboard.php" class="admin-marca">
            <img src="../imagens/logo_josefinasilva_transparente_branco.png" alt="<?php echo e(SITE_NOME); ?>">
            <span>Back-Office</span>
        </a>
        <nav>
            <?php foreach ($menuAdmin as $ficheiro => [$icone, $nome, $contador]): ?>
                <a href="<?php echo $ficheiro; ?>"<?php if ($pai === $ficheiro) echo ' class="ativo"'; ?>>
                    <span class="icone"><?php echo $icone; ?></span> <?php echo $nome; ?>
                    <?php if ($contador > 0): ?><span class="contador"><?php echo $contador; ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="admin-sidebar-rodape">
            <a href="../Homepage.php">← Ver o site</a>
            <a href="../logout.php">Terminar sessão</a>
        </div>
    </aside>

    <div class="admin-principal">
        <header class="admin-topo">
            <button type="button" class="admin-menu-btn" id="admin-menu-btn" aria-label="Menu">☰</button>
            <h1><?php echo e($pageTitle); ?></h1>
            <span class="admin-utilizador">👤 <?php echo e($_SESSION['user_nome']); ?></span>
        </header>
        <main class="admin-conteudo">
