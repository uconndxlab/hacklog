<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('strategic_theme_id')->nullable();
            // Create the index first so InnoDB reuses it for the foreign key.
            $table->index('strategic_theme_id');
            $table->foreign('strategic_theme_id')
                ->references('id')->on('strategic_themes')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropForeign(['strategic_theme_id']);
            $table->dropIndex(['strategic_theme_id']);
            $table->dropColumn('strategic_theme_id');
        });
    }
};