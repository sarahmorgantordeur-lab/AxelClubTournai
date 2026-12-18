<?php
// Cotisation, versé et reste à payer. Attend $fee = member_fee(...).
$__left = $fee['remaining'];
?>
<div class="fee-summary">
    <div><span><?= e(t('fee.due')) ?></span><strong><?= e($fee['due'] === null ? t('fee.undefined') : money($fee['due'])) ?></strong></div>
    <div><span><?= e(t('fee.paid')) ?></span><strong><?= e(money($fee['paid'])) ?></strong></div>
    <div class="<?= $__left === null ? '' : ($__left > 0 ? 'is-due' : 'is-paid') ?>">
        <span><?= e(t('fee.remaining')) ?></span><strong><?= e($__left === null ? '—' : money(max(0, $__left))) ?></strong>
        <?php if ($__left !== null && $__left < 0): ?><small><?= e(t('fee.overpaid', ['amount' => money(-$__left)])) ?></small><?php endif; ?>
    </div>
</div>
