<article class="event">
  <img class="event-art" src="<?= asset('posters/' . $event['poster'] . '.svg') ?>" alt="" width="400" height="300" style="view-transition-name:event-<?= (int) $event['id'] ?>">
  <div class="event-text">
    <p class="crumb"><a href="/#whats-on">What’s on</a></p>
    <h1><?= e($event['title']) ?></h1>
    <p class="facts"><?= e($event['venue']) ?> · <?= (int) $event['minutes'] ?> minutes</p>
    <?php foreach (preg_split('/\R{2,}/', $event['description']) as $paragraph): ?><p><?= nl2br(e($paragraph)) ?></p><?php endforeach ?>
    <?php if ($event['needs_adult']): ?><p class="note info">Children must come with an adult. We ask for that adult’s photo when you pay, and delete it after the day.</p><?php endif ?>
    <table class="prices">
      <caption>Prices</caption>
      <thead><tr><td></td><?php foreach (Park\Bookings::TYPES as $name): ?><th scope="col"><?= e($name) ?></th><?php endforeach ?></tr></thead>
      <tbody>
      <?php foreach (Park\SeatMap::ZONES as $zone => $name): ?>
        <tr><th scope="row"><?= e($name) ?></th><?php foreach (Park\Bookings::TYPES as $type => $_): ?><td><?= isset($prices[$zone][$type]) ? gbp($prices[$zone][$type]) : '' ?></td><?php endforeach ?></tr>
      <?php endforeach ?>
      </tbody>
    </table>
  </div>
</article>
<section>
  <h2>Choose a date</h2>
  <?php if (!$shows): ?><p>No dates are on sale at the moment.</p><?php endif ?>
  <?php $month = ''; foreach ($shows as $show): ?>
    <?php if ($month !== ($m = date('F Y', strtotime($show['starts_at'])))): ?>
      <?= $month ? '</ul>' : '' ?><h3><?= $month = $m ?></h3><ul class="dates">
    <?php endif ?>
    <?php require __DIR__ . '/date-row.php' ?>
  <?php endforeach ?>
  <?= $month ? '</ul>' : '' ?>
</section>
