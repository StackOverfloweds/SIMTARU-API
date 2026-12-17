<?php

namespace App\Http\Resources\Gallery;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GalleryMediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'=>$this->id,'type'=>$this->type,'title'=>$this->title,'description'=>$this->description,
            'documented_at'=>$this->documented_at?->format('Y-m-d'),'sort_order'=>$this->sort_order,
            'status'=>$this->status,'mime_type'=>$this->mime_type,'file_size'=>$this->file_size,
            'media_url'=>$this->media_url,'thumbnail_url'=>$this->thumbnail_url,
            'category'=>$this->whenLoaded('category',fn()=>['id'=>$this->category->id,'name'=>$this->category->name]),
            'created_at'=>$this->created_at,
        ];
    }
}
