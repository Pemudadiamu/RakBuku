<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('local_books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->json('authors')->nullable();
            $table->text('description')->nullable();
            $table->string('cover_path')->nullable();
            $table->string('file_path')->nullable(); // private disk
            $table->string('language', 10)->nullable();
            $table->date('published_at')->nullable();
            $table->string('reading_format', 20)->nullable(); // txt | pdf | epub
            $table->boolean('is_published')->default(false);
            $table->timestamp('rights_confirmed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_published', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('local_books');
    }
};
