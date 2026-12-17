<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Camera EXIF data can exceed the 64 KB of a MySQL TEXT column.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('curator', function (Blueprint $table) {
            $table->longText('exif')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('curator', function (Blueprint $table) {
            $table->text('exif')->nullable()->change();
        });
    }
};
