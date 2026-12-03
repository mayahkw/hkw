<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_module_states', function (Blueprint $table): void {
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('module', 64);
            $table->string('version', 40);
            $table->boolean('active');
            $table->timestamps();
            $table->primary(['company_id', 'module']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_module_states');
    }
};
