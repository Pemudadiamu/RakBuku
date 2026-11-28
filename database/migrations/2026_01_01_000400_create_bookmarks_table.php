<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('source', 30);
            $table->string('external_id')->nullable();
            $table->foreignId('local_book_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('location'); // e.g. character offset for txt
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'source', 'external_id']);
            $table->index(['user_id', 'source', 'local_book_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookmarks');
    }
};
