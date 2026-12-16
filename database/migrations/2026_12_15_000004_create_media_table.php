<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('public_id')->unique();
            $table->string('url', 2048);
            $table->string('secure_url', 2048);
            $table->string('original_filename')->default('');
            $table->string('display_name', 180)->default('');
            $table->string('format', 32)->default('');
            $table->string('resource_type', 32)->default('image');
            $table->unsignedBigInteger('bytes')->default(0);
            $table->unsignedInteger('width')->default(0);
            $table->unsignedInteger('height')->default(0);
            $table->string('alt_text', 300)->default('');
            $table->string('caption', 500)->default('');
            $table->string('folder', 120)->default('devstudio');
            $table->foreignId('uploaded_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();

            $table->index('created_at');
            $table->index('original_filename');
            $table->index('display_name');
            $table->index('folder');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
