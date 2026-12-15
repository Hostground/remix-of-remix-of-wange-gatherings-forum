<a class="card event-card" href="/events/<?= e($ev['slug']) ?>">
  <?php if ($ev['image']): ?><img src="/uploads/<?= e($ev['image']) ?>" alt="" loading="lazy"><?php else: ?><div class="ph">🎉</div><?php endif; ?>
  <div class="card-body">
    <div class="date-badge"><span><?= (new DateTime($ev['starts_at']))->format('d') ?></span><?= ['jan','feb','mrt','apr','mei','jun','jul','aug','sep','okt','nov','dec'][(int)(new DateTime($ev['starts_at']))->format('n')-1] ?></div>
    <h3><?= e($ev['title']) ?></h3>
    <p class="muted"><?= e(fmt_date($ev['starts_at'])) ?><?= $ev['location'] ? ' · ' . e($ev['location']) : '' ?></p>
    <?php if ($ev['summary']): ?><p><?= e($ev['summary']) ?></p><?php endif; ?>
  </div>
</a>
