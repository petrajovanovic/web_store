<?php // Common overview of the product for the form and preserved order confirmation. ?>
<ul class="checkout_items">
    <?php foreach ($orderItems as $item): ?>
        <li class="checkout_item">
            <img src="<?= DIR_PUBLIC_PRODUCTS . $e($item['photo']) ?>" alt="<?= $e($item['name']) ?>">
            <div>
                <h3><?= $e($item['name']) ?></h3>
                <p>Size: <?= $e($item['size_name']) ?> · Color: <?= $e($item['color_name']) ?></p>
                <p>Quantity: <?= (int) $item['quantity'] ?> · <?= $money((int) $item['unit_cents']) ?> / unit</p>
                <?php if (isset($item['is_active']) && ((int) $item['is_active'] !== 1 || (int) $item['in_stock'] < (int) $item['quantity'])): ?>
                    <p class="checkout_unavailable">The requested product or quantity is no longer available.</p>
                <?php endif; ?>
            </div>
            <strong><?= $money((int) $item['unit_cents'] * (int) $item['quantity']) ?></strong>
        </li>
    <?php endforeach; ?>
</ul>
