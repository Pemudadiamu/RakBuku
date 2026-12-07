<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lounge_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('body', 600);
            $table->timestamps();

            $table->index('created_at');
        });

        Schema::table('community_posts', function (Blueprint $table) {
            $table->foreignId('best_comment_id')->nullable()->after('book_cover')
                ->constrained('community_comments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('community_posts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('best_comment_id');
        });

        Schema::dropIfExists('lounge_messages');
    }
};
