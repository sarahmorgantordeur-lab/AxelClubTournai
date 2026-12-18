<?php
login_required();
$user = auth_user();
$children_data = [];
$grp = user_group($user['id']);
$sites = user_get_sites($user['id']);
$attendances = user_attendances($user['id']);
if (user_has_role($user, 'parent')) {
    foreach (user_get_children($user['id']) as $child) {
        $children_data[] = ['child' => $child];
    }
}
$__title = t('title.dashboard');
$__extra_css = ['dashboard.css'];
$__active = 'dashboard';
$__body_class = 'dashboard-container';
require __DIR__ . '/../../includes/header.php';
?>
<div class="dashboard-content">
    <div class="dashboard-header">
        <div>
            <h1><?= e(t('dashboard.hello', ['name' => $user['first_name']])) ?></h1>
            <p class="welcome-message"><?= e(t('dashboard.welcome')) ?></p>
        </div>
        <span class="badge badge-info"><?= e(get_role_display($user['roles'])) ?></span>
    </div>

    <div class="stats">
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <h4><?= e(t('dashboard.my_group')) ?></h4>
            <p class="stat-number"><?= e($grp ? $grp['name'] : '-') ?></p>
        </div>
        <div class="stat-card accent">
            <div class="stat-icon">📊</div>
            <h4><?= e(t('dashboard.attendance_season')) ?></h4>
            <p class="stat-number"><?= user_attendance_rate($user['id']) ?>%</p>
        </div>
        <?php foreach ($sites as $site): ?>
        <div class="stat-card">
            <div class="stat-icon">📍</div>
            <h4><?= e($site['name']) ?></h4>
            <p class="stat-number"><?= user_attendance_rate($user['id'], $site['id']) ?>%</p>
        </div>
        <?php endforeach; ?>
        <div class="stat-card success">
            <div class="stat-icon">🎯</div>
            <h4><?= e(t('dashboard.total_sessions')) ?></h4>
            <p class="stat-number"><?= count($attendances) ?></p>
        </div>
        <div class="stat-card warning">
            <div class="stat-icon">✨</div>
            <h4><?= e(t('dashboard.status')) ?></h4>
            <p class="stat-number" style="font-size:1.5rem;"><?= e(user_status_label($user['status'] ?? 'active')) ?></p>
        </div>
    </div>

    <div class="dashboard-grid">
        <div class="info-card">
            <div class="info-card-header">
                <h3><?= e(t('dashboard.my_info')) ?></h3>
                <a href="/auth/profile" class="btn btn-secondary btn-sm"><?= e(t('common.edit')) ?></a>
            </div>
            <div class="info-card-body">
                <div class="member-info-grid">
                    <div class="info-item"><label><?= e(t('dashboard.full_name')) ?></label><span><?= e($user['first_name']) ?> <?= e($user['last_name']) ?></span></div>
                    <div class="info-item"><label><?= e(t('profile.email')) ?></label><span><?= e($user['email']) ?></span></div>
                    <div class="info-item"><label><?= e(t('profile.phone')) ?></label><span><?= e($user['phone'] ?: t('dashboard.not_set')) ?></span></div>
                    <div class="info-item"><label><?= e(t('profile.group')) ?></label><span><?= e($grp ? $grp['name'] : t('dashboard.no_group')) ?></span></div>
                </div>
            </div>
        </div>
        <div class="info-card">
            <div class="info-card-header"><h3><?= e(t('dashboard.quick_actions')) ?></h3></div>
            <div class="info-card-body">
                <div class="quick-actions">
                    <a href="/my-attendance" class="quick-action-btn"><span>📅</span><span><?= e(t('dashboard.my_attendance')) ?></span></a>
                    <a href="/auth/profile" class="quick-action-btn"><span>👤</span><span><?= e(t('dashboard.my_profile')) ?></span></a>
                    <a href="/groupes" class="quick-action-btn"><span>👥</span><span><?= e(t('dashboard.see_groups')) ?></span></a>
                    <?php if (user_has_role($user, 'admin')): ?>
                    <a href="/admin" class="quick-action-btn"><span>⚙️</span><span><?= e(t('nav.admin')) ?></span></a>
                    <?php else: ?>
                    <a href="/a-propos" class="quick-action-btn"><span>ℹ️</span><span><?= e(t('nav.about')) ?></span></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($grp): ?>
    <div class="info-card" style="margin-top:var(--space-lg);">
        <div class="info-card-header"><h3><?= e(t('dashboard.group_info')) ?></h3></div>
        <div class="info-card-body">
            <div class="member-info-grid">
                <div class="info-item"><label><?= e(t('dashboard.group_name')) ?></label><span><?= e($grp['name']) ?></span></div>
                <div class="info-item"><label><?= e(t('groups.schedule.label')) ?></label><span><?= nl2br(e($grp['schedule'] ? translate_schedule_text($grp['schedule']) : t('groups.schedule.tbd'))) ?></span></div>
                <div class="info-item"><label><?= e(t('dashboard.price_per_season')) ?></label><span><?= $grp['price_per_season'] ? e(money((float)$grp['price_per_season'])) : '-' ?></span></div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($children_data): ?>
    <div class="info-card" style="margin-top:var(--space-lg);">
        <div class="info-card-header"><h3><?= e(t('profile.children')) ?></h3></div>
        <div class="info-card-body">
            <?php foreach ($children_data as $i => $item): $cgrp=user_group($item['child']['id']); ?>
            <div style="<?= $i<count($children_data)-1?'border-bottom:1px solid var(--silver-light);padding-bottom:var(--space-md);margin-bottom:var(--space-md);':'' ?>">
                <h4 style="color:var(--ice-deep);margin-bottom:var(--space-sm);"><?= e($item['child']['first_name']) ?> <?= e($item['child']['last_name']) ?>
                    <?php if ($cgrp): ?><span style="font-weight:400;font-size:.85rem;color:var(--text-light);"> — <?= e($cgrp['name']) ?></span><?php endif; ?>
                </h4>
                <div class="member-info-grid">
                    <div class="info-item"><label><?= e(t('profile.attendance_rate')) ?></label><span><?= user_attendance_rate($item['child']['id']) ?>%</span></div>
                    <div class="info-item"><label><?= e(t('profile.sessions')) ?></label><span><?= count(user_attendances($item['child']['id'])) ?></span></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
