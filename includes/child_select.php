<?php
// Une liste déroulante par enfant. Attend $patineurs (choix possibles) et $user_children (ids déjà liés).
?>
<div class="child-selects">
    <?php foreach ([...$user_children, 0] as $child_id): ?>
    <select name="children[]" aria-label="Enfant">
        <option value="">-- Choisir un patineur --</option>
        <?php foreach ($patineurs as $p): ?>
        <option value="<?= (int)$p['id'] ?>"<?= (int)$p['id'] === (int)$child_id ? ' selected' : '' ?>><?= e($p['last_name']) ?> <?= e($p['first_name']) ?></option>
        <?php endforeach; ?>
    </select>
    <?php endforeach; ?>
    <button type="button" class="btn btn-outline btn-sm" onclick="const s=this.previousElementSibling.cloneNode(true);s.value='';this.before(s);s.focus()">+ Autre enfant</button>
</div>
<p><small>Pour retirer un enfant, remettez sa liste sur « Choisir un patineur », puis enregistrez.</small></p>
