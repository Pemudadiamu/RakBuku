<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('topic', 30)->default('diskusi'); // diskusi | rekomendasi | tanya | kutipan
            $table->string('title', 180);
            $table->text('body');
            $table->boolean('is_spoiler')->default(false);
            $table->string('book_source', 30)->nullable();
            $table->string('book_external_id', 255)->nullable();
            $table->foreignId('local_book_id')->nullable()->constrained()->nullOnDelete();
            $table->string('book_title', 255)->nullable();
            $table->string('book_cover', 500)->nullable();
            $table->timestamps();

            $table->index(['topic', 'created_at']);
            $table->index(['book_source', 'book_external_id']);
        });

        Schema::create('community_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->boolean('is_spoiler')->default(false);
            $table->timestamps();
        });

        Schema::create('community_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['community_post_id', 'user_id']);
        });

        Schema::create('book_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('source', 30); // gutendex | google_books | archive | wikisource | local
            $table->string('external_id', 255)->nullable();
            $table->foreignId('local_book_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating'); // 1..5
            $table->text('body')->nullable();
            $table->timestamps();

            $table->index(['source', 'external_id']);
            $table->index(['source', 'local_book_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_reviews');
        Schema::dropIfExists('community_likes');
        Schema::dropIfExists('community_comments');
        Schema::dropIfExists('community_posts');
    }
};
