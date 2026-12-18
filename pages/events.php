<?php
// Liste des événements à venir — à mettre à jour manuellement au fil de la saison.
$events = [
    [
        'title' => 'Réunion d’information du club',
        'date' => '2026-09-26',
        'time' => '14:00',
        'location' => 'Sports Rive Droite',
        'address' => 'Quai des Vicinaux 29, 7500 Tournai',
        'map_url' => 'https://www.google.com/maps/search/?api=1&query=quai+des+Vicinaux+29+7500+Tournai',
        'description' => 'Bonjour à toutes et à tous ! Nous vous rappelons que la réunion d’information de notre club aura lieu le samedi 26 septembre 2026 à 14 h aux Sports Rive Droite.',
        'notice' => 'Attention : le pont permettant habituellement d’accéder au quai des Vicinaux est fermé. Nous vous conseillons de suivre les déviations mises en place et de prévoir un peu plus de temps pour votre trajet afin d’arriver à l’heure.',
        'closing' => 'Nous vous remercions d’avance pour votre présence et avons hâte de vous retrouver lors de cette réunion.',
        'signature' => 'Bien sportivement, le comité',
    ],
    [
        'title' => 'Horaires des vacances de Noël',
        'date' => '2026-12-21',
        'date_label' => 'Du lundi 21 décembre 2026 au dimanche 3 janvier 2027',
        'description' => 'Pendant les vacances de Noël, certains entraînements à Tournai changent d’heure. Voici, jour par jour, l’horaire de chaque groupe. Les horaires habituels reprennent le lundi 4 janvier 2027.',
        'schedule' => [
            [
                'day' => 'Lundi', 'place' => 'Tournai', 'change' => 'Pas de changement',
                'rows' => [['Axel', 'Glace 18h30 – 20h30', null]],
            ],
            [
                'day' => 'Mardi', 'place' => 'Tournai', 'change' => 'Tout est décalé de 30 minutes',
                'rows' => [
                    ['Citron', 'Glace 18h00 – 18h45', 'Glace 18h30 – 19h15'],
                    ['Cigogne', 'Glace 18h00 – 19h00', 'Glace 18h30 – 19h30'],
                    ['Fente', 'Glace 18h00 – 19h00', 'Glace 18h30 – 19h30'],
                    ['Pas de Géant', 'Glace 18h00 – 20h00', 'Glace 18h30 – 20h30'],
                    ['Pirouette', 'Glace 18h00 – 20h00', 'Glace 18h30 – 20h30'],
                    ['Adultes débutants', 'Glace 19h00 – 20h00', 'Glace 19h30 – 20h30'],
                    ['Arabesque', 'Glace 19h00 – 21h00', 'Glace 19h30 – 21h30'],
                ],
            ],
            [
                'day' => 'Mercredi', 'place' => 'Tournai', 'change' => 'PPG à 17h00, glace décalée de 30 minutes',
                'rows' => [
                    ['Citron', 'Glace 18h00 – 18h45', 'Glace 18h30 – 19h15'],
                    ['Cigogne', 'Glace 18h00 – 19h00', 'Glace 18h30 – 19h30'],
                    ['Fente', "PPG 16h00 – 17h30\nGlace 18h00 – 19h00", "PPG 17h00 – 18h30\nGlace 18h30 – 19h30"],
                    ['Pas de Géant', "PPG 16h00 – 17h30\nGlace 18h00 – 20h00", "PPG 17h00 – 18h30\nGlace 18h30 – 20h30"],
                    ['Pirouette', "PPG 16h00 – 17h30\nGlace 18h00 – 20h00", "PPG 17h00 – 18h30\nGlace 18h30 – 20h30"],
                    ['Axel', 'Glace 19h00 – 21h00', 'Glace 19h30 – 21h30'],
                ],
            ],
            [
                'day' => 'Samedi', 'place' => 'Wasquehal', 'change' => 'Pas de changement',
                'rows' => [
                    ['Axel', "PPG 08h45 – 09h45\nGlace 10h00 – 12h15", null],
                    ['Arabesque', 'Glace 10h00 – 12h15', null],
                ],
            ],
            [
                'day' => 'Dimanche 27 décembre', 'place' => 'Wasquehal', 'change' => 'Séance ajoutée, comme le samedi',
                'rows' => [
                    ['Axel', '—', "PPG 08h45 – 09h45\nGlace 10h00 – 12h15"],
                    ['Arabesque', '—', 'Glace 10h00 – 12h15'],
                ],
            ],
        ],
        'closing' => 'PPG : préparation physique générale. En cas de question, contactez-nous par e-mail.',
        'signature' => 'Bien sportivement, le comité',
    ],
];
// Le plus récent en haut
usort($events, fn($a, $b) => strcmp($b['date'], $a['date']));
// Date en français, ex. « Samedi 26 septembre 2026 »
$event_date = function (string $date): string {
    $d = date_create($date);
    if (!$d) return $date;
    $days = [1 => 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
    $months = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    return $days[(int)$d->format('N')] . ' ' . (int)$d->format('j') . ' ' . $months[(int)$d->format('n')] . ' ' . $d->format('Y');
};

$__title = 'Événements - Axel Club Tournai';
$__meta_desc = t('events.meta_desc');
$__extra_css = ['home.css'];
$__active = 'events';
require __DIR__ . '/../includes/header.php';
$__ig_link = '<a href="https://www.instagram.com/axelclubtournai/" target="_blank" rel="noopener noreferrer">' . e(t('events.instagram_link_text')) . '</a>';
?>
<section class="groups-hero">
    <h1><?= e(t('events.hero.title')) ?></h1>
    <p><?= e(t('events.hero.subtitle')) ?></p>
</section>

<div class="container" style="padding:var(--space-xl) var(--space-md);">
    <?php if ($events): ?>
    <div class="event-list">
        <?php foreach ($events as $ev): ?>
        <div class="card event-card">
            <h3 style="color:var(--ice-deep);margin-bottom:var(--space-xs);"><?= e($ev['title']) ?></h3>
            <p style="color:var(--text-light);font-weight:600;margin-bottom:var(--space-xs);"><?= e($ev['date_label'] ?? $event_date($ev['date'])) ?><?php if (!empty($ev['time'])): ?> · <?= e(str_replace(':', ' h ', $ev['time'])) ?><?php endif; ?><?= !empty($ev['location']) ? ' — ' . e($ev['location']) : '' ?></p>
            <?php if (!empty($ev['address'])): ?>
            <p><?php if (!empty($ev['map_url'])): ?><a href="<?= e($ev['map_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($ev['address']) ?></a><?php else: ?><?= e($ev['address']) ?><?php endif; ?></p>
            <?php endif; ?>
            <?php if (!empty($ev['description'])): ?><p style="color:var(--text-medium);"><?= e($ev['description']) ?></p><?php endif; ?>
            <?php if (!empty($ev['schedule'])): ?>
            <div class="holiday-schedule">
                <?php foreach ($ev['schedule'] as $day): $same = array_filter(array_column($day['rows'], 2)) === []; ?>
                <section class="holiday-day<?= $same ? ' is-same' : '' ?>">
                    <h4><?= e($day['day']) ?> <span><?= e($day['place']) ?></span></h4>
                    <p class="holiday-change"><?= e($day['change']) ?></p>
                    <table>
                        <thead><tr><th scope="col">Groupe</th><th scope="col"><?= $same ? 'Horaire' : 'Pendant les vacances' ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($day['rows'] as [$group, $usual, $holiday]): ?>
                        <tr>
                            <th scope="row"><?= e($group) ?></th>
                            <td>
                                <span class="holiday-new"><?= nl2br(e($holiday ?? $usual)) ?></span>
                                <?php if ($holiday !== null && $usual !== '—'): ?><small class="holiday-usual">au lieu de <?= e(str_replace("\n", ' · ', $usual)) ?></small><?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </section>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php if (!empty($ev['notice'])): ?><p class="alert alert-warning"><strong><?= e($ev['notice']) ?></strong></p><?php endif; ?>
            <?php if (!empty($ev['closing'])): ?><p><?= e($ev['closing']) ?></p><?php endif; ?>
            <?php if (!empty($ev['signature'])): ?><p><em><?= e($ev['signature']) ?></em></p><?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="empty-state" style="text-align:center;padding:60px 20px;">
        <div style="font-size:4rem;margin-bottom:20px;">📅</div>
        <h3><?= e(t('events.empty.title')) ?></h3>
        <p style="color:var(--text-light);"><?= t('events.empty.text', ['link' => $__ig_link]) ?></p>
    </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
