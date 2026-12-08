<div class="narrow-page">
<h1>Your details</h1>
<form method="post" action="/account" class="form"><?= $web->csrf() ?>
  <?php foreach ([['name', 'Name', 'text', 'required autocomplete="name"'], ['email', 'Email', 'email', 'required autocomplete="email"'], ['phone', 'Phone (optional)', 'tel', 'autocomplete="tel"']] as $f) { require __DIR__ . '/field.php'; } ?>
  <?php if (!$web->isDemo()): ?>
  <fieldset><legend>Change your password (optional)</legend>
  <?php foreach ([['password', 'Current password', 'password', 'autocomplete="current-password"'], ['new_password', 'New password', 'password', 'autocomplete="new-password"']] as $f) { require __DIR__ . '/field.php'; } ?>
  </fieldset>
  <?php endif ?>
  <button class="button">Save</button>
</form>
</div>
