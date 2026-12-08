<h1>Gate</h1>
<div class="two gate">
<section>
  <?php if ($result): ?><div class="scan <?= $result['ok'] ? 'ok' : 'no' ?>" role="alert"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $result['ok'] ? 'M4 12.5l5.5 5.5L20 6.5' : 'M5 5l14 14M19 5L5 19' ?>"/></svg><div><b><?= e($result['title']) ?></b><p><?= e($result['detail']) ?></p></div></div><?php endif ?>
  <form method="post" action="/staff/gate" class="form" data-gate><?= $web->csrf() ?>
    <label for="code">Ticket code</label>
    <input id="code" name="code" required autocomplete="off" autocapitalize="characters" spellcheck="false" autofocus>
    <p class="row"><button class="button">Check ticket</button> <button type="button" class="button ghost" hidden data-camera>Scan with the camera</button></p>
    <video hidden muted playsinline></video>
  </form>
  <p class="quiet">Each ticket works once, and only on its own day. <?= $web->isDemo() ? 'Pick anybody from the list to see it work. Then check them in again.' : '' ?></p>
</section>
<section class="panel"><h2>Today: <?= (int) $today['arrived'] ?> of <?= (int) $today['expected'] ?> are in</h2>
  <?php if (!$tickets): ?><p class="quiet">Nothing is on today.</p><?php endif ?>
  <div class="gate-list"><table class="grid"><thead><tr><th>Name</th><th>Seat</th><th>Ticket</th><th></th></tr></thead><tbody>
  <?php foreach ($tickets as $t): ?><tr><td><a href="/staff/bookings/<?= e($t['reference']) ?>"><?= e($t['name']) ?></a></td><td><?= e($t['seat']) ?></td><td><?= e(strtok(Park\Bookings::TYPES[$t['ticket_type']], ' ')) ?></td><td><?= $t['checked_in_at'] ? '<span class="quiet">In at ' . clock($t['checked_in_at']) . '</span> ' : '' ?><form method="post" action="/staff/gate"><?= $web->csrf() ?><button class="link" name="code" value="<?= e($t['code']) ?>"><?= $t['checked_in_at'] ? 'Again' : 'Check in' ?><span class="sr"> <?= e($t['name'] . ', seat ' . $t['seat']) ?></span></button></form></td></tr><?php endforeach ?>
  </tbody></table></div>
</section>
</div>
