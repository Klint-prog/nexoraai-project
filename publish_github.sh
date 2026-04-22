#!/bin/bash
# ============================================================
#  publish_github.sh — Publica NexoraAI no GitHub
#
#  Uso:
#    chmod +x publish_github.sh
#    ./publish_github.sh SEU_USUARIO_GITHUB [nome-do-repo]
#
#  Pré-requisitos:
#    - git instalado
#    - GitHub CLI: https://cli.github.com
#    - Autenticado: gh auth login
# ============================================================

set -e

GITHUB_USER="${1:-nexoraai}"
REPO_NAME="${2:-multi-agent-workspace}"
REPO_DESC="NexoraAI — Multi-Agent AI Workspace: 5 specialists, Anthropic + Gemini + OpenRouter, PHP + SQLite"

# Cores
GREEN='\033[0;32m'; YELLOW='\033[1;33m'; RED='\033[0;31m'; NC='\033[0m'
ok()   { echo -e "${GREEN}✓${NC} $1"; }
warn() { echo -e "${YELLOW}⚠${NC} $1"; }
err()  { echo -e "${RED}✗${NC} $1"; exit 1; }

echo ""
echo "╔══════════════════════════════════════════╗"
echo "║       NexoraAI → GitHub Publisher       ║"
echo "╚══════════════════════════════════════════╝"
echo ""

# Verifica dependências
command -v git &>/dev/null || err "git não encontrado. Instale: https://git-scm.com"
command -v gh  &>/dev/null || err "GitHub CLI não encontrado. Instale: https://cli.github.com"
gh auth status &>/dev/null  || err "Não autenticado. Execute: gh auth login"
ok "GitHub CLI autenticado"

# Verifica que arquivos sensíveis NÃO serão commitados
for f in config.php specialists.php .env data/; do
    if [ -e "$f" ] && ! grep -q "$f" .gitignore 2>/dev/null; then
        warn "$f existe mas não está no .gitignore — verifique!"
    fi
done

# Init git se necessário
if [ ! -d ".git" ]; then
    git init -b main
    ok "Repositório git inicializado"
fi

# Adiciona e commita
git add .

# Verifica se há algo para commitar
if git diff --cached --quiet; then
    warn "Nada novo para commitar."
else
    git commit -m "feat: NexoraAI v1.0 — Multi-Agent AI Workspace

Funcionalidades:
- 5 agentes especializados com system prompts protegidos no servidor
- Multi-provider: Anthropic Claude + Google Gemini + OpenRouter com fallback
- Geração de PDF com QR codes (jsPDF, client-side)
- Log de relatórios com visualização e re-download
- Admin panel: gestão de usuários + histórico de PDFs
- SQLite embutido, zero dependência externa
- Tema neon: Space Grotesk + Space Mono
- Docker Compose: Caddy + PHP 8.2 + MariaDB + Let's Encrypt (porta 7889)"
    ok "Commit criado"
fi

# Cria ou usa repositório existente
echo ""
echo "Publicando em: github.com/$GITHUB_USER/$REPO_NAME"

if gh repo view "$GITHUB_USER/$REPO_NAME" &>/dev/null; then
    warn "Repositório já existe — fazendo push..."
    git remote set-url origin "https://github.com/$GITHUB_USER/$REPO_NAME.git" 2>/dev/null \
        || git remote add origin "https://github.com/$GITHUB_USER/$REPO_NAME.git"
    git branch -M main
    git push -u origin main --force
else
    gh repo create "$GITHUB_USER/$REPO_NAME" \
        --description "$REPO_DESC" \
        --public \
        --source=. \
        --remote=origin \
        --push
fi

ok "Publicado com sucesso!"
echo ""
echo "  🔗 https://github.com/$GITHUB_USER/$REPO_NAME"
echo ""
echo -e "${YELLOW}Lembre-se:${NC}"
echo "  • config.php e specialists.php NÃO foram para o GitHub (protegidos pelo .gitignore)"
echo "  • Na HostGator esses arquivos ficam APENAS no servidor"
echo ""
