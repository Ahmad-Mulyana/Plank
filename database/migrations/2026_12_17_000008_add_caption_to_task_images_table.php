<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('task_images', 'caption')) {
            Schema::table('task_images', function (Blueprint $table) {
                $table->string('caption')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('task_images', function (Blueprint $table) {
            $table->dropColumn('caption');
        });
    }
};