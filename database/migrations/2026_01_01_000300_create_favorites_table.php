<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('source', 30); // google_books | gutendex | local
            $table->string('external_id')->nullable();
            $table->foreignId('local_book_id')->nullable()->constrained()->cascadeOnDelete();
            $table->json('snapshot')->nullable(); // cached title/author/cover for cards
            $table->timestamps();

            // Prevent duplicate favorites of the same book identity
            $table->unique(['user_id', 'source', 'external_id'], 'favorites_user_book_unique');
            $table->index(['user_id', 'source', 'local_book_id'], 'favorites_user_local_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }
};
