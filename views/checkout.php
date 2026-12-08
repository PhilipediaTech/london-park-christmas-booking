<h1>Pay for your tickets</h1>
<p class="hold" role="timer" data-countdown="<?= max(0, strtotime($booking['held_until']) - time()) ?>" data-expired="/book/<?= (int) $booking['performance_id'] ?>">Your seats are held until <strong><?= clock($booking['held_until']) ?></strong></p>
<div class="two">
  <form method="post" enctype="multipart/form-data" class="form">
    <?= $web->csrf() ?>
    <?php if ($booking['needs_adult']): ?>
    <fieldset data-photo>
      <legend>The adult who is coming</legend>
      <p class="quiet">Staff check this photo at the gate. Only you and they can see it, and it is deleted after the day.</p>
      <?php if ($web->isDemo()): ?><label class="tick"><input type="checkbox" name="sample_photo" value="1" checked data-sample> Use a sample photo</label><?php endif ?>
      <div data-own<?= $web->isDemo() ? ' hidden' : '' ?>>
        <label for="photo">Photo of their face</label>
        <input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp">
        <input type="hidden" name="photo_data">
        <img alt="Your photo" hidden data-preview>
      </div>
    </fieldset>
    <?php endif ?>
    <fieldset>
      <legend>Test card</legend>
      <p class="note info">This is a demo, so the card is already filled in. Change it to <code>4000 0000 0000 0002</code> to see a payment refused. Never type a real card here.</p>
      <label for="number">Card number</label>
      <input id="number" name="number" inputmode="numeric" autocomplete="off" required value="4242 4242 4242 4242">
      <div class="pair">
        <div><label for="expiry">Expiry</label><input id="expiry" name="expiry" autocomplete="off" required value="12/<?= date('y', strtotime('+2 years')) ?>"></div>
        <div><label for="cvc">Security code</label><input id="cvc" name="cvc" inputmode="numeric" autocomplete="off" required maxlength="3" value="123"></div>
      </div>
    </fieldset>
    <button class="button wide-button" data-once>Pay <?= gbp((int) $booking['total_pence']) ?></button>
    <p><a href="/book/<?= (int) $booking['performance_id'] ?>">Change seats</a></p>
  </form>
  <aside class="summary">
    <img src="<?= asset('posters/' . $booking['poster'] . '.svg') ?>" alt="" width="400" height="300">
    <h2><?= e($booking['title']) ?></h2>
    <p><?= e(day($booking['starts_at'])) ?>, <?= clock($booking['starts_at']) ?><br><?= e($booking['venue']) ?></p>
    <ul class="lines"><?php foreach ($booking['tickets'] as $t): ?><li><span>Seat <?= e($t['seat']) ?>, <?= e(strtolower(strtok(Park\Bookings::TYPES[$t['ticket_type']], ' '))) ?></span> <span><?= gbp((int) $t['pence']) ?></span></li><?php endforeach ?></ul>
    <p class="total"><span>Total</span> <strong><?= gbp((int) $booking['total_pence']) ?></strong></p>
  </aside>
</div>
