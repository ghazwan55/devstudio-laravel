<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qa_questions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description');
            $table->string('author')->default('Guest');
            $table->string('category')->index();
            $table->json('tags')->default(DB::raw('(JSON_ARRAY())'));
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('upvotes')->default(0);
            $table->unsignedInteger('downvotes')->default(0);
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::create('qa_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('qa_questions')->cascadeOnDelete();
            $table->string('author')->default('Guest');
            $table->text('body');
            $table->unsignedInteger('upvotes')->default(0);
            $table->unsignedInteger('downvotes')->default(0);
            $table->timestamps();
        });

        Schema::create('qa_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('answer_id')->constrained('qa_answers')->cascadeOnDelete();
            $table->string('author')->default('Guest');
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('qa_votes', function (Blueprint $table) {
            $table->id();
            $table->string('voter_key', 64);
            $table->string('votable_type', 32);
            $table->unsignedBigInteger('votable_id');
            $table->string('direction', 8);
            $table->timestamps();
            $table->unique(['voter_key', 'votable_type', 'votable_id']);
            $table->index(['votable_type', 'votable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qa_votes');
        Schema::dropIfExists('qa_comments');
        Schema::dropIfExists('qa_answers');
        Schema::dropIfExists('qa_questions');
    }
};
