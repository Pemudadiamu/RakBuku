<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('local_books', function (Blueprint $table) {
            $table->string('submission_status', 20)->default('approved')->after('is_published');
            $table->string('rejection_reason', 500)->nullable()->after('submission_status');
            $table->string('external_source', 30)->nullable()->after('rejection_reason');
            $table->string('external_id', 255)->nullable()->after('external_source');

            $table->index(['submission_status', 'is_published'], 'local_books_status_pub_idx');
            $table->index(['external_source', 'external_id'], 'local_books_external_link_idx');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('featured_badge', 40)->nullable()->after('is_admin');
        });
    }

    public function down(): void
    {
        Schema::table('local_books', function (Blueprint $table) {
            $table->dropIndex('local_books_status_pub_idx');
            $table->dropIndex('local_books_external_link_idx');
            $table->dropColumn(['submission_status', 'rejection_reason', 'external_source', 'external_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('featured_badge');
        });
    }
};
