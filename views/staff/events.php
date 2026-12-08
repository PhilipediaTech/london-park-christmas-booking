<div class="headline"><h1>Events</h1><a class="button" href="/staff/events/new">Add an event</a></div>
<div class="scroll"><table class="grid">
  <thead><tr><th>Event</th><th>Where</th><th class="num">Dates to come</th><th class="num">Seats sold</th><th>On sale</th></tr></thead>
  <tbody><?php foreach ($events as $ev): ?>
  <tr><td><a href="/staff/events/<?= (int) $ev['id'] ?>"><?= e($ev['title']) ?></a></td><td><?= e($ev['venue']) ?></td><td class="num"><?= (int) $ev['dates'] ?></td><td class="num"><?= (int) $ev['sold'] ?></td><td><span class="tag <?= $ev['is_active'] ? 'confirmed' : 'cancelled' ?>"><?= $ev['is_active'] ? 'Yes' : 'Hidden' ?></span></td></tr>
  <?php endforeach ?></tbody>
</table></div>
