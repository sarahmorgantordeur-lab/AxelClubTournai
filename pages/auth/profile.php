<?php
login_required();
$user = auth_user();
$fee = user_has_role($user, 'patineur') ? member_fee((int)$user['id'], fee_season()) : null;
$is_parent = user_has_role($user, 'parent');
if ($is_parent) {
    $patineurs = array_filter(users_by_role('patineur'), fn($p) => $p['id'] !== $user['id']);
    $user_children = array_column(user_get_children($user['id']), 'id');
}
$__title = t('title.profile');
$__extra_css = ['admin.css', 'auth.css', 'dashboard.css'];
$__active = 'profile';
require __DIR__ . '/../../includes/header.php';
?>
<div class="profile-container">
    <h2 style="color:var(--ice-deep);margin-bottom:var(--space-lg);"><?= e(t('profile.title')) ?></h2>
    <div class="profile-header">
        <div class="profile-avatar"><?= e(mb_substr($user['first_name'],0,1)) ?><?= e(mb_substr($user['last_name'],0,1)) ?></div>
        <div class="profile-info">
            <h1><?= e($user['first_name']) ?> <?= e($user['last_name']) ?></h1>
            <span class="badge badge-success"><?= e(user_status_label($user['status'] ?? 'active')) ?></span>
            <span class="badge badge-info"><?= e(get_role_display($user['roles'])) ?></span>
            <p><?= e(t('profile.member_since', ['date' => local_date($user['joined_date'], 'month_year', false)])) ?></p>
        </div>
    </div>

    <?php if (user_has_role($user, 'patineur')): ?>
    <div class="profile-card">
        <h3><?= e(t('profile.stats')) ?></h3>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:var(--space-md);margin-top:var(--space-md);">
            <div style="text-align:center;padding:var(--space-md);background:var(--ice-light);border-radius:var(--radius-sm);">
                <div style="font-size:2rem;font-weight:700;color:var(--ice-deep);"><?= user_attendance_rate($user['id']) ?>%</div>
                <div style="font-size:.85rem;color:var(--text-light);"><?= e(t('profile.attendance_rate')) ?></div>
            </div>
            <div style="text-align:center;padding:var(--space-md);background:var(--ice-light);border-radius:var(--radius-sm);">
                <div style="font-size:2rem;font-weight:700;color:var(--ice-deep);"><?= count(user_attendances($user['id'])) ?></div>
                <div style="font-size:.85rem;color:var(--text-light);"><?= e(t('profile.sessions')) ?></div>
            </div>
            <?php $grp = user_group($user['id']); ?>
            <div style="text-align:center;padding:var(--space-md);background:var(--ice-light);border-radius:var(--radius-sm);">
                <div style="font-size:1.2rem;font-weight:600;color:var(--ice-deep);"><?= e($grp ? $grp['name'] : t('profile.no_group')) ?></div>
                <div style="font-size:.85rem;color:var(--text-light);"><?= e(t('profile.group')) ?></div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($fee): ?>
    <div class="profile-card">
        <h3><?= e(t('fee.my_fee', ['season' => $fee['season'] . '-' . ($fee['season'] + 1)])) ?></h3>
        <?php require __DIR__ . '/../../includes/fee_summary.php'; ?>
        <h4><?= e(t('fee.my_payments')) ?></h4>
        <?php if ($fee['payments']): ?>
        <ul class="fee-payments">
            <?php foreach ($fee['payments'] as $p): ?>
            <li>
                <span><?= e(payment_date_label($p)) ?><?= $p['payment_method'] ? ' · ' . e(payment_method_label($p['payment_method'])) : '' ?></span>
                <?php if ($p['status'] !== 'paid'): ?><span class="badge badge-warning"><?= e(t('fee.pending')) ?></span><?php endif; ?>
                <strong><?= e(money((float)$p['amount'])) ?></strong>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php else: ?><p><?= e(t('fee.no_payments')) ?></p><?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($is_parent): ?>
    <div class="profile-card">
        <h3><?= e(t('profile.children')) ?></h3>
        <form method="POST" action="/auth/profile/children" class="form" style="margin-top:var(--space-md);">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <?php require __DIR__ . '/../../includes/child_select.php'; ?>
            <button type="submit" class="btn btn-primary"><?= e(t('common.save')) ?></button>
        </form>
    </div>
    <?php endif; ?>

    <div class="profile-card">
        <h3><?= e(t('profile.edit_title')) ?></h3>
        <form method="POST" action="/auth/profile/edit" class="form" style="margin-top:var(--space-md);">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <div class="form-row">
                <div class="form-group"><label><?= e(t('profile.first_name')) ?></label><input type="text" name="first_name" value="<?= e($user['first_name']) ?>" required></div>
                <div class="form-group"><label><?= e(t('profile.last_name')) ?></label><input type="text" name="last_name" value="<?= e($user['last_name']) ?>" required></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label><?= e(t('profile.phone')) ?></label><input type="tel" name="phone" value="<?= e($user['phone'] ?? '') ?>" placeholder="+32 XXX XX XX XX"></div>
                <div class="form-group"><label><?= e(t('profile.birth_date')) ?></label><input type="date" name="date_of_birth" value="<?= e($user['date_of_birth'] ?? '') ?>"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label><?= e(t('profile.email')) ?></label><input type="email" name="email" value="<?= e($user['email']) ?>" required></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label><?= e(t('profile.address')) ?></label><input type="text" name="address" value="<?= e($user['address'] ?? '') ?>" placeholder="<?= e(t('profile.address_placeholder')) ?>"></div>
            </div>
            <div class="form-group">
                <label style="font-weight:bold;display:block;margin-bottom:var(--space-sm);"><?= e(t('profile.emergency')) ?></label>
                <div id="emergency-contacts" style="display:flex;flex-direction:column;gap:var(--space-sm);">
                    <?php foreach ($user['emergency_contacts'] as $c): ?>
                    <div style="display:flex;gap:var(--space-sm);align-items:center;">
                        <input type="tel" name="emergency_contacts[]" value="<?= e($c) ?>" style="flex:1;">
                        <button type="button" class="btn btn-danger btn-sm" onclick="this.parentNode.remove()">×</button>
                    </div>
                    <?php endforeach; ?>
                    <div style="display:flex;gap:var(--space-sm);align-items:center;">
                        <input type="tel" name="emergency_contacts[]" placeholder="+32 XXX XX XX XX" style="flex:1;">
                        <button type="button" class="btn btn-outline btn-sm" onclick="addContact()">+</button>
                    </div>
                </div>
            </div>
            <div style="display:flex;gap:var(--space-sm);margin-top:var(--space-md);">
                <button type="submit" class="btn btn-primary"><?= e(t('common.save')) ?></button>
                <a href="/dashboard" class="btn btn-secondary"><?= e(t('common.cancel')) ?></a>
            </div>
        </form>
        <script>function addContact(){var d=document.createElement('div');d.style.cssText='display:flex;gap:var(--space-sm);align-items:center;';d.innerHTML='<input type="tel" name="emergency_contacts[]" placeholder="+32 XXX XX XX XX" style="flex:1;"><button type="button" class="btn btn-danger btn-sm" onclick="this.parentNode.remove()">×</button>';document.getElementById('emergency-contacts').appendChild(d);}</script>
    </div>

    <div class="profile-card">
        <h3><?= e(t('profile.password_title')) ?></h3>
        <form method="POST" action="/auth/change-password" class="form" style="margin-top:var(--space-md);">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <div class="form-group"><label><?= e(t('profile.current_password')) ?></label><input type="password" name="current_password" required autocomplete="current-password"></div>
            <div class="form-row">
                <div class="form-group"><label><?= e(t('profile.new_password')) ?></label><input type="password" name="new_password" required minlength="8" autocomplete="new-password"></div>
                <div class="form-group"><label><?= e(t('profile.confirm')) ?></label><input type="password" name="confirm_new_password" required minlength="8" autocomplete="new-password"></div>
            </div>
            <button type="submit" class="btn btn-primary"><?= e(t('profile.password_submit')) ?></button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
