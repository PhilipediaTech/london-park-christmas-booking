<p class="crumb"><a href="/staff/events">Events</a></p>
<h1><?= e($title) ?></h1>
<div class="two">
<form method="post" action="/staff/events/<?= $event['id'] ?: 'new' ?>" class="form"><?= $web->csrf() ?>
  <?php if ($errors): ?><p class="note bad" role="alert">Please fix what is marked below.</p><?php endif ?>
  <?php $old = $event; foreach ([['title', 'Title', 'text', 'required maxlength="120"'], ['summary', 'One line about it', 'text', 'required maxlength="220"']] as $f) { require __DIR__ . '/../field.php'; } ?>
  <div class="field"><label for="f-description">Description</label><textarea id="f-description" name="description" rows="6" required><?= e($event['description']) ?></textarea></div>
  <div class="pair"><?php foreach ([['venue', 'Where', 'text', 'required maxlength="120"'], ['minutes', 'Minutes long', 'number', 'required min="10" max="600"']] as $f) { require __DIR__ . '/../field.php'; } ?></div>
  <div class="pair">
    <div class="field"><label for="f-layout">Seating plan</label><select id="f-layout" name="layout"<?= $locked ? ' disabled' : '' ?>><?php foreach (Park\SeatMap::LAYOUTS as $k => $v): ?><option value="<?= $k ?>"<?= $k === $event['layout'] ? ' selected' : '' ?>><?= e($v) ?>, <?= Park\SeatMap::capacity($k) ?> seats</option><?php endforeach ?></select><?= $locked ? '<p class="quiet small-text">Fixed, because seats have been sold.</p>' : '' ?></div>
    <div class="field"><label for="f-poster">Picture</label><select id="f-poster" name="poster"><?php foreach (Park\Season::programme() as $p): ?><option value="<?= $p['poster'] ?>"<?= $p['poster'] === $event['poster'] ? ' selected' : '' ?>><?= e($p['title']) ?></option><?php endforeach ?></select></div>
  </div>
  <fieldset><legend>Prices in pounds</legend>
  <?php if (isset($errors['price'])): ?><p class="wrong"><?= e($errors['price']) ?></p><?php endif ?>
  <table class="prices"><thead><tr><td></td><?php foreach (Park\Bookings::TYPES as $n): ?><th scope="col"><?= e($n) ?></th><?php endforeach ?></tr></thead><tbody>
  <?php foreach (Park\SeatMap::ZONES as $zone => $zn): ?><tr><th scope="row"><?= e($zn) ?></th><?php foreach (Park\Bookings::TYPES as $type => $tn): $v = $prices[$zone][$type] ?? -1; ?><td><input name="price[<?= $zone ?>][<?= $type ?>]" type="number" min="0" max="1000" step="0.01" required aria-label="<?= e("$zn, $tn") ?>" value="<?= $v >= 0 ? $v % 100 ? number_format($v / 100, 2, '.', '') : intdiv($v, 100) : '' ?>"></td><?php endforeach ?></tr><?php endforeach ?>
  </tbody></table></fieldset>
  <label class="tick"><input type="checkbox" name="needs_adult" value="1"<?= $event['needs_adult'] ? ' checked' : '' ?>> Children must come with an adult (asks for a photo)</label>
  <label class="tick"><input type="checkbox" name="is_active" value="1"<?= $event['is_active'] ? ' checked' : '' ?>> On sale to the public</label>
  <button class="button"><?= $event['id'] ? 'Save' : 'Add event' ?></button>
</form>
<?php if ($event['id']): ?>
<section class="panel" id="dates">
  <h2>Dates</h2>
  <form method="post" action="/staff/events/<?= (int) $event['id'] ?>/dates" class="add-date"><?= $web->csrf() ?>
    <label>Day <input type="date" name="date" required min="<?= date('Y-m-d') ?>"></label><label>Time <input type="time" name="time" required value="19:00"></label><button class="button small">Add date</button>
  </form>
  <ul class="full"><?php foreach ($shows as $s): $cap = Park\SeatMap::capacity($event['layout']); ?>
    <li class="<?= $s['cancelled_at'] ? 'faded' : '' ?>"><span><?= e(day($s['starts_at'])) ?>, <?= clock($s['starts_at']) ?></span>
      <span class="num"><?= $s['cancelled_at'] ? 'Cancelled' : (int) $s['sold'] . " of $cap" ?></span>
      <?php if (!$s['cancelled_at']): ?><form method="post" action="/staff/dates/<?= (int) $s['id'] ?>/cancel" data-confirm="Cancel this date and refund <?= plural((int) $s['sold'], 'seat') ?>?"><?= $web->csrf() ?><button class="link-danger">Cancel<span class="sr"> <?= e(day($s['starts_at'])) ?></span></button></form><?php endif ?></li>
  <?php endforeach ?></ul>
  <?php if (!$shows): ?><p class="quiet">No dates yet, so nobody can book.</p><?php endif ?>
</section>
<?php endif ?>
</div>
