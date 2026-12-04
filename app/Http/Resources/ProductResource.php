<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $price = (float) $this->price;
        $salePrice = $this->sale_price !== null ? (float) $this->sale_price : null;
        $effective = $salePrice ?? $price;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'image' => $this->image,
            'price' => $price,
            'sale_price' => $salePrice,
            'effective_price' => $effective,
            'discount_percent' => $salePrice !== null && $price > 0
                ? (int) round((($price - $salePrice) / $price) * 100)
                : 0,
            'description' => $this->description,
            'stock' => (int) $this->stock,
            'in_stock' => $this->stock > 0,
            'is_featured' => (bool) $this->is_featured,
            'brand' => new BrandResource($this->whenLoaded('brand')),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
