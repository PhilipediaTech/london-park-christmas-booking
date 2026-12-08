<h1>Your bookings</h1>
<?php if (!$bookings): ?>
  <p>You have not booked anything yet.</p><p><a class="button" href="/#whats-on">See what’s on</a></p>
<?php endif ?>
<ul class="mine">
<?php foreach ($bookings as $b): $past = $b['starts_at'] < now(); ?>
  <li class="<?= $b['status'] === 'cancelled' || $past ? 'faded' : '' ?>"><a href="/bookings/<?= e($b['reference']) ?>">
    <img src="<?= asset('posters/' . $b['poster'] . '.svg') ?>" alt="" width="400" height="300">
    <div><h2><?= e($b['title']) ?></h2>
    <p><?= e(day($b['starts_at'])) ?>, <?= clock($b['starts_at']) ?> · <?= plural((int) $b['seats'], 'seat') ?></p></div>
    <span class="tag <?= e($b['status']) ?>"><?= ['confirmed' => $past ? 'Been' : 'Booked', 'cancelled' => 'Cancelled', 'held' => 'Waiting for payment'][$b['status']] ?></span>
  </a></li>
<?php endforeach ?>
</ul>
