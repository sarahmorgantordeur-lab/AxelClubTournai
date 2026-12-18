<?php
// Descriptions des groupes dans les autres langues, modifiables dans Admin → Groupes.

const GROUP_LOCALES = ['en' => 'Anglais', 'nl' => 'Néerlandais', 'es' => 'Espagnol'];

/** Traductions de départ des descriptions déjà en ligne : utilisées seulement si le texte français est identique. */
const GROUP_DESCRIPTION_SEED = [
    'Patineurs et patineuses de moins de 6 ans.' => [
        'en' => 'Skaters under 6 years old.',
        'nl' => 'Schaatsers jonger dan 6 jaar.',
        'es' => 'Patinadores y patinadoras menores de 6 años.',
    ],
    'Patineurs et patineuses débutants entre 6 et 16 ans.' => [
        'en' => 'Beginner skaters aged 6 to 16.',
        'nl' => 'Beginnende schaatsers van 6 tot 16 jaar.',
        'es' => 'Patinadores y patinadoras principiantes de 6 a 16 años.',
    ],
    'Patineurs et patineuses Sachant avancer, reculer, faire des croisés entre 6 et 16 ans.' => [
        'en' => 'Skaters aged 6 to 16 who can skate forwards and backwards and do crossovers.',
        'nl' => 'Schaatsers van 6 tot 16 jaar die vooruit en achteruit kunnen schaatsen en overstappen kunnen.',
        'es' => 'Patinadores y patinadoras de 6 a 16 años que saben avanzar, retroceder y hacer cruces.',
    ],
    'Patineurs et patineuses entre 6 et 16 ans sachant sauter et rester en équilibre sur un pied en avant et en arrière.' => [
        'en' => 'Skaters aged 6 to 16 who can jump and balance on one foot, forwards and backwards.',
        'nl' => 'Schaatsers van 6 tot 16 jaar die kunnen springen en vooruit en achteruit op één voet in evenwicht blijven.',
        'es' => 'Patinadores y patinadoras de 6 a 16 años que saben saltar y mantener el equilibrio sobre un pie hacia delante y hacia atrás.',
    ],
    'Patineurs et patineuses en 6 et 16 ans apprenant les pirouettes sur deux pieds, sachant sauter à un pied en avant.' => [
        'en' => 'Skaters aged 6 to 16 learning two-foot spins, who can do a forward one-foot jump.',
        'nl' => 'Schaatsers van 6 tot 16 jaar die pirouettes op twee voeten leren en vooruit op één voet kunnen springen.',
        'es' => 'Patinadores y patinadoras de 6 a 16 años que aprenden las piruetas sobre dos pies y saben saltar sobre un pie hacia delante.',
    ],
    'Patineurs de tous âges expérimentés commençant les sauts à partir du salchow et du boucle-piqué.' => [
        'en' => 'Experienced skaters of all ages starting jumps from the salchow and the toe loop.',
        'nl' => 'Ervaren schaatsers van alle leeftijden die beginnen met sprongen vanaf de salchow en de toeloop.',
        'es' => 'Patinadores con experiencia de todas las edades que empiezan los saltos a partir del salchow y el toe loop.',
    ],
    'Patineurs et patineurs à partir de 16 ans totalement débutants.' => [
        'en' => 'Complete beginners aged 16 and over.',
        'nl' => 'Volledige beginners vanaf 16 jaar.',
        'es' => 'Principiantes absolutos a partir de 16 años.',
    ],
    "Patineurs et patineuses de plus de 16 ans ayant déjà patiné mais n'ayant pas encore les éléments pour rentrer dans le groupe Axel." => [
        'en' => 'Skaters over 16 who have skated before but do not yet have the elements to join the Axel group.',
        'nl' => 'Schaatsers ouder dan 16 jaar die al eerder geschaatst hebben, maar nog niet de elementen beheersen om in de groep Axel te starten.',
        'es' => 'Patinadores y patinadoras mayores de 16 años que ya han patinado, pero que aún no tienen los elementos para entrar en el grupo Axel.',
    ],
];

function group_text_key(string $text): string {
    return mb_strtolower(preg_replace('/\s+/u', ' ', trim(str_replace(['’', "\u{00A0}"], ["'", ' '], $text))));
}

/** Crée la table au premier passage et y met les traductions de départ. */
function group_translations_install(PDO $pdo): void {
    $exists = $pdo->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='group_translations'")->fetchColumn();
    if ($exists) return;
    $pdo->exec('CREATE TABLE group_translations (
        group_id INTEGER NOT NULL REFERENCES groups(id) ON DELETE CASCADE,
        locale TEXT NOT NULL,
        description TEXT,
        PRIMARY KEY (group_id, locale)
    )');
    if (!$pdo->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='groups'")->fetchColumn()) return;
    $seed = [];
    foreach (GROUP_DESCRIPTION_SEED as $fr => $texts) $seed[group_text_key($fr)] = $texts;
    $ins = $pdo->prepare('INSERT OR IGNORE INTO group_translations (group_id, locale, description) VALUES (?,?,?)');
    foreach ($pdo->query('SELECT id, description FROM groups') as $g) {
        foreach ($seed[group_text_key((string)$g['description'])] ?? [] as $locale => $text) {
            $ins->execute([$g['id'], $locale, $text]);
        }
    }
}

/** ['en' => '…', 'nl' => '…'] pour un groupe. */
function group_translations(int $group_id): array {
    $st = get_db()->prepare('SELECT locale, description FROM group_translations WHERE group_id=?');
    $st->execute([$group_id]);
    return array_column($st->fetchAll(), 'description', 'locale');
}

function group_translations_save(int $group_id, array $texts): void {
    $pdo = get_db();
    $del = $pdo->prepare('DELETE FROM group_translations WHERE group_id=? AND locale=?');
    $ins = $pdo->prepare('INSERT OR REPLACE INTO group_translations (group_id, locale, description) VALUES (?,?,?)');
    foreach (array_keys(GROUP_LOCALES) as $locale) {
        $text = trim((string)($texts[$locale] ?? ''));
        $text === '' ? $del->execute([$group_id, $locale]) : $ins->execute([$group_id, $locale, $text]);
    }
}

/** Description du groupe dans la langue du visiteur ; en français s'il n'y a pas de traduction. */
function group_description(?array $group): string {
    if (!$group) return '';
    $locale = current_locale();
    if ($locale !== DEFAULT_LOCALE && !empty($group['id'])) {
        $text = group_translations((int)$group['id'])[$locale] ?? '';
        if ($text !== '') return $text;
    }
    return (string)($group['description'] ?? '');
}
