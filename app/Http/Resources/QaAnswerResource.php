<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QaAnswerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'author' => $this->author,
            'body' => $this->body,
            'createdAt' => $this->created_at?->toISOString(),
            'upvotes' => (int) $this->upvotes,
            'downvotes' => (int) $this->downvotes,
            'comments' => QaCommentResource::collection(
                $this->relationLoaded('comments') ? $this->comments : collect()
            ),
        ];
    }
}
