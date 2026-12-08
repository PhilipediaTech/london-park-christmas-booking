<?php
$total = array_sum($sales);
$top = max(1, ...array_values($sales));
$step = [5000, 10000, 20000, 25000, 50000, 100000, 200000, 500000];
$tick = 100;
foreach ($step as $s) { $tick = $s; if ($s * 4 >= $top) { break; } }
$ceiling = max($tick, (int) ceil($top / $tick) * $tick);
$change = $earlier > 0 ? (int) round(($total - $earlier) / $earlier * 100) : null;
?>
<h1>Good <?= date('G') < 12 ? 'morning' : (date('G') < 18 ? 'afternoon' : 'evening') ?>, <?= e(explode(' ', $web->user()['name'])[0]) ?></h1>
<div class="stats">
  <div><span>Taken in 14 days</span><b><?= gbp($total) ?></b><small><?= $change === null ? 'No earlier sales to compare' : ($change >= 0 ? "Up $change% on" : 'Down ' . abs($change) . '% on') . ' the 14 days before' ?></small></div>
  <div><span>Seats sold ahead</span><b><?= number_format((int) $ahead['tickets']) ?></b><small>across <?= plural((int) $ahead['bookings'], 'booking') ?></small></div>
  <div><span>Through the gate today</span><b><?= (int) $gate['arrived'] ?> <i>of <?= (int) $gate['expected'] ?></i></b><small><a href="/staff/gate">Open the gate</a></small></div>
</div>
<div class="panels"><div class="stack">
<section class="panel">
  <h2>Sales, last 14 days</h2>
  <div class="chart" role="img" aria-label="Bar chart of sales for each of the last 14 days. The same figures are in the table below.">
    <div class="axis"><?php for ($v = $ceiling; $v >= 0; $v -= $tick): ?><span style="bottom:<?= $v / $ceiling * 100 ?>%"><?= gbp($v) ?></span><?php endfor ?></div>
    <div class="bars"><?php foreach ($sales as $d => $pence): ?><div class="bar" tabindex="0"><i style="height:<?= round(max(0, $pence) / $ceiling * 100, 1) ?>%"></i><em><?= e(date('D j M', strtotime($d))) ?><strong><?= gbp($pence) ?></strong></em><small><?= date('j', strtotime($d)) ?></small></div><?php endforeach ?></div>
  </div>
  <details><summary>See the figures</summary><table><thead><tr><th>Day</th><th class="num">Taken</th></tr></thead><tbody><?php foreach ($sales as $d => $pence): ?><tr><td><?= e(day($d)) ?></td><td class="num"><?= gbp($pence) ?></td></tr><?php endforeach ?></tbody></table></details>
</section>
<section class="panel">
  <h2>What staff have done</h2>
  <?php if (!$activity): ?><p class="quiet">Nothing yet.</p><?php endif ?>
  <ul class="log"><?php foreach ($activity as $a): ?><li><span><?= e($a['what']) ?></span> <span class="quiet"><?= e($a['who']) ?>, <?= e(date('j M', strtotime($a['created_at']))) ?> <?= clock($a['created_at']) ?></span></li><?php endforeach ?></ul>
</section>
</div>
<section class="panel">
  <h2>How full is it?</h2>
  <ul class="full"><?php foreach ($shows as $s): $cap = Park\SeatMap::capacity($s['layout']); $pc = round($s['sold'] / $cap * 100); ?>
    <li><a href="/staff/events/<?= (int) $s['event_id'] ?>"><?= e($s['title']) ?></a> <span class="quiet"><?= e(date('D j M', strtotime($s['starts_at']))) ?>, <?= clock($s['starts_at']) ?></span>
    <span class="meter"><i style="width:<?= $pc ?>%"></i></span><span class="num"><?= (int) $s['sold'] ?> of <?= $cap ?></span></li>
  <?php endforeach ?></ul>
</section>
</div>
