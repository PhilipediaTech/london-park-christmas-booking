<h1>Customers</h1>
<form class="filters" method="get" role="search"><label>Search <input type="search" name="q" value="<?= e($q) ?>" placeholder="Name or email"></label><button class="button small">Search</button></form>
<?php if (!$customers): ?><p class="quiet">Nobody matches that.</p><?php else: ?>
<div class="scroll"><table class="grid"><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th class="num">Bookings</th><th class="num">Spent</th><th><span class="sr">Action</span></th></tr></thead><tbody>
<?php foreach ($customers as $c): ?><tr class="<?= $c['is_active'] ? '' : 'faded' ?>"><td><?= e($c['name']) ?><?= $c['is_active'] ? '' : ' <span class="tag cancelled">Blocked</span>' ?></td><td><?= e($c['email']) ?></td><td><?= e($c['phone']) ?></td><td class="num"><?= (int) $c['bookings'] ?></td><td class="num"><?= gbp((int) $c['spent']) ?></td><td><form method="post" action="/staff/customers/<?= (int) $c['id'] ?>"><?= $web->csrf() ?><button class="<?= $c['is_active'] ? 'link-danger' : 'link' ?>"><?= $c['is_active'] ? 'Block' : 'Unblock' ?><span class="sr"> <?= e($c['name']) ?></span></button></form></td></tr><?php endforeach ?>
</tbody></table></div>
<?php endif ?>
