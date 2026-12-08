<?php
/** One labelled field. Needs $f = [name, label, type, extra attributes], $old and $errors. */
[$name, $label, $type, $extra] = $f + [2 => 'text', 3 => ''];
$wrong = $errors[$name] ?? '';
?>
<div class="field">
  <label for="f-<?= $name ?>"><?= e($label) ?></label>
  <input id="f-<?= $name ?>" name="<?= $name ?>" type="<?= $type ?>" value="<?= $type === 'password' ? '' : e($old[$name] ?? '') ?>" <?= $extra ?><?= $wrong ? ' aria-invalid="true" aria-describedby="e-' . $name . '"' : '' ?>>
  <?php if ($wrong): ?><p class="wrong" id="e-<?= $name ?>"><?= e($wrong) ?></p><?php endif ?>
</div>
