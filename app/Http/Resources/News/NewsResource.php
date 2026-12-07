<?php

namespace App\Http\Resources\News;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class NewsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'category'      => $this->whenLoaded(
                'category',
                fn () => new NewsCategoryResource($this->category)
            ),
            'title'         => $this->title,
            'slug'          => $this->slug,
            'content'       => $this->content,
            'thumbnail'     => $this->thumbnail,
            'thumbnail_url' => $this->thumbnail
                ? Storage::disk('public')->url($this->thumbnail)
                : null,
            'status'        => $this->status,
            'is_enabled'    => $this->is_enabled,
            'published_at'  => $this->published_at,
            'author'        => $this->whenLoaded('author', fn () => [
                'id'       => $this->author?->id,
                'username' => $this->author?->username,
            ]),
            'reviewer'      => $this->whenLoaded('reviewer', fn () => [
                'id'       => $this->reviewer?->id,
                'username' => $this->reviewer?->username,
            ]),
            'reviewed_at'   => $this->reviewed_at,
            'review_notes'  => $this->review_notes,
            'created_at'    => $this->created_at,
            'updated_at'    => $this->updated_at,
        ];
    }
}