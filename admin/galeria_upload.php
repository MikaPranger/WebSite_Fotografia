<?php
/*
 * Recebe uploads de imagens vindos de:
 *   - admin/galeria.php     (voltar=galeria)
 *   - galeria_ver.php       (voltar=galeria_ver)
 *   - Servicos_ver.php      (voltar=servicos_ver, com servico_id)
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

// Se o ficheiro ultrapassar post_max_size, o PHP descarta o POST inteiro
if (empty($_POST) && empty($_FILES)) {
    flash('erro', 'O ficheiro é demasiado grande.');
    redirecionar('galeria.php');
}

csrf_verificar();

$titulo = mb_substr(trim($_POST['titulo'] ?? ''), 0, 100);
$servicoId = (int) ($_POST['servico_id'] ?? 0);

try {
    if ($servicoId > 0) {
        $stmt = $con->prepare("SELECT nome FROM servicos WHERE id = ?");
        $stmt->bind_param("i", $servicoId);
        $stmt->execute();
        $servico = $stmt->get_result()->fetch_assoc();
        if (!$servico) {
            throw new Exception('Serviço inválido.');
        }
        if ($titulo === '') $titulo = $servico['nome'];
    }

    $caminho = guardar_imagem_enviada($_FILES['imagem'] ?? []);

    if ($servicoId > 0) {
        $stmt = $con->prepare("INSERT INTO galeria (titulo, caminho_imagem, servico_id) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $titulo, $caminho, $servicoId);
    } else {
        // Novas imagens da galeria ficam no fim da ordem
        $ordem = (int) $con->query("SELECT COALESCE(MAX(ordem), 0) + 1 FROM galeria WHERE servico_id IS NULL")->fetch_row()[0];
        $stmt = $con->prepare("INSERT INTO galeria (titulo, caminho_imagem, ordem) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $titulo, $caminho, $ordem);
    }
    $stmt->execute();
    flash('sucesso', 'Imagem carregada com sucesso!');
} catch (Exception $ex) {
    flash('erro', $ex->getMessage());
}

redirecionar($voltar);
