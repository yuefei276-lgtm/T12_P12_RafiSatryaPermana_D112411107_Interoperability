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
        if (!Schema::hasColumn('profiles', 'image')) {
            Schema::table('profiles', function (Blueprint $table) {
                $table->string('image', 100)->nullable()->after('summary');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('profiles', 'image')) {
            Schema::table('profiles', function (Blueprint $table) {
                $table->dropColumn('image');
            });
        }
    }
};
