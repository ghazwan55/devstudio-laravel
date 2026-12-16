<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QaQuestionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $answerCount = $this->answers_count
            ?? ($this->relationLoaded('answers') ? $this->answers->count() : 0);

        $answers = $this->relationLoaded('answers')
            ? QaAnswerResource::collection($this->answers)->resolve()
            : [];

        return [
            'id' => (string) $this->id,
            '_id' => (string) $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'author' => $this->author,
            'createdAt' => $this->created_at?->toISOString(),
            'category' => $this->category,
            'tags' => $this->tags ?? [],
            'views' => (int) $this->views,
            'upvotes' => (int) $this->upvotes,
            'downvotes' => (int) $this->downvotes,
            'answers' => $answers,
            'answerCount' => (int) $answerCount,
            'isDemo' => (bool) $this->is_demo,
        ];
    }
}
