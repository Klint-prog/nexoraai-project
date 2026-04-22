#!/bin/bash
# =============================================================
#  entrypoint.sh — Inicialização do container web
# =============================================================
set -e

echo ">>> NexoraAI Web Container starting..."

# Injeta variáveis de ambiente no config.php da aplicação
if [ -f /var/www/html/config.php ]; then
    sed -i "s|define('ANTHROPIC_API_KEY', '.*')|define('ANTHROPIC_API_KEY', '${ANTHROPIC_API_KEY:-}')|" /var/www/html/config.php
    sed -i "s|define('GEMINI_API_KEY', '.*')|define('GEMINI_API_KEY', '${GEMINI_API_KEY:-}')|" /var/www/html/config.php
    sed -i "s|define('OPENROUTER_API_KEY', '.*')|define('OPENROUTER_API_KEY', '${OPENROUTER_API_KEY:-}')|" /var/www/html/config.php
    sed -i "s|define('APP_URL', '.*')|define('APP_URL', '${APP_URL:-https://localhost:7889}')|" /var/www/html/config.php
    echo ">>> config.php updated from environment"
fi

# Garante permissões da pasta de dados
mkdir -p /var/www/data
chown -R www-data:www-data /var/www/data
chmod 755 /var/www/data

# Inicia OpenClaw em background (se disponível)
if command -v openclaw &> /dev/null; then
    echo ">>> Starting OpenClaw agent runtime..."
    openclaw start \
        --log-level "${OPENCLAW_LOG_LEVEL:-info}" \
        --log-file  /var/log/openclaw/openclaw.log \
        --api-key   "${ANTHROPIC_API_KEY:-}" \
        --gemini-key "${GEMINI_API_KEY:-}" \
        --port 8765 &
    echo ">>> OpenClaw started on port 8765"
else
    echo ">>> OpenClaw not available — skipping"
fi

# Inicia PHP-FPM em background
echo ">>> Starting PHP-FPM..."
php-fpm &

# Inicia Caddy (Let's Encrypt na porta 7889)
echo ">>> Starting Caddy on :7889 (HTTPS) and :7880 (HTTP redirect)..."
echo ">>> Domain: ${APP_DOMAIN}"
exec caddy run --config /etc/caddy/Caddyfile --adapter caddyfile
