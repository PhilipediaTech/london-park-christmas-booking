<?php $live = $booking['status'] === 'confirmed'; $ahead = $booking['starts_at'] > now(); ?>
<p class="crumb no-print"><a href="/bookings">Your bookings</a></p>
<h1><?= $fresh ? 'You’re going!' : e($booking['title']) ?></h1>
<p class="facts"><?= $fresh ? e($booking['title']) . ' · ' : '' ?><?= e(day($booking['starts_at'])) ?>, <?= clock($booking['starts_at']) ?> · <?= e($booking['venue']) ?></p>
<?php if ($live): ?>
  <p class="row no-print"><button class="button" data-print hidden>Print or save as PDF</button> <a class="button ghost" href="/bookings/<?= e($booking['reference']) ?>/calendar">Add to calendar</a></p>
  <p class="no-print">Show one code per person at the gate. Booking reference <strong><?= e($booking['reference']) ?></strong>.</p>
  <div class="tickets<?= $fresh ? ' fresh' : '' ?>">
    <?php foreach ($booking['tickets'] as $t): ?>
    <article class="ticket <?= $t['checked_in_at'] ? 'used' : '' ?>">
      <div class="ticket-main">
        <p class="ticket-park">London Community Park</p>
        <h2><?= e($booking['title']) ?></h2>
        <p><?= e(day($booking['starts_at'])) ?>, <?= clock($booking['starts_at']) ?><br><?= e($booking['venue']) ?></p>
        <p class="ticket-seat"><span>Seat</span><b><?= e($t['seat']) ?></b> <span><?= e(Park\Bookings::TYPES[$t['ticket_type']]) ?>, <?= gbp((int) $t['pence']) ?></span></p>
      </div>
      <div class="ticket-stub">
        <?= Park\Qr::svg($t['code']) ?>
        <p><?= $t['checked_in_at'] ? 'Used at ' . clock($t['checked_in_at']) : e(implode(' ', str_split($t['code'], 4))) ?></p>
      </div>
    </article>
    <?php endforeach ?>
  </div>
<?php else: ?>
  <p class="note bad">This booking was cancelled on <?= e(day($booking['cancelled_at'])) ?>. <?= $booking['refund_pence'] > 0 ? gbp((int) $booking['refund_pence']) . ' was refunded.' : '' ?></p>
<?php endif ?>
<section class="no-print">
  <h2>Receipt</h2>
  <ul class="lines narrow">
    <?php foreach ($booking['tickets'] as $t): ?><li><span>Seat <?= e($t['seat']) ?>, <?= e(strtolower(strtok(Park\Bookings::TYPES[$t['ticket_type']], ' '))) ?></span> <span><?= gbp((int) $t['pence']) ?></span></li><?php endforeach ?>
    <li class="sum"><span>Paid <?= $booking['paid_at'] ? e(day($booking['paid_at'])) : '' ?></span> <strong><?= gbp((int) $booking['total_pence']) ?></strong></li>
    <?php if ($booking['refund_pence'] > 0): ?><li><span>Refunded</span> <strong>−<?= gbp((int) $booking['refund_pence']) ?></strong></li><?php endif ?>
  </ul>
  <?php if ($hasPhoto): ?><p class="with-photo"><img src="/photo/<?= e($booking['reference']) ?>" alt="Photo of the adult coming" width="64" height="64"> Staff will look for this person at the gate.</p><?php endif ?>
  <?php if ($live && $ahead): ?>
  <details class="cancel">
    <summary>Cancel this booking</summary>
    <form method="post" action="/bookings/<?= e($booking['reference']) ?>/cancel" class="form"><?= $web->csrf() ?>
      <p>You get everything back up to 24 hours before, half up to 12 hours before, and nothing after that. Cancel now and <strong><?= $refund ? gbp($refund) . ' comes back to you' : 'there is no refund' ?></strong>.</p>
      <label for="reason">Why are you cancelling? (optional)</label>
      <input id="reason" name="reason" maxlength="200">
      <button class="button danger">Cancel booking</button>
    </form>
  </details>
  <?php endif ?>
</section>
