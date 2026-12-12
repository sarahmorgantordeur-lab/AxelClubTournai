<?php
admin_required();
$members = users_by_role('patineur');
$sites = site_all();
$me = auth_user();
require_once __DIR__ . '/../../includes/attendance_schedule.php';
// Aperçu pour le formulaire : patineurs qui seront mis absents s'ils ne sont pas cochés
if (isset($_GET['expected'])) {
    $when = date_create((string)($_GET['session_date'] ?? ''));
    $expected = $when ? attendance_expected($members, $when, (int)($_GET['site_id'] ?? 0) ?: null) : [];
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    echo json_encode([
        'groups'   => array_values(array_unique(array_column($expected, 'group'))),
        'absent'   => array_keys(array_filter($expected, fn($x) => !$x['attendance_id'])),
        'recorded' => array_keys(array_filter($expected, fn($x) => $x['attendance_id'])),
    ]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $when = !empty($_POST['session_date']) ? date_create((string)$_POST['session_date']) : false;
    if (!$when) {
        flash('Date de séance invalide.', 'error');
        redirect('/admin/attendance/record');
    }
    $date = $when->format('Y-m-d\TH:i');
    $site_id = (int)($_POST['site_id'] ?? 0) ?: null;
    $notes = trim($_POST['notes'] ?? '') ?: null;
    $expected = attendance_expected($members, $when, $site_id);
    $saved = $auto_absent = 0;
    get_db()->beginTransaction();
    foreach ($members as $m) {
        $status = $_POST['status'][$m['id']] ?? '';
        if (!in_array($status, ['present', 'absent'], true)) $status = '';
        $attendance_id = $expected[$m['id']]['attendance_id'] ?? null;
        if ($status && $attendance_id) {
            // Cours déjà encodé pour ce patineur (ex. arrivé en retard) : on corrige au lieu de doubler
            attendance_update_status($attendance_id, $status, $notes);
            $saved++;
            continue;
        }
        if (!$status) {
            // Neutre : absent si son groupe a cours et que rien n'est encore encodé, sinon rien
            if (!isset($expected[$m['id']]) || $attendance_id) continue;
            $status = 'absent';
            $auto_absent++;
        }
        attendance_create(['user_id'=>$m['id'],'session_date'=>$date,'status'=>$status,'notes'=>$notes,'site_id'=>$site_id,'recorded_by_id'=>$me['id']]);
        $saved++;
    }
    get_db()->commit();
    if (!$saved) {
        flash('Aucun patineur coché : rien n’a été enregistré.', 'error');
        redirect('/admin/attendance/record');
    }
    flash('Présences enregistrées.' . ($auto_absent ? " Absences ajoutées automatiquement : $auto_absent." : ''), 'success');
    redirect('/admin/attendance');
}
$__title = 'Enregistrer des présences - Admin';
$__extra_css = ['admin.css'];
$__body_class = 'admin-layout';
$__active = 'admin_att';
require __DIR__ . '/../../includes/header.php';
?>
<div class="container admin-container">
    <div class="page-header"><h2>Enregistrer des présences</h2><a href="/admin/attendance" class="btn btn-secondary">Retour</a></div>
    <section class="admin-section attendance-section"><div class="admin-section-body">
    <form method="POST" class="form">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <div class="form-row">
            <div class="form-group">
                <label>Date et heure *</label>
                <input type="datetime-local" name="session_date" value="<?= (new DateTime('now', new DateTimeZone('Europe/Brussels')))->format('Y-m-d\TH:i') ?>" required>
            </div>
            <div class="form-group">
                <label>Site</label>
                <select name="site_id" style="width:100%;padding:10px 14px;border:1px solid var(--silver-light);border-radius:var(--radius-sm);background:var(--crystal-white);font-size:.95rem;">
                    <option value="">-- Tous les sites --</option>
                    <?php foreach ($sites as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-group"><label>Notes globales</label><input type="text" name="notes" placeholder="Remarques éventuelles..."></div>
        <?php if ($members): ?>
        <p class="attendance-hint" id="attendance-hint" role="status" hidden></p>
        <div class="table-container" style="margin-top:var(--space-md);"><table class="table attendance-table">
            <thead><tr><th>Membre</th><th>Groupe</th><th>Neutre</th><th>Présent</th><th>Absent</th></tr></thead>
            <tbody>
            <?php foreach ($members as $m): $mg = user_group($m['id']); ?>
            <tr data-member="<?= $m['id'] ?>">
                <td><strong><?= e($m['first_name']) ?> <?= e($m['last_name']) ?></strong> <span class="attendance-expected" hidden></span></td>
                <td><?= e($mg ? $mg['name'] : '-') ?></td>
                <?php foreach (['' => 'Neutre', 'present' => 'Présent', 'absent' => 'Absent'] as $status => $status_label): ?>
                <td><label class="attendance-choice attendance-choice-<?= $status ?: 'neutral' ?>"><input type="radio" name="status[<?= $m['id'] ?>]" value="<?= $status ?>" aria-label="<?= $status_label ?>"<?= $status===''?' checked':'' ?>><span><?= $status_label ?></span></label></td>
                <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php else: ?>
        <p style="color:var(--text-light)">Aucun patineur inscrit.</p>
        <?php endif; ?>
        <div style="display:flex;gap:var(--space-sm);margin-top:var(--space-md);">
            <button type="submit" class="btn btn-primary">Enregistrer</button>
            <a href="/admin/attendance" class="btn btn-secondary">Annuler</a>
        </div>
    </form>
    </div></section>
</div>
<script>
// Indique qui sera mis absent automatiquement selon la date, l'heure et le site
(() => {
    const hint = document.getElementById('attendance-hint');
    if (!hint) return;
    const date = document.querySelector('[name="session_date"]');
    const site = document.querySelector('[name="site_id"]');
    let last = 0;
    const refresh = async () => {
        const call = ++last;
        let data = null;
        try {
            const query = new URLSearchParams({ expected: 1, session_date: date.value, site_id: site.value });
            const response = date.value ? await fetch('/admin/attendance/record?' + query) : null;
            if (response?.ok) data = await response.json();
        } catch (e) { /* l'aperçu est facultatif, le serveur décide à l'enregistrement */ }
        if (call !== last) return;
        hint.hidden = !data;
        if (data) {
            hint.textContent = data.groups.length
                ? 'Cours prévu pour : ' + data.groups.join(', ') + '. Les patineurs de ces groupes laissés sur « Neutre » seront mis absents.'
                : 'Aucun groupe n’a cours à cette date et cette heure : les patineurs laissés sur « Neutre » ne seront pas enregistrés.';
        }
        document.querySelectorAll('tr[data-member]').forEach(row => {
            const id = Number(row.dataset.member);
            const tag = row.querySelector('.attendance-expected');
            const text = data?.absent.includes(id) ? 'Attendu' : data?.recorded.includes(id) ? 'Déjà encodé' : '';
            tag.textContent = text;
            tag.hidden = !text;
        });
    };
    date.addEventListener('change', refresh);
    site.addEventListener('change', refresh);
    refresh();
})();
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
