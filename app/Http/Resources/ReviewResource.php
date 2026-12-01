<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'movie_title' => $this->movie_title,
            'body' => $this->body,
            'excerpt' => $this->excerpt,
            'rating' => $this->rating,
            'rating_label' => $this->rating_label,
            'reviewer' => $this->whenLoaded('reviewer'),
            'genre' => $this->whenLoaded('genre'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
