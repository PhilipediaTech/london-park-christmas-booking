<?php $bleed = true; ?>
<section class="hero" data-park="<?= asset('3d/park.js') ?>">
  <canvas aria-hidden="true"></canvas>
  <img src="<?= asset('img/park.webp') ?>" srcset="<?= asset('img/park-720.webp') ?> 720w, <?= asset('img/park.webp') ?> 1280w" sizes="(min-width: 960px) 50vw, 100vw" width="1280" height="1280" alt="A lit Christmas tree and market stalls in the park at night" fetchpriority="high">
  <div class="wrap">
  <div class="hero-text">
    <h1>Christmas at the&nbsp;park</h1>
    <p>Carols, a steam train, reindeer and a lake full of lanterns. Pick your exact seats and have your tickets in a minute.</p>
    <p class="row"><a class="button" href="#whats-on">See what’s on</a></p>
    <?php if (!$web->isDemo()): ?>
    <form class="trial" method="post" action="/demo"><?= $web->csrf() ?>
      <p>Just looking round? Open a private copy, no sign-up.</p>
      <button class="button ghost" name="as" value="visitor">Try it as a visitor</button>
      <button class="button ghost" name="as" value="staff">Try it as staff</button>
    </form>
    <?php endif ?>
  </div>
  </div>
  <nav class="pins" aria-label="Explore the park">
    <?php $seen = []; foreach ($events as $event): if (isset($seen[$event['poster']])) { continue; } $seen[$event['poster']] = true; ?>
    <a data-spot="<?= e($event['poster']) ?>" href="/events/<?= e($event['slug']) ?>"><span><?= e($event['title']) ?></span></a>
    <?php endforeach ?>
  </nav>
  <button class="pause" type="button" data-pause hidden>Pause</button>
</section>

<section class="wrap" id="whats-on">
  <h2>What’s on</h2>
  <?php if (!$events): ?><p>Nothing is on sale at the moment. Please come back soon.</p><?php endif ?>
  <div class="posters">
    <?php foreach ($events as $event): ?>
    <a class="poster" href="/events/<?= e($event['slug']) ?>">
      <img src="<?= asset('posters/' . $event['poster'] . '.svg') ?>" alt="" width="400" height="300" loading="lazy" style="view-transition-name:event-<?= (int) $event['id'] ?>">
      <div>
        <h3><?= e($event['title']) ?></h3>
        <p><?= e($event['summary']) ?></p>
        <p class="meta"><span>Next: <?= e(day($event['next_at'])) ?></span> <strong>from <?= gbp((int) $event['from_pence']) ?></strong></p>
      </div>
    </a>
    <?php endforeach ?>
  </div>
</section>

<?php if ($soon): ?>
<section class="wrap">
  <h2>Coming up first</h2>
  <ul class="dates">
    <?php foreach ($soon as $show) { $named = true; require __DIR__ . '/date-row.php'; } ?>
  </ul>
</section>
<?php endif ?>
