<?php 
    $user_id = (int)$_SESSION['user_id'];

    $ownerFilter = $_GET['owner'] ?? 'all';
    $allowedOwners = ['all', 'mine', 'others'];
    if (!in_array($ownerFilter, $allowedOwners)) {
        $ownerFilter = 'all';
    }

    $currentPage = htmlspecialchars(basename($_SERVER['PHP_SELF']));

    $sql = "SELECT DISTINCT o.*, 
                   u.user_name AS owner_name, 
                   g.group_name,
                   uo.participation_status
            FROM orders o
            LEFT JOIN user u ON o.order_owner = u.user_id
            LEFT JOIN groups g ON o.group_id = g.group_id
            LEFT JOIN user_order uo ON o.order_id = uo.order_id AND uo.order_user = ?
            WHERE ";

    if ($ownerFilter === 'mine') {
        $sql .= "o.order_owner = ?";
    } elseif ($ownerFilter === 'others') {
        $sql .= "o.order_owner != ? AND uo.order_user IS NOT NULL";
    } else {
        $sql .= "(o.order_owner = ? OR uo.order_user IS NOT NULL)";
    }

    $ownerTabs = [
        'all'    => 'All',
        'mine'   => 'Owned by Me',
        'others' => 'Owned by Others'
    ];
?>

<div class="orderFilters">
    <?php foreach ($ownerTabs as $key => $label): ?>
        <a href="<?= $currentPage; ?>?owner=<?= $key; ?>" 
           class="<?= ($ownerFilter === $key) ? 'filterBtn active' : 'filterBtn'; ?>">
            <?= $label; ?>
        </a>
    <?php endforeach; ?>
</div>