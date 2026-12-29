<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use GluecksradOnline\WheelPicker\WheelPicker;

// Classroom draw: pick a presentation order, nobody twice.
$class = new WheelPicker([
    'Anna' => 1,
    'Ben' => 1,
    'Clara' => 1,
    'David' => 1,
    'Emma' => 1,
]);

echo "Presentation order:\n";
foreach ($class->draw(5) as $position => $name) {
    echo ($position + 1) . '. ' . $name . "\n";
}

// Weighted raffle: more tickets, larger slice of the wheel.
$raffle = new WheelPicker([
    'Ticket A' => 1,
    'Ticket B' => 3,
    'Ticket C' => 6,
]);

echo "\nRaffle winner: " . $raffle->spin() . "\n";
