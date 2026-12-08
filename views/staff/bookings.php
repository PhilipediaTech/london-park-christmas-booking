<?php $q = $web->get('q'); $status = $web->get('status'); $query = fn (array $more) => e('?' . http_build_query(array_filter($more + ['q' => $q, 'status' => $status]))); ?>
<div class="headline"><h1>Bookings</h1><a class="button ghost" href="/staff/bookings.csv<?= $query([]) ?>">Download as a spreadsheet</a></div>
<form class="filters" method="get" role="search"><label>Search <input type="search" name="q" value="<?= e($q) ?>" placeholder="Name, reference or event"></label>
  <label>Status <select name="status"><option value="">All</option><option value="confirmed"<?= $status === 'confirmed' ? ' selected' : '' ?>>Booked</option><option value="cancelled"<?= $status === 'cancelled' ? ' selected' : '' ?>>Cancelled</option></select></label><button class="button small">Search</button></form>
<p class="quiet"><?= plural($count, 'booking') ?></p>
<?php if ($bookings): ?>
<div class="scroll"><table class="grid">
  <thead><tr><th>Reference</th><th>Customer</th><th>Event</th><th>When</th><th class="num">Seats</th><th class="num">Paid</th><th>Status</th></tr></thead>
  <tbody><?php foreach ($bookings as $b): ?><tr><td><a href="/staff/bookings/<?= e($b['reference']) ?>"><?= e($b['reference']) ?></a></td><td><?= e($b['name']) ?></td><td><?= e($b['event']) ?></td><td><?= e(date('j M Y', strtotime($b['starts_at']))) ?>, <?= clock($b['starts_at']) ?></td><td class="num"><?= (int) $b['seats'] ?></td><td class="num"><?= gbp((int) $b['total_pence']) ?></td><td><span class="tag <?= e($b['status']) ?>"><?= $b['status'] === 'confirmed' ? 'Booked' : 'Cancelled' ?></span></td></tr><?php endforeach ?></tbody>
</table></div>
<?php if ($pages > 1): ?><nav class="pages" aria-label="Pages"><?php if ($page > 1): ?><a href="<?= $query(['page' => $page - 1]) ?>">Newer</a><?php endif ?> <span>Page <?= $page ?> of <?= $pages ?></span> <?php if ($page < $pages): ?><a href="<?= $query(['page' => $page + 1]) ?>">Older</a><?php endif ?></nav><?php endif ?>
<?php endif ?>
