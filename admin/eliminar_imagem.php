<?php
/*
 * Elimina uma imagem (registo na base de dados + ficheiro, se já não for usado).
 * Só aceita pedidos POST com token CSRF.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/includes/funcoes_upload.php';
exigir_admin();

$destinos = [
    'galeria'      => 'galeria.php',
    'galeria_ver'  => '../galeria_ver.php',
    'servicos_ver' => '../Servicos_ver.php',
];
$voltar = $destinos[$_POST['voltar'] ?? ''] ?? 'galeria.php';

if (!e_post()) {
    redirecionar($voltar);
}
csrf_verificar();

$id = (int) ($_POST['id'] ?? 0);
$stmt = $con->prepare("SELECT caminho_imagem FROM galeria WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$img = $stmt->get_result()->fetch_assoc();

if ($img) {
    $stmt = $con->prepare("DELETE FROM galeria WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    apagar_ficheiro_se_orfao($con, $img['caminho_imagem']);
    flash('sucesso', 'Imagem eliminada.');
} else {
    flash('erro', 'Imagem não encontrada.');
}

redirecionar($voltar);
