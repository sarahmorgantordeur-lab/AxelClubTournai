<?php
admin_required();
$per_page = 30;
$total = attendance_session_count();
$total_pages = max(1, (int)ceil($total / $per_page));
$page = min(max(1, (int)($_GET['page'] ?? 1)), $total_pages);
$sessions = attendance_sessions($per_page, ($page - 1) * $per_page);
$status_labels = ['present' => 'Présents', 'absent' => 'Absents'];
$__title = 'Présences - Admin';
$__extra_css = ['admin.css'];
$__body_class = 'admin-layout';
$__active = 'admin_att';
require __DIR__ . '/../../includes/header.php';
?>
<div class="container admin-container">
    <div class="page-header">
        <h2>Gestion des Présences</h2>
        <a href="/admin/attendance/record" class="btn btn-primary">+ Enregistrer</a>
    </div>
    <section class="admin-section"><div class="admin-section-body">
        <?php if ($sessions): ?>
        <p class="member-count"><strong><?= $total ?> séance<?= $total > 1 ? 's' : '' ?></strong>, de la plus récente à la plus ancienne. Cliquez sur une séance pour voir les présents et les absents.</p>
        <ul class="session-list">
            <?php foreach ($sessions as $i => $s): ?>
            <li>
                <button type="button" class="session-open" data-profile="session-<?= $i ?>" aria-haspopup="dialog">
                    <span class="session-when"><?= e(attendance_session_label($s['session_date'])) ?></span>
                    <span class="session-site"><?= e($s['site_name'] ?? 'Tous les sites') ?></span>
                    <span class="session-counts">
                        <span class="badge badge-success"><?= (int)$s['present'] ?> présent<?= $s['present'] > 1 ? 's' : '' ?></span>
                        <span class="badge badge-danger"><?= (int)$s['absent'] ?> absent<?= $s['absent'] > 1 ? 's' : '' ?></span>
                    </span>
                </button>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php if ($total_pages > 1): ?>
        <div style="display:flex;gap:.5rem;margin-top:var(--space-md);justify-content:center;flex-wrap:wrap;">
            <?php for ($p = 1; $p <= $total_pages; $p++): ?>
            <a href="?page=<?= $p ?>" class="btn btn-sm <?= $p === $page ? 'btn-primary' : 'btn-outline' ?>"><?= $p ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
        <?php else: ?>
        <div class="empty-state"><div class="empty-state-icon">📋</div><h3>Aucune présence enregistrée</h3><a href="/admin/attendance/record" class="btn btn-primary">Enregistrer une présence</a></div>
        <?php endif; ?>
    </div></section>
</div>
<?php foreach ($sessions as $i => $s):
    $people = attendance_session_people($s['session_date'], (int)$s['site_id']);
    $by_status = [];
    foreach ($people as $p) $by_status[$p['status']][] = $p;
    $query = http_build_query(['date' => $s['session_date'], 'site' => (int)$s['site_id']]); ?>
<dialog class="member-modal" id="session-<?= $i ?>" aria-labelledby="session-title-<?= $i ?>">
    <header class="member-modal-header">
        <span class="member-modal-avatar" aria-hidden="true">📋</span>
        <div>
            <h2 id="session-title-<?= $i ?>"><?= e(attendance_session_label($s['session_date'])) ?></h2>
            <p><?= e($s['site_name'] ?? 'Tous les sites') ?></p>
        </div>
        <form method="dialog"><button class="member-modal-close" aria-label="Fermer">&times;</button></form>
    </header>
    <div class="member-modal-body">
        <?php foreach ($status_labels + array_fill_keys(array_diff(array_keys($by_status), array_keys($status_labels)), 'Autres') as $status => $label): $list = $by_status[$status] ?? []; ?>
        <section class="session-people session-people-<?= e($status) ?>">
            <h3><?= e($label) ?> (<?= count($list) ?>)</h3>
            <?php if ($list): ?>
            <ul><?php foreach ($list as $p): ?><li><?= e($p['first_name']) ?> <?= e($p['last_name']) ?><?= $status === 'excused' ? ' (excusé)' : '' ?></li><?php endforeach; ?></ul>
            <?php else: ?><p>Personne.</p><?php endif; ?>
        </section>
        <?php endforeach; ?>
        <?php if (($s['notes'] ?? '') !== ''): ?>
        <section><h3>Notes</h3><p><?= e($s['notes']) ?></p></section>
        <?php endif; ?>
    </div>
    <footer class="member-modal-footer">
        <form method="POST" action="/admin/attendance/session?<?= e($query) ?>" onsubmit="return confirm('Supprimer cette séance et ses <?= (int)$s['total'] ?> présences ?');" style="margin-right:auto;">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <button type="submit" name="delete" value="1" class="btn btn-danger btn-sm">Supprimer</button>
        </form>
        <a href="/admin/attendance/session?<?= e($query) ?>" class="btn btn-primary btn-sm">Modifier</a>
    </footer>
</dialog>
<?php endforeach; ?>
<script>
// Détail d'une séance : s'ouvre au clic, se ferme avec ×, Échap ou un clic à côté
document.querySelectorAll('.session-open').forEach(b => b.addEventListener('click', () => document.getElementById(b.dataset.profile).showModal()));
document.querySelectorAll('.member-modal').forEach(d => d.addEventListener('click', e => { if (e.target === d) d.close(); }));
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
