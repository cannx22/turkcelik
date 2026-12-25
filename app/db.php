<?php
/* SQLite katmanı. Veritabanı yoksa ilk istekte şema + başlangıç içeriğiyle kurulur. */
function db(): PDO {
    static $pdo;
    if ($pdo) return $pdo;
    $file = getenv('TC_DB') ?: ROOT . '/data/site.db';
    $new = !is_file($file) || filesize($file) === 0;
    $pdo = new PDO('sqlite:' . $file, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ]);
    $pdo->exec('PRAGMA busy_timeout=6000; PRAGMA journal_mode=WAL; PRAGMA synchronous=NORMAL; PRAGMA foreign_keys=ON;');
    if ($new) {
        $pdo->beginTransaction();
        $pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
        require_once __DIR__ . '/seed.php';
        seed($pdo);
        $pdo->commit();
    }
    require_once __DIR__ . '/guncelleme.php';
    guncelle($pdo);
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function row(string $sql, array $p = []): ?array { return q($sql, $p)->fetch() ?: null; }
function val(string $sql, array $p = []) { $v = q($sql, $p)->fetchColumn(); return $v === false ? null : $v; }
/* Tablo ve sütun adları yalnızca koddan gelir, kullanıcı girdisinden asla. */
function insert(string $t, array $d): int {
    q("INSERT INTO $t (" . implode(',', array_keys($d)) . ') VALUES (' . rtrim(str_repeat('?,', count($d)), ',') . ')', array_values($d));
    return (int) db()->lastInsertId();
}
function update(string $t, array $d, int $id): void {
    q("UPDATE $t SET " . implode(',', array_map(fn($k) => "$k=?", array_keys($d))) . ' WHERE id=?', [...array_values($d), $id]);
}
function setting(string $k, $def = '') {
    global $_settings;
    if (!isset($_settings)) $_settings = db()->query('SELECT k,v FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    return $_settings[$k] ?? $def;
}
function set_setting(string $k, string $v): void {
    global $_settings;
    setting($k);
    q('INSERT INTO settings(k,v) VALUES(?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v', [$k, $v]);
    $_settings[$k] = $v;
}
function logla(string $msg, string $level = 'bilgi'): void {
    insert('logs', ['at' => date('Y-m-d H:i:s'), 'level' => $level, 'msg' => mb_substr($msg, 0, 500)]);
    q('DELETE FROM logs WHERE id < (SELECT MAX(id) FROM logs) - 500');
}
