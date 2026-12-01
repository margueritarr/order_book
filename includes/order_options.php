<?php 
    $order_id = $_GET['order_id'] ?? 0;
    
    $optionsSql = "SELECT option_id, option_name FROM order_options WHERE order_id = ?";
    $optStmt = $conn->prepare($optionsSql);
    $optStmt->bind_param("i", $order_id);
    $optStmt->execute();
    $optionsResult = $optStmt->get_result();

?>


<div class="orderOptions">
    <?php if ($optionsResult && $optionsResult->num_rows > 0) { ?>
        <?php while ($opt = $optionsResult->fetch_assoc()) { ?>
            <div class="optionBox" data-option-id="<?= $opt['option_id']; ?>">
                <?= htmlspecialchars($opt['option_name']); ?>
            </div>
        <?php } ?>
    <?php } else { ?>
        <p>No options available.</p>
    <?php } ?>
</div>