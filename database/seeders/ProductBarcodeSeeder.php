<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductBarcodeSeeder extends Seeder
{
    public function run(): void
    {
        Product::query()
            ->whereNull('barcode')
            ->orderBy('id')
            ->each(function (Product $product): void {
                $barcode = str_pad((string) $product->id, 5, '0', STR_PAD_LEFT);

                if (Product::where('barcode', $barcode)->exists()) {
                    return;
                }

                $product->update(['barcode' => $barcode]);
            });
    }
}
