<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Slider;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $demo = User::factory()->create([
            'name' => 'Ayesha Rahman',
            'email' => 'demo@lumenstore.test',
            'phone' => '01711000000',
        ]);

        User::factory()->create([
            'name' => 'Rafi Chowdhury',
            'email' => 'rafi@lumenstore.test',
            'phone' => '01822000000',
        ]);

        $brands = collect([
            ['name' => 'Aesop', 'description' => 'Considered skincare and fragrance.'],
            ['name' => 'Kinfolk', 'description' => 'Objects for a slower, quieter home.'],
            ['name' => 'Marlow', 'description' => 'Everyday leather goods, made to age well.'],
            ['name' => 'Norden', 'description' => 'Scandinavian lighting and forms.'],
            ['name' => 'Atelier No. 9', 'description' => 'Small-batch ceramics and stationery.'],
            ['name' => 'Terra', 'description' => 'Natural textiles and kitchen rituals.'],
        ])->map(fn (array $brand, int $index) => Brand::factory()->create([
            'name' => $brand['name'],
            'slug' => Str::slug($brand['name']),
            'description' => $brand['description'],
            'logo' => 'https://picsum.photos/seed/lumen-brand-'.$index.'/320/160',
        ]));

        $categories = collect([
            ['name' => 'Skincare', 'description' => 'Daily rituals for skin and body.'],
            ['name' => 'Fragrance', 'description' => 'Quiet scents for the room and the body.'],
            ['name' => 'Home', 'description' => 'Useful objects with a considered finish.'],
            ['name' => 'Stationery', 'description' => 'Paper, pens and desk companions.'],
            ['name' => 'Bags', 'description' => 'Carry things well.'],
            ['name' => 'Lighting', 'description' => 'Warm light for late evenings.'],
            ['name' => 'Kitchen', 'description' => 'Tools for everyday cooking.'],
            ['name' => 'Textiles', 'description' => 'Soft layers for the home.'],
        ])->map(fn (array $category, int $index) => Category::factory()->create([
            'name' => $category['name'],
            'slug' => Str::slug($category['name']),
            'description' => $category['description'],
            'image' => [
                'https://images.unsplash.com/photo-1556228578-8c89e6adf883?auto=format&fit=crop&w=700&q=80',
                'https://images.unsplash.com/photo-1541643600914-78b084683601?auto=format&fit=crop&w=700&q=80',
                'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=700&q=80',
                'https://images.unsplash.com/photo-1531346878377-a5be20888e57?auto=format&fit=crop&w=700&q=80',
                'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=700&q=80',
                'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?auto=format&fit=crop&w=700&q=80',
                'https://images.unsplash.com/photo-1556911220-bff31c812dba?auto=format&fit=crop&w=700&q=80',
                'https://images.unsplash.com/photo-1584100936595-c0654b55a2e2?auto=format&fit=crop&w=700&q=80',
            ][$index],
        ]));

        $names = [
            'Cedar Hand Wash', 'Amber Room Spray', 'Linen Throw', 'Stoneware Mug',
            'Leather Card Holder', 'Oak Desk Tray', 'Brass Table Lamp', 'Cotton Apron',
            'Bergamot Soap', 'Wool Cushion', 'Ceramic Vase', 'Notebook No. 3',
            'Canvas Tote', 'Cedar Candle', 'Linen Napkins', 'Walnut Serving Board',
            'Glass Carafe', 'Brass Scissors', 'Ink Pen', 'Linen Shirt',
            'Leather Weekender', 'Marble Coaster Set', 'Paper Lantern', 'Olive Oil Bottle',
            'Bath Brush', 'Wool Scarf', 'Desk Clock', 'Stoneware Bowl',
            'Travel Pouch', 'Room Diffuser',
        ];

        $productImages = [
            'https://images.unsplash.com/photo-1556228578-8c89e6adf883?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1541643600914-78b084683601?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1584100936595-c0654b55a2e2?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1514228742587-6b1558fcca3d?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1627123424574-724758594e93?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1497215728101-856f4ea42174?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1556911220-bff31c812dba?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1600857544200-b2f666a9a2ec?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1584100936595-c0654b55a2e2?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1578500494198-246f612d3b3d?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1531346878377-a5be20888e57?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1544816155-12df9643f363?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1602874801007-bd458bb1b8b6?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1584100936595-c0654b55a2e2?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1556911220-bff31c812dba?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1503602642458-232111445657?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1583485088034-697b5bc54ccd?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1600566753190-17f0baa2a6c3?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1513506003901-1e6a229e2d15?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1474979266404-7eaacbcd87c5?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1600857544200-b2f666a9a2ec?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1601924994987-69e26d50dc26?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1563861826100-9cb868fdbe1c?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1610701596007-11502861dcfa?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1603006905003-be475563bc59?auto=format&fit=crop&w=900&q=80',
        ];

        $products = collect($names)->map(function (string $name, int $index) use ($brands, $categories, $productImages) {
            $price = 18 + ($index * 11.5);
            $onSale = $index % 4 === 1;
            $brand = $brands[$index % $brands->count()];
            $category = $categories[$index % $categories->count()];

            return Product::factory()->create([
                'brand_id' => $brand->id,
                'category_id' => $category->id,
                'name' => $name,
                'slug' => Str::slug($name),
                'sku' => 'LUM-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                'image' => $productImages[$index],
                'price' => $price,
                'sale_price' => $onSale ? round($price * 0.8, 2) : null,
                'stock' => 8 + ($index % 17),
                'is_featured' => $index % 3 === 0,
                'description' => "{$name} by {$brand->name}. A considered {$category->name} piece chosen for the way it feels in the hand and settles into a room. Made in small batches, shipped in recyclable packaging.",
            ]);
        });

        Slider::factory()->create([
            'title' => 'Objects for a quieter everyday.',
            'subtitle' => 'A considered edit of skincare, lighting and small rituals.',
            'image' => 'https://images.unsplash.com/photo-1616486338812-3dadae4b4ace?auto=format&fit=crop&w=1800&q=80',
            'link' => '/shop',
            'sort_order' => 1,
        ]);
        Slider::factory()->create([
            'title' => 'The late-summer table.',
            'subtitle' => 'Linen, stoneware and warm light for long dinners.',
            'image' => 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1800&q=80',
            'link' => '/shop?category=kitchen',
            'sort_order' => 2,
        ]);
        Slider::factory()->create([
            'title' => 'Carry the day, lightly.',
            'subtitle' => 'Leather goods that soften with every journey.',
            'image' => 'https://images.unsplash.com/photo-1618221195710-dd6b41faaea6?auto=format&fit=crop&w=1800&q=80',
            'link' => '/shop?category=bags',
            'sort_order' => 3,
        ]);
        Slider::factory()->create([
            'title' => 'A small luxury: good light.',
            'subtitle' => 'Brass, paper and oak for the desk and the bedside.',
            'image' => 'https://images.unsplash.com/photo-1615873968403-89e068629265?auto=format&fit=crop&w=1800&q=80',
            'link' => '/shop?category=lighting',
            'sort_order' => 4,
        ]);

        $demo->wishlists()->saveMany([
            new Wishlist(['product_id' => $products[3]->id]),
            new Wishlist(['product_id' => $products[6]->id]),
            new Wishlist(['product_id' => $products[12]->id]),
        ]);

        $demo->cartItems()->saveMany([
            new CartItem(['product_id' => $products[0]->id, 'quantity' => 2]),
            new CartItem(['product_id' => $products[8]->id, 'quantity' => 1]),
        ]);

        $this->createDemoOrder($demo, $products, [0, 3], 'completed', 'paid');
        $this->createDemoOrder($demo, $products, [6, 10, 13], 'processing', 'paid');
    }

    private function createDemoOrder(User $user, $products, array $indexes, string $status, string $paymentStatus): void
    {
        $items = collect($indexes)->map(function (int $index) use ($products) {
            $product = $products[$index];
            $quantity = 1 + ($index % 2);
            $unitPrice = (float) ($product->sale_price ?? $product->price);

            return [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'line_total' => round($unitPrice * $quantity, 2),
            ];
        });

        $subtotal = round($items->sum('line_total'), 2);

        $order = Order::factory()->create([
            'user_id' => $user->id,
            'subtotal' => $subtotal,
            'total' => $subtotal,
            'status' => $status,
            'payment_status' => $paymentStatus,
            'placed_at' => now()->subDays(fake()->numberBetween(2, 20)),
        ]);

        $order->items()->saveMany($items->map(fn (array $item) => new OrderItem($item)));
    }
}
