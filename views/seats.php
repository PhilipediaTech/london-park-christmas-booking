<p class="crumb"><a href="/events/<?= e($show['slug']) ?>"><?= e($show['title']) ?></a></p>
<h1>Choose your seats</h1>
<p class="facts"><?= e(day($show['starts_at'])) ?>, <?= clock($show['starts_at']) ?> · <?= e($show['venue']) ?></p>

<form class="seating" method="post" action="/book/<?= (int) $show['id'] ?>" data-seating data-max="<?= Park\Bookings::MAX_SEATS ?>" data-view="<?= asset('3d/view.js') ?>" data-layout="<?= e($show['layout']) ?>" data-tables="<?= e(json_encode(array_values(array_filter($map['shapes'], fn ($s) => $s['kind'] === 'table')))) ?>" data-needs-adult="<?= (int) $show['needs_adult'] ?>"
  data-prices="<?= e(json_encode($prices)) ?>" data-types="<?= e(json_encode(Park\Bookings::TYPES)) ?>" data-mine="<?= e(json_encode((object) $mine)) ?>">
  <?= $web->csrf() ?>
  <div class="plan-side">
    <div class="picker" hidden data-picker>
      <label>Party of <select data-party><?php for ($i = 1; $i <= Park\Bookings::MAX_SEATS; $i++): ?><option<?= $i === 2 ? ' selected' : '' ?>><?= $i ?></option><?php endfor ?></select></label>
      <label>in <select data-zone><?php foreach (Park\SeatMap::ZONES as $zone => $name): ?><option value="<?= $zone ?>"><?= e(strtolower($name)) ?></option><?php endforeach ?></select></label>
      <button type="button" class="button small ghost" data-best>Find seats together</button>
    </div>
    <div class="plan-scroll" tabindex="0" role="group" aria-label="Seating plan. Scroll sideways to see it all.">
      <div class="plan <?= $show['layout'] === 'train' ? 'rail' : '' ?>" style="--h:<?= $map['height'] ?>">
        <div class="front"><?= e($map['front']) ?></div>
        <svg class="plan-art" viewBox="0 0 100 <?= $map['height'] ?>" aria-hidden="true">
          <?php foreach ($map['shapes'] as $s): ?>
            <?php if ($s['kind'] === 'table'): ?><circle cx="<?= $s['x'] ?>" cy="<?= $s['y'] ?>" r="<?= $s['r'] ?>"/><text x="<?= $s['x'] ?>" y="<?= $s['y'] + 1.1 ?>"><?= e($s['label']) ?></text>
            <?php else: ?><rect class="<?= $s['kind'] ?>" x="<?= $s['x'] ?>" y="<?= $s['y'] ?>" width="<?= $s['w'] ?>" height="<?= $s['h'] ?>" rx="<?= $s['kind'] === 'coach' ? 3 : .4 ?>"/><?php if ($s['label']): ?><text transform="translate(7 <?= $s['y'] + 13 ?>) rotate(-90)"><?= e($s['label']) ?></text><?php endif ?><?php endif ?>
          <?php endforeach ?>
          <?php if ($show['layout'] !== 'train'): $seen = []; foreach ($map['seats'] as $code => $s): if ($s['zone'] !== 'row' || isset($seen[$code[0]])) { continue; } $seen[$code[0]] = 1; ?>
            <text x="<?= $s['x'] - 5 ?>" y="<?= $s['y'] + 1 ?>"><?= e($code[0]) ?></text>
          <?php endforeach; endif ?>
        </svg>
        <?php foreach ($map['seats'] as $code => $s): $gone = isset($taken[$code]); ?>
        <label class="seat <?= $s['zone'] ?>" style="left:<?= $s['x'] ?>%;top:<?= round($s['y'] / $map['height'] * 100, 2) ?>%" title="<?= e($s['label']) . ($gone ? ', taken' : ', ' . gbp($prices[$s['zone']]['adult'] ?? 0)) ?>"><input type="checkbox" name="seats[]" value="<?= e($code) ?>" data-zone="<?= $s['zone'] ?>" data-line="<?= $s['line'] ?>" data-x="<?= $s['x'] ?>" data-y="<?= $s['y'] ?>" data-label="<?= e($s['label']) ?>" aria-label="<?= e($s['label'] . ', ' . strtolower(Park\SeatMap::ZONES[$s['zone']]) . ($gone ? ', taken' : '')) ?>"<?= $gone ? ' disabled' : '' ?><?= isset($mine[$code]) ? ' checked' : '' ?>><span></span></label>
        <?php endforeach ?>
      </div>
    </div>
    <p class="key"><span class="k row"></span> Seat only, from <?= gbp(min($prices['row'])) ?> <span class="k table"></span> With a table, from <?= gbp(min($prices['table'])) ?> <span class="k on"></span> Yours <span class="k gone"></span> Taken</p>
  </div>
  <div class="basket" aria-live="polite">
    <h2>Your seats</h2>
    <p class="quiet" data-empty>Tap the seats you want. You can have up to <?= Park\Bookings::MAX_SEATS ?>.</p>
    <ul data-list></ul>
    <p class="total" hidden data-total-row><span>Total</span> <strong data-total></strong></p>
    <p class="note bad" hidden data-warning></p>
    <noscript><p class="note info">Without JavaScript, every seat is booked as an adult.</p></noscript>
    <button class="button ghost wide-button" type="button" hidden data-see>See the view in 3D</button>
    <button class="button wide-button" data-go>Hold these seats</button>
    <p class="quiet small-text">We keep them for <?= Park\Bookings::HOLD_MINUTES ?> minutes while you pay.</p>
  </div>
</form>

<dialog class="view" aria-labelledby="view-title" data-dialog>
  <canvas tabindex="0" aria-label="The view from this seat in 3D. Drag, or use the arrow keys, to look around."></canvas>
  <div class="view-top"><h2 id="view-title"></h2><button type="button" class="button small" data-close>Close</button></div>
  <div class="view-foot"><button type="button" class="button small ghost" data-step="-1">Last seat</button> <span>Drag to look around</span> <button type="button" class="button small ghost" data-step="1">Next seat</button></div>
</dialog>
