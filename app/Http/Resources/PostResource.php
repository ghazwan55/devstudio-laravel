<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            // The existing mobile client requires this string identifier.
            '_id' => (string) $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'excerpt' => $this->excerpt,
            'content' => $this->content,
            // TipTap JSON document for the Next.js editor/renderer (null for legacy text posts).
            'contentJson' => $this->content_json,
            'coverImage' => $this->cover_image ?? '',
            'category' => $this->category,
            'author' => $this->author,
            'tags' => $this->tags ?? [],
            'published' => (bool) $this->published,
            'publishedAt' => $this->published_at?->toISOString(),
            'createdAt' => $this->created_at->toISOString(),
            'updatedAt' => $this->updated_at->toISOString(),
        ];
    }
}
