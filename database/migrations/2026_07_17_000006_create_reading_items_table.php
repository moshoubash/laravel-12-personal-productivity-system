<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reading_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('summary')->nullable();
            $table->string('source_url')->nullable();
            $table->string('author')->nullable();
            $table->json('tags')->nullable();
            $table->string('type')->default('article'); // article, book, paper
            $table->string('status')->default('to_read'); // to_read, reading, done
            $table->unsignedInteger('progress')->default(0); // 0-100
            $table->boolean('is_saved')->default(false); // saved from discovery feed
            $table->boolean('is_recommendation')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reading_items');
    }
};
