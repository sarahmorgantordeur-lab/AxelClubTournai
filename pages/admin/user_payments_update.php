<?php
admin_required();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('/admin/payments'); }
csrf_check();
$uid = (int)($GLOBALS['user_id'] ?? 0);
if (!user_find($uid)) { flash('Utilisateur introuvable.', 'error'); redirect('/admin/users'); }
$season = (int)($_POST['year'] ?? 0) ?: fee_season();
if (isset($_POST['delete_payment'])) {
    payment_record_delete((int)$_POST['delete_payment'], $uid);
    flash('Paiement supprimé.', 'success');
} else {
    $amount = trim((string)($_POST['amount'] ?? ''));
    if ($amount !== '' && (!is_numeric($amount) || $amount < 0)) {
        flash('Montant invalide.', 'error');
    } else {
        member_due_set($uid, $season, $amount === '' ? null : round((float)$amount, 2));
        flash('Cotisation mise à jour.', 'success');
    }
}
redirect("/admin/users/$uid/payments?year=$season");
