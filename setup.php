<?php
// ============================================================
//  setup.php — Inicialização única do banco
//
//  Primeira execução (ainda não instalado):
//    - No navegador, um GET só mostra o botão (ou o formulário do
//      SETUP_TOKEN). A criação acontece no POST, ou via `php setup.php`.
//    - Se SETUP_TOKEN estiver no ambiente, a URL pública exige esse
//      token no POST. Sem a variável, o botão Instalar segue direto.
//    - Cria o banco e o admin inicial.
//    - Senha: ADMIN_PASSWORD, ou uma senha aleatória mostrada
//      uma única vez nesta resposta.
//    - Grava data/.setup_lock e passa a recusar novas execuções.
//      Um admin já existente no banco também trava a página,
//      mesmo se o arquivo de trava tiver sido apagado.
//
//  Depois de instalar, APAGUE este arquivo do servidor.
//  A trava impede reexecução; remover o arquivo é o que fecha
//  o acesso. Usuários novos ficam em admin.php.
// ============================================================

require_once __DIR__ . '/db.php';

function setup_env(string $name): string {
    $candidates = [];
    $fromGetenv = getenv($name);
    if (is_string($fromGetenv)) {
        $candidates[] = $fromGetenv;
    }
    if (isset($_SERVER[$name]) && is_string($_SERVER[$name])) {
        $candidates[] = $_SERVER[$name];
    }
    if (isset($_ENV[$name]) && is_string($_ENV[$name])) {
        $candidates[] = $_ENV[$name];
    }
    foreach ($candidates as $value) {
        if ($value !== '') {
            return $value;
        }
    }
    return '';
}

function setup_lock_path(): string {
    return DB_DIR . '/.setup_lock';
}

function setup_e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function setup_generate_password(int $length = 20): string {
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    $last = strlen($alphabet) - 1;
    $out = '';
    for ($i = 0; $i < $length; $i++) {
        $out .= $alphabet[random_int(0, $last)];
    }
    return $out;
}

function setup_request_method(): string {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    return strtoupper(is_string($method) ? $method : 'GET');
}

function setup_is_cli(): bool {
    return PHP_SAPI === 'cli';
}

/** @return 'ok'|'missing'|'invalid' */
function setup_token_status(): string {
    $expected = setup_env('SETUP_TOKEN');
    if ($expected === '') {
        return 'ok';
    }
    // `php setup.php` no servidor já enxerga o ambiente; o token existe
    // para a URL pública não instalar sozinha.
    if (setup_is_cli()) {
        return 'ok';
    }
    if (setup_request_method() !== 'POST') {
        return 'missing';
    }
    $given = $_POST['setup_token'] ?? '';
    if (!is_string($given) || $given === '') {
        return 'missing';
    }
    return hash_equals($expected, $given) ? 'ok' : 'invalid';
}

function setup_read_marker(): ?string {
    $path = setup_lock_path();
    if (!is_file($path)) {
        return null;
    }
    $raw = file_get_contents($path);
    if ($raw === false) {
        throw new RuntimeException('Não foi possível ler data/.setup_lock.');
    }
    return trim($raw);
}

