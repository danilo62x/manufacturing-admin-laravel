<?php

namespace Database\Factories;

use App\Models\Machine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Machine>
 */
class MachineFactory extends Factory
{
    protected $model = Machine::class;

    private static array $machines = [
        'Torno CNC Alpha', 'Fresadora Vertical BX', 'Prensa Hidráulica 50t',
        'Injetora Plásticos 200', 'Robô de Solda AR-1', 'Serra Fita Industrial',
        'Dobradeira CNC Flex', 'Forno de Têmpera FT-3', 'Retificadora Plana RG',
        'Centro de Usinagem MC4', 'Compressor Atlas 150', 'Jateadora de Granalha',
    ];

    private static array $sectors = [
        'Usinagem', 'Solda', 'Montagem', 'Injeção', 'Pintura', 'Corte', 'Tratamento Térmico',
    ];

    public function definition(): array
    {
        $lastMaintenance = $this->faker->dateTimeBetween('-6 months', '-1 month');

        return [
            'name'                => $this->faker->randomElement(self::$machines) . ' ' . $this->faker->bothify('##'),
            'sector'              => $this->faker->randomElement(self::$sectors),
            'status'              => $this->faker->randomElement(['operando', 'operando', 'operando', 'parada', 'manutencao']),
            'serial_number'       => strtoupper($this->faker->bothify('SN-######-??')),
            'last_maintenance_at' => $lastMaintenance,
            'next_maintenance_at' => (clone $lastMaintenance)->modify('+3 months'),
            'notes'               => $this->faker->optional(0.3)->sentence(),
        ];
    }
}
