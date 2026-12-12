<?php
// Horaires des groupes appliqués aux présences : qui est attendu à une séance donnée ?

// Dates de validité de chaque période de group_schedules.json (saison 2026–2027).
// À garder identiques aux textes « groups.timetable.* » de includes/lang/.
// L'ordre compte : les vacances scolaires priment sur l'horaire habituel.
const SCHEDULE_PERIODS = [
    'holidays'       => [['2026-12-21', '2027-01-03'], ['2027-02-22', '2027-03-07']],
    'regular'        => [['2026-11-16', '2027-03-04']],
    'season'         => [['2026-09-05', '2027-06-26']],
    'adult_saturday' => [['2026-09-05', '2026-10-31'], ['2027-05-01', '2027-06-26']],
    'adult_sunday'   => [['2026-11-08', '2026-11-15'], ['2027-03-14', '2027-04-25']],
];
// Une séance encodée un peu avant ou après le cours compte encore pour ce cours.
const SCHEDULE_TOLERANCE_MINUTES = 15;

function group_schedules(): array {
    return json_decode(file_get_contents(__DIR__ . '/group_schedules.json'), true, 512, JSON_THROW_ON_ERROR);
}

// Rattache le nom d'un groupe administré à celui du document d'horaires.
function group_schedule_key(string $name): string {
    $name = strtr(mb_strtolower(trim($name)), ['é' => 'e', 'è' => 'e']);
    return ['cigognes' => 'cigogne', 'fentes' => 'fente', 'adultes arabesque' => 'arabesque'][$name] ?? $name;
}

function schedule_periods_on(DateTimeInterface $when): array {
    $day = $when->format('Y-m-d');
    $active = [];
    foreach (SCHEDULE_PERIODS as $key => $ranges) {
        foreach ($ranges as [$from, $to]) {
            if ($day >= $from && $day <= $to) $active[] = $key;
        }
    }
    return in_array('holidays', $active, true) ? array_values(array_diff($active, ['regular'])) : $active;
}

// Horaire saisi dans l'admin : un créneau par ligne (ou séparés par « ; »).
function group_schedule_lines(?string $schedule): array {
    return array_values(array_filter(array_map('trim', preg_split('/[\r\n;]+/', $schedule ?? '')), 'strlen'));
}

/**
 * Comprend un horaire saisi librement, ex. « Mardi et mercredi 18h-19h30 (Tournai) ».
 * Une ligne qui parle de vacances (sauf « hors vacances ») ne vaut que pendant celles-ci.
 */
function parse_group_schedule(string $schedule): array {
    $days = ['lun' => 'monday', 'mar' => 'tuesday', 'mer' => 'wednesday', 'jeu' => 'thursday',
             'ven' => 'friday', 'sam' => 'saturday', 'dim' => 'sunday'];
    $pattern = '/\b(lun|mar|mer|jeu|ven|sam|dim)(?:di|credi|dredi|edi|anche)?s?\b'
        . '|(\d{1,2})(?:\s*[h:]\s*(\d{2})?)?\s*(?:-|–|—|a)\s*(\d{1,2})\s*[h:]\s*(\d{2})?/u';
    $slots = [];
    foreach (group_schedule_lines($schedule) as $line) {
        $line = name_key(str_replace("\u{00A0}", ' ', $line));
        $places = array_values(array_filter(['Tournai', 'Wasquehal'], fn($p) => str_contains($line, strtolower($p))));
        $holidays = str_contains($line, 'vacances') && !str_contains($line, 'hors');
        $current = [];
        $after_time = false;
        preg_match_all($pattern, $line, $tokens, PREG_SET_ORDER);
        foreach ($tokens as $t) {
            if ($t[1] !== '') {
                if ($after_time) $current = [];
                $current[] = $days[$t[1]];
                $after_time = false;
                continue;
            }
            $after_time = true;
            foreach ($current as $day) {
                $slots[] = [
                    'day'      => $day,
                    'start'    => (int)$t[2] * 60 + (int)$t[3],
                    'end'      => (int)$t[4] * 60 + (int)($t[5] ?? 0),
                    'place'    => count($places) === 1 ? $places[0] : null,
                    'holidays' => $holidays,
                ];
            }
        }
    }
    return $slots;
}

