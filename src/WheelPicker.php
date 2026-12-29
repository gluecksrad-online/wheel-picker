<?php

declare(strict_types=1);

namespace GluecksradOnline\WheelPicker;

use InvalidArgumentException;
use RuntimeException;

/**
 * A weighted random wheel picker.
 *
 * Each entry occupies a slice of the wheel proportional to its weight.
 * Spinning picks one entry at random, so an entry with weight 3 is
 * three times as likely to win as an entry with weight 1. Winners can
 * be removed between rounds, which is how classroom draws, raffles and
 * fair task rotations usually work: nobody wins twice until everyone
 * has had a turn.
 *
 * Pass a seed to the constructor to make a sequence of spins fully
 * reproducible, for example in tests or when a draw has to be audited
 * later. Without a seed, spins use PHP's cryptographically secure
 * random_int() source.
 */
final class WheelPicker
{
    /** @var array<string, float> Entry name => weight, in insertion order. */
    private array $entries = [];

    /** @var array<string, float> Snapshot taken by reset() support. */
    private array $initialEntries = [];

    private ?int $state;

    /**
     * @param array<string, float|int> $entries Entry name => weight.
     *                                          Use weight 1 for a fair wheel.
     * @param int|null                 $seed    Optional seed for reproducible spins.
     */
    public function __construct(array $entries = [], ?int $seed = null)
    {
        foreach ($entries as $name => $weight) {
            $this->add((string) $name, (float) $weight);
        }
        $this->initialEntries = $this->entries;
        $this->state = $seed === null ? null : self::seedState($seed);
    }

    /**
     * Add an entry, or replace the weight of an existing one.
     */
    public function add(string $name, float $weight = 1.0): self
    {
        if ($name === '') {
            throw new InvalidArgumentException('Entry name must not be empty.');
        }
        if (!is_finite($weight) || $weight <= 0.0) {
            throw new InvalidArgumentException('Weight must be a positive finite number.');
        }
        $this->entries[$name] = $weight;
        return $this;
    }

    /**
     * Remove an entry. Returns true when the entry existed.
     */
    public function remove(string $name): bool
    {
        if (!isset($this->entries[$name])) {
            return false;
        }
        unset($this->entries[$name]);
        return true;
    }

    /**
     * Spin the wheel once and return the winning entry name.
     * The wheel itself is not changed.
     */
    public function spin(): string
    {
        if ($this->entries === []) {
            throw new RuntimeException('Cannot spin an empty wheel.');
        }
        $target = $this->nextFloat() * $this->totalWeight();
        foreach ($this->entries as $name => $weight) {
            $target -= $weight;
            if ($target < 0.0) {
                return $name;
            }
        }
        // Floating point guard: fall back to the last entry.
        return (string) array_key_last($this->entries);
    }

    /**
     * Spin the wheel and remove the winner, so the next spin picks
     * from the remaining entries only.
     */
    public function spinAndRemove(): string
    {
        $winner = $this->spin();
        unset($this->entries[$winner]);
        return $winner;
    }

    /**
     * Draw several distinct winners in order.
     *
     * @return string[]
     */
    public function draw(int $count): array
    {
        if ($count < 0) {
            throw new InvalidArgumentException('Count must not be negative.');
        }
        if ($count > count($this->entries)) {
            throw new InvalidArgumentException('Cannot draw more winners than there are entries.');
        }
        $winners = [];
        for ($i = 0; $i < $count; $i++) {
            $winners[] = $this->spinAndRemove();
        }
        return $winners;
    }

    /**
     * Restore the entries the wheel was constructed with.
     * Entries added later with add() are discarded.
     */
    public function reset(): void
    {
        $this->entries = $this->initialEntries;
    }

    /** @return string[] Entry names still on the wheel. */
    public function remaining(): array
    {
        return array_keys($this->entries);
    }

    /** @return array<string, float> Entry name => weight. */
    public function entries(): array
    {
        return $this->entries;
    }

    public function count(): int
    {
        return count($this->entries);
    }

    public function totalWeight(): float
    {
        return array_sum($this->entries);
    }

    /**
     * Win probability of every entry, as a fraction between 0 and 1.
     *
     * @return array<string, float>
     */
    public function probabilities(): array
    {
        $total = $this->totalWeight();
        if ($total <= 0.0) {
            return [];
        }
        $result = [];
        foreach ($this->entries as $name => $weight) {
            $result[$name] = $weight / $total;
        }
        return $result;
    }

    /**
     * Next random float in [0, 1). Seeded wheels use a small
     * xorshift32 generator so results do not depend on PHP's global
     * random state; unseeded wheels use random_int().
     */
    private function nextFloat(): float
    {
        if ($this->state === null) {
            return random_int(0, PHP_INT_MAX - 1) / PHP_INT_MAX;
        }
        $x = $this->state;
        $x ^= ($x << 13) & 0xFFFFFFFF;
        $x ^= $x >> 17;
        $x ^= ($x << 5) & 0xFFFFFFFF;
        $this->state = $x & 0xFFFFFFFF;
        return $this->state / 4294967296.0;
    }

    private static function seedState(int $seed): int
    {
        // xorshift must never start at zero.
        $state = $seed & 0xFFFFFFFF;
        return $state === 0 ? 0x9E3779B9 : $state;
    }
}
