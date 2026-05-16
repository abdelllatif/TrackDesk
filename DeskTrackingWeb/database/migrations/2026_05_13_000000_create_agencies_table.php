<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agencies', function (Blueprint $table) {
            $table->id();
            $table->string('agent_id')->unique();
            $table->string('agent_name');
            $table->string('password');
            $table->rememberToken();
            // datetime2 + precision avoids ODBC/SQL Server issues with legacy datetime + fractional seconds
            $table->timestamps(3);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agencies');
    }
};