/** Créneaux d'un groupe valables à cette date : horaire de l'admin s'il est rempli, sinon document. */
function group_slots_on(array $group, DateTimeInterface $when): array {
    $active = schedule_periods_on($when);
    if (group_schedule_lines($group['schedule'] ?? null)) {
        $slots = parse_group_schedule($group['schedule']);
        $in_holidays = in_array('holidays', $active, true);
        $holiday_slots = array_filter($slots, fn($s) => $s['holidays']);
        return $in_holidays && $holiday_slots ? $holiday_slots : array_filter($slots, fn($s) => !$s['holidays']);
    }
    $slots = [];
    foreach (group_schedules() as $entry) {
        if (group_schedule_key($entry['name']) !== group_schedule_key($group['name'])) continue;
        foreach ($entry['periods'] as $period) {
            if (!in_array($period['key'], $active, true)) continue;
            foreach ($period['slots'] as $slot) {
                // Les créneaux sans heure fixée sont ignorés
                if (!preg_match('/(\d+)h(\d+)\D+(\d+)h(\d+)/u', $slot['time'], $t)) continue;
                $slots[] = ['day' => $slot['day'], 'start' => $t[1] * 60 + $t[2], 'end' => $t[3] * 60 + $t[4], 'place' => $slot['place']];
            }
        }
    }
    return $slots;
}

/** Créneau du groupe à ce moment, ou null. */
function group_slot_at(array $group, DateTimeInterface $when): ?array {
    static $cache = [];
    $slots = $cache[$group['id'] . $when->format('Y-m-d')] ??= group_slots_on($group, $when);
    $day = strtolower($when->format('l'));
    $minute = (int)$when->format('G') * 60 + (int)$when->format('i');
    $best = null;
    $best_gap = SCHEDULE_TOLERANCE_MINUTES + 1;
    foreach ($slots as $slot) {
        $gap = max($slot['start'] - $minute, $minute - $slot['end'], 0);
        if ($slot['day'] === $day && $gap < $best_gap) {
            $best = $slot;
            $best_gap = $gap;
        }
    }
    return $best;
}

/**
 * Patineurs attendus à une séance : actifs, dont le groupe a cours à ce moment,
 * sur le site choisi (s'il y en a un) et sur un site où ils sont inscrits (s'ils en ont).
 * Retourne [user_id => ['group' => nom, 'attendance_id' => présence déjà encodée pour ce cours ou null]].
 */
function attendance_expected(array $members, DateTimeInterface $when, ?int $site_id = null): array {
    $site_names = array_column(site_all(), 'name', 'id');
    $groups = array_column(group_all(), null, 'id');
    $user_sites = get_db()->query('SELECT user_id, site_id FROM user_sites')->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);
    $stmt = get_db()->prepare('SELECT user_id, id, session_date FROM attendances WHERE substr(session_date, 1, 10) = ? ORDER BY id');
    $stmt->execute([$when->format('Y-m-d')]);
    $recorded = $stmt->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);
    $expected = [];
    foreach ($members as $m) {
        $group = $groups[$m['group_id'] ?? 0] ?? null;
        if ($group === null || $m['status'] !== 'active') continue;
        $slot = group_slot_at($group, $when);
        if (!$slot) continue;
        // Lieu non précisé dans l'horaire : on ne filtre pas sur le site
        $is_place = fn($id) => $slot['place'] === null || name_key($site_names[$id] ?? '') === name_key($slot['place']);
        if ($site_id && !$is_place($site_id)) continue;
        if (!empty($user_sites[$m['id']]) && !array_filter($user_sites[$m['id']], $is_place)) continue;
        $attendance_id = null;
        foreach ($recorded[$m['id']] ?? [] as $row) {
            if (group_slot_at($group, new DateTime($row['session_date'])) === $slot) $attendance_id = (int)$row['id'];
        }
        $expected[$m['id']] = ['group' => $group['name'], 'attendance_id' => $attendance_id];
    }
    return $expected;
}
