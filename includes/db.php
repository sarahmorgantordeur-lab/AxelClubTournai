<?php
require_once __DIR__ . '/group_translations.php';
function name_key(string $value): string {
    return strtolower(strtr(trim($value), [
        'à'=>'a','â'=>'a','ä'=>'a','À'=>'a','Â'=>'a','Ä'=>'a','ç'=>'c','Ç'=>'c',
        'é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','É'=>'e','È'=>'e','Ê'=>'e','Ë'=>'e',
        'ï'=>'i','î'=>'i','Ï'=>'i','Î'=>'i','ô'=>'o','ö'=>'o','Ô'=>'o','Ö'=>'o',
        'ù'=>'u','û'=>'u','ü'=>'u','Ù'=>'u','Û'=>'u','Ü'=>'u','œ'=>'oe','Œ'=>'oe',
    ]));
}

function seed_sites(PDO $pdo): void {
    $insert = $pdo->prepare('INSERT INTO sites(name) SELECT ? WHERE NOT EXISTS
        (SELECT 1 FROM sites WHERE trim(name) = ? COLLATE NOCASE)');
    foreach (['Tournai', 'Wasquehal'] as $name) {
        $insert->execute([$name, $name]);
    }
}

function get_db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = PDO::connect('sqlite:' . DB_PATH);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA journal_mode = WAL');
        $pdo->createFunction('name_key', 'name_key', 1);
        if ($pdo->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='sites'")->fetchColumn()) {
            seed_sites($pdo);
        }
        try { $pdo->exec("ALTER TABLE users ADD COLUMN address TEXT"); } catch (PDOException $e) {}
        // Cotisation propre à un membre, quand elle diffère du tarif de son groupe
        $pdo->exec('CREATE TABLE IF NOT EXISTS member_dues (
            user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            season_year INTEGER NOT NULL,
            amount REAL NOT NULL,
            PRIMARY KEY (user_id, season_year)
        )');
        // Seuls les montants saisis à la main comptent ; ceux venus du premier import sont ignorés
        try { $pdo->exec('ALTER TABLE member_dues ADD COLUMN manual INTEGER NOT NULL DEFAULT 0'); } catch (PDOException $e) {}
        // Descriptions des groupes en anglais, néerlandais et espagnol
        group_translations_install($pdo);
    }
    return $pdo;
}
