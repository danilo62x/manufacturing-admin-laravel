<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    private static array $names = [
        'Carcaça de Motor', 'Tampa Traseira', 'Eixo Central', 'Engrenagem Cônica',
        'Suporte de Parafuso', 'Painel de Controle', 'Base de Alumínio', 'Conector Elétrico',
        'Mola de Retorno', 'Braço Articulado', 'Haste de Aço', 'Bloco de Cilindro',
        'Tampa de Válvula', 'Caixa de Engrenagens', 'Placa de Fixação',
    ];

    public function definition(): array
    {
        $name  = $this->faker->randomElement(self::$names) . ' ' . strtoupper(Str::random(3));
        $price = $this->faker->randomFloat(2, 15, 3500);

        return [
            'sku'         => strtoupper($this->faker->bothify('MFG-####')),
            'name'        => $name,
            'description' => '<p>' . $this->faker->sentence(12) . '</p>',
            'image'       => 'https://picsum.photos/seed/' . Str::random(8) . '/400/300',
            'price'       => $price,
            'stock'       => $this->faker->numberBetween(0, 500),
            'unit'        => $this->faker->randomElement(['un', 'kg', 'par', 'cx']),
            'status'      => $this->faker->randomElement(['ativo', 'ativo', 'ativo', 'inativo']),
        ];
    }
}
