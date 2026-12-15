<?php

namespace Tests\Feature;

use App\Models\Product;
use Tests\TestCase;

class ProductCatalogCacheTest extends TestCase
{
    public function test_cached_catalogue_keeps_the_same_json_shape_as_the_first_response(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'database',
            'cache.stores.database.connection' => 'sqlite',
            'cache.stores.database.table' => 'cache',
            'cache.serializable_classes' => false,
        ]);

        $this->artisan('migrate', ['--path' => [
            'database/migrations/0001_01_01_000001_create_cache_table.php',
            'database/migrations/2026_05_28_080000_create_products_table.php',
            'database/migrations/2026_05_28_080001_create_product_images_table.php',
            'database/migrations/2026_06_04_170102_add_home_section_to_products_table.php',
            'database/migrations/2026_06_10_000000_add_features_to_products_table.php',
        ]])->assertSuccessful();

        $product = Product::create([
            'name' => 'Buket Uji Katalog',
            'description' => 'Deskripsi untuk pengujian katalog.',
            'features' => ['Pita biru'],
            'home_section' => 'discover',
        ]);
        $product->images()->create([
            'image_path' => 'https://example.test/catalogue.webp',
            'is_primary' => true,
        ]);

        $firstResponse = $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonPath('products.0.name', $product->name)
            ->assertJsonPath('products.0.images.0.is_primary', true)
            ->assertJsonPath('products.0.features.0', 'Pita biru')
            ->assertJsonPath('products.0.created_at', $product->created_at->toJSON());

        $this->assertDatabaseCount('cache', 1);
        $this->getJson('/api/products')
            ->assertOk()
            ->assertExactJson($firstResponse->json());
    }
}
