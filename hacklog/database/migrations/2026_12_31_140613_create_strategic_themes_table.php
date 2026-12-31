<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('strategic_themes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            // Allow for UTF-8 case-fold expansion and compare the full key byte for byte.
            if (DB::getDriverName() === 'mysql') {
                $table->binary('normalized_name', 2048)->unique();
            } else {
                $table->text('normalized_name')->collation('BINARY')->unique();
            }
            $table->text('description')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('strategic_themes');
    }
};