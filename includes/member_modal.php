<?php
// Fiche d'un patineur dans la liste des membres (admin). Attend $member.
$__id = (int)$member['id'];
$__tel = fn(?string $n) => trim($n ?? '') === '' ? '' : '<a href="tel:' . e(preg_replace('/[^0-9+]/', '', $n)) . '">' . e($n) . '</a>';
$__contacts = array_filter(array_map('trim', $member['emergency_contacts']), fn($c) => $c !== '');
$__parents = user_get_parents($__id);
$__info = [
    'Groupe' => e(user_group($__id)['name'] ?? ''),
    'Sites' => e(implode(', ', array_column(user_get_sites($__id), 'name'))),
    'Date de naissance' => $member['date_of_birth'] ? e(format_date($member['date_of_birth'])) : '',
    'Numéro de licence' => e($member['license_number']),
    'Téléphone' => $__tel($member['phone']),
    'Email' => $member['email'] ? '<a href="mailto:' . e($member['email']) . '">' . e($member['email']) . '</a>' : '',
    'Adresse' => e($member['address']),
    'Statut' => e(['active' => 'Actif', 'inactive' => 'Inactif', 'suspended' => 'Suspendu'][$member['status']] ?? $member['status']),
];
?>
<dialog class="member-modal" id="profile-<?= $__id ?>" aria-labelledby="profile-title-<?= $__id ?>">
    <div class="member-modal-body">
        <form method="dialog"><button class="member-modal-close" aria-label="Fermer">&times;</button></form>
        <h3 id="profile-title-<?= $__id ?>"><?= e($member['first_name']) ?> <?= e($member['last_name']) ?></h3>

        <section class="member-modal-emergency">
            <h4>Contacts d’urgence</h4>
            <?php if ($__contacts): ?>
            <ul><?php foreach ($__contacts as $c): ?><li><?= $__tel($c) ?></li><?php endforeach; ?></ul>
            <?php else: ?><p>Aucun contact d’urgence indiqué.</p><?php endif; ?>
        </section>

        <?php if ($__parents): ?>
        <section>
            <h4>Parents</h4>
            <ul><?php foreach ($__parents as $p): ?><li><?= e($p['first_name']) ?> <?= e($p['last_name']) ?> : <?= $__tel($p['phone']) ?: 'pas de téléphone' ?></li><?php endforeach; ?></ul>
        </section>
        <?php endif; ?>

        <section>
            <h4>Profil</h4>
            <dl><?php foreach ($__info as $label => $html): ?><dt><?= $label ?></dt><dd><?= $html !== '' ? $html : '—' ?></dd><?php endforeach; ?></dl>
        </section>
        <a href="/admin/users/<?= $__id ?>/edit" class="btn btn-primary btn-sm">Modifier</a>
    </div>
</dialog>
