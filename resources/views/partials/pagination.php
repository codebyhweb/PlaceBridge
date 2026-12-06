<?php
/**
 * Renders a table footer with totals and page navigation.
 *
 * Expects $pager from the paginate() helper.
 */
if (empty($pager)) {
    return;
}

$page  = (int) $pager['page'];
$pages = (int) $pager['pages'];
$total = (int) $pager['total'];
$from  = (int) $pager['from'];
$to    = (int) $pager['to'];

$window = 2;
$start  = max(1, $page - $window);
$end    = min($pages, $page + $window);
if ($start > 1) {
    $end = min($pages, $end + ($start - 1));
}
if ($end < $pages) {
    $start = max(1, $start - ($pages - $end));
}

$btn = 'flex h-8 min-w-8 items-center justify-center rounded-lg border px-2.5 text-[12px] font-bold no-underline transition-colors';
$pad = !empty($pagerTight) ? 'mt-2 -mx-1 px-1 pt-3' : 'px-6 py-3.5';
?>
<div class="flex flex-wrap items-center justify-between gap-3 border-t border-line-soft <?= $pad ?>">
    <div class="text-[12px] text-muted">
        <?php if ($total > 0): ?>
            Showing <span class="font-extrabold text-ink"><?= $from ?>–<?= $to ?></span>
            of <span class="font-extrabold text-ink"><?= number_format($total) ?></span>
            <?= $total === 1 ? 'record' : 'records' ?>
        <?php else: ?>
            No records found
        <?php endif; ?>
    </div>

    <?php if ($pages > 1): ?>
        <div class="flex items-center gap-1.5">
            <?php if ($pager['has_prev']): ?>
                <a href="<?= e(page_url($pager, $page - 1)) ?>" aria-label="Previous page"
                   class="<?= $btn ?> border-line text-ink-2 hover:border-navy hover:text-navy">Prev</a>
            <?php else: ?>
                <span class="<?= $btn ?> cursor-not-allowed border-line-soft text-muted-2">Prev</span>
            <?php endif; ?>

            <?php if ($start > 1): ?>
                <a href="<?= e(page_url($pager, 1)) ?>" class="<?= $btn ?> border-line text-ink-2 hover:border-navy hover:text-navy">1</a>
                <?php if ($start > 2): ?><span class="px-1 text-[12px] text-muted-2">…</span><?php endif; ?>
            <?php endif; ?>

            <?php for ($i = $start; $i <= $end; $i++): ?>
                <?php if ($i === $page): ?>
                    <span class="<?= $btn ?> border-navy bg-navy text-white"><?= $i ?></span>
                <?php else: ?>
                    <a href="<?= e(page_url($pager, $i)) ?>" class="<?= $btn ?> border-line text-ink-2 hover:border-navy hover:text-navy"><?= $i ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($end < $pages): ?>
                <?php if ($end < $pages - 1): ?><span class="px-1 text-[12px] text-muted-2">…</span><?php endif; ?>
                <a href="<?= e(page_url($pager, $pages)) ?>" class="<?= $btn ?> border-line text-ink-2 hover:border-navy hover:text-navy"><?= $pages ?></a>
            <?php endif; ?>

            <?php if ($pager['has_next']): ?>
                <a href="<?= e(page_url($pager, $page + 1)) ?>" aria-label="Next page"
                   class="<?= $btn ?> border-line text-ink-2 hover:border-navy hover:text-navy">Next</a>
            <?php else: ?>
                <span class="<?= $btn ?> cursor-not-allowed border-line-soft text-muted-2">Next</span>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
