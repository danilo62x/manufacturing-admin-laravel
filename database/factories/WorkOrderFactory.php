<?php

namespace Database\Factories;

use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\WorkOrder>
 */
class WorkOrderFactory extends Factory
{
    protected $model = WorkOrder::class;

    public function definition(): array
    {
        $status    = $this->faker->randomElement(['planejada', 'planejada', 'produzindo', 'concluida', 'cancelada']);
        $startedAt = null;
        $finishedAt = null;

        if (in_array($status, ['produzindo', 'concluida'])) {
            $startedAt = $this->faker->dateTimeBetween('-3 months', '-1 week');
        }
        if ($status === 'concluida' && $startedAt) {
            $finishedAt = $this->faker->dateTimeBetween($startedAt, 'now');
        }

        return [
            'number'      => 'OP-' . strtoupper(Str::random(6)),
            'quantity'    => $this->faker->numberBetween(10, 500),
            'status'      => $status,
            'started_at'  => $startedAt,
            'finished_at' => $finishedAt,
            'notes'       => $this->faker->optional(0.3)->sentence(),
        ];
    }
}
