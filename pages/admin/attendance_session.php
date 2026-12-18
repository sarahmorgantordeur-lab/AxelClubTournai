<?php
admin_required();
$date = (string)($_GET['date'] ?? '');
$site_id = (int)($_GET['site'] ?? 0);
$people = $date !== '' ? attendance_session_people($date, $site_id) : [];
if (!$people) { flash('Séance introuvable.', 'error'); redirect('/admin/attendance'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['delete'])) {
        $count = attendance_session_delete($date, $site_id);
        flash("Séance supprimée ($count présence" . ($count > 1 ? 's' : '') . ').', 'success');
        redirect('/admin/attendance');
    }
    $when = date_create((string)($_POST['session_date'] ?? ''));
    if (!$when) { flash('Date de séance invalide.', 'error'); redirect('/admin/attendance/session?' . http_build_query(['date' => $date, 'site' => $site_id])); }
    $new_date = $when->format('Y-m-d\TH:i');
    $new_site = (int)($_POST['site_id'] ?? 0);
    $moved = $new_date !== $date || $new_site !== $site_id;
    if ($moved && attendance_session_people($new_date, $new_site)) {
        flash('Une autre séance existe déjà à cette date, cette heure et ce site.', 'error');
        redirect('/admin/attendance/session?' . http_build_query(['date' => $date, 'site' => $site_id]));
    }
    $notes = trim((string)($_POST['notes'] ?? '')) ?: null;
    $pdo = get_db();
    $pdo->beginTransaction();
    $update = $pdo->prepare('UPDATE attendances SET session_date=?, site_id=?, status=?, notes=? WHERE id=?');
    $remove = $pdo->prepare('DELETE FROM attendances WHERE id=?');
    foreach ($people as $p) {
        $status = $_POST['status'][$p['id']] ?? $p['status'];
        if ($status === 'remove') { $remove->execute([$p['id']]); continue; }
        if (!in_array($status, ['present', 'absent'], true)) $status = $p['status'];
        $update->execute([$new_date, $new_site ?: null, $status, $notes, $p['id']]);
    }
    $pdo->commit();
    flash('Séance modifiée.', 'success');
    redirect('/admin/attendance');
}
$sites = site_all();
$notes = '';
foreach ($people as $p) if (($p['notes'] ?? '') !== '') { $notes = $p['notes']; break; }
$__title = 'Modifier une séance - Admin';
$__extra_css = ['admin.css'];
$__body_class = 'admin-layout';
$__active = 'admin_att';
require __DIR__ . '/../../includes/header.php';
?>
<div class="container admin-container">
    <div class="page-header"><h2>Modifier la séance</h2><a href="/admin/attendance" class="btn btn-secondary">Retour</a></div>
    <section class="admin-section attendance-section"><div class="admin-section-body">
    <form method="POST" class="form">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <div class="form-row">
            <div class="form-group">
                <label>Date et heure *</label>
                <input type="datetime-local" name="session_date" value="<?= e(date_create($date) ? date_create($date)->format('Y-m-d\TH:i') : '') ?>" required>
            </div>
            <div class="form-group">
                <label>Site</label>
                <select name="site_id" style="width:100%;padding:10px 14px;border:1px solid var(--silver-light);border-radius:var(--radius-sm);background:var(--crystal-white);font-size:.95rem;">
                    <option value="0">-- Tous les sites --</option>
                    <?php foreach ($sites as $s): ?><option value="<?= $s['id'] ?>"<?= (int)$s['id'] === $site_id ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-group"><label>Notes globales</label><input type="text" name="notes" value="<?= e($notes) ?>" placeholder="Remarques éventuelles..."></div>
        <div class="table-container" style="margin-top:var(--space-md);"><table class="table attendance-table">
            <thead><tr><th>Membre</th><th>Groupe</th><th>Présent</th><th>Absent</th><th>Retirer</th></tr></thead>
            <tbody>
            <?php foreach ($people as $p): $g = user_group((int)$p['user_id']); ?>
            <tr>
                <td><strong><?= e($p['first_name']) ?> <?= e($p['last_name']) ?></strong></td>
                <td><?= e($g['name'] ?? '-') ?></td>
                <?php foreach (['present' => ['Présent', 'present'], 'absent' => ['Absent', 'absent'], 'remove' => ['Retirer', 'neutral']] as $status => [$label, $class]): ?>
                <td><label class="attendance-choice attendance-choice-<?= $class ?>"><input type="radio" name="status[<?= (int)$p['id'] ?>]" value="<?= $status ?>" aria-label="<?= $label ?>"<?= $p['status'] === $status ? ' checked' : '' ?>><span><?= $label ?></span></label></td>
                <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <p><small>« Retirer » enlève la personne de cette séance.</small></p>
        <div style="display:flex;gap:var(--space-sm);margin-top:var(--space-md);flex-wrap:wrap;">
            <button type="submit" class="btn btn-primary">Enregistrer</button>
            <a href="/admin/attendance" class="btn btn-secondary">Annuler</a>
            <button type="submit" name="delete" value="1" class="btn btn-danger" style="margin-left:auto;" formnovalidate onclick="return confirm('Supprimer toute la séance ?');">Supprimer la séance</button>
        </div>
    </form>
    </div></section>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
