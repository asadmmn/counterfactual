<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('simulation_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('scenario_id')->constrained()->cascadeOnDelete();
            $table->string('model_key', 160);
            $table->string('model_version', 40);
            $table->string('status', 24)->index();
            $table->json('inputs');
            $table->json('results')->nullable();
            $table->json('reproducibility')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['scenario_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('simulation_runs');
    }
};
