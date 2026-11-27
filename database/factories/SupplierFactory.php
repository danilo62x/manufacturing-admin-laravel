<?php

namespace Database\Factories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Supplier>
 */
class SupplierFactory extends Factory
{
    protected $model = Supplier::class;

    private static array $companies = [
        'Aço Brasil Ltda', 'Química Industrial SA', 'Metais do Sul', 'Polímeros SP',
        'Borracha & Cia', 'Eletrônicos Gerais', 'Tubos e Conexões RJ', 'Tintas Prisma',
        'Componentes ABC', 'Insumos Premium', 'Ferro e Aço MG', 'Plásticos Flex',
    ];

    private static array $cities = [
        'São Paulo', 'Campinas', 'Belo Horizonte', 'Curitiba', 'Porto Alegre',
        'Ribeirão Preto', 'Santo André', 'São Bernardo do Campo', 'Osasco',
    ];

    public function definition(): array
    {
        return [
            'name'    => $this->faker->randomElement(self::$companies) . ' ' . $this->faker->bothify('##'),
            'email'   => $this->faker->unique()->companyEmail(),
            'phone'   => $this->faker->numerify('(##) ####-####'),
            'cnpj'    => $this->faker->numerify('##.###.###/####-##'),
            'city'    => $this->faker->randomElement(self::$cities),
            'country' => 'Brasil',
            'status'  => $this->faker->randomElement(['ativo', 'ativo', 'ativo', 'inativo']),
            'notes'   => $this->faker->optional(0.4)->sentence(),
        ];
    }
}
