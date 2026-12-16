<?php

namespace Database\Seeders;

use App\Models\QaQuestion;
use Illuminate\Database\Seeder;

class QaDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (QaQuestion::query()->exists()) {
            return;
        }

        $question = QaQuestion::query()->create([
            'title' => 'How do I connect Next.js to a Laravel API?',
            'description' => 'What is the recommended pattern for calling a Laravel JWT API from a Next.js App Router project without exposing tokens to the browser?',
            'author' => 'DevStudio Team',
            'category' => 'JavaScript',
            'tags' => ['Next.js', 'Laravel', 'API'],
            'views' => 12,
            'upvotes' => 3,
            'downvotes' => 0,
            'is_demo' => true,
        ]);

        $answer = $question->answers()->create([
            'author' => 'DevStudio Team',
            'body' => 'Keep JWT in an HttpOnly cookie via a Next.js server/proxy route, and call Laravel from the server with Authorization: Bearer. Never store the token in localStorage for admin sessions.',
            'upvotes' => 5,
            'downvotes' => 0,
        ]);

        $answer->comments()->create([
            'author' => 'Guest',
            'body' => 'This matches the DevStudio admin auth approach. Thanks!',
        ]);
    }
}
