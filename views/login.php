<div class="narrow-page">
<h1>Sign in</h1>
<form method="post" action="/login" class="form"><?= $web->csrf() ?>
  <?php if ($error): ?><p class="note bad" role="alert"><?= e($error) ?></p><?php endif ?>
  <?php $old = ['email' => $email]; $errors = []; foreach ([['email', 'Email', 'email', 'required autocomplete="email"'], ['password', 'Password', 'password', 'required autocomplete="current-password"']] as $f) { require __DIR__ . '/field.php'; } ?>
  <button class="button wide-button">Sign in</button>
</form>
<p>New here? <a href="/register">Create an account</a></p>
<form class="trial boxed" method="post" action="/demo"><?= $web->csrf() ?>
  <h2>Or skip all that</h2>
  <p>Open a private copy of the park with sample sales in it. No sign-up.</p>
  <button class="button ghost" name="as" value="visitor">Try it as a visitor</button>
  <button class="button ghost" name="as" value="staff">Try it as staff</button>
</form>
</div>
