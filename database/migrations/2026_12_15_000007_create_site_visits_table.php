<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_visits', function (Blueprint $table) {
            $table->id();
            $table->string('path', 500);
            $table->string('visitor_key', 64)->nullable()->index();
            $table->string('ip_hash', 64)->nullable()->index();
            $table->string('referrer', 1000)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['created_at', 'visitor_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_visits');
    }
};
