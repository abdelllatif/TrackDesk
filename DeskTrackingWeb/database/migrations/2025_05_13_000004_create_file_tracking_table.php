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
        Schema::create('file_tracking', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->nullable()->index();
            $table->string('file_name');
            $table->string('file_path');
            $table->string('file_extension')->nullable();
            $table->enum('action', ['opened', 'created', 'modified', 'deleted', 'downloaded']);
            $table->string('application_used')->nullable();
            $table->timestamp('action_time')->nullable();
            $table->date('tracking_date')->nullable();
            $table->timestamps();
            
            $table->index(['agent_id', 'tracking_date']);
            $table->index(['action', 'tracking_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('file_tracking');
    }
};
