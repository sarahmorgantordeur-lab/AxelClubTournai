<?php
// Liste des événements à venir — à mettre à jour manuellement au fil de la saison.
// Les textes peuvent être donnés en une seule langue ('Texte') ou en plusieurs (['fr' => …, 'en' => …, 'nl' => …, 'es' => …]).
// Les horaires des tableaux s'écrivent en français (« Glace 18h00 – 19h00 ») : ils sont traduits tout seuls.
$events = [
    [
        'title' => [
            'fr' => 'Réunion d’information du club',
            'en' => 'Club information meeting',
            'nl' => 'Informatievergadering van de club',
            'es' => 'Reunión informativa del club',
        ],
        'date' => '2026-09-26',
        'time' => '14:00',
        'location' => 'Sports Rive Droite',
        'address' => 'Quai des Vicinaux 29, 7500 Tournai',
        'map_url' => 'https://www.google.com/maps/search/?api=1&query=quai+des+Vicinaux+29+7500+Tournai',
        'description' => [
            'fr' => 'Bonjour à toutes et à tous ! Nous vous rappelons que la réunion d’information de notre club aura lieu le samedi 26 septembre 2026 à 14 h aux Sports Rive Droite.',
            'en' => 'Hello everyone! A reminder that our club information meeting will take place on Saturday 26 September 2026 at 2 pm at Sports Rive Droite.',
            'nl' => 'Hallo allemaal! We herinneren jullie eraan dat de informatievergadering van onze club plaatsvindt op zaterdag 26 september 2026 om 14 uur bij Sports Rive Droite.',
            'es' => '¡Hola a todos! Os recordamos que la reunión informativa de nuestro club tendrá lugar el sábado 26 de septiembre de 2026 a las 14:00 en Sports Rive Droite.',
        ],
        'notice' => [
            'fr' => 'Attention : le pont permettant habituellement d’accéder au quai des Vicinaux est fermé. Nous vous conseillons de suivre les déviations mises en place et de prévoir un peu plus de temps pour votre trajet afin d’arriver à l’heure.',
            'en' => 'Please note: the bridge usually used to reach the Quai des Vicinaux is closed. We advise you to follow the signposted diversions and allow a little extra travel time so you arrive on time.',
            'nl' => 'Let op: de brug waarlangs je gewoonlijk de Quai des Vicinaux bereikt, is afgesloten. Volg de aangegeven omleidingen en voorzie wat extra reistijd om op tijd te zijn.',
            'es' => 'Atención: el puente que normalmente da acceso al Quai des Vicinaux está cerrado. Os aconsejamos seguir los desvíos señalizados y prever un poco más de tiempo de trayecto para llegar a la hora.',
        ],
        'closing' => [
            'fr' => 'Nous vous remercions d’avance pour votre présence et avons hâte de vous retrouver lors de cette réunion.',
            'en' => 'Thank you in advance for coming; we look forward to seeing you at the meeting.',
            'nl' => 'Alvast bedankt voor jullie aanwezigheid. We kijken ernaar uit jullie op de vergadering te zien.',
            'es' => 'Os agradecemos de antemano vuestra asistencia y tenemos muchas ganas de veros en la reunión.',
        ],
        'signature' => 'event.signature',
    ],
    [
        'title' => [
            'fr' => 'Horaires des vacances de Noël',
            'en' => 'Christmas holiday schedule',
            'nl' => 'Uurrooster tijdens de kerstvakantie',
            'es' => 'Horarios de las vacaciones de Navidad',
        ],
        'date' => '2026-12-21',
        'end_date' => '2027-01-03',
        'description' => [
            'fr' => 'Pendant les vacances de Noël, certains entraînements à Tournai changent d’heure. Voici, jour par jour, l’horaire de chaque groupe. Les horaires habituels reprennent le lundi 4 janvier 2027.',
            'en' => 'During the Christmas holidays, some training sessions in Tournai change time. Here is each group’s schedule, day by day. The usual schedule resumes on Monday 4 January 2027.',
            'nl' => 'Tijdens de kerstvakantie veranderen de uren van sommige trainingen in Doornik. Hieronder vind je per dag het uurrooster van elke groep. Vanaf maandag 4 januari 2027 gelden opnieuw de gewone uren.',
            'es' => 'Durante las vacaciones de Navidad, algunos entrenamientos en Tournai cambian de hora. Aquí tenéis, día a día, el horario de cada grupo. Los horarios habituales se retoman el lunes 4 de enero de 2027.',
        ],
        'schedule' => [
            [
                'weekday' => 1, 'place' => 'Tournai', 'change' => 'holiday.change.none',
                'rows' => [['Axel', 'Glace 18h30 – 20h30', null]],
            ],
            [
                'weekday' => 2, 'place' => 'Tournai', 'change' => 'holiday.change.shift30',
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
                'weekday' => 3, 'place' => 'Tournai', 'change' => 'holiday.change.ppg17',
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
                'weekday' => 6, 'place' => 'Wasquehal', 'change' => 'holiday.change.none',
                'rows' => [
                    ['Axel', "PPG 08h45 – 09h45\nGlace 10h00 – 12h15", null],
                    ['Arabesque', 'Glace 10h00 – 12h15', null],
                ],
            ],
            [
                'date' => '2026-12-27', 'place' => 'Wasquehal', 'change' => 'holiday.change.extra_sunday',
                'rows' => [
                    ['Axel', '—', "PPG 08h45 – 09h45\nGlace 10h00 – 12h15"],
                    ['Arabesque', '—', 'Glace 10h00 – 12h15'],
                ],
            ],
        ],
        'closing' => 'holiday.closing',
        'signature' => 'event.signature',
    ],
];
// Le plus récent en haut
usort($events, fn($a, $b) => strcmp($b['date'], $a['date']));
// Texte d'un événement : traduction d'une clé connue, ou texte donné dans la langue du visiteur
$ev_text = fn($v) => is_string($v) && preg_match('/^(event|holiday)\./', $v) ? t($v) : tr($v);
$ev_when = function (array $ev): string {
    if (!empty($ev['end_date'])) {
        return t('date.range', ['start' => local_date($ev['date'], 'full', false), 'end' => local_date($ev['end_date'], 'full', false)]);
    }
    return local_date($ev['date']);
};

