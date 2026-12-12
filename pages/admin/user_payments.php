<?php
admin_required();
$uid = (int)($GLOBALS['user_id'] ?? 0);
$user = user_find($uid);
if (!$user) { flash('Utilisateur introuvable.', 'error'); redirect('/admin/users'); }
$current = fee_season();
$season = (int)($_GET['year'] ?? 0) ?: $current;
$fee = member_fee($uid, $season);
// Anciens montants saisis poste par poste : gardés pour consultation
$stmt = get_db()->prepare('SELECT * FROM season_payments WHERE user_id=? ORDER BY season_year DESC');
$stmt->execute([$uid]);
$posts = ['licence' => 'Licence', 'saison_tournai' => 'Saison Tournai', 'wasquehal_p1' => 'Wasquehal P1', 'wasquehal_p2' => 'Wasquehal P2', 'competitions' => 'Compétitions'];
$old_rows = [];
foreach ($stmt->fetchAll() as $row) {
    foreach ($posts as $key => $label) {
        if ((float)$row[$key . '_due'] || (float)$row[$key . '_paid']) {
            $old_rows[] = [$row['season_year'], $label, (float)$row[$key . '_due'], (float)$row[$key . '_paid']];
        }
    }
    if (trim($row['notes'] ?? '') !== '') $old_rows[] = [$row['season_year'], 'Note : ' . $row['notes'], null, null];
}
$__title = 'Paiements de ' . $user['first_name'] . ' - Admin';
$__extra_css = ['admin.css'];
$__body_class = 'admin-layout';
$__active = 'admin_pay';
require __DIR__ . '/../../includes/header.php';
?>
<div class="container admin-container">
    <div class="page-header">
        <h2>Paiements — <?= e($user['first_name']) ?> <?= e($user['last_name']) ?></h2>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
            <a href="/admin/payments/add?user_id=<?= $uid ?>" class="btn btn-primary btn-sm">+ Enregistrer un virement</a>
            <a href="/admin/users/<?= $uid ?>/edit" class="btn btn-secondary btn-sm">Modifier</a>
            <a href="/admin/users" class="btn btn-outline btn-sm">Retour</a>
        </div>
    </div>

    <section class="admin-section">
        <h3>Saison <?= $season ?>-<?= $season + 1 ?></h3>
        <div class="admin-section-body">
            <p style="display:flex;gap:.25rem;flex-wrap:wrap;">
                <?php foreach ([$current - 1, $current, $current + 1] as $y): ?>
                <a href="?year=<?= $y ?>" class="btn btn-sm <?= $y === $season ? 'btn-primary' : 'btn-outline' ?>"><?= $y ?>-<?= $y + 1 ?></a>
                <?php endforeach; ?>
            </p>
            <?php require __DIR__ . '/../../includes/fee_summary.php'; ?>
            <form method="POST" action="/admin/users/<?= $uid ?>/payments/update" class="form">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="year" value="<?= $season ?>">
                <div class="form-group">
                    <label for="own-amount">Montant particulier (€)</label>
                    <input type="number" id="own-amount" name="amount" step="0.01" min="0" value="<?= e($fee['own_amount']) ?>" placeholder="<?= e($fee['group_price']) ?>" style="max-width:220px;">
                    <p><small>Laissez vide pour appliquer le tarif du groupe :
                        <?= e($fee['group_name'] ? $fee['group_name'] . ', ' . ($fee['group_price'] === null ? 'aucun tarif indiqué' : money((float)$fee['group_price'])) : 'ce membre n’a pas de groupe') ?>.</small></p>
                </div>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </form>
        </div>
    </section>

    <section class="admin-section" style="margin-top:var(--space-lg);">
        <h3>Virements et paiements de la saison</h3>
        <div class="admin-section-body">
        <?php if ($fee['payments']): ?>
        <div class="table-container"><table class="table">
            <thead><tr><th>Date</th><th>Type</th><th>Méthode</th><th>Montant</th><th>Statut</th><th>Notes</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($fee['payments'] as $r): ?>
            <tr>
                <td><?= e(payment_date_label($r)) ?></td>
                <td><?= e($r['payment_type'] ?? '-') ?></td>
                <td><?= e($r['payment_method'] ?? '-') ?></td>
                <td><?= e(money((float)$r['amount'])) ?></td>
                <td><span class="badge <?= $r['status'] === 'paid' ? 'badge-success' : 'badge-warning' ?>"><?= $r['status'] === 'paid' ? 'Payé' : 'En attente' ?></span></td>
                <td><?= e($r['notes'] ?? '-') ?></td>
                <td>
                    <form method="POST" action="/admin/users/<?= $uid ?>/payments/update" onsubmit="return confirm('Supprimer ce paiement ? Le reste à payer sera recalculé.');">
                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="year" value="<?= $season ?>">
                        <button type="submit" name="delete_payment" value="<?= (int)$r['id'] ?>" class="btn btn-danger btn-sm">Supprimer</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php else: ?>
        <p style="color:var(--text-light)">Aucun paiement enregistré pour cette saison.</p>
        <?php endif; ?>
        </div>
    </section>

    <?php if ($old_rows): ?>
    <section class="admin-section" style="margin-top:var(--space-lg);">
        <h3>Anciens montants par poste (non comptés)</h3>
        <div class="admin-section-body">
        <div class="table-container"><table class="table">
            <thead><tr><th>Année</th><th>Poste</th><th>Dû</th><th>Payé</th></tr></thead>
            <tbody>
            <?php foreach ($old_rows as [$y, $label, $due, $paid]): ?>
            <tr><td><?= (int)$y ?></td><td><?= e($label) ?></td><td><?= e(money($due)) ?></td><td><?= e(money($paid)) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        </div>
    </section>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
