<?php
// Source : doc_reu_26_09_26.pdf, tableaux des pages 5 à 7.
require_once __DIR__ . '/attendance_schedule.php';
$timetable = group_schedules();
// Rattacher les informations administrées aux noms du document.
$storedGroups = [];
foreach ($groups as $storedGroup) {
    $storedGroups[group_schedule_key($storedGroup['name'])] = $storedGroup;
}
foreach ($timetable as &$entry) {
    $key = group_schedule_key($entry['name']);
    $entry['stored'] = $storedGroups[$key] ?? null;
    unset($storedGroups[$key]);
}
unset($entry);
foreach ($storedGroups as $storedGroup) {
    $timetable[] = ['name' => $storedGroup['name'], 'periods' => [], 'stored' => $storedGroup];
}
?>
<section class="groups-section group-timetable" aria-labelledby="timetable-title">
    <h2 id="timetable-title"><?= e(t('groups.timetable.title')) ?></h2>
    <p><?= e(t('groups.timetable.intro')) ?></p>
    <div class="groups-grid">
        <?php foreach ($timetable as $group): ?>
        <?php $g = $group['stored']; ?>
        <article class="group-card">
            <div class="group-card-header">
                <h3><?= e($group['name']) ?></h3>
                <?php if (!empty($g['description'])): ?><p><?= e($g['description']) ?></p><?php endif; ?>
            </div>
            <div class="group-card-body">
                <div class="group-info-item timetable-heading">
                    <div class="group-info-icon" aria-hidden="true">🕐</div>
                    <div class="group-info-text"><label><?= e(t('groups.schedule.label')) ?></label></div>
                </div>
                <?php $admin_lines = group_schedule_lines($g['schedule'] ?? null); ?>
                <?php if ($admin_lines): // L'horaire saisi dans l'admin prime sur celui du document ?>
                <section class="timetable-period">
                    <ul>
                        <?php foreach ($admin_lines as $line): ?><li><strong><?= e($line) ?></strong></li><?php endforeach; ?>
                    </ul>
                </section>
                <?php elseif (!$group['periods']): ?><p><?= e(t('groups.schedule.tbd')) ?></p><?php endif; ?>
                <?php foreach ($admin_lines ? [] : $group['periods'] as $period): ?>
                <section class="timetable-period">
                    <h4><?= e(t('groups.timetable.' . $period['key'])) ?></h4>
                    <ul>
                        <?php foreach ($period['slots'] as $slot): ?>
                        <li>
                            <strong><?= e(t($slot['day'] === 'sunday' ? 'groups.timetable.sunday' : 'groups.schedule_table.day.' . $slot['day'])) ?></strong>
                            <span><?= e($slot['time'] ?: t('groups.timetable.pending')) ?></span>
                            <span class="timetable-location"><?= e(t('groups.timetable.' . $slot['activity'])) ?> · <?= e($slot['place']) ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
                <?php endforeach; ?>
                <?php if ($g): ?>
                <div class="group-info-item">
                    <div class="group-info-icon">👥</div>
                    <div class="group-info-text">
                        <label><?= e(t('groups.members.label')) ?></label>
                        <span><?= e(t('groups.members.count', ['count' => group_member_count($g['id'])])) ?></span>
                    </div>
                </div>
                <div class="group-info-item">
                    <div class="group-info-icon">💰</div>
                    <div class="group-info-text">
                        <label><?= e(t('groups.price.label')) ?></label>
                        <span><?= $g['price_per_season'] ? e(t('groups.price.per_season', ['price' => number_format($g['price_per_season'], 0)])) : e(t('groups.price.on_request')) ?></span>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <div class="group-card-footer">
                <a href="mailto:axelclubtournaifedere@gmail.com" class="btn btn-primary btn-sm"><?= e(t('groups.contact_button')) ?></a>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <p class="timetable-note"><?= e(t('groups.timetable.ppg_help')) ?></p>
    <p class="timetable-note"><?= e(t('groups.timetable.locations')) ?></p>
</section>
