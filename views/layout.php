<?php
/** @var Park\Web $web */
$user = $web->user();
$staff = $web->isStaff();
$here = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$links = $staff
    ? ['/staff' => 'Office', '/staff/bookings' => 'Bookings', '/staff/events' => 'Events', '/staff/customers' => 'Customers', '/staff/gate' => 'Gate']
    : ['/' => 'What’s on'] + ($user ? ['/bookings' => 'Your bookings', '/account' => 'Your details'] : []);
$isHere = fn ($path) => $here === $path || (!in_array($path, ['/', '/staff'], true) && str_starts_with($here, $path));
?>
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ? "$title | London Community Park" : 'Christmas at London Community Park') ?></title>
<meta name="description" content="<?= e($about ?? 'Book seats for carols, the steam train, Santa and more at London Community Park this Christmas.') ?>">
<meta name="theme-color" content="#0d2b2a">
<meta property="og:title" content="<?= e($title ?: 'Christmas at London Community Park') ?>">
<meta property="og:description" content="<?= e($about ?? 'Pick your exact seats, pay and get your tickets in under a minute.') ?>">
<meta property="og:type" content="website">
<meta property="og:image" content="https://<?= e($_SERVER['HTTP_HOST'] ?? '') ?>/assets/img/share.jpg">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="<?= asset('icon.svg') ?>" type="image/svg+xml">
<link rel="preload" href="/assets/fonts/figtree.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('app.css') ?>">
<script src="<?= asset('app.js') ?>" defer></script>
</head>
<body<?= $staff ? ' class="office"' : '' ?>>
<a class="skip" href="#main">Skip to the page</a>
<?php if ($web->isDemo()): ?>
<div class="demobar"><div class="wrap">
  <span><strong>Your private demo.</strong> <span class="roomy">Change anything. It is deleted after a day.</span></span>
  <form method="post" action="/demo"><?= $web->csrf() ?>
    <button name="as" value="visitor"<?= $staff ? '' : ' aria-pressed="true"' ?>>Visitor</button>
    <button name="as" value="staff"<?= $staff ? ' aria-pressed="true"' : '' ?>>Staff</button>
  </form>
</div></div>
<?php endif ?>
<header class="top"><div class="wrap">
  <a class="brand" href="<?= $staff ? '/staff' : '/' ?>">
    <svg viewBox="0 0 32 32" aria-hidden="true"><path d="M16 2l7 9h-4l6 8h-5l6 8H6l6-8H7l6-8H9z"/><path d="M14.5 27h3v4h-3z"/></svg>
    <span>London Community Park</span>
  </a>
  <nav aria-label="Main">
    <?php foreach ($links as $path => $label): ?>
      <a href="<?= $path ?>"<?= $isHere($path) ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach ?>
    <?php if ($user): ?>
      <form method="post" action="/logout"><?= $web->csrf() ?><button class="plain">Sign out</button></form>
    <?php else: ?>
      <a href="/login"<?= $isHere('/login') ? ' aria-current="page"' : '' ?>>Sign in</a>
    <?php endif ?>
  </nav>
</div></header>
<?php if ($flash): ?>
<div class="wrap notes" role="status">
  <?php foreach ($flash as [$tone, $message]): ?><p class="note <?= e($tone) ?>"><?= e($message) ?></p><?php endforeach ?>
</div>
<?php endif ?>
<main id="main" class="<?= empty($bleed) ? 'wrap' : '' ?><?= empty($wide) ? '' : ' wide' ?>">
<?= $body ?>
</main>
<footer class="foot"><div class="wrap">
  <p><strong>London Community Park</strong> is not a real place. This is a portfolio project by Philip Chukwu: no real tickets, no real payments.</p>
  <p><a href="https://github.com/PhilipediaTech/london-park-christmas-booking">See the code</a> <a href="https://philipediatech.netlify.app">More of my work</a></p>
</div></footer>
</body>
</html>
