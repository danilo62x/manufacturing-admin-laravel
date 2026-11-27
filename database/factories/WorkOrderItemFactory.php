<?php

namespace Database\Factories;

use App\Models\WorkOrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\WorkOrderItem>
 */
class WorkOrderItemFactory extends Factory
{
    protected $model = WorkOrderItem::class;

    public function definition(): array
    {
        return [
            'description' => $this->faker->words(3, true),
            'quantity'    => $this->faker->randomFloat(3, 0.5, 100),
            'unit'        => $this->faker->randomElement(['kg', 'l', 'm', 'un', 'm²']),
        ];
    }
}
