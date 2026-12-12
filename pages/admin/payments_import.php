<?php
admin_required();
require_once __DIR__ . '/../../includes/fee_import.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['confirm'])) {
        $parsed = $_SESSION['fee_import'] ?? null;
        unset($_SESSION['fee_import']);
        if (!$parsed) { flash('Choisissez à nouveau le fichier.', 'error'); redirect('/admin/payments/import'); }
        $count = fee_import($parsed);
        flash("Virements enregistrés pour $count patineur" . ($count > 1 ? 's' : '') . '.', 'success');
        redirect('/admin/payments');
    }
    unset($_SESSION['fee_import']);
    $file = $_FILES['csv'] ?? null;
    if (!$file || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 1048576) {
        flash('Choisissez un fichier CSV de moins de 1 Mo.', 'error');
    } else {
        try {
            $_SESSION['fee_import'] = fee_parse_csv(file_get_contents($file['tmp_name']));
        } catch (RuntimeException $e) {
            flash($e->getMessage(), 'error');
        }
    }
    redirect('/admin/payments/import');
}
$parsed = $_SESSION['fee_import'] ?? null;
$match = $parsed ? fee_match($parsed) : null;
$__title = 'Importer les cotisations - Admin';
$__extra_css = ['admin.css'];
$__body_class = 'admin-layout';
$__active = 'admin_pay';
require __DIR__ . '/../../includes/header.php';
?>
<div class="container admin-container">
    <div class="page-header"><h2>Importer les cotisations</h2><a href="/admin/payments" class="btn btn-secondary">Retour</a></div>
    <section class="admin-section"><div class="admin-section-body">
        <form method="POST" enctype="multipart/form-data" class="form">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <div class="form-group"><label for="fee-csv">Tableau des cotisations (CSV)</label><input type="file" id="fee-csv" name="csv" accept=".csv,text/csv" required></div>
            <button type="submit" class="btn <?= $match ? 'btn-outline' : 'btn-primary' ?>">Vérifier le fichier</button>
        </form>
        <p><small>Seuls les virements sont repris : la cotisation est celle du groupe. Rien n’est enregistré avant votre confirmation. Les personnes absentes du site sont ignorées.</small></p>
    </div></section>

    <?php if ($match): ?>
    <section class="admin-section" style="margin-top:var(--space-lg);">
        <h3>À enregistrer : <?= count($match['ready']) ?> — Saison <?= $parsed['season'] ?>-<?= $parsed['season'] + 1 ?></h3>
        <div class="admin-section-body">
        <?php if ($match['ready']): ?>
        <div class="table-container"><table class="table">
            <thead><tr><th>Patineur</th><th>Virements</th><th>Groupe</th><th>Cotisation</th><th>Reste</th></tr></thead>
            <tbody>
            <?php foreach ($match['ready'] as $r): $due = $r['fee']; ?>
            <tr>
                <td><strong><?= e($r['user']['last_name']) ?> <?= e($r['user']['first_name']) ?></strong><br><small><?= e($r['user']['email']) ?></small></td>
                <td><?php foreach ($r['payments'] as $date => $amount): ?><?= e(format_date($date, 'm/Y')) ?> : <?= e(money($amount)) ?><br><?php endforeach; ?><?= $r['payments'] ? '' : '—' ?></td>
                <td><?= e($r['group_name'] ?? '—') ?></td>
                <td><?= e(money($due)) ?><?php if ($r['due'] !== null && $r['due'] !== $due): ?><br><small>Total dans le fichier : <?= e(money($r['due'])) ?></small><?php endif; ?></td>
                <td><?= e(money($due === null ? null : round($due - array_sum($r['payments']), 2))) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <form method="POST" style="margin-top:var(--space-md);">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <button type="submit" name="confirm" value="1" class="btn btn-primary">Enregistrer ces virements</button>
        </form>
        <?php else: ?><p>Aucune ligne ne correspond à un patineur du site.</p><?php endif; ?>
        </div>
    </section>
    <?php if ($match['skipped']): ?>
    <section class="admin-section" style="margin-top:var(--space-lg);">
        <h3>Ignorés : <?= count($match['skipped']) ?></h3>
        <div class="admin-section-body"><div class="table-container"><table class="table">
            <thead><tr><th>Nom dans le fichier</th><th>Raison</th></tr></thead>
            <tbody>
            <?php foreach ($match['skipped'] as $r): ?>
            <tr><td><?= e($r['last']) ?> <?= e($r['first']) ?></td><td><?= e($r['reason']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div></div>
    </section>
    <?php endif; ?>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
