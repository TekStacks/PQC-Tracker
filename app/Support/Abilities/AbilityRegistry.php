<?php

namespace App\Support\Abilities;

use InvalidArgumentException;

/**
 * Every ability the app knows, as `<resource>.<verb>` keys. Code checks these keys, never role names.
 */
class AbilityRegistry
{
    /** @var array<string, true> */
    private array $abilities = [];

    /**
     * @throws InvalidArgumentException when a key is not `<resource>.<verb>`
     */
    public function register(string ...$abilities): void
    {
        foreach ($abilities as $ability) {
            if (preg_match('/^[a-z][a-z_]*\.[a-z][a-z_]*$/', $ability) !== 1) {
                throw new InvalidArgumentException("Ability [{$ability}] is not <resource>.<verb>.");
            }

            $this->abilities[$ability] = true;
        }
    }

    public function has(string $ability): bool
    {
        return isset($this->abilities[$ability]);
    }

    /**
     * @return list<string>
     */
    public function all(): array
    {
        return array_keys($this->abilities);
    }
}
