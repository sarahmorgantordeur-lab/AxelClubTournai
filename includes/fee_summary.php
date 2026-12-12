<?php
// Cotisation, versé et reste à payer. Attend $fee = member_fee(...).
$__left = $fee['remaining'];
?>
<div class="fee-summary">
    <div><span>Cotisation</span><strong><?= e($fee['due'] === null ? 'À définir' : money($fee['due'])) ?></strong></div>
    <div><span>Déjà versé</span><strong><?= e(money($fee['paid'])) ?></strong></div>
    <div class="<?= $__left === null ? '' : ($__left > 0 ? 'is-due' : 'is-paid') ?>">
        <span>Reste à payer</span><strong><?= e($__left === null ? '—' : money(max(0, $__left))) ?></strong>
        <?php if ($__left !== null && $__left < 0): ?><small>Trop-perçu : <?= e(money(-$__left)) ?></small><?php endif; ?>
    </div>
</div>
