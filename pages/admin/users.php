<?php
admin_required();
$role_filter = in_array($_GET['role'] ?? '', ['patineur','parent','admin'], true) ? $_GET['role'] : '';
$export = $_GET['export'] ?? '';
if ($export === 'xlsx' || $export === 'licences') {
    require __DIR__ . '/../../includes/member_export.php';
    $export === 'licences' ? export_licenses(get_db(), $role_filter) : export_members(get_db(), $role_filter);
    exit;
}
$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$params = [];
$where = 'WHERE 1=1';
if ($role_filter) {
    $where .= ' AND roles LIKE ?';
    $params[] = '%"' . $role_filter . '"%';
}
foreach (preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $term) {
    $where .= " AND instr(name_key(first_name || ' ' || last_name), ?) > 0";
    $params[] = name_key($term);
}
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;
$stmt = get_db()->prepare("SELECT COUNT(*) FROM users $where");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$total_pages = max(1, (int)ceil($total / $per_page));
$page = min($page, $total_pages);
$offset = ($page-1)*$per_page;
$stmt = get_db()->prepare("SELECT * FROM users $where ORDER BY name_key(last_name), name_key(first_name), id LIMIT $per_page OFFSET $offset");
$stmt->execute($params);
$users = $stmt->fetchAll();
$users = array_map('decode_user', $users);
$role_tabs = [
    ''         => ['Tous', 'membre', 'membres'],
    'patineur' => ['Patineurs', 'patineur', 'patineurs'],
    'parent'   => ['Parents', 'parent', 'parents'],
    'admin'    => ['Admins', 'admin', 'admins'],
];
// Effectif complet de chaque onglet, indépendant de la recherche
$role_counts = ['' => (int)get_db()->query('SELECT COUNT(*) FROM users')->fetchColumn()];
$stmt = get_db()->prepare('SELECT COUNT(*) FROM users WHERE roles LIKE ?');
foreach (['patineur', 'parent', 'admin'] as $role) {
    $stmt->execute(['%"' . $role . '"%']);
    $role_counts[$role] = (int)$stmt->fetchColumn();
}
$role_total = $role_counts[$role_filter];
$role_total_label = $role_total . ' ' . $role_tabs[$role_filter][$role_total > 1 ? 2 : 1];
$show_fees = $role_filter === '' || $role_filter === 'patineur';
$__title = 'Gestion des Membres - Axel Club';
$__extra_css = ['admin.css'];
$__body_class = 'admin-layout';
$__active = 'admin_users';
require __DIR__ . '/../../includes/header.php';
?>
<div class="container admin-container">
    <div class="page-header">
        <h2>Gestion des Membres</h2>
        <div class="member-exports">
            <?php foreach (['xlsx' => 'Exporter les e-mails (Excel)', 'licences' => 'Exporter les licences (Excel)'] as $type => $export_label): ?>
            <details class="export-menu" name="member-export">
                <summary class="btn btn-outline"><?= e($export_label) ?> <span class="export-menu-arrow" aria-hidden="true"></span></summary>
                <div class="export-menu-list">
                    <?php foreach ($role_tabs as $role => [$label]): ?>
                    <a href="/admin/users?export=<?= $type ?>&amp;role=<?= e($role) ?>"><?= e($label) ?> <span class="member-tab-count"><?= $role_counts[$role] ?></span></a>
                    <?php endforeach; ?>
                </div>
            </details>
            <?php endforeach; ?>
        </div>
        <a href="/admin/users/create" class="btn btn-primary">+ Ajouter</a>
    </div>
    <form method="get" class="member-search" role="search">
        <input type="hidden" name="role" value="<?= e($role_filter) ?>">
        <svg class="member-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <input type="search" name="q" value="<?= e($q) ?>" aria-label="Rechercher un membre par nom ou prénom" placeholder="Nom ou prénom…" autocomplete="off">
        <?php if ($q !== ''): ?>
        <a href="?role=<?= e($role_filter) ?>" class="member-search-clear" aria-label="Effacer la recherche" title="Effacer la recherche">&times;</a>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary btn-sm">Rechercher</button>
    </form>
    <nav class="member-tabs" aria-label="Filtrer par rôle">
        <?php foreach ($role_tabs as $role => [$label]): ?>
        <a href="?role=<?= e($role) ?>&amp;q=<?= urlencode($q) ?>" class="btn btn-sm <?= $role_filter===$role?'btn-primary':'btn-outline' ?>"<?= $role_filter===$role?' aria-current="page"':'' ?>><?= e($label) ?> <span class="member-tab-count"><?= $role_counts[$role] ?></span></a>
        <?php endforeach; ?>
    </nav>
    <p class="member-count">
        <?php if ($q !== ''): ?>
        <strong><?= $total ?> résultat<?= $total > 1 ? 's' : '' ?></strong> pour « <?= e($q) ?> » sur <?= e($role_total_label) ?>
        <?php else: ?>
        <strong><?= e($role_total_label) ?></strong> au total
        <?php endif; ?>
    </p>
    <section class="admin-section"><div class="admin-section-body">
        <?php if ($users): ?>
        <div class="table-container"><table class="table">
            <thead><tr><th>Nom</th><th>Rôles</th><th>Groupe</th><?php if ($show_fees): ?><th>Payé</th><th>Reste à payer</th><?php elseif ($role_filter === 'parent'): ?><th>Parent de</th><?php endif; ?><th>Statut</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): $ug=user_group($u['id']);
                $is_skater = user_has_role($u, 'patineur');
                $is_parent = user_has_role($u, 'parent');
                // Une ligne par enfant, son groupe en regard dans la colonne Groupe
                $children = $child_groups = '';
                foreach ($is_parent ? user_get_children($u['id']) : [] as $c) {
                    $children .= '<div class="child-line"><a href="/admin/users/' . (int)$c['id'] . '/edit">' . e($c['first_name'] . ' ' . $c['last_name']) . '</a></div>';
                    $child_groups .= '<div class="child-line">' . e(user_group($c['id'])['name'] ?? '-') . '</div>';
                }
                $show_children = $is_parent && ($role_filter === 'parent' || !$is_skater);
                $children = $children ?: 'Aucun patineur lié'; ?>
            <tr>
                <td><?php if ($is_skater): ?><button type="button" class="member-open" data-profile="profile-<?= (int)$u['id'] ?>" aria-haspopup="dialog" title="Voir le profil et les contacts d’urgence"><?= e($u['first_name']) ?> <?= e($u['last_name']) ?></button><?php else: ?><strong><?= e($u['first_name']) ?> <?= e($u['last_name']) ?></strong><?php endif; ?></td>
                <td><?php foreach($u['roles'] as $r): ?><span class="badge badge-info" style="margin-right:2px;"><?= e($r) ?></span><?php endforeach; ?></td>
                <td><?= $show_children ? ($child_groups ?: '-') : e($ug ? $ug['name'] : '-') ?></td>
                <?php if ($role_filter === 'parent'): ?>
                <td><?= $children ?></td>
                <?php elseif ($show_fees && $show_children): ?>
                <td colspan="2"><div class="parent-of"><small>Parent de :</small><div><?= $children ?></div></div></td>
                <?php elseif ($show_fees): $fee = $is_skater ? member_fee((int)$u['id'], fee_season()) : null; $left = $fee['remaining'] ?? null; ?>
                <td class="fee-cell"><?= e($fee ? money($fee['paid']) : '-') ?></td>
                <td class="fee-cell <?= $left === null ? '' : ($left > 0 ? 'is-due' : 'is-paid') ?>"><?= e(!$fee ? '-' : ($left === null ? 'À définir' : money(max(0, $left)))) ?></td>
                <?php endif; ?>
                <td><span class="badge <?= $u['status']==='active'?'badge-success':'badge-warning' ?>"><?= e($u['status']) ?></span></td>
                <td><div class="table-actions member-actions">
                    <a href="/admin/users/<?= $u['id'] ?>/edit" class="btn btn-secondary btn-sm">Modifier</a>
                    <?php if ($is_skater || !$is_parent): ?><a href="/admin/users/<?= $u['id'] ?>/payments" class="btn btn-outline btn-sm">Paiements</a><?php endif; ?>
                    <form method="POST" action="/admin/users/<?= $u['id'] ?>/delete" onsubmit="return confirm('Supprimer <?= e($u['first_name']) ?> ?');">
                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                    </form>
                </div></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php if ($total_pages > 1): ?>
        <div style="display:flex;gap:.5rem;margin-top:var(--space-md);justify-content:center;flex-wrap:wrap;">
            <?php for($p=1;$p<=$total_pages;$p++): ?>
            <a href="?<?= e(http_build_query(['role'=>$role_filter,'q'=>$q,'page'=>$p])) ?>" class="btn btn-sm <?= $p===$page?'btn-primary':'btn-outline' ?>"><?= $p ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
        <?php else: ?>
        <div class="empty-state"><div class="empty-state-icon">👥</div><h3>Aucun utilisateur</h3><a href="/admin/users/create" class="btn btn-primary">Ajouter</a></div>
        <?php endif; ?>
    </div></section>
</div>
<?php foreach ($users as $member) {
    if (user_has_role($member, 'patineur')) require __DIR__ . '/../../includes/member_modal.php';
} ?>
<script>
// Fiche d'un patineur : s'ouvre sur son nom, se ferme avec ×, Échap ou un clic à côté
document.querySelectorAll('.member-open').forEach(b => b.addEventListener('click', () => document.getElementById(b.dataset.profile).showModal()));
document.querySelectorAll('.member-modal').forEach(d => d.addEventListener('click', e => { if (e.target === d) d.close(); }));
// Ferme les menus d'export après un choix, un clic à l'extérieur ou Échap
(() => {
    const close = () => document.querySelectorAll('.export-menu[open]').forEach(m => { m.open = false; });
    document.addEventListener('click', e => { if (!e.target.closest('.export-menu summary')) close(); });
    document.addEventListener('keydown', e => {
        if (e.key !== 'Escape') return;
        document.activeElement.closest('.export-menu')?.querySelector('summary').focus();
        close();
    });
})();
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
