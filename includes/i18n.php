<?php
const SUPPORTED_LOCALES = ['fr', 'en', 'nl', 'es'];
const DEFAULT_LOCALE = 'fr';

function detect_locale(): string {
    if (isset($_GET['lang']) && in_array($_GET['lang'], SUPPORTED_LOCALES, true)) {
        setcookie('lang', $_GET['lang'], time() + 60 * 60 * 24 * 365, '/');
        return $_GET['lang'];
    }
    if (!empty($_COOKIE['lang']) && in_array($_COOKIE['lang'], SUPPORTED_LOCALES, true)) {
        return $_COOKIE['lang'];
    }
    $header = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
    foreach (explode(',', $header) as $part) {
        $lang = strtolower(substr(trim($part), 0, 2));
        if (in_array($lang, SUPPORTED_LOCALES, true)) return $lang;
    }
    return DEFAULT_LOCALE;
}

function load_translations(string $locale): array {
    static $cache = [];
    if (isset($cache[$locale])) return $cache[$locale];
    $fr = require __DIR__ . '/lang/fr.php';
    if ($locale === DEFAULT_LOCALE) { return $cache[$locale] = $fr; }
    $file = __DIR__ . "/lang/$locale.php";
    $cache[$locale] = file_exists($file) ? array_merge($fr, require $file) : $fr;
    return $cache[$locale];
}

function t(string $key, array $params = []): string {
    global $__translations;
    $str = $__translations[$key] ?? $key;
    foreach ($params as $k => $v) $str = str_replace('{' . $k . '}', (string)$v, $str);
    return $str;
}

function current_locale(): string {
    return $GLOBALS['__locale'] ?? DEFAULT_LOCALE;
}

/** Texte en plusieurs langues : ['fr' => …, 'en' => …]. Une simple chaîne est rendue telle quelle. */
function tr($value): string {
    if (!is_array($value)) return (string)$value;
    return (string)($value[current_locale()] ?? $value[DEFAULT_LOCALE] ?? reset($value));
}

function lang_switch_url(string $locale): string {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    return $path . '?lang=' . $locale;
}

function mb_ucfirst_text(string $s): string {
    return mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1);
}

/** Nom du jour (1 = lundi … 7 = dimanche) ou du mois (1–12) dans la langue choisie. */
function local_day_name(int $n): string { return explode(',', t('date.days'))[$n - 1] ?? ''; }
function local_month_name(int $n): string { return explode(',', t('date.months'))[$n - 1] ?? ''; }

/**
 * Date lisible dans la langue choisie.
 * $format : full (samedi 26 septembre 2026), day_month (dimanche 27 décembre), month_year (septembre 2026).
 */
function local_date(?string $date, string $format = 'full', bool $capitalize = true): string {
    $d = $date ? date_create($date) : false;
    if (!$d) return $date ?: '-';
    $s = t('date.' . $format, [
        'day' => local_day_name((int)$d->format('N')),
        'd' => (int)$d->format('j'),
        'month' => local_month_name((int)$d->format('n')),
        'y' => $d->format('Y'),
    ]);
    return $capitalize ? mb_ucfirst_text($s) : $s;
}

/** Heure « 14:00 » → « 14 h 00 » en français, « 14:00 » ailleurs. */
function local_time(string $time): string {
    return preg_replace_callback('/\b(\d{1,2})\s*[h:]\s*(\d{2})?\b/u', function ($m) {
        return t('time.format', ['h' => sprintf('%02d', $m[1]), 'm' => $m[2] ?? '00']);
    }, $time);
}

/** Horaires saisis en français (« Mardi 18h00 - 19h00 Glace ») traduits mot à mot. */
function translate_schedule_text(string $text): string {
    if (current_locale() === DEFAULT_LOCALE) return $text;
    $words = [
        'hors vacances' => t('schedule.word.outside_holidays'),
        'vacances' => t('schedule.word.holidays'),
        'lundi' => local_day_name(1), 'mardi' => local_day_name(2), 'mercredi' => local_day_name(3),
        'jeudi' => local_day_name(4), 'vendredi' => local_day_name(5), 'samedi' => local_day_name(6),
        'dimanche' => local_day_name(7),
        'glace' => t('groups.timetable.ice'), 'roller' => t('groups.timetable.roller'),
        'et' => t('schedule.word.and'), 'à' => t('schedule.word.to'), 'de' => t('schedule.word.from'),
    ];
    $text = preg_replace_callback('/(?<![\p{L}])(' . implode('|', array_map('preg_quote', array_keys($words))) . ')s?(?![\p{L}])/iu',
        function ($m) use ($words) {
            $out = $words[mb_strtolower($m[1])];
            return mb_substr($m[1], 0, 1) === mb_strtoupper(mb_substr($m[1], 0, 1)) ? mb_ucfirst_text($out) : $out;
        }, $text);
    return preg_replace_callback('/\b(\d{1,2})h(\d{2})?\b/u', fn($m) => sprintf('%02d:%s', $m[1], $m[2] ?? '00'), $text);
}

/** Statut d'un compte : active, inactive, suspended. */
function user_status_label(string $status): string {
    $key = 'status.user.' . $status;
    return t($key) === $key ? mb_ucfirst_text($status) : t($key);
}

/** Statut d'une présence : present, absent, excused. */
function attendance_status_label(string $status): string {
    $key = 'status.attendance.' . $status;
    return t($key) === $key ? mb_ucfirst_text($status) : t($key);
}

/** Mode de paiement enregistré en français dans l'admin. */
function payment_method_label(string $method): string {
    $keys = ['virement' => 'transfer', 'espèces' => 'cash', 'especes' => 'cash', 'chèque' => 'cheque', 'cheque' => 'cheque', 'carte' => 'card'];
    $k = $keys[mb_strtolower(trim($method))] ?? null;
    return $k ? t('payment.method.' . $k) : $method;
}
