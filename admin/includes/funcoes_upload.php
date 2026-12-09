<?php
/*
 * Upload seguro de imagens para admin/imagens_galeria/
 * Devolve o caminho web ("admin/imagens_galeria/xxx.jpg") ou lança Exception com a mensagem de erro.
 */
function guardar_imagem_enviada(array $ficheiro)
{
    $maxBytes = 8 * 1024 * 1024; // 8 MB
    $tiposPermitidos = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($ficheiro['error']) || is_array($ficheiro['error'])) {
        throw new Exception('Pedido de upload inválido.');
    }
    switch ($ficheiro['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            throw new Exception('Escolha uma imagem.');
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            throw new Exception('A imagem é demasiado grande.');
        default:
            throw new Exception('Erro no envio do ficheiro.');
    }
    if ($ficheiro['size'] > $maxBytes) {
        throw new Exception('A imagem não pode ter mais de 8 MB.');
    }

    // Confirma o tipo REAL do ficheiro (não confia na extensão nem no browser)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($ficheiro['tmp_name']);
    if (!isset($tiposPermitidos[$mime]) || @getimagesize($ficheiro['tmp_name']) === false) {
        throw new Exception('Formato não suportado. Use JPG, PNG ou WEBP.');
    }

    // Nome aleatório: evita nomes perigosos e ficheiros com o mesmo nome
    $nome = date('Ymd') . '_' . bin2hex(random_bytes(6)) . '.' . $tiposPermitidos[$mime];
    $pasta = dirname(__DIR__) . '/imagens_galeria';
    if (!is_dir($pasta)) {
        mkdir($pasta, 0755, true);
    }
    if (!move_uploaded_file($ficheiro['tmp_name'], $pasta . '/' . $nome)) {
        throw new Exception('Não foi possível guardar a imagem.');
    }
    return 'admin/imagens_galeria/' . $nome;
}

/*
 * Apaga o ficheiro de uma imagem, mas só se nenhuma outra linha da galeria o usar.
 */
function apagar_ficheiro_se_orfao(mysqli $con, $caminho)
{
    $stmt = $con->prepare("SELECT COUNT(*) FROM galeria WHERE caminho_imagem = ?");
    $stmt->bind_param("s", $caminho);
    $stmt->execute();
    if ($stmt->get_result()->fetch_row()[0] > 0) {
        return;
    }
    $raiz = realpath(dirname(__DIR__, 2));
    $ficheiro = realpath($raiz . '/' . $caminho);
    $pastaPermitida = realpath(dirname(__DIR__) . '/imagens_galeria');
    // Só apaga ficheiros que estejam mesmo dentro da pasta de uploads
    if ($ficheiro && $pastaPermitida && strpos($ficheiro, $pastaPermitida . DIRECTORY_SEPARATOR) === 0) {
        unlink($ficheiro);
    }
}
