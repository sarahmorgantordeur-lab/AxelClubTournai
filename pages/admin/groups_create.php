<?php
admin_required();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    if (!$name) { flash('Le nom est requis.', 'error'); redirect('/admin/groups/create'); }
    $gid = group_create([
        'name' => $name,
        'schedule' => trim($_POST['schedule'] ?? '') ?: null,
        'price_per_season' => $_POST['price_per_season'] !== '' ? (float)$_POST['price_per_season'] : null,
        'description' => trim($_POST['description'] ?? '') ?: null,
    ]);
    group_translations_save($gid, (array)($_POST['description_tr'] ?? []));
    flash('Groupe créé.', 'success');
    redirect('/admin/groups');
}
$__title = 'Créer un groupe - Admin';
$__extra_css = ['admin.css'];
$__body_class = 'admin-layout';
$__active = 'admin_groups';
$__group_tr = [];
require __DIR__ . '/../../includes/header.php';
?>
<div class="container admin-container">
    <div class="page-header"><h2>Créer un groupe</h2><a href="/admin/groups" class="btn btn-secondary">Retour</a></div>
    <section class="admin-section"><div class="admin-section-body">
    <form method="POST" class="form">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <div class="form-row">
            <div class="form-group"><label>Nom *</label><input type="text" name="name" required></div>
            <div class="form-group"><label for="schedule">Horaire (affiché sur la page Groupes du site)</label><textarea id="schedule" name="schedule" rows="4" placeholder="Un créneau par ligne, ex. :&#10;Mardi 18h00 – 19h00 (Tournai)&#10;Samedi 10h00 – 12h15 (Wasquehal)&#10;Vacances : mardi 19h00 – 20h00"></textarea></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Prix par saison (€)</label><input type="number" name="price_per_season" step="0.01" min="0"></div>
        </div>
        <div class="form-group"><label>Description</label><textarea name="description" rows="3" style="width:100%;padding:10px 14px;border:1px solid var(--silver-light);border-radius:var(--radius-sm);font-size:.95rem;resize:vertical;"></textarea></div>
        <fieldset class="form-group group-translations">
            <legend>Description traduite (facultatif)</legend>
            <p><small>Affichée sur la page Groupes quand le visiteur choisit cette langue. Laissez vide pour montrer la description en français.</small></p>
            <?php foreach (GROUP_LOCALES as $__code => $__label): ?>
            <div class="form-group"><label for="desc-<?= $__code ?>"><?= e($__label) ?></label><textarea id="desc-<?= $__code ?>" name="description_tr[<?= $__code ?>]" rows="2" lang="<?= $__code ?>" style="width:100%;padding:10px 14px;border:1px solid var(--silver-light);border-radius:var(--radius-sm);font-size:.95rem;resize:vertical;"><?= e($__group_tr[$__code] ?? '') ?></textarea></div>
            <?php endforeach; ?>
        </fieldset>
        <div style="display:flex;gap:var(--space-sm);margin-top:var(--space-md);">
            <button type="submit" class="btn btn-primary">Créer le groupe</button>
            <a href="/admin/groups" class="btn btn-secondary">Annuler</a>
        </div>
    </form>
    </div></section>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
