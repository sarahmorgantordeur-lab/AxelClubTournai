<?php
// Lecture du tableau des cotisations exporté en CSV (colonnes NOM, PRENOM, mois, Reste à payer).

const FEE_MONTHS = ['janvier' => 1, 'fevrier' => 2, 'mars' => 3, 'avril' => 4, 'mai' => 5, 'juin' => 6, 'juillet' => 7,
    'aout' => 8, 'septembre' => 9, 'octobre' => 10, 'novembre' => 11, 'decembre' => 12];

// « € 1,500.00 », « 1 500,00 € » et « € - » (zéro). null = vide, false = illisible.
function fee_amount(string $cell): float|null|false {
    $value = preg_replace('/[\s\x{a0}\x{202f}€]+/u', '', $cell);
    if ($value === '') return null;
    if ($value === '-') return 0.0;
    $value = preg_match('/[.,]\d{1,2}$/', $value)
        ? preg_replace('/[.,](?=.*[.,])/', '', $value)
        : preg_replace('/[.,](?=\d{3})/', '', $value);
    $value = str_replace(',', '.', $value);
    return is_numeric($value) ? round((float)$value, 2) : false;
}

// Sans accents, majuscules, espaces ni tirets : « MARIE-HELENE » = « Marie Hélène »
function fee_name_key(string $last, string $first): string {
    return preg_replace('/[^a-z0-9]+/', '', name_key($last)) . '|' . preg_replace('/[^a-z0-9]+/', '', name_key($first));
}

/** @return array{season:int, rows:list<array>} */
function fee_parse_csv(string $csv): array {
    if (!mb_check_encoding($csv, 'UTF-8')) $csv = mb_convert_encoding($csv, 'UTF-8', 'Windows-1252');
    $csv = preg_replace('/^\x{feff}/u', '', $csv);
    if (!preg_match('/\b(20\d\d)\s*[-–\/]\s*(20\d\d)\b/u', $csv, $m) || (int)$m[2] !== (int)$m[1] + 1) {
        throw new RuntimeException('La saison (par ex. « 2026-2027 ») n’est pas indiquée dans le fichier.');
    }
    $season = (int)$m[1];

    $stream = fopen('php://temp', 'r+');
    fwrite($stream, $csv);
    rewind($stream);
    $separator = substr_count($csv, ';') > substr_count($csv, ',') ? ';' : ',';
    $columns = null;
    $rows = [];
    while (($cells = fgetcsv($stream, null, $separator, '"', '')) !== false) {
        $cells = array_map(fn($c) => trim((string)$c), $cells);
        if ($columns === null) {
            $keys = array_map('name_key', $cells);
            if (in_array('nom', $keys, true) && in_array('prenom', $keys, true)) $columns = array_flip($keys);
            if ($columns !== null && !isset($columns['reste a payer'])) {
                throw new RuntimeException('La colonne « Reste à payer » est introuvable.');
            }
            continue;
        }
        $last = $cells[$columns['nom']] ?? '';
        $first = $cells[$columns['prenom']] ?? '';
        if ($last === '' || $first === '') continue;

        $row = ['last' => $last, 'first' => $first, 'payments' => [], 'due' => null, 'error' => false];
        foreach (FEE_MONTHS as $name => $month) {
            if (!isset($columns[$name])) continue;
            $amount = fee_amount($cells[$columns[$name]] ?? '');
            if ($amount === false || $amount < 0) $row['error'] = true;
            elseif ($amount > 0) $row['payments'][sprintf('%d-%02d-01', $month >= 7 ? $season : $season + 1, $month)] = $amount;
        }
        ksort($row['payments']);
        // Le reste du tableau est ce qui manque après les virements : cotisation = versé + reste
        $left = fee_amount($cells[$columns['reste a payer']] ?? '');
        if ($left === false) $row['error'] = true;
        elseif ($left !== null) $row['due'] = round(array_sum($row['payments']) + $left, 2);
        if ($row['payments'] || $row['due'] !== null || $row['error']) $rows[] = $row;
    }
    if ($columns === null) throw new RuntimeException('Les colonnes « NOM » et « PRENOM » sont introuvables.');
    return ['season' => $season, 'rows' => $rows];
}

/** Associe chaque ligne à un patineur du site ; range le reste dans `skipped` avec la raison. */
function fee_match(array $parsed): array {
    $members = [];
    foreach (users_by_role('patineur') as $u) $members[fee_name_key($u['last_name'], $u['first_name'])][] = $u;
    $seen = array_count_values(array_map(fn($r) => fee_name_key($r['last'], $r['first']), $parsed['rows']));

    $ready = $skipped = [];
    foreach ($parsed['rows'] as $row) {
        $key = fee_name_key($row['last'], $row['first']);
        $found = $members[$key] ?? [];
        $reason = match (true) {
            !$found => 'Pas inscrit sur le site',
            $row['error'] => 'Montant illisible dans le fichier',
            $seen[$key] > 1 => 'Présent plusieurs fois dans le fichier',
            count($found) > 1 => 'Plusieurs comptes portent ce nom',
            default => null,
        };
        if ($reason === null) {
            $fee = member_fee((int)$found[0]['id'], $parsed['season']);
            // Un paiement déjà saisi sur le site serait compté deux fois
            $typed = array_filter($fee['payments'], fn($p) => $p['notes'] !== FEE_IMPORT_NOTE);
            if ($typed) $reason = 'A déjà des paiements saisis sur le site';
        }
        if ($reason !== null) { $skipped[] = $row + ['reason' => $reason]; continue; }
        $price = $fee['group_price'] === null ? null : (float)$fee['group_price'];
        $ready[] = $row + [
            'user' => $found[0],
            'group_price' => $price,
            'own_amount' => $row['due'] !== null && $row['due'] !== $price ? $row['due'] : null,
        ];
    }
    return ['ready' => $ready, 'skipped' => $skipped];
}

function fee_import(array $parsed): int {
    $pdo = get_db();
    $pdo->beginTransaction();
    try {
        $ready = fee_match($parsed)['ready'];
        $delete = $pdo->prepare('DELETE FROM payment_records WHERE user_id=? AND notes=? AND payment_date>=? AND payment_date<?');
        foreach ($ready as $row) {
            $uid = (int)$row['user']['id'];
            $delete->execute([$uid, FEE_IMPORT_NOTE, $parsed['season'] . '-07-01', ($parsed['season'] + 1) . '-07-01']);
            foreach ($row['payments'] as $date => $amount) {
                payment_record_create(['user_id' => $uid, 'amount' => $amount, 'payment_type' => 'Cotisation',
                    'payment_method' => 'Virement', 'payment_date' => $date, 'notes' => FEE_IMPORT_NOTE]);
            }
            if ($row['due'] !== null) member_due_set($uid, $parsed['season'], $row['own_amount']);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return count($ready);
}