$__title = t('title.events');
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
            <h3 style="color:var(--ice-deep);margin-bottom:var(--space-xs);"><?= e($ev_text($ev['title'])) ?></h3>
            <p style="color:var(--text-light);font-weight:600;margin-bottom:var(--space-xs);"><?= e($ev_when($ev)) ?><?php if (!empty($ev['time'])): ?> · <?= e(local_time($ev['time'])) ?><?php endif; ?><?= !empty($ev['location']) ? ' — ' . e($ev['location']) : '' ?></p>
            <?php if (!empty($ev['address'])): ?>
            <p><?php if (!empty($ev['map_url'])): ?><a href="<?= e($ev['map_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($ev['address']) ?></a><?php else: ?><?= e($ev['address']) ?><?php endif; ?></p>
            <?php endif; ?>
            <?php if (!empty($ev['description'])): ?><p style="color:var(--text-medium);"><?= e($ev_text($ev['description'])) ?></p><?php endif; ?>
            <?php if (!empty($ev['schedule'])): ?>
            <div class="holiday-schedule">
                <?php foreach ($ev['schedule'] as $day): $same = array_filter(array_column($day['rows'], 2)) === []; ?>
                <section class="holiday-day<?= $same ? ' is-same' : '' ?>">
                    <h4><?= e(isset($day['date']) ? local_date($day['date'], 'day_month') : mb_ucfirst_text(local_day_name($day['weekday']))) ?> <span><?= e($day['place']) ?></span></h4>
                    <p class="holiday-change"><?= e($ev_text($day['change'])) ?></p>
                    <table>
                        <thead><tr><th scope="col"><?= e(t('holiday.col.group')) ?></th><th scope="col"><?= e(t($same ? 'holiday.col.time' : 'holiday.col.during')) ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($day['rows'] as [$group, $usual, $holiday]): ?>
                        <tr>
                            <th scope="row"><?= e($group) ?></th>
                            <td>
                                <span class="holiday-new"><?= nl2br(e(translate_schedule_text($holiday ?? $usual))) ?></span>
                                <?php if ($holiday !== null && $usual !== '—'): ?><small class="holiday-usual"><?= e(t('holiday.instead_of', ['time' => translate_schedule_text(str_replace("\n", ' · ', $usual))])) ?></small><?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </section>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php if (!empty($ev['notice'])): ?><p class="alert alert-warning"><strong><?= e($ev_text($ev['notice'])) ?></strong></p><?php endif; ?>
            <?php if (!empty($ev['closing'])): ?><p><?= e($ev_text($ev['closing'])) ?></p><?php endif; ?>
            <?php if (!empty($ev['signature'])): ?><p><em><?= e($ev_text($ev['signature'])) ?></em></p><?php endif; ?>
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
