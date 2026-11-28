<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reading_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('source', 30);
            $table->string('external_id')->nullable();
            $table->foreignId('local_book_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('progress')->default(0); // character offset for txt readers
            $table->json('snapshot')->nullable();
            $table->timestamp('last_read_at');
            $table->timestamps();

            $table->unique(['user_id', 'source', 'external_id'], 'history_user_external_unique');
            $table->unique(['user_id', 'source', 'local_book_id'], 'history_user_local_unique');
            $table->index('last_read_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reading_histories');
    }
};
