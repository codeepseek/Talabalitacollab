<?php
/**
 * Shared breadcrumb navigation.
 *
 * Each item is an array with a `label` and, except for the final (current)
 * item, a `url` relative to the app root:
 *
 *   partial('breadcrumb', ['items' => [
 *       ['label' => 'Home', 'url' => '/'],
 *       ['label' => 'Guides', 'url' => '/guides'],
 *       ['label' => $post['title']],
 *   ]]);
 */
$items = $items ?? [];
if (!$items) {
    return;
}
?>
<nav class="breadcrumb" aria-label="Breadcrumb">
    <ol role="list">
        <?php foreach ($items as $index => $item): ?>
            <?php if ($index > 0): ?><li aria-hidden="true">/</li><?php endif; ?>
            <?php if (!empty($item['url'])): ?>
                <li><a href="<?= e(url($item['url'])) ?>"><?= e($item['label']) ?></a></li>
            <?php else: ?>
                <li aria-current="page"><span><?= e($item['label']) ?></span></li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ol>
</nav>
