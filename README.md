# Wheel Picker for PHP

A small weighted random wheel picker for PHP 8.0 and newer. Each entry
occupies a slice of the wheel proportional to its weight, spinning picks
one entry at random, and winners can be removed between rounds so nobody
wins twice until everyone has had a turn.

Disclosure: this package is maintained by the team behind
[Glücksrad Online](https://xn--glcksrad-online-0vb.de/) in Berlin, a free
browser wheel spinner for classrooms, families and small teams. This
library is the same idea for PHP code: fair, visible randomness without
arguing about whose turn it is.

## Installation

```bash
composer require gluecksrad-online/wheel-picker
```

## Quick start

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use GluecksradOnline\WheelPicker\WheelPicker;

// A fair wheel: every name has the same chance.
$wheel = new WheelPicker([
    'Anna' => 1,
    'Ben' => 1,
    'Clara' => 1,
    'David' => 1,
]);

echo $wheel->spin();          // one random name, wheel unchanged
echo $wheel->spinAndRemove(); // one random name, then removed
print_r($wheel->remaining()); // the names still on the wheel
```

## Weighted entries

Weights do not have to be equal. An entry with weight 3 wins three times
as often as an entry with weight 1, which is useful for raffles with
different ticket counts or for giving quieter students a slightly larger
slice:

```php
$raffle = new WheelPicker([
    'Ticket A' => 1,
    'Ticket B' => 3,
    'Ticket C' => 6,
]);

print_r($raffle->probabilities());
// ['Ticket A' => 0.1, 'Ticket B' => 0.3, 'Ticket C' => 0.6]
```

## Drawing several winners

`draw()` spins repeatedly and removes each winner, so the result is an
ordered list of distinct names. That is the usual pattern for picking a
presentation order, splitting a class into groups, or rotating recurring
tasks in a team:

```php
$order = $wheel->draw(3); // three distinct names, in drawn order
```

## Reproducible draws with a seed

Pass a seed as the second constructor argument and the sequence of spins
becomes fully reproducible. The same seed and the same entries always
produce the same winners, which helps in tests and when a draw needs to
be checked afterwards:

```php
$auditable = new WheelPicker(['Anna' => 1, 'Ben' => 1, 'Clara' => 1], seed: 42);
echo $auditable->spinAndRemove(); // always the same first winner
```

Without a seed, spins use PHP's cryptographically secure `random_int()`
source. Seeded mode uses a small built-in xorshift32 generator and does
not touch PHP's global random state, so other code in the same process
keeps its own randomness.

## API

| Method | Description |
| --- | --- |
| `__construct(array $entries = [], ?int $seed = null)` | Create a wheel from name => weight pairs. |
| `add(string $name, float $weight = 1.0)` | Add an entry or replace its weight. |
| `remove(string $name): bool` | Remove an entry; true when it existed. |
| `spin(): string` | Pick one winner without changing the wheel. |
| `spinAndRemove(): string` | Pick one winner and remove it from the wheel. |
| `draw(int $count): array` | Draw distinct winners in order. |
| `reset(): void` | Restore the entries the wheel was constructed with. |
| `remaining(): array` | Names still on the wheel. |
| `entries(): array` | Name => weight pairs still on the wheel. |
| `count(): int` | Number of entries still on the wheel. |
| `totalWeight(): float` | Sum of all weights still on the wheel. |
| `probabilities(): array` | Win probability of each entry, 0 to 1. |

Invalid input fails loudly instead of guessing: empty names, zero or
negative weights, spinning an empty wheel and drawing more winners than
there are entries all throw an exception.

## Examples and tests

`examples/spin.php` shows a classroom draw and a weighted raffle.
`tests/run.php` is a dependency-free check you can run with plain PHP:

```bash
php tests/run.php
```

## No PHP handy?

If you only need to spin a wheel in the browser, the free
[Glücksrad Online](https://xn--glcksrad-online-0vb.de/) wheel does the
same job without any installation: type the names in, spin, and remove
the winner for the next round.

## License

MIT. See the LICENSE file.
# wheel-picker
Weighted random wheel picker for PHP: spin, remove winners, reproducible seeds. By the Glücksrad Online team in Berlin.
