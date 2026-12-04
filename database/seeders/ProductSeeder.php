<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            'entradas' => [
                ['Patacones con queso', 'Patacones dorados con queso fresco.', '3.50'],
                ['Empanadas de verde', 'Empanadas de verde rellenas de queso.', '2.75'],
                ['Bolones pequeños', 'Bolones de verde con queso.', '3.25'],
            ],
            'platos-fuertes' => [
                ['Encebollado', 'Encebollado tradicional con yuca y chifles.', '6.50'],
                ['Arroz con camarón', 'Arroz salteado con camarón y vegetales.', '8.90'],
                ['Seco de pollo', 'Pollo guisado con arroz y maduro.', '7.25'],
                ['Ceviche mixto', 'Camarón y pescado con limón y cebolla.', '9.50'],
                ['Churrasco ecuatoriano', 'Carne, huevo, arroz, papas y ensalada.', '8.75'],
            ],
            'bebidas' => [
                ['Limonada', 'Limonada fresca de la casa.', '1.75'],
                ['Jugo de maracuyá', 'Jugo natural de maracuyá.', '2.00'],
                ['Cola personal', 'Bebida gaseosa personal.', '1.25'],
                ['Agua sin gas', 'Botella de agua sin gas.', '1.00'],
            ],
            'postres' => [
                ['Tres leches', 'Bizcocho húmedo con tres tipos de leche.', '3.50'],
                ['Flan de caramelo', 'Flan casero con caramelo.', '2.75'],
                ['Cheesecake de mora', 'Tarta de queso con salsa de mora.', '4.00'],
                ['Helado artesanal', 'Dos bolas de helado del día.', '2.50'],
            ],
        ];

        foreach ($catalog as $slug => $products) {
            $category = Category::where('slug', $slug)->firstOrFail();
            foreach ($products as [$name, $description, $price]) {
                Product::updateOrCreate(
                    ['category_id' => $category->id, 'name' => $name],
                    ['description' => $description, 'price' => $price, 'is_active' => true, 'stock' => null],
                );
            }
        }
    }
}
