<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['Entradas', 'entradas', 1],
            ['Platos fuertes', 'platos-fuertes', 2],
            ['Bebidas', 'bebidas', 3],
            ['Postres', 'postres', 4],
        ] as [$name, $slug, $sortOrder]) {
            Category::updateOrCreate(['slug' => $slug], ['name' => $name, 'sort_order' => $sortOrder, 'is_active' => true]);
        }
    }
}
