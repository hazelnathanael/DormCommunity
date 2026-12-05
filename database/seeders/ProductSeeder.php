<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            ['name' => 'Laptop Pro', 'category' => 'Laptop', 'price' => 18500000, 'stock' => 5],
            ['name' => 'Smartphone X', 'category' => 'Phone', 'price' => 8499000, 'stock' => 12],
            ['name' => 'Smartphone Lite', 'category' => 'Phone', 'price' => 2799000, 'stock' => 0],
            ['name' => 'Earbuds', 'category' => 'Audio', 'price' => 899000, 'stock' => 0],
            ['name' => 'Speaker', 'category' => 'Audio', 'price' => 1250000, 'stock' => 8],
            ['name' => 'USB-C Hub', 'category' => 'Accessory', 'price' => 450000, 'stock' => 40],
        ];

        foreach ($products as $product) {
            Product::create($product);
        }
    }
}