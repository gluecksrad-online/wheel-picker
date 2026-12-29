<?php

declare(strict_types=1);

require __DIR__ . '/../src/WheelPicker.php';

use GluecksradOnline\WheelPicker\WheelPicker;

function check(bool $condition, string $label): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$label}\n");
        exit(1);
    }
    echo "ok: {$label}\n";
}

// A seeded wheel is reproducible.
$a = new WheelPicker(['Anna' => 1, 'Ben' => 1, 'Clara' => 1], seed: 42);
$b = new WheelPicker(['Anna' => 1, 'Ben' => 1, 'Clara' => 1], seed: 42);
check($a->draw(3) === $b->draw(3), 'same seed, same draw');

// Drawing removes winners, so results are distinct.
$wheel = new WheelPicker(['A' => 1, 'B' => 2, 'C' => 3, 'D' => 4], seed: 7);
$winners = $wheel->draw(4);
check(count(array_unique($winners)) === 4, 'draw returns distinct winners');
check($wheel->count() === 0, 'wheel is empty after drawing all entries');

// Reset restores the original entries.
$wheel->reset();
check($wheel->count() === 4, 'reset restores entries');

// Probabilities follow the weights and sum to 1.
$probabilities = $wheel->probabilities();
check(abs(array_sum($probabilities) - 1.0) < 1e-9, 'probabilities sum to 1');
check(abs($probabilities['D'] - 0.4) < 1e-9, 'weight 4 of 10 is 40 percent');

// Invalid input throws instead of guessing.
try {
    new WheelPicker(['Broken' => 0]);
    check(false, 'zero weight throws');
} catch (InvalidArgumentException) {
    check(true, 'zero weight throws');
}

try {
    (new WheelPicker())->spin();
    check(false, 'spinning an empty wheel throws');
} catch (RuntimeException) {
    check(true, 'spinning an empty wheel throws');
}

echo "All checks passed.\n";
