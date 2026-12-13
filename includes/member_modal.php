<?php
// Fiche d'un membre dans la liste des membres (admin). Attend $member.
$__id = (int)$member['id'];
$__skater = user_has_role($member, 'patineur');
$__tel = fn(?string $n) => trim($n ?? '') === '' ? '' : '<a href="tel:' . e(preg_replace('/[^0-9+]/', '', $n)) . '">' . e($n) . '</a>';
$__contacts = array_filter(array_map('trim', $member['emergency_contacts']), fn($c) => $c !== '');
$__parents = $__skater ? user_get_parents($__id) : [];
$__children = user_has_role($member, 'parent') ? user_get_children($__id) : null;
$__info = [
    'Téléphone' => $__tel($member['phone']),
    'Email' => $member['email'] ? '<a href="mailto:' . e($member['email']) . '">' . e($member['email']) . '</a>' : '',
    'Adresse' => e($member['address']),
    'Date de naissance' => $member['date_of_birth'] ? e(format_date($member['date_of_birth'])) : '',
];
if ($__skater) {
    $__info += [
        'Groupe' => e(user_group($__id)['name'] ?? ''),
        'Sites' => e(implode(', ', array_column(user_get_sites($__id), 'name'))),
        'Numéro de licence' => e($member['license_number']),
    ];
}
$__info['Statut'] = e(['active' => 'Actif', 'inactive' => 'Inactif', 'suspended' => 'Suspendu'][$member['status']] ?? $member['status']);
?>
<dialog class="member-modal" id="profile-<?= $__id ?>" aria-labelledby="profile-title-<?= $__id ?>">
    <header class="member-modal-header">
        <span class="member-modal-avatar" aria-hidden="true"><?= e(mb_substr($member['first_name'], 0, 1) . mb_substr($member['last_name'], 0, 1)) ?></span>
        <div>
            <h2 id="profile-title-<?= $__id ?>"><?= e($member['first_name']) ?> <?= e($member['last_name']) ?></h2>
            <p><?= e(get_role_display($member['roles'])) ?></p>
        </div>
        <form method="dialog"><button class="member-modal-close" aria-label="Fermer">&times;</button></form>
    </header>
    <div class="member-modal-body">
        <?php if ($__skater || $__contacts): ?>
        <section class="member-modal-emergency">
            <h3>Contacts d’urgence</h3>
            <?php if ($__contacts): ?>
            <ul><?php foreach ($__contacts as $c): ?><li><?= $__tel($c) ?></li><?php endforeach; ?></ul>
            <?php else: ?><p>Aucun contact d’urgence indiqué.</p><?php endif; ?>
        </section>
        <?php endif; ?>

        <?php if ($__parents): ?>
        <section>
            <h3>Parents</h3>
            <dl><?php foreach ($__parents as $p): ?><div><dt><?= e($p['first_name']) ?> <?= e($p['last_name']) ?></dt><dd><?= $__tel($p['phone']) ?: 'Pas de téléphone' ?></dd></div><?php endforeach; ?></dl>
        </section>
        <?php endif; ?>

        <?php if ($__children !== null): ?>
        <section>
            <h3>Parent de</h3>
            <?php if ($__children): ?>
            <dl><?php foreach ($__children as $c): ?><div><dt><?= e($c['first_name']) ?> <?= e($c['last_name']) ?></dt><dd><?= e(user_group((int)$c['id'])['name'] ?? 'Sans groupe') ?></dd></div><?php endforeach; ?></dl>
            <?php else: ?><p>Aucun patineur lié.</p><?php endif; ?>
        </section>
        <?php endif; ?>

        <section>
            <h3>Profil</h3>
            <dl><?php foreach ($__info as $label => $html): ?><div><dt><?= $label ?></dt><dd><?= $html !== '' ? $html : '—' ?></dd></div><?php endforeach; ?></dl>
        </section>
    </div>
    <footer class="member-modal-footer">
        <?php if ($__skater): ?><a href="/admin/users/<?= $__id ?>/payments" class="btn btn-outline btn-sm">Paiements</a><?php endif; ?>
        <a href="/admin/users/<?= $__id ?>/edit" class="btn btn-primary btn-sm">Modifier</a>
    </footer>
</dialog>
