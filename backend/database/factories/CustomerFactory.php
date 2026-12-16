<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => fake()->unique()->numerify('01#########'),
            'address' => fake()->address(),
            'credit_limit' => '0.00',
            'notes' => null,
            'is_active' => true,
        ];
    }

    public function withCreditLimit(string $limit): static
    {
        return $this->state(fn (): array => [
            'credit_limit' => $limit,
        ]);
    }
}
