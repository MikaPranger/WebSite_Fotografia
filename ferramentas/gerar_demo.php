<?php
// Gera a versão estática (demo) do site a partir do servidor PHP temporário.
// Uso: php gerar_demo.php <pasta_do_projeto> <url_base>

$projeto = rtrim($argv[1], '/\\');
$base    = rtrim($argv[2], '/');
$saida   = $projeto . '/docs';
$cookies = sys_get_temp_dir() . '/demo_cookies_' . getmypid() . '.txt';

// página PHP => ficheiro HTML gerado
$mapa = [
    'Homepage.php'          => 'index.html',
    'index.php'             => 'index.html',
    'logout.php'            => 'index.html',
    'galeria_ver.php'       => 'galeria.html',
    'Servicos_ver.php'      => 'servicos.html',
    'Sobre.php'             => 'sobre.html',
    'Contacto.php'          => 'contacto.html',
    'Login.php'             => 'login.html',
    'Registar.php'          => 'registar.html',
    'Reservar.php'          => 'reservar.html',
    'pagina_utilizador.php' => 'minha-conta.html',
    'admin/dashboard.php'   => 'admin/index.html',
    'admin/index.php'       => 'admin/index.html',
    'admin/reservas.php'    => 'admin/reservas.html',
    'admin/utilizadores.php'=> 'admin/utilizadores.html',
    'admin/servicos.php'    => 'admin/servicos.html',
    'admin/galeria.php'     => 'admin/galeria.html',
    'admin/mensagens.php'   => 'admin/mensagens.html',
];

// páginas públicas que também são geradas com sessão de administrador (em vista-admin/)
const PAGINAS_VISTA_ADMIN = ['Homepage.php', 'index.php', 'galeria_ver.php', 'Servicos_ver.php', 'Sobre.php',
                             'Contacto.php', 'Reservar.php', 'pagina_utilizador.php'];

function pedido($url, $post = null)
{
    global $cookies;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR      => $cookies,
        CURLOPT_COOKIEFILE     => $cookies,
    ]);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $html = curl_exec($ch);
    $codigo = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($post === null && $codigo !== 200) {
        fwrite(STDERR, "ERRO $codigo em $url\n");
        exit(1);
    }
    return $html;
}

function entrar($email, $pass)
{
    global $base, $cookies;
    @unlink($cookies);
    $html = pedido("$base/Login.php");
    preg_match('/name="csrf_token" value="([^"]+)"/', $html, $m);
    pedido("$base/Login.php", ['csrf_token' => $m[1], 'email' => $email, 'password' => $pass]);
    pedido("$base/Sobre.php"); // consome a mensagem "bem-vindo"
}

function normalizar($caminho)
{
    $partes = [];
    foreach (explode('/', $caminho) as $p) {
        if ($p === '' || $p === '.') continue;
        if ($p === '..') { array_pop($partes); continue; }
        $partes[] = $p;
    }
    return implode('/', $partes);
}

function relativo($dePasta, $para)
{
    if ($dePasta === '') return $para;
    // páginas só existem na raiz ou em admin/
    return str_starts_with($para, $dePasta . '/') ? substr($para, strlen($dePasta) + 1) : '../' . $para;
}

// $vistaAdmin = página pública vista pelo administrador (guardada em vista-admin/)
function reescrever($html, $paginaSaida, $vistaAdmin = false)
{
    global $mapa;
    // as páginas da vista-admin foram obtidas a partir da raiz e usam <base href="../">,
    // por isso os caminhos delas continuam relativos à raiz
    $pasta = ($vistaAdmin || dirname($paginaSaida) === '.') ? '' : dirname($paginaSaida);
    $prefixo = $pasta === '' ? '' : '../';
    // quem está como administrador continua na vista de administrador ao navegar no site
    $paraVistaAdmin = $vistaAdmin || $pasta === 'admin';

    $html = preg_replace_callback('/\b(href|action)="([^"]*)"/', function ($m) use ($pasta, $mapa, $paraVistaAdmin) {
        [$tudo, $attr, $url] = $m;
        if ($attr === 'action') return 'action="#"';
        if ($url === '' || preg_match('#^(https?:|mailto:|tel:|\#|javascript:|data:)#i', $url)) return $tudo;
        $semQuery = strtok(html_entity_decode($url), '?#');
        if (!str_ends_with(strtolower($semQuery), '.php')) return $tudo;
        $query = parse_url(html_entity_decode($url), PHP_URL_QUERY) ?? '';
        $alvo = normalizar(($pasta ? $pasta . '/' : '') . $semQuery);
        if (!isset($mapa[$alvo]) || preg_match('/(^|&)(id|mes)=/', $query)) {
            return 'href="#demo"';
        }
        $ficheiro = $mapa[$alvo];
        if ($paraVistaAdmin && in_array($alvo, PAGINAS_VISTA_ADMIN, true)) {
            $ficheiro = 'vista-admin/' . $ficheiro;
        }
        $novo = relativo($pasta, $ficheiro);
        if ($alvo === 'Reservar.php' && preg_match('/servico=\d+/', $query, $q)) $novo .= '?' . $q[0];
        return 'href="' . htmlspecialchars($novo) . '"';
    }, $html);

    if (!str_contains($html, 'name="robots"')) {
        $html = str_replace('</head>',
            "    <meta name=\"robots\" content=\"noindex, nofollow\">\n</head>", $html);
    }
    $vista = $vistaAdmin ? 'vista-admin' : ($pasta === 'admin' ? 'backoffice' : 'visitante');
    if ($vistaAdmin) {
        $html = preg_replace('/<head>/', "<head>\n    <base href=\"../\">", $html, 1);
    }
    $html = str_replace('</body>',
        "<script src=\"{$prefixo}js/demo.js\" data-base=\"{$prefixo}\" data-vista=\"$vista\"></script>\n</body>", $html);
    return $html;
}

