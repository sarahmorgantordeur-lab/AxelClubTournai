<?php
login_required();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('/auth/profile'); }
csrf_check();
$user = auth_user();
if (!user_has_role($user, 'parent')) { flash(t('flash.access_denied'), 'error'); redirect('/auth/profile'); }
$allowed = array_diff(array_column(users_by_role('patineur'), 'id'), [$user['id']]);
user_set_children($user['id'], array_intersect($allowed, array_map('intval', (array)($_POST['children'] ?? []))));
flash(t('profile.flash.children_updated'), 'success');
redirect('/auth/profile');
