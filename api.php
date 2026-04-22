<?php
// ============================================================
//  api.php — Proxy multi-provedor NexoraAI
//
//  Provedores suportados:
//    • Anthropic  (claude-sonnet-4-20250514)
//    • Google Gemini  (gemini-2.0-flash)
//    • OpenRouter  (qualquer modelo do catálogo)
//
//  Fluxo:
//    1. Browser envia: specialist_id + messages
//    2. Servidor carrega o system prompt do specialists.php
//    3. Tenta os provedores na ordem de API_PROVIDER_ORDER
//    4. Retorna resposta normalizada (mesmo formato para todos)
//
//  O system prompt NUNCA trafega para o browser.
// ============================================================

session_start();
require_once __DIR__ . '/config.php';

// ── CORS ─────────────────────────────────────────────────────
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, ALLOWED_ORIGINS)) {
    header("Access-Control-Allow-Origin: $origin");
}
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

// ── Autenticação ─────────────────────────────────────────────
if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => ['message' => 'Não autenticado. Faça login.']]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// ── Lê payload do browser ────────────────────────────────────
$body    = file_get_contents('php://input');
$payload = json_decode($body, true);

if (!$payload) {
    http_response_code(400);
    echo json_encode(['error' => 'JSON inválido.']);
    exit;
}

// ── Carrega system prompt (protegido no servidor) ────────────
$specialist_id = $payload['specialist_id'] ?? null;
$specialists   = require __DIR__ . '/specialists.php';

if ($specialist_id && isset($specialists[$specialist_id])) {
    $system_prompt = $specialists[$specialist_id]['system'];
} elseif (!empty($payload['system'])) {
    $system_prompt = $payload['system'];
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Especialista inválido.']);
    exit;
}

$messages = $payload['messages'] ?? [];

// ── Helpers de cURL ──────────────────────────────────────────
function do_curl(string $url, array $payload, array $headers): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 45,
    ]);
    $response  = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_err  = curl_error($ch);
    curl_close($ch);
    return [$response, $http_code, $curl_err];
}

// ── Provedor: Anthropic ──────────────────────────────────────
function call_anthropic(string $system, array $messages): array {
    [$response, $code, $err] = do_curl(
        'https://api.anthropic.com/v1/messages',
        [
            'model'      => ANTHROPIC_MODEL,
            'max_tokens' => MAX_TOKENS,
            'system'     => $system,
            'messages'   => $messages,
        ],
        [
            'Content-Type: application/json',
            'x-api-key: '          . ANTHROPIC_API_KEY,
            'anthropic-version: 2023-06-01',
        ]
    );

    if ($err)       return ['error' => true, 'message' => "Anthropic cURL: $err",          'code' => 502];
    if ($code !== 200) {
        $body = json_decode($response, true);
        $msg  = $body['error']['message'] ?? "Anthropic HTTP $code";
        return ['error' => true, 'message' => $msg, 'code' => $code];
    }

    $data = json_decode($response, true);
    $text = $data['content'][0]['text'] ?? '';
    return ['ok' => true, 'text' => $text, 'provider' => 'Anthropic', 'model' => ANTHROPIC_MODEL];
}

// ── Provedor: Google Gemini ──────────────────────────────────
function call_gemini(string $system, array $messages): array {
    // Converte mensagens para o formato Gemini
    $contents = [];
    foreach ($messages as $m) {
        $contents[] = [
            'role'  => $m['role'] === 'assistant' ? 'model' : 'user',
            'parts' => [['text' => $m['content']]],
        ];
    }

    $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
         . GEMINI_MODEL . ':generateContent?key=' . GEMINI_API_KEY;

    [$response, $code, $err] = do_curl(
        $url,
        [
            'system_instruction' => ['parts' => [['text' => $system]]],
            'contents'           => $contents,
            'generationConfig'   => ['maxOutputTokens' => MAX_TOKENS, 'temperature' => 0.7],
        ],
        ['Content-Type: application/json']
    );

    if ($err)          return ['error' => true, 'message' => "Gemini cURL: $err",           'code' => 502];
    if ($code !== 200) {
        $body = json_decode($response, true);
        $msg  = $body['error']['message'] ?? "Gemini HTTP $code";
        return ['error' => true, 'message' => $msg, 'code' => $code];
    }

    $data = json_decode($response, true);
    $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
    if (!$text) return ['error' => true, 'message' => 'Gemini: resposta vazia.', 'code' => 500];

    return ['ok' => true, 'text' => $text, 'provider' => 'Gemini', 'model' => GEMINI_MODEL];
}

