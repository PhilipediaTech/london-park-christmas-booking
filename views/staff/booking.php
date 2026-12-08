<p class="crumb"><a href="/staff/bookings">Bookings</a></p>
<h1><?= e($booking['reference']) ?> <span class="tag <?= e($booking['status']) ?>"><?= e(['confirmed' => 'Booked', 'cancelled' => 'Cancelled', 'held' => 'Waiting for payment', 'expired' => 'Ran out of time'][$booking['status']]) ?></span></h1>
<p class="facts"><?= e($booking['event']) ?> · <?= e(day($booking['starts_at'])) ?>, <?= clock($booking['starts_at']) ?> · <?= e($booking['venue']) ?></p>
<div class="two">
<section class="panel"><h2>Seats</h2>
  <table class="grid"><thead><tr><th>Seat</th><th>Ticket</th><th class="num">Price</th><th>At the gate</th></tr></thead><tbody>
  <?php foreach ($tickets as $t): ?><tr><td><?= e($t['seat']) ?></td><td><?= e(Park\Bookings::TYPES[$t['ticket_type']]) ?></td><td class="num"><?= gbp((int) $t['pence']) ?></td><td><?= $t['checked_in_at'] ? 'In at ' . clock($t['checked_in_at']) : 'Not yet' ?></td></tr><?php endforeach ?>
  </tbody></table>
  <h2>Money</h2>
  <ul class="lines"><?php foreach ($payments as $p): ?><li><span><?= $p['kind'] === 'charge' ? 'Paid' . ($p['card_last4'] ? " with card ending {$p['card_last4']}" : '') : 'Refunded' ?>, <?= e(day($p['created_at'])) ?> <small class="quiet"><?= e($p['receipt']) ?></small></span> <strong><?= gbp((int) $p['pence']) ?></strong></li><?php endforeach ?></ul>
</section>
<section class="panel"><h2>Customer</h2>
  <p><strong><?= e($booking['name']) ?></strong><br><?= e($booking['email']) ?><br><?= e($booking['phone']) ?></p>
  <?php if ($hasPhoto): ?><p class="with-photo"><img src="/photo/<?= e($booking['reference']) ?>" alt="Photo of the adult coming" width="96" height="96"> The adult coming with the children</p><?php endif ?>
  <?php if ($booking['status'] === 'cancelled'): ?><p class="note bad">Cancelled: <?= e($booking['cancel_reason']) ?></p><?php endif ?>
  <?php if ($booking['status'] === 'confirmed'): ?><details class="cancel"><summary>Cancel and refund in full</summary><form method="post" action="/staff/bookings/<?= e($booking['reference']) ?>/cancel" class="form"><?= $web->csrf() ?><label for="reason">Reason</label><input id="reason" name="reason" maxlength="200" required><button class="button danger">Cancel and refund <?= gbp((int) $booking['total_pence']) ?></button></form></details><?php endif ?>
</section>
</div>
