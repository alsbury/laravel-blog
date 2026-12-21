<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->foreignId('social_image_id')->nullable()->after('featured_image_alt')->constrained('post_images')->nullOnDelete();
            $table->string('social_image_alt', 420)->nullable()->after('social_image_id');
        });

        Schema::table('post_revisions', function (Blueprint $table) {
            $table->foreignId('social_image_id')->nullable()->after('featured_image_alt')->constrained('post_images')->nullOnDelete();
            $table->string('social_image_alt', 420)->nullable()->after('social_image_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('social_image_id');
            $table->dropColumn('social_image_alt');
        });

        Schema::table('post_revisions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('social_image_id');
            $table->dropColumn('social_image_alt');
        });
    }
};