function guardar($paginaPhp, $html, $vistaAdmin = false)
{
    global $mapa, $saida;
    $destino = ($vistaAdmin ? 'vista-admin/' : '') . $mapa[$paginaPhp];
    $html = reescrever($html, $destino, $vistaAdmin);
    if ($destino === 'reservar.html') {
        // na demo o visitante pode experimentar o calendário como se tivesse sessão iniciada
        $html = preg_replace('#(window\.calendarioConfig = .*?;</script>)#s',
            "$1\n<script>window.calendarioConfig.logado = true;</script>", $html, 1);
        $html = str_replace('<strong>Cliente:</strong> <br>', '<strong>Cliente:</strong> Visitante (demo)<br>', $html);
    }
    @mkdir(dirname("$saida/$destino"), 0777, true);
    file_put_contents("$saida/$destino", $html);
    echo "  $paginaPhp -> $destino\n";
}

function copiarPasta($origem, $destino, $extensoes)
{
    @mkdir($destino, 0777, true);
    foreach (scandir($origem) as $f) {
        if ($f[0] === '.') continue;
        if (is_dir("$origem/$f")) { copiarPasta("$origem/$f", "$destino/$f", $extensoes); continue; }
        if (in_array(strtolower(pathinfo($f, PATHINFO_EXTENSION)), $extensoes)) copy("$origem/$f", "$destino/$f");
    }
}

function apagarPasta($p)
{
    if (!is_dir($p)) return;
    foreach (scandir($p) as $f) {
        if ($f === '.' || $f === '..') continue;
        is_dir("$p/$f") ? apagarPasta("$p/$f") : unlink("$p/$f");
    }
    rmdir($p);
}

// guarda o demo.js (não é gerado) antes de limpar
$demoJs = file_get_contents(__DIR__ . '/demo.js');
apagarPasta($saida);
mkdir($saida, 0777, true);

echo "Páginas públicas (sem sessão):\n";
@unlink($cookies);
foreach (['Homepage.php', 'galeria_ver.php', 'Servicos_ver.php', 'Sobre.php', 'Contacto.php',
          'Login.php', 'Registar.php', 'Reservar.php'] as $p) {
    guardar($p, pedido("$base/$p"));
}

echo "Área de cliente:\n";
entrar('cliente@exemplo.pt', 'Cliente123!');
guardar('pagina_utilizador.php', pedido("$base/pagina_utilizador.php"));

echo "Back-office:\n";
entrar('admin@josefinasilva.pt', 'Admin123!');
foreach (['dashboard', 'reservas', 'utilizadores', 'servicos', 'galeria', 'mensagens'] as $p) {
    guardar("admin/$p.php", pedido("$base/admin/$p.php"));
}

echo "Site público visto pelo administrador:\n";
foreach (array_diff(PAGINAS_VISTA_ADMIN, ['index.php']) as $p) {
    guardar($p, pedido("$base/$p"), true);
}
@unlink($cookies);

echo "Ficheiros estáticos...\n";
$tipos = ['css', 'js', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'svg', 'ttf', 'woff', 'woff2'];
copiarPasta("$projeto/css", "$saida/css", $tipos);
copiarPasta("$projeto/js", "$saida/js", $tipos);
copiarPasta("$projeto/imagens", "$saida/imagens", $tipos);
copiarPasta("$projeto/admin/css", "$saida/admin/css", $tipos);
copiarPasta("$projeto/admin/js", "$saida/admin/js", $tipos);
copiarPasta("$projeto/admin/imagens_galeria", "$saida/admin/imagens_galeria", $tipos);
file_put_contents("$saida/js/demo.js", $demoJs);
file_put_contents("$saida/robots.txt", "User-agent: *\nDisallow: /\n");
file_put_contents("$saida/.nojekyll", '');
file_put_contents("$saida/404.html", "<!DOCTYPE html><html lang=\"pt\"><head><meta charset=\"utf-8\"><meta name=\"robots\" content=\"noindex\"><meta http-equiv=\"refresh\" content=\"0; url=./\"><title>Página não encontrada</title></head><body><a href=\"./\">Voltar ao início</a></body></html>");
echo "Concluído: $saida\n";