// ── Provedor: OpenRouter ─────────────────────────────────────
// OpenRouter segue o padrão OpenAI /v1/chat/completions.
// Isso significa que suporta centenas de modelos com uma única chave.
// Veja o catálogo completo em: https://openrouter.ai/models
function call_openrouter(string $system, array $messages): array {
    // Monta mensagens no formato OpenAI (system vai no início do array)
    $or_messages = array_merge(
        [['role' => 'system', 'content' => $system]],
        $messages
    );

    [$response, $code, $err] = do_curl(
        'https://openrouter.ai/api/v1/chat/completions',
        [
            'model'      => OPENROUTER_MODEL,
            'max_tokens' => MAX_TOKENS,
            'messages'   => $or_messages,
            'temperature' => 0.7,
        ],
        [
            'Content-Type: application/json',
            'Authorization: Bearer '     . OPENROUTER_API_KEY,
            'HTTP-Referer: '             . APP_URL,          // recomendado pelo OpenRouter
            'X-Title: NexoraAI Workspace',                   // aparece no dashboard deles
        ]
    );

    if ($err)          return ['error' => true, 'message' => "OpenRouter cURL: $err",       'code' => 502];
    if ($code !== 200) {
        $body = json_decode($response, true);
        $msg  = $body['error']['message'] ?? "OpenRouter HTTP $code";
        return ['error' => true, 'message' => $msg, 'code' => $code];
    }

    $data = json_decode($response, true);
    $text = $data['choices'][0]['message']['content'] ?? '';
    if (!$text) return ['error' => true, 'message' => 'OpenRouter: resposta vazia.', 'code' => 500];

    // Pega o nome real do modelo retornado (pode diferir do solicitado)
    $model_used = $data['model'] ?? OPENROUTER_MODEL;
    return ['ok' => true, 'text' => $text, 'provider' => 'OpenRouter', 'model' => $model_used];
}

// ── Detecta provedor ativo ────────────────────────────────────
function get_active_provider(): ?string {
    foreach (API_PROVIDER_ORDER as $p) {
        if ($p === 'anthropic'   && ANTHROPIC_API_KEY  !== '') return $p;
        if ($p === 'openrouter'  && OPENROUTER_API_KEY !== '') return $p;
        if ($p === 'gemini'      && GEMINI_API_KEY     !== '') return $p;
    }
    return null;
}

$preferred_provider = $payload['provider'] ?? get_active_provider();

if (!$preferred_provider) {
    http_response_code(503);
    echo json_encode(['error' => [
        'message' => 'Nenhuma chave de API configurada. '
                   . 'Edite config.php e adicione ao menos uma chave: '
                   . 'ANTHROPIC_API_KEY, OPENROUTER_API_KEY ou GEMINI_API_KEY.',
        'type' => 'no_api_key',
    ]]);
    exit;
}

// ── Executa com fallback automático ──────────────────────────
function call_with_fallback(string $system, array $messages, string $preferred): array {
    // Ordena: provedor preferido primeiro, resto na sequência configurada
    $order = array_values(array_unique(array_merge([$preferred], API_PROVIDER_ORDER)));

    foreach ($order as $p) {
        // Pula provedores sem chave
        if ($p === 'anthropic'  && ANTHROPIC_API_KEY  === '') continue;
        if ($p === 'openrouter' && OPENROUTER_API_KEY === '') continue;
        if ($p === 'gemini'     && GEMINI_API_KEY     === '') continue;

        $result = match($p) {
            'anthropic'  => call_anthropic($system, $messages),
            'openrouter' => call_openrouter($system, $messages),
            'gemini'     => call_gemini($system, $messages),
            default      => ['error' => true, 'message' => "Provedor desconhecido: $p", 'code' => 400],
        };

        if (!empty($result['ok'])) return $result;

        // Loga o erro e tenta o próximo
        error_log("[NexoraAI] Provedor '$p' falhou: " . ($result['message'] ?? '?'));
    }

    return ['error' => true, 'message' => 'Todos os provedores falharam.', 'code' => 503];
}

$result = call_with_fallback($system_prompt, $messages, $preferred_provider);

// ── Resposta normalizada para o frontend ─────────────────────
if (!empty($result['error'])) {
    $code = $result['code'] ?? 500;
    http_response_code($code >= 400 ? $code : 500);
    echo json_encode(['error' => ['message' => $result['message'] ?? 'Erro desconhecido.']]);
    exit;
}

// Mesmo formato para todos os provedores — o frontend não precisa mudar nada
echo json_encode([
    'content'  => [['type' => 'text', 'text' => $result['text']]],
    'provider' => $result['provider'],
    'model'    => $result['model'],
]);
