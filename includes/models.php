<?php
// ---- Users ----

function user_find(int $id): ?array {
    $stmt = get_db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    return decode_user($stmt->fetch() ?: null);
}

function user_find_by_email(string $email): ?array {
    $stmt = get_db()->prepare('SELECT * FROM users WHERE LOWER(email) = LOWER(?)');
    $stmt->execute([$email]);
    return decode_user($stmt->fetch() ?: null);
}

function user_find_by_username(string $username): ?array {
    $stmt = get_db()->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    return decode_user($stmt->fetch() ?: null);
}

function decode_user(?array $row): ?array {
    if (!$row) return null;
    $row['roles'] = json_decode($row['roles'] ?? '[]', true) ?: ['patineur'];
    $row['emergency_contacts'] = json_decode($row['emergency_contacts'] ?? '[]', true) ?: [];
    return $row;
}

function users_by_role(string $role): array {
    $stmt = get_db()->prepare("SELECT * FROM users WHERE roles LIKE ? ORDER BY name_key(last_name), name_key(first_name), id");
    $stmt->execute(['%"' . $role . '"%']);
    return array_map('decode_user', $stmt->fetchAll());
}

function user_count_by_role(string $role): int {
    $stmt = get_db()->prepare("SELECT COUNT(*) FROM users WHERE roles LIKE ?");
    $stmt->execute(['%"' . $role . '"%']);
    return (int)$stmt->fetchColumn();
}

function user_create(array $data): int {
    $pdo = get_db();
    $pdo->prepare("INSERT INTO users (username,email,password_hash,first_name,last_name,phone,roles,group_id,license_number,registration_year,status)
        VALUES (?,?,?,?,?,?,?,?,?,?,?)")->execute([
        $data['username'], $data['email'], password_hash($data['password'], PASSWORD_BCRYPT),
        $data['first_name'], $data['last_name'], $data['phone'] ?? null,
        json_encode($data['roles'] ?? ['patineur']),
        ($data['group_id'] ?? null) ?: null, ($data['license_number'] ?? null) ?: null,
        date('Y'), 'active'
    ]);
    return (int)$pdo->lastInsertId();
}

function user_update(int $id, array $data): void {
    $pdo = get_db();
    $pdo->prepare("UPDATE users SET first_name=?,last_name=?,phone=?,address=?,email=?,roles=?,group_id=?,license_number=?,status=?,emergency_contacts=?,date_of_birth=?,updated_at=datetime('now') WHERE id=?")
        ->execute([
            $data['first_name'], $data['last_name'], $data['phone'] ?? null, $data['address'] ?? null, $data['email'],
            json_encode($data['roles'] ?? ['patineur']),
            ($data['group_id'] ?? null) ?: null, ($data['license_number'] ?? null) ?: null, $data['status'] ?? 'active',
            json_encode($data['emergency_contacts'] ?? []),
            $data['date_of_birth'] ?? null, $id
        ]);
}

function user_change_password(int $id, string $password): void {
    get_db()->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($password, PASSWORD_BCRYPT), $id]);
}

function user_delete(int $id): void {
    get_db()->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
}

function user_attendance_rate(int $user_id, ?int $site_id = null): float {
    [$start, $end] = current_season();
    $sql = "SELECT status FROM attendances WHERE user_id=? AND session_date >= ? AND session_date <= ?";
    $params = [$user_id, $start, $end];
    if ($site_id !== null) { $sql .= " AND site_id=?"; $params[] = $site_id; }
    $stmt = get_db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    $total = count($rows);
    if ($total === 0) return 0.0;
    $present = count(array_filter($rows, fn($r) => $r['status'] === 'present'));
    return round($present / $total * 100, 1);
}

