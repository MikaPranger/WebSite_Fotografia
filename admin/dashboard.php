<?php
require_once __DIR__ . '/../includes/bootstrap.php';
exigir_admin();

$contar = fn($sql) => (int) $con->query($sql)->fetch_row()[0];

$totPendentes  = $contar("SELECT COUNT(*) FROM reservas WHERE status = 'pendente' AND ativo = 1 AND data_reserva >= CURDATE()");
$totProximas   = $contar("SELECT COUNT(*) FROM reservas WHERE status <> 'cancelada' AND ativo = 1 AND data_reserva BETWEEN CURDATE() AND CURDATE() + INTERVAL 30 DAY");
$totClientes   = $contar("SELECT COUNT(*) FROM contas_utilizador WHERE tipo = 'user' AND ativo = 1");
$totMensagens  = $contar("SELECT COUNT(*) FROM mensagens WHERE lida = 0");
$totImagens    = $contar("SELECT COUNT(*) FROM galeria");
$totServicos   = $contar("SELECT COUNT(*) FROM servicos WHERE ativo = 1");

$proximas = $con->query(
    "SELECT r.id, r.data_reserva, TIME_FORMAT(r.horas, '%H:%i') AS hora, r.status, c.nome AS cliente, s.nome AS servico
     FROM reservas r
     JOIN contas_utilizador c ON r.id_conta = c.id
     JOIN servicos s ON r.id_servico = s.id
     WHERE r.ativo = 1 AND r.status <> 'cancelada' AND r.data_reserva >= CURDATE()
     ORDER BY r.data_reserva, r.horas
     LIMIT 8"
)->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Painel';
include __DIR__ . '/includes/admin_header.php';
?>

<div class="cartoes">
    <a class="cartao<?php echo $totPendentes ? ' destaque' : ''; ?>" href="reservas.php?estado=pendente">
        <div class="numero"><?php echo $totPendentes; ?></div>
        <div class="rotulo">Reservas por confirmar</div>
    </a>
    <a class="cartao" href="reservas.php">
        <div class="numero"><?php echo $totProximas; ?></div>
        <div class="rotulo">Reservas nos próximos 30 dias</div>
    </a>
    <a class="cartao" href="utilizadores.php">
        <div class="numero"><?php echo $totClientes; ?></div>
        <div class="rotulo">Clientes ativos</div>
    </a>
    <a class="cartao<?php echo $totMensagens ? ' destaque' : ''; ?>" href="mensagens.php">
        <div class="numero"><?php echo $totMensagens; ?></div>
        <div class="rotulo">Mensagens por ler</div>
    </a>
    <a class="cartao" href="servicos.php">
        <div class="numero"><?php echo $totServicos; ?></div>
        <div class="rotulo">Serviços ativos</div>
    </a>
    <a class="cartao" href="galeria.php">
        <div class="numero"><?php echo $totImagens; ?></div>
        <div class="rotulo">Imagens</div>
    </a>
</div>

<section class="painel">
    <h2>Próximas reservas</h2>
    <div class="tabela-wrap">
        <table class="tabela">
            <tr><th>Data</th><th>Hora</th><th>Cliente</th><th>Serviço</th><th>Estado</th><th></th></tr>
            <?php if (!$proximas): ?>
                <tr><td colspan="6" class="vazio">Não há reservas marcadas.</td></tr>
            <?php endif; ?>
            <?php foreach ($proximas as $r): ?>
                <tr>
                    <td><?php echo e(date('d/m/Y', strtotime($r['data_reserva']))); ?></td>
                    <td><?php echo e($r['hora']); ?></td>
                    <td><?php echo e($r['cliente']); ?></td>
                    <td><?php echo e($r['servico']); ?></td>
                    <td><span class="etiqueta <?php echo e($r['status']); ?>"><?php echo e($r['status']); ?></span></td>
                    <td><a href="editar_reserva.php?id=<?php echo (int) $r['id']; ?>" class="btn btn-secundario btn-pequeno">Abrir</a></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</section>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