function setup_user_count(): int {
    db_init();
    return (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
}

/** @param resource $fh */
function setup_mark($fh, string $username): void {
    $payload = json_encode([
        'installed_at' => date('c'),
        'admin_user'   => $username,
        'note'         => 'Instalação concluída. Remova setup.php do servidor.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

    rewind($fh);
    if (!ftruncate($fh, 0)) {
        throw new RuntimeException('Não foi possível gravar data/.setup_lock.');
    }
    if (fwrite($fh, $payload . "\n") === false || !fflush($fh)) {
        throw new RuntimeException('Não foi possível gravar data/.setup_lock.');
    }
    @chmod(setup_lock_path(), 0644);
}

function setup_protect_data_dir(): void {
    $ht = DB_DIR . '/.htaccess';
    if (is_file($ht)) {
        return;
    }
    @file_put_contents($ht, "Require all denied\nDeny from all\n");
}

/**
 * @return array{kind:string,user?:string,password?:string,from_env?:bool,mark_warning?:string,message?:string}
 */
function setup_install(): array {
    if (!is_dir(DB_DIR) && !mkdir(DB_DIR, 0755, true) && !is_dir(DB_DIR)) {
        throw new RuntimeException('Não foi possível criar a pasta data/. Crie manualmente com permissão 755.');
    }

    $fh = fopen(setup_lock_path(), 'c+');
    if ($fh === false) {
        throw new RuntimeException('Não foi possível abrir data/.setup_lock.');
    }
    if (!flock($fh, LOCK_EX)) {
        fclose($fh);
        throw new RuntimeException('Não foi possível travar data/.setup_lock.');
    }

    try {
        rewind($fh);
        $existing = stream_get_contents($fh);
        if (is_string($existing) && trim($existing) !== '') {
            return ['kind' => 'locked'];
        }

        $adminUser = setup_env('ADMIN_USER');
        if ($adminUser === '') {
            $adminUser = 'admin';
        }
        $adminName = setup_env('ADMIN_NAME');
        if ($adminName === '') {
            $adminName = 'Administrador';
        }
        $fromEnv = setup_env('ADMIN_PASSWORD') !== '';
        $adminPass = $fromEnv ? setup_env('ADMIN_PASSWORD') : setup_generate_password();

        setup_protect_data_dir();

        if (setup_user_count() > 0) {
            setup_mark($fh, $adminUser);
            return ['kind' => 'locked'];
        }

        $created = user_create($adminUser, $adminPass, $adminName);
        if (empty($created['ok'])) {
            if (setup_user_count() > 0) {
                setup_mark($fh, $adminUser);
                return ['kind' => 'locked'];
            }
            $message = is_string($created['msg'] ?? null) ? $created['msg'] : 'Falha ao criar o admin.';
            return ['kind' => 'error', 'message' => $message . ' Nada foi travado. Corrija e abra o setup de novo. A senha não foi gravada.'];
        }

        $markWarning = '';
        try {
            setup_mark($fh, $adminUser);
        } catch (Throwable $e) {
            $markWarning = $e->getMessage();
        }

        return [
            'kind'         => 'success',
            'user'         => $adminUser,
            'password'     => $adminPass,
            'from_env'     => $fromEnv,
            'mark_warning' => $markWarning,
        ];
    } finally {
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}

function setup_layout(string $body): string {
    return '<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <meta name="referrer" content="no-referrer">
  <title>Setup — NexoraAI</title>
  <style>
    body { font-family: monospace; background:#070B12; color:#F5F2EC; padding:3rem 1.5rem; }
    main { max-width:40rem; margin:0 auto; }
    h1 { font-size:20px; color:#C4973A; margin-bottom:1.5rem; }
    .ok { color:#2E8B5A; }
    .err { color:#E88080; }
    p { line-height:1.6; }
    .warn { background:rgba(192,57,43,.13); border:1px solid rgba(192,57,43,.35); padding:1rem 1.25rem; border-radius:6px; margin-top:1.5rem; color:#E88080; line-height:1.7; }
    .box { background:#10151E; border:1px solid rgba(196,151,58,.35); padding:1rem 1.25rem; border-radius:6px; margin-top:1rem; }
    label { display:block; margin-bottom:.4rem; }
    input.secret { font-family:monospace; font-size:16px; color:#F5F2EC; background:#070B12; border:1px solid rgba(245,242,236,.2); padding:.55rem .7rem; border-radius:4px; width:100%; box-sizing:border-box; }
    button { margin-top:1rem; background:#C4973A; color:#070B12; border:0; padding:.65rem 1rem; font-family:monospace; font-weight:700; cursor:pointer; }
    a { color:#C4973A; }
    code { color:#F5F2EC; }
  </style>
</head>
<body>
  <main>
    <h1>Setup — NexoraAI</h1>
    ' . $body . '
  </main>
</body>
</html>';
}

function setup_locked_html(): string {
    return '<p class="err">Instalação já concluída. Este arquivo está travado e não roda de novo.</p>
<div class="warn">
  <strong>Apague setup.php do servidor agora.</strong><br>
  A trava <code>data/.setup_lock</code> (ou um usuário já gravado no banco) recusa outra execução.
  Isso não substitui remover o arquivo: apague <code>setup.php</code> para fechar esta URL.<br><br>
  A senha inicial não é exibida outra vez. Com uma sessão de admin, redefina em <a href="admin.php">admin.php</a>.
  Se o único admin perdeu a senha, gere um hash novo
  (<code>php -r "echo password_hash(\'nova-senha\', PASSWORD_DEFAULT);"</code>)
  e atualize <code>users.password</code> direto no banco. Não rode este setup de novo.<br><br>
  Login: <a href="login.php">login.php</a>.
</div>';
}

function setup_confirm_html(): string {
    return '<p>Esta etapa cria o banco e o primeiro administrador. Roda uma vez e depois se trava.</p>
<p>Não há senha padrão. Se <strong>ADMIN_PASSWORD</strong> não estiver definida, a senha gerada aparece <strong>uma única vez</strong> na próxima tela — copie antes de atualizar.</p>
<form method="post" action="setup.php">
  <button type="submit">Instalar</button>
</form>
<p style="margin-top:1.25rem">Quando terminar, <strong>apague setup.php</strong> do servidor. A trava <code>data/.setup_lock</code> impede outra execução, mas remover o arquivo é o que fecha esta URL.</p>';
}

function setup_token_form_html(string $status): string {
    $intro = $status === 'invalid'
        ? '<p class="err">Token inválido. Nada foi criado.</p>'
        : '<p>O ambiente define <strong>SETUP_TOKEN</strong>. Informe esse token para criar o banco e o admin. Sem ele, esta página não altera nada.</p>';
    return $intro . '
<form method="post" action="setup.php" autocomplete="off">
  <div class="box">
    <label for="setup_token">SETUP_TOKEN</label>
    <input class="secret" id="setup_token" name="setup_token" type="password" required autocomplete="off">
  </div>
  <button type="submit">Instalar</button>
</form>
<p style="margin-top:1.25rem">Depois da instalação, apague <code>setup.php</code> do servidor.</p>';
}

function setup_success_html(string $user, string $password, bool $fromEnv, string $markWarning): string {
    if ($fromEnv) {
        $passBlock = '<p>A senha do admin é o valor de <strong>ADMIN_PASSWORD</strong>. Ela não é repetida aqui. Guarde o que você definiu no ambiente e troque depois do primeiro login, se quiser.</p>';
    } else {
        $passBlock = '<p>Senha inicial gerada agora. <strong>Copie antes de fechar ou atualizar esta página.</strong> Ela não fica em texto puro e não será mostrada de novo.</p>
<div class="box">
  <label for="initial-password">Senha (uma única vez)</label>
  <input class="secret" id="initial-password" type="text" readonly value="' . setup_e($password) . '" onclick="this.select()">
</div>';
    }

    $mark = $markWarning === ''
        ? ''
        : '<p class="err">O admin foi criado, mas a trava não foi gravada: ' . setup_e($markWarning) . ' Apague setup.php agora.</p>';

    return '<p class="ok">Banco criado e usuário <strong>' . setup_e($user) . '</strong> configurado.</p>'
        . $passBlock
        . $mark
        . '<div class="warn">
  <strong>Apague setup.php do servidor agora.</strong><br>
  <code>data/.setup_lock</code> impede uma nova execução, mas remover <code>setup.php</code> é o que fecha o acesso.<br>
  Entre em <a href="login.php">login.php</a>. Novos usuários ficam em <a href="admin.php">admin.php</a>.
</div>';
}

function setup_send(int $status, string $body, int $exitCode): void {
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
        header('X-Robots-Tag: noindex, nofollow');
        header('Referrer-Policy: no-referrer');
        header('X-Content-Type-Options: nosniff');
    }
    echo setup_layout($body);
    exit($exitCode);
}

try {
    $marker = setup_read_marker();
} catch (Throwable $e) {
    setup_send(500, '<p class="err">' . setup_e($e->getMessage()) . '</p>', 1);
}

if ($marker !== null && $marker !== '') {
    setup_send(403, setup_locked_html(), 2);
}

$tokenStatus = setup_token_status();
if ($tokenStatus !== 'ok') {
    $http = $tokenStatus === 'invalid' ? 403 : 200;
    setup_send($http, setup_token_form_html($tokenStatus), $tokenStatus === 'invalid' ? 3 : 0);
}

// GET no navegador não instala: um prefetch ou um monitor consumiria
// a senha de uso único e deixaria a trava fechada. O botão (POST) ou
// `php setup.php` no CLI é que disparam a criação.
if (!setup_is_cli() && setup_request_method() !== 'POST') {
    setup_send(200, setup_confirm_html(), 0);
}

try {
    $result = setup_install();
} catch (Throwable $e) {
    setup_send(500, '<p class="err">' . setup_e($e->getMessage()) . '</p>', 1);
}

if ($result['kind'] === 'locked') {
    setup_send(403, setup_locked_html(), 2);
}
if ($result['kind'] === 'error') {
    setup_send(500, '<p class="err">' . setup_e((string) ($result['message'] ?? 'Falha no setup.')) . '</p>', 1);
}

setup_send(
    200,
    setup_success_html(
        (string) $result['user'],
        (string) $result['password'],
        !empty($result['from_env']),
        (string) ($result['mark_warning'] ?? '')
    ),
    0
);
