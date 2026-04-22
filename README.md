# 🤖 NexoraAI — Multi-Agent Workspace

> **AI-powered multi-specialist workspace** built for investment firms, financial analysts, and knowledge workers.

![NexoraAI](https://img.shields.io/badge/NexoraAI-v1.0.0-blueviolet?style=for-the-badge)
![PHP](https://img.shields.io/badge/PHP-8.1+-777BB4?style=flat-square&logo=php)
![SQLite](https://img.shields.io/badge/SQLite-3-003B57?style=flat-square&logo=sqlite)
![Claude](https://img.shields.io/badge/Claude-Sonnet-orange?style=flat-square)
![Gemini](https://img.shields.io/badge/Gemini-2.0_Flash-4285F4?style=flat-square&logo=google)

---

## 🚀 What is NexoraAI?

NexoraAI is an open-source **multi-agent AI workspace** that gives your team access to specialized AI analysts — each with a dedicated system prompt, expertise area, and task context — all behind a single secure login.

Built for teams that want **institutional-grade AI analysis** without the complexity of enterprise platforms.

---

## ✨ Features

- **5 specialized AI agents** — each with a protected server-side system prompt
- **Multi-provider support** — Anthropic Claude + Google Gemini with automatic fallback
- **Zero prompt leakage** — system prompts never reach the browser
- **User management** — SQLite-powered admin panel (create, activate, deactivate users)
- **Session authentication** — PHP session-based login/logout
- **Production-ready** — works on any shared hosting with PHP 8.1+ (HostGator, cPanel, etc.)

---

## 🧠 Agents Included

| Agent | Specialty |
|---|---|
| 📈 Stock Analyst | Equity research, valuation (DCF/multiples), investment theses |
| 🏦 Credit Analyst | Private credit, debentures, FIDCs, covenant analysis |
| ⚡ Infrastructure Analyst | Energy, concessions, biomethane, ESG infrastructure |
| ⚖️ Legal & Compliance | CVM regulation, ANBIMA, contracts, PLDFT |
| 📝 Report Writer | Investor letters, fund reports, institutional communications |

---

## 🛠️ Tech Stack

- **Backend** — PHP 8.1+, SQLite 3 (via PDO)
- **AI Providers** — Anthropic Claude API, Google Gemini API
- **Frontend** — Vanilla JS, CSS custom properties, Google Fonts
- **Auth** — PHP sessions + `password_hash()`
- **Hosting** — Any cPanel/shared hosting with PHP + cURL

---

## 📁 Project Structure

```
/
├── index.php          # Main app (session-protected)
├── login.php          # Authentication
├── logout.php         # Session destroy
├── admin.php          # User management panel
├── api.php            # Multi-provider AI proxy
├── config.php         # 🔑 API keys & settings (edit this)
├── db.php             # SQLite helpers
├── specialists.php    # 🔒 System prompts (server-only)
├── setup.php          # First-run initialization
└── data/
    ├── .htaccess      # Blocks direct browser access
    └── drys.db        # SQLite database (auto-created)
```

---

## ⚡ Quick Start

### 1. Clone the repo

```bash
git clone https://github.com/nexoraai/multi-agent-workspace.git
cd multi-agent-workspace
```

### 2. Configure your API keys

Edit `config.php`:

```php
define('APP_URL',          'https://yourdomain.com');
define('ANTHROPIC_API_KEY', 'sk-ant-...');   // get at console.anthropic.com
define('GEMINI_API_KEY',    'AIza...');      // get at aistudio.google.com
```

Leave either key empty — the system automatically uses whichever is configured, with fallback to the other.

### 3. Upload to your server

Upload all files to `public_html/` via FTP or cPanel File Manager.

### 4. Initialize the database

Visit `https://yourdomain.com/setup.php` once. It creates the database and default admin user.

> ⚠️ **Delete `setup.php` immediately after running it.**

### 5. Log in

Go to `https://yourdomain.com/login.php`

Default credentials (change after first login):
- **User:** `admin`
- **Password:** `NexoraAI@2025!`

---

## 🔐 Security Architecture

```
Browser                    Server                    Anthropic / Gemini
  │                          │                              │
  │── specialist_id: "acoes" ──►                            │
  │── user query ────────────►  api.php loads               │
  │                             specialists.php             │
  │                             injects system prompt       │
  │                          ──────────────────────────────►│
  │                          ◄── AI response ───────────────│
  │◄── normalized JSON ───────                              │
```

System prompts **never leave the server**. The browser only sends a specialist ID and the user query.

---

## 🌐 Multi-Provider Fallback

Configure both keys and the system picks the available one automatically:

```php
// config.php
define('API_PROVIDER_ORDER', ['anthropic', 'gemini']); // priority order
```

If Anthropic fails or has no credits, Gemini picks up — and vice versa.

---

## 🧩 Adding a New Agent

**1. Add to `specialists.php`:**
```php
'my_agent' => [
  'name'   => 'My Specialist',
  'system' => 'You are a specialist in...',
],
```

**2. Add to `index.php` JS object:**
```javascript
my_agent: {
  name: 'My Specialist',
  desc: '<strong>My Specialist:</strong> ...',
  stepLabels: ['1 · Loading', '2 · Processing', '3 · Answering'],
  placeholder: 'Ask something...',
  pills: ['example prompt 1', 'example prompt 2'],
},
```

**3. Add the card in HTML:**
```html
<div class="spec-card" data-id="my_agent" onclick="selectSpec('my_agent')">
  <div class="sc-icon">🎯</div>
  <div class="sc-name">My Specialist</div>
  <div class="sc-role">Short description</div>
</div>
```

That's it — no changes needed to `api.php`.

---

## 📋 Requirements

- PHP 8.1+
- PHP extensions: `pdo`, `pdo_sqlite`, `curl`
- At least one API key: Anthropic or Gemini

---

## 🤝 Contributing

Pull requests welcome. For major changes, open an issue first.

1. Fork the repo
2. Create your branch (`git checkout -b feature/new-agent`)
3. Commit (`git commit -m 'Add new agent: Legal'`)
4. Push (`git push origin feature/new-agent`)
5. Open a Pull Request

---

## 📄 License

MIT License — see [LICENSE](LICENSE) for details.

---

## 🏢 About NexoraAI

**NexoraAI** is a fictional company created for demonstration and educational purposes.
This project was built as a challenge submission and open-sourced to help developers learn how to build secure, multi-agent AI systems on standard PHP hosting.

---

*Built with ☕ and too many late nights.*
