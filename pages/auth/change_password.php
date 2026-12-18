<?php
login_required();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('/auth/profile'); }
csrf_check();
$user = auth_user();
$current = $_POST['current_password'] ?? '';
$new = $_POST['new_password'] ?? '';
$confirm = $_POST['confirm_new_password'] ?? '';
if (!password_verify($current, $user['password_hash'])) {
    flash(t('profile.flash.wrong_password'), 'error');
} elseif ($new !== $confirm) {
    flash(t('profile.flash.new_password_mismatch'), 'error');
} elseif (strlen($new) < 8) {
    flash(t('profile.flash.password_short'), 'error');
} else {
    user_change_password($user['id'], $new);
    flash(t('profile.flash.password_changed'), 'success');
}
redirect('/auth/profile');
