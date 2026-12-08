<li>
  <time datetime="<?= e(date('c', strtotime($show['starts_at']))) ?>">
    <b><?= date('j', strtotime($show['starts_at'])) ?></b><span><?= date('D, M Y', strtotime($show['starts_at'])) ?></span>
  </time>
  <div>
    <?php if (!empty($named)): ?><strong><?= e($show['title']) ?></strong> <span class="quiet"><?= e($show['venue']) ?>,</span><?php endif ?>
    <span><?= clock($show['starts_at']) ?></span>
    <span class="left <?= $show['left'] < 25 ? 'few' : '' ?>"><?= $show['left'] < 1 ? 'Sold out' : ($show['left'] < 25 ? "Only {$show['left']} left" : "{$show['left']} seats left") ?></span>
  </div>
  <?php if ($show['left'] > 0): ?>
  <a class="button small" href="/book/<?= (int) $show['id'] ?>">Choose seats<span class="sr"> for <?= e($show['title']) ?>, <?= e(day($show['starts_at'])) ?> <?= clock($show['starts_at']) ?></span></a>
  <?php endif ?>
</li>
