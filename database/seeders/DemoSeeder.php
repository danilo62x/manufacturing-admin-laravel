<?php

namespace Database\Seeders;

use App\Models\Machine;
use App\Models\Material;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $products  = Product::factory()->count(20)->create();
        $suppliers = Supplier::factory()->count(10)->create();
        $materials = Material::factory()->count(30)->recycle($suppliers)->create();
        $machines  = Machine::factory()->count(10)->create();

        WorkOrder::factory()
            ->count(45)
            ->recycle($products)
            ->recycle($machines)
            ->create()
            ->each(function (WorkOrder $workOrder) use ($materials): void {
                $usedMaterials = $materials->random(rand(1, 5));

                foreach ($usedMaterials as $material) {
                    WorkOrderItem::factory()->create([
                        'work_order_id' => $workOrder->id,
                        'material_id'   => $material->id,
                        'description'   => $material->name,
                        'quantity'      => round(rand(1, 50) * 0.5, 3),
                        'unit'          => $material->unit,
                    ]);
                }
            });
    }
}
