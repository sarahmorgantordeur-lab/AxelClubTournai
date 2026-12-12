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

/** Créneau du groupe à ce moment, ou null. Les créneaux sans heure fixée sont ignorés. */
function group_slot_at(string $group_name, DateTimeInterface $when): ?array {
    static $schedules = null;
    $schedules ??= array_column(array_map(
        fn($g) => [group_schedule_key($g['name']), $g['periods']], group_schedules()), 1, 0);
    $active = schedule_periods_on($when);
    $day = strtolower($when->format('l'));
    $minute = (int)$when->format('G') * 60 + (int)$when->format('i');
    $best = null;
    $best_gap = SCHEDULE_TOLERANCE_MINUTES + 1;
    foreach ($schedules[group_schedule_key($group_name)] ?? [] as $period) {
        if (!in_array($period['key'], $active, true)) continue;
        foreach ($period['slots'] as $slot) {
            if ($slot['day'] !== $day || !preg_match('/(\d+)h(\d+)\D+(\d+)h(\d+)/u', $slot['time'], $t)) continue;
            $gap = max($t[1] * 60 + $t[2] - $minute, $minute - ($t[3] * 60 + $t[4]), 0);
            if ($gap < $best_gap) {
                $best = $slot;
                $best_gap = $gap;
            }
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
    $group_names = array_column(group_all(), 'name', 'id');
    $user_sites = get_db()->query('SELECT user_id, site_id FROM user_sites')->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);
    $stmt = get_db()->prepare('SELECT user_id, id, session_date FROM attendances WHERE substr(session_date, 1, 10) = ? ORDER BY id');
    $stmt->execute([$when->format('Y-m-d')]);
    $recorded = $stmt->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);
    $expected = [];
    foreach ($members as $m) {
        $group = $group_names[$m['group_id'] ?? 0] ?? null;
        if ($group === null || $m['status'] !== 'active') continue;
        $slot = group_slot_at($group, $when);
        if (!$slot) continue;
        $is_place = fn($id) => name_key($site_names[$id] ?? '') === name_key($slot['place']);
        if ($site_id && !$is_place($site_id)) continue;
        if (!empty($user_sites[$m['id']]) && !array_filter($user_sites[$m['id']], $is_place)) continue;
        $attendance_id = null;
        foreach ($recorded[$m['id']] ?? [] as $row) {
            if (group_slot_at($group, new DateTime($row['session_date'])) === $slot) $attendance_id = (int)$row['id'];
        }
        $expected[$m['id']] = ['group' => $group, 'attendance_id' => $attendance_id];
    }
    return $expected;
}
