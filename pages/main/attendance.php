<?php
login_required();
$user = auth_user();
$attendances = user_attendances($user['id']);
$__title = t('title.attendance');
$__extra_css = ['dashboard.css', 'admin.css'];
$__active = 'dashboard';
require __DIR__ . '/../../includes/header.php';
?>
<div class="dashboard-content">
    <div class="dashboard-header">
        <div>
            <h1><?= e(t('dashboard.my_attendance')) ?></h1>
            <p class="welcome-message"><?= e(t('attendance.history')) ?></p>
        </div>
        <a href="/dashboard" class="btn btn-secondary btn-sm">← <?= e(t('common.back')) ?></a>
    </div>
    <div class="info-card">
        <div class="info-card-body">
            <?php if ($attendances): ?>
            <div class="table-container">
                <table class="table attendance-history">
                    <thead><tr><th><?= e(t('attendance.date')) ?></th><th><?= e(t('dashboard.status')) ?></th><th><?= e(t('attendance.site')) ?></th><th><?= e(t('attendance.notes')) ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($attendances as $a): ?>
                    <tr>
                        <td class="att-date"><?= format_date($a['session_date'], 'd/m/Y H:i') ?></td>
                        <td class="att-status"><span class="badge <?= $a['status']==='present'?'badge-success':($a['status']==='absent'?'badge-danger':'badge-warning') ?>"><?= e(attendance_status_label($a['status'])) ?></span></td>
                        <td class="att-site"><?= e($a['site_name'] ?? '-') ?></td>
                        <td class="att-notes<?= ($a['notes'] ?? '') === '' ? ' att-empty' : '' ?>"><?= e($a['notes'] ?? '-') ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state" style="text-align:center;padding:60px;">
                <div style="font-size:4rem;margin-bottom:20px;">📋</div>
                <h3><?= e(t('attendance.empty.title')) ?></h3>
                <p style="color:var(--text-light);"><?= e(t('attendance.empty.text')) ?></p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
