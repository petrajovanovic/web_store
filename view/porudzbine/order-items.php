<?php // Zajednički pregled proizvoda za formu i sačuvanu potvrdu porudžbine. ?>
<ul class="checkout_items">
    <?php foreach ($orderItems as $item): ?>
        <li class="checkout_item">
            <img src="<?= DIR_PUBLIC_PRODUCTS . $e($item['photo']) ?>" alt="<?= $e($item['name']) ?>">
            <div>
                <h3><?= $e($item['name']) ?></h3>
                <p>Veličina: <?= $e($item['size_name']) ?> · Boja: <?= $e($item['color_name']) ?></p>
                <p>Količina: <?= (int) $item['quantity'] ?> · <?= $money((int) $item['unit_cents']) ?> / kom.</p>
                <?php if (isset($item['is_active']) && ((int) $item['is_active'] !== 1 || (int) $item['in_stock'] < (int) $item['quantity'])): ?>
                    <p class="checkout_unavailable">Traženi proizvod ili količina više nisu dostupni.</p>
                <?php endif; ?>
            </div>
            <strong><?= $money((int) $item['unit_cents'] * (int) $item['quantity']) ?></strong>
        </li>
    <?php endforeach; ?>
</ul>
