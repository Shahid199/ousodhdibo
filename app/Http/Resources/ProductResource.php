<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            "commercial_name" => $this->commercial_name,
            "strength" => $this->strength,
            "box_size" => $this->box_size,
            "unit_type" => $this->unit_type,
            "purchase_price" => $this->purchase_price,
            "mrp" => $this->mrp,
            "sale_price" => $this->sale_price,
            "discount" => $this->discount,
            "product_limits" => $this->product_limits,
            "description" => $this->description,
            "status" => $this->status,
            "created_at" => $this->created_at,
            "updated_at" => $this->updated_at,
            "manufacturing_company_id" => $this->manufacturing_company_id,
            "product_forms_id" => $this->product_forms_id,
            "product_generics_id" => $this->product_generics_id,
            "stock" => $this->stock,
            "media" => $this->media->map->original_url,
            "manufacturing_company" => $this->manufacturing_company,
            "product_forms" => $this->product_forms,
            "product_generics" => $this->product_generics,
            "similar_generics" => $this->similar_generic
        ];
        return;
    }
}
