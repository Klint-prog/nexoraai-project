<?php
// ============================================================
//  config.example.php — Copie para config.php e preencha
//  NUNCA commite o config.php real no Git!
// ============================================================

define('APP_URL', 'https://seudominio.com.br');

define('ANTHROPIC_API_KEY',  '');   // console.anthropic.com
define('GEMINI_API_KEY',     '');   // aistudio.google.com
define('OPENROUTER_API_KEY', '');   // openrouter.ai/keys

define('API_PROVIDER_ORDER', ['anthropic', 'openrouter', 'gemini']);

define('ANTHROPIC_MODEL',  'claude-sonnet-4-20250514');
define('GEMINI_MODEL',     'gemini-2.0-flash');
define('OPENROUTER_MODEL', 'meta-llama/llama-3.3-70b-instruct');

define('MAX_TOKENS', 1200);

define('ALLOWED_ORIGINS', [
    APP_URL,
    'https://www.' . parse_url(APP_URL, PHP_URL_HOST),
    'http://localhost',
    'http://127.0.0.1',
]);
