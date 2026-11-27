<?php

namespace Database\Factories;

use App\Models\Material;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Material>
 */
class MaterialFactory extends Factory
{
    protected $model = Material::class;

    private static array $materials = [
        'Chapa de Aço 1020', 'Alumínio 6061', 'Cobre Eletrolítico', 'Resina Epóxi',
        'Borracha EPDM', 'Óleo Lubrificante', 'Tinta Industrial Preta', 'Parafuso M8',
        'Arruela de Pressão', 'Rebite de Alumínio', 'Fio de Cobre 2.5mm', 'Polipropileno',
        'Aço Inox 304', 'Bronze Fosforoso', 'Nylon 6.6', 'Espuma Técnica',
    ];

    public function definition(): array
    {
        $units = ['kg', 'l', 'm', 'un', 'm²', 'm³'];
        $unit  = $this->faker->randomElement($units);
        $stock = $this->faker->randomFloat(3, 0, 2000);

        return [
            'name'      => $this->faker->randomElement(self::$materials) . ' ' . $this->faker->bothify('#?'),
            'unit'      => $unit,
            'stock'     => $stock,
            'min_stock' => round($stock * $this->faker->randomFloat(2, 0.05, 0.2), 3),
            'cost'      => $this->faker->randomFloat(2, 1, 250),
            'status'    => $this->faker->randomElement(['ativo', 'ativo', 'ativo', 'inativo']),
        ];
    }
}
