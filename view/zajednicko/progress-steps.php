<?php
// PROGRESS BAR - a common lane with steps.
// Use is checkout-steps.php (corpa -> Delivery information -> Confirmation)
// i order-tracker.php (Received -> In preparation -> Sent -> Delivered).
//
// Prior to inclusion, prepare:
//   $progressSteps   = [['label' => 'Korpa', 'state' => 'done' | 'current' | 'todo', 'date' => '', 'url' => ''], ...]
//   $progressLabel = description for screen readers, e.g. 'ProgressPurchase Steps'
//   $progressCompact = true for a small version (cards in "My orders")
//
// The brown line is filled to the last completed or current step (--progress-fill is the number 0 to 1).

$progressCount = count($progressSteps);
$progressReached = 0; // The index of the last step to which it was reached
foreach ($progressSteps as $index => $step) {
    if ($step['state'] !== 'todo') {
        $progressReached = $index;
    }
}
$progressFill = $progressCount > 1 ? $progressReached / ($progressCount - 1) : 1;
$progressStateText = ['done' => 'completed', 'current' => 'current step', 'todo' => 'up next'];
?>
<div class="progress<?= !empty($progressCompact) ? ' progress_compact' : '' ?>"
     style="--progress-count: <?= $progressCount ?>; --progress-fill: <?= round($progressFill, 4) ?>;">
    <ol class="progress_steps" aria-label="<?= htmlspecialchars($progressLabel, ENT_QUOTES, 'UTF-8') ?>">
        <?php foreach ($progressSteps as $index => $step): ?>
            <li class="progress_step is-<?= $step['state'] ?>" <?= $step['state'] === 'current' ? 'aria-current="step"' : '' ?>>
                <span class="progress_dot" aria-hidden="true">
                    <?php if ($step['state'] === 'done'): ?>
                        <!-- Step completed clutch -->
                        <svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                    <?php else: ?>
                        <?= $index + 1 ?>
                    <?php endif; ?>
                </span>

                <span class="progress_label">
                    <?php if (!empty($step['url'])): ?>
                        <a href="<?= htmlspecialchars($step['url'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($step['label'], ENT_QUOTES, 'UTF-8') ?></a>
                    <?php else: ?>
                        <?= htmlspecialchars($step['label'], ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?>
                    <span class="progress_sr_only">(<?= $progressStateText[$step['state']] ?>)</span>
                </span>

                <?php if (!empty($step['date'])): ?>
                    <span class="progress_date"><?= htmlspecialchars($step['date'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</div>