function user_attendances(int $user_id): array {
    $stmt = get_db()->prepare("SELECT a.*, s.name as site_name FROM attendances a LEFT JOIN sites s ON a.site_id=s.id WHERE a.user_id=? ORDER BY a.session_date DESC");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

function user_get_children(int $user_id): array {
    $stmt = get_db()->prepare("SELECT u.* FROM users u JOIN parent_child pc ON u.id=pc.child_id WHERE pc.parent_id=? ORDER BY name_key(u.last_name), name_key(u.first_name), u.id");
    $stmt->execute([$user_id]);
    return array_map('decode_user', $stmt->fetchAll());
}

function user_get_parents(int $user_id): array {
    $stmt = get_db()->prepare("SELECT u.* FROM users u JOIN parent_child pc ON u.id=pc.parent_id WHERE pc.child_id=? ORDER BY name_key(u.last_name), name_key(u.first_name), u.id");
    $stmt->execute([$user_id]);
    return array_map('decode_user', $stmt->fetchAll());
}

function user_set_children(int $user_id, array $child_ids): void {
    $pdo = get_db();
    $pdo->prepare("DELETE FROM parent_child WHERE parent_id=?")->execute([$user_id]);
    $stmt = $pdo->prepare("INSERT OR IGNORE INTO parent_child (parent_id, child_id) VALUES (?,?)");
    foreach (array_filter($child_ids) as $cid) $stmt->execute([$user_id, (int)$cid]);
}

function user_get_sites(int $user_id): array {
    $stmt = get_db()->prepare("SELECT s.* FROM sites s JOIN user_sites us ON s.id=us.site_id WHERE us.user_id=?");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

function user_set_sites(int $user_id, array $site_ids): void {
    $pdo = get_db();
    $pdo->prepare("DELETE FROM user_sites WHERE user_id=?")->execute([$user_id]);
    $stmt = $pdo->prepare("INSERT OR IGNORE INTO user_sites (user_id, site_id) VALUES (?,?)");
    foreach ($site_ids as $sid) $stmt->execute([$user_id, (int)$sid]);
}

function user_group(int $user_id): ?array {
    $stmt = get_db()->prepare("SELECT g.* FROM groups g JOIN users u ON u.group_id=g.id WHERE u.id=?");
    $stmt->execute([$user_id]);
    return $stmt->fetch() ?: null;
}

// ---- Groups ----

function group_all(): array {
    return get_db()->query("SELECT * FROM groups ORDER BY name")->fetchAll();
}

function group_find(int $id): ?array {
    $stmt = get_db()->prepare("SELECT * FROM groups WHERE id=?");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function group_member_count(int $group_id): int {
    $stmt = get_db()->prepare("SELECT COUNT(*) FROM users WHERE group_id=?");
    $stmt->execute([$group_id]);
    return (int)$stmt->fetchColumn();
}

function group_create(array $data): int {
    get_db()->prepare("INSERT INTO groups (name,schedule,price_per_season,description) VALUES (?,?,?,?)")
        ->execute([$data['name'], $data['schedule'] ?? null, $data['price_per_season'] ?? null, $data['description'] ?? null]);
    return (int)get_db()->lastInsertId();
}

function group_update(int $id, array $data): void {
    get_db()->prepare("UPDATE groups SET name=?,schedule=?,price_per_season=?,description=?,updated_at=datetime('now') WHERE id=?")
        ->execute([$data['name'], $data['schedule'] ?? null, $data['price_per_season'] ?? null, $data['description'] ?? null, $id]);
}

function group_delete(int $id): void {
    get_db()->prepare("DELETE FROM groups WHERE id=?")->execute([$id]);
}

// ---- Attendance ----

function attendance_recent(int $limit = 50): array {
    $stmt = get_db()->prepare("SELECT * FROM (SELECT a.*, u.first_name, u.last_name, s.name as site_name FROM attendances a JOIN users u ON a.user_id=u.id LEFT JOIN sites s ON a.site_id=s.id ORDER BY a.session_date DESC LIMIT ?) ORDER BY name_key(last_name), name_key(first_name), session_date DESC");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

// Une séance = toutes les présences de la même date et heure, sur le même site
function attendance_sessions(int $limit, int $offset = 0): array {
    $stmt = get_db()->prepare("SELECT a.session_date, COALESCE(a.site_id,0) AS site_id, s.name AS site_name,
            SUM(a.status='present') AS present, SUM(a.status='absent') AS absent, COUNT(*) AS total, MAX(a.notes) AS notes
        FROM attendances a LEFT JOIN sites s ON s.id=a.site_id
        GROUP BY a.session_date, COALESCE(a.site_id,0)
        ORDER BY datetime(a.session_date) DESC, a.session_date DESC LIMIT ? OFFSET ?");
    $stmt->execute([$limit, $offset]);
    return $stmt->fetchAll();
}

function attendance_session_count(): int {
    return (int)get_db()->query("SELECT COUNT(*) FROM (SELECT 1 FROM attendances GROUP BY session_date, COALESCE(site_id,0))")->fetchColumn();
}

function attendance_session_people(string $date, int $site_id): array {
    $stmt = get_db()->prepare("SELECT a.*, u.first_name, u.last_name FROM attendances a JOIN users u ON u.id=a.user_id
        WHERE a.session_date=? AND COALESCE(a.site_id,0)=CAST(? AS INTEGER) ORDER BY name_key(u.last_name), name_key(u.first_name), u.id");
    $stmt->execute([$date, $site_id]);
    return $stmt->fetchAll();
}

function attendance_session_delete(string $date, int $site_id): int {
    $stmt = get_db()->prepare("DELETE FROM attendances WHERE session_date=? AND COALESCE(site_id,0)=CAST(? AS INTEGER)");
    $stmt->execute([$date, $site_id]);
    return $stmt->rowCount();
}

function attendance_session_label(string $date): string {
    $d = date_create($date);
    if (!$d) return $date;
    $days = [1 => 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
    return $days[(int)$d->format('N')] . ' ' . $d->format('d/m/Y') . ' à ' . $d->format('H\hi');
}

function attendance_create(array $data): void {
    get_db()->prepare("INSERT INTO attendances (user_id,session_date,status,notes,site_id,recorded_by_id) VALUES (?,?,?,?,?,?)")
        ->execute([$data['user_id'], $data['session_date'], $data['status'] ?? 'present', $data['notes'] ?? null, $data['site_id'] ?? null, $data['recorded_by_id'] ?? null]);
}

function attendance_update_status(int $id, string $status, ?string $notes = null): void {
    get_db()->prepare("UPDATE attendances SET status=?, notes=COALESCE(?, notes) WHERE id=?")->execute([$status, $notes, $id]);
}

// ---- Sites ----

function site_all(): array {
    return get_db()->query("SELECT * FROM sites ORDER BY name")->fetchAll();
}

// ---- Payments ----

function payment_records_paginated(int $page, int $per_page = 10): array {
    return paginate(
        "SELECT pr.*, u.first_name, u.last_name FROM payment_records pr JOIN users u ON pr.user_id=u.id ORDER BY name_key(u.last_name), name_key(u.first_name), u.id, pr.payment_date DESC",
        [], $page, $per_page
    );
}

function payment_record_create(array $data): void {
    get_db()->prepare("INSERT INTO payment_records (user_id,amount,payment_type,payment_method,payment_date,status,notes) VALUES (?,?,?,?,?,?,?)")
        ->execute([$data['user_id'], $data['amount'], $data['payment_type'] ?? null, $data['payment_method'] ?? null, $data['payment_date'], $data['status'] ?? 'paid', $data['notes'] ?? null]);
}

function total_revenue(): float {
    return (float)(get_db()->query("SELECT COALESCE(SUM(amount),0) FROM payment_records WHERE status='paid'")->fetchColumn());
}

// ---- Cotisations ----

// Notes des paiements repris du tableau : seul leur mois est connu, pas leur jour.
const FEE_IMPORT_NOTE = 'Repris du tableau des cotisations';

// Les paiements de juillet et août comptent pour la saison qui commence en septembre.
function fee_season(?string $date = null): int {
    $time = $date === null ? time() : strtotime($date);
    return (int)date('Y', $time) - ((int)date('n', $time) < 7 ? 1 : 0);
}

function member_due_set(int $user_id, int $season, ?float $amount): void {
    if ($amount === null) {
        get_db()->prepare('DELETE FROM member_dues WHERE user_id=? AND season_year=?')->execute([$user_id, $season]);
        return;
    }
    get_db()->prepare('INSERT INTO member_dues (user_id,season_year,amount,manual) VALUES (?,?,?,1)
        ON CONFLICT(user_id,season_year) DO UPDATE SET amount=excluded.amount, manual=1')->execute([$user_id, $season, $amount]);
}

/**
 * Situation d'un membre pour une saison. La cotisation est le tarif de son groupe,
 * sauf montant particulier saisi sur sa fiche. `due` et `remaining` sont null si
 * ni son groupe ni sa fiche n'ont de montant.
 */
function member_fee(int $user_id, int $season): array {
    $stmt = get_db()->prepare('SELECT g.name AS group_name, g.price_per_season AS group_price, d.amount AS own_amount
        FROM users u LEFT JOIN groups g ON g.id=u.group_id
        LEFT JOIN member_dues d ON d.user_id=u.id AND d.season_year=? AND d.manual=1 WHERE u.id=?');
    $stmt->execute([$season, $user_id]);
    $fee = $stmt->fetch() ?: ['group_name' => null, 'group_price' => null, 'own_amount' => null];

    $stmt = get_db()->prepare('SELECT * FROM payment_records WHERE user_id=? AND payment_date>=? AND payment_date<? ORDER BY payment_date DESC, id DESC');
    $stmt->execute([$user_id, "$season-07-01", ($season + 1) . '-07-01']);
    $fee['payments'] = $stmt->fetchAll();

    $paid = array_filter($fee['payments'], fn($p) => $p['status'] === 'paid');
    $fee['season'] = $season;
    $fee['paid'] = round(array_sum(array_column($paid, 'amount')), 2);
    $due = $fee['own_amount'] ?? $fee['group_price'];
    $fee['due'] = $due === null ? null : (float)$due;
    $fee['remaining'] = $due === null ? null : round($due - $fee['paid'], 2);
    return $fee;
}

function money(?float $amount): string {
    return $amount === null ? '—' : number_format($amount, 2, ',', "\u{a0}") . "\u{a0}€";
}

function payment_date_label(array $payment): string {
    return format_date($payment['payment_date'], $payment['notes'] === FEE_IMPORT_NOTE ? 'm/Y' : 'd/m/Y');
}

function payment_record_delete(int $id, int $user_id): void {
    get_db()->prepare('DELETE FROM payment_records WHERE id=? AND user_id=?')->execute([$id, $user_id]);
}

// ---- Helpers ----

function current_season(): array {
    $y = (int)date('Y');
    $m = (int)date('m');
    if ($m >= 9) return [$y . '-09-01', ($y+1) . '-06-30'];
    return [($y-1) . '-09-01', $y . '-06-30'];
}
