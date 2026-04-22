<?php
// ============================================================
//  db.php — Banco de dados SQLite · NexoraAI
// ============================================================

define('DB_DIR',  __DIR__ . '/data');
define('DB_PATH', DB_DIR  . '/nexoraai.db');

function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    if (!is_dir(DB_DIR)) {
        if (!mkdir(DB_DIR, 0755, true)) {
            throw new RuntimeException('Não foi possível criar a pasta data/. Crie manualmente via FTP com permissão 755.');
        }
    }
    if (!is_writable(DB_DIR)) {
        throw new RuntimeException('Pasta data/ sem permissão de escrita. Mude para 755 via cPanel.');
    }

    $pdo = new PDO('sqlite:' . DB_PATH);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA journal_mode=WAL');
    $pdo->exec('PRAGMA foreign_keys=ON');
    return $pdo;
}

function db_init(): void {
    // Tabela de usuários
    db()->exec("CREATE TABLE IF NOT EXISTS users (
        id         INTEGER PRIMARY KEY AUTOINCREMENT,
        username   TEXT    NOT NULL UNIQUE COLLATE NOCASE,
        password   TEXT    NOT NULL,
        name       TEXT    NOT NULL DEFAULT '',
        active     INTEGER NOT NULL DEFAULT 1,
        created_at TEXT    NOT NULL DEFAULT (datetime('now','localtime'))
    )");

    // Tabela de logs de relatórios
    db()->exec("CREATE TABLE IF NOT EXISTS reports_log (
        id              INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id         INTEGER NOT NULL,
        username        TEXT    NOT NULL,
        user_name       TEXT    NOT NULL DEFAULT '',
        specialist      TEXT    NOT NULL,
        titulo          TEXT    NOT NULL DEFAULT '',
        query           TEXT    NOT NULL,
        provider        TEXT    NOT NULL DEFAULT '',
        generated_at    TEXT    NOT NULL DEFAULT '',
        analysis_json   TEXT    NOT NULL DEFAULT '',
        created_at      TEXT    NOT NULL DEFAULT (datetime('now','localtime'))
    )");

    // Migration: adiciona colunas novas em bancos antigos (SQLite ignora se já existir via try/catch)
    $migrate = [
        "ALTER TABLE reports_log ADD COLUMN generated_at  TEXT NOT NULL DEFAULT ''",
        "ALTER TABLE reports_log ADD COLUMN analysis_json TEXT NOT NULL DEFAULT ''",
    ];
    foreach ($migrate as $sql) {
        try { db()->exec($sql); } catch (PDOException $e) { /* coluna já existe, ignora */ }
    }
}

// ── Usuários ──────────────────────────────────────────────────

function user_find(string $username): ?array {
    $s = db()->prepare('SELECT * FROM users WHERE username = ? AND active = 1');
    $s->execute([trim($username)]);
    return $s->fetch() ?: null;
}

function user_verify(string $username, string $password): ?array {
    $user = user_find($username);
    return ($user && password_verify($password, $user['password'])) ? $user : null;
}

function user_create(string $username, string $password, string $name = ''): array {
    $username = trim($username);
    $name     = trim($name);
    if ($username === '')          return ['ok' => false, 'msg' => 'Usuário não pode ser vazio.'];
    if (strlen($username) < 3)    return ['ok' => false, 'msg' => 'Usuário precisa ter ao menos 3 caracteres.'];
    if (!preg_match('/^[a-zA-Z0-9._\-]+$/', $username))
                                   return ['ok' => false, 'msg' => 'Usuário só pode ter letras, números, ponto, hífen e underscore.'];
    if (strlen($password) < 6)    return ['ok' => false, 'msg' => 'Senha precisa ter ao menos 6 caracteres.'];
    try {
        $s = db()->prepare('INSERT INTO users (username, password, name) VALUES (?, ?, ?)');
        $s->execute([$username, password_hash($password, PASSWORD_DEFAULT), $name]);
        return ['ok' => true, 'msg' => "Usuário \"$username\" criado com sucesso."];
    } catch (PDOException $e) {
        return ['ok' => false, 'msg' => str_contains($e->getMessage(), 'UNIQUE')
            ? "Usuário \"$username\" já existe."
            : 'Erro: ' . $e->getMessage()];
    }
}

function user_change_password(int $id, string $pw): array {
    if (strlen($pw) < 6) return ['ok' => false, 'msg' => 'Senha precisa ter ao menos 6 caracteres.'];
    db()->prepare('UPDATE users SET password = ? WHERE id = ?')
        ->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
    return ['ok' => true, 'msg' => 'Senha redefinida com sucesso.'];
}

function user_toggle(int $id, int $current): void {
    db()->prepare('UPDATE users SET active = ? WHERE id = ?')
        ->execute([$current ? 0 : 1, $id]);
}

function user_delete(int $id, int $current_user_id): array {
    if ($id === $current_user_id) return ['ok' => false, 'msg' => 'Você não pode remover seu próprio usuário.'];
    db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
    return ['ok' => true, 'msg' => 'Usuário removido.'];
}

function user_list(): array {
    return db()->query('SELECT id, username, name, active, created_at FROM users ORDER BY id')->fetchAll();
}

// ── Logs de relatórios ────────────────────────────────────────

function log_report_save(
    int    $user_id,
    string $username,
    string $user_name,
    string $specialist,
    string $titulo,
    string $query,
    string $provider,
    string $generated_at,
    string $analysis_json
): bool {
    try {
        $s = db()->prepare('INSERT INTO reports_log
            (user_id, username, user_name, specialist, titulo, query, provider, generated_at, analysis_json)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        return $s->execute([$user_id, $username, $user_name, $specialist,
                            $titulo, $query, $provider, $generated_at, $analysis_json]);
    } catch (PDOException $e) {
        error_log('[NexoraAI] log_report_save error: ' . $e->getMessage());
        return false;
    }
}

function log_report_list(int $limit = 200, string $username = ''): array {
    if ($username !== '') {
        $s = db()->prepare('SELECT * FROM reports_log WHERE username = ? ORDER BY id DESC LIMIT ?');
        $s->execute([$username, $limit]);
    } else {
        $s = db()->prepare('SELECT * FROM reports_log ORDER BY id DESC LIMIT ?');
        $s->execute([$limit]);
    }
    return $s->fetchAll();
}

function log_report_get(int $id): ?array {
    $s = db()->prepare('SELECT * FROM reports_log WHERE id = ?');
    $s->execute([$id]);
    return $s->fetch() ?: null;
}
