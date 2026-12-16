<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('excerpt');
            $table->longText('content');
            $table->string('cover_image', 2048)->nullable()->default('');
            $table->string('category');
            $table->string('author');
            $table->json('tags')->default(DB::raw('(JSON_ARRAY())'));
            $table->boolean('published')->default(false)->index();
            $table->timestamp('published_at')->nullable();
            $table->index(['published', 'published_at']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
