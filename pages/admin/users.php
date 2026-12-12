<?php
admin_required();
if (($_GET['export'] ?? '') === 'xlsx') {
    require __DIR__ . '/../../includes/member_export.php';
    export_members(get_db());
    exit;
}
$role_filter = in_array($_GET['role'] ?? '', ['patineur','parent','admin'], true) ? $_GET['role'] : '';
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
$__title = 'Gestion des Membres - Axel Club';
$__extra_css = ['admin.css'];
$__body_class = 'admin-layout';
$__active = 'admin_users';
require __DIR__ . '/../../includes/header.php';
?>
<div class="container admin-container">
    <div class="page-header">
        <h2>Gestion des Membres</h2>
        <a href="/admin/users?export=xlsx" class="btn btn-outline">Exporter tous les e-mails (Excel)</a>
        <a href="/admin/users/create" class="btn btn-primary">+ Ajouter</a>
    </div>
    <form method="get" style="display:flex;flex-wrap:wrap;gap:.5rem;margin-bottom:1rem">
        <input type="hidden" name="role" value="<?= e($role_filter) ?>">
        <input type="search" name="q" value="<?= e($q) ?>" aria-label="Nom ou prénom" placeholder="Nom ou prénom">
        <button class="btn btn-primary">Rechercher</button>
        <a href="/admin/users" class="btn btn-outline">Réinitialiser</a>
    </form>
    <div style="margin-bottom:var(--space-md);display:flex;gap:.5rem;flex-wrap:wrap;">
        <a href="?role=&amp;q=<?= urlencode($q) ?>" class="btn btn-sm <?= !$role_filter?'btn-primary':'btn-outline' ?>">Tous</a>
        <a href="?role=patineur&amp;q=<?= urlencode($q) ?>" class="btn btn-sm <?= $role_filter==='patineur'?'btn-primary':'btn-outline' ?>">Patineurs</a>
        <a href="?role=parent&amp;q=<?= urlencode($q) ?>" class="btn btn-sm <?= $role_filter==='parent'?'btn-primary':'btn-outline' ?>">Parents</a>
        <a href="?role=admin&amp;q=<?= urlencode($q) ?>" class="btn btn-sm <?= $role_filter==='admin'?'btn-primary':'btn-outline' ?>">Admins</a>
    </div>
    <section class="admin-section"><div class="admin-section-body">
        <?php if ($users): ?>
        <div class="table-container"><table class="table">
            <thead><tr><th>Nom</th><th>Email</th><th>Rôles</th><th>Groupe</th><th>Statut</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): $ug=user_group($u['id']); ?>
            <tr>
                <td><strong><?= e($u['first_name']) ?> <?= e($u['last_name']) ?></strong></td>
                <td><?= e($u['email']) ?></td>
                <td><?php foreach($u['roles'] as $r): ?><span class="badge badge-info" style="margin-right:2px;"><?= e($r) ?></span><?php endforeach; ?></td>
                <td><?= e($ug ? $ug['name'] : '-') ?></td>
                <td><span class="badge <?= $u['status']==='active'?'badge-success':'badge-warning' ?>"><?= e($u['status']) ?></span></td>
                <td class="table-actions">
                    <a href="/admin/users/<?= $u['id'] ?>/edit" class="btn btn-secondary btn-sm">Modifier</a>
                    <a href="/admin/users/<?= $u['id'] ?>/payments" class="btn btn-outline btn-sm">Paiements</a>
                    <form method="POST" action="/admin/users/<?= $u['id'] ?>/delete" style="display:inline;" onsubmit="return confirm('Supprimer <?= e($u['first_name']) ?> ?');">
                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                    </form>
                </td>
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
<?php require __DIR__ . '/../../includes/footer.php'; ?>
