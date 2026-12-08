<div class="narrow-page">
<h1>Create an account</h1>
<form method="post" action="/register" class="form"><?= $web->csrf() ?>
  <?php foreach ([['name', 'Name', 'text', 'required autocomplete="name"'], ['email', 'Email', 'email', 'required autocomplete="email"'], ['phone', 'Phone (optional)', 'tel', 'autocomplete="tel"'], ['password', 'Password, 10 characters or more', 'password', 'required minlength="10" autocomplete="new-password"']] as $f) { require __DIR__ . '/field.php'; } ?>
  <button class="button wide-button">Create account</button>
</form>
<p>Been here before? <a href="/login">Sign in</a></p>
</div>
