<?php 
    $optionsSql = "SELECT option_id, option_name FROM order_options WHERE order_id = ?";
    $optStmt = $conn->prepare($optionsSql);
    $optStmt->bind_param("i", $order_id);
    $optStmt->execute();
    $optionsResult = $optStmt->get_result();

?>


<div class="orderOptions">
    <?php if ($optionsResult && $optionsResult->num_rows > 0) { ?>
        <?php while ($opt = $optionsResult->fetch_assoc()) { ?>
            <button type="button" class="optionBtn" data-option-id="<?= $opt['option_id']; ?>">
                <?= $opt['option_name']; ?>
            </button>
        <?php } ?>
    <?php } else { ?>
        <p>No options available.</p>
    <?php } ?>
</div>