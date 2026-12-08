<?php
$paginationQuery = $_GET;
unset($paginationQuery['page']);
$paginationUrl = static function (int $target) use ($paginationQuery): string {
    return '?' . http_build_query(array_merge($paginationQuery, ['page' => $target]));
};
?>
<nav class="pagination" aria-label="Pagination">
    <p><?= (int) $paginationTotal ?> résultat(s) · page <?= (int) $paginationPage ?> sur <?= (int) $paginationPages ?></p>
    <?php if ($paginationPage > 1): ?><a href="<?= htmlspecialchars($paginationUrl($paginationPage - 1)) ?>">Précédent</a><?php endif; ?>
    <?php if ($paginationPage < $paginationPages): ?><a href="<?= htmlspecialchars($paginationUrl($paginationPage + 1)) ?>">Suivant</a><?php endif; ?>
</nav>
