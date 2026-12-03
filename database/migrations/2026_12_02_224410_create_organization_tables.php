<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('companies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->index('tenant_id');
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('branches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->index('company_id');
            $table->unique(['id', 'company_id']);
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('company_user', function (Blueprint $table): void {
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);
            $table->primary(['company_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::create('branch_user', function (Blueprint $table): void {
            $table->foreignId('branch_id');
            $table->foreignId('company_id');
            $table->foreignId('user_id');
            $table->primary(['branch_id', 'user_id']);
            $table->index(['branch_id', 'company_id']);
            $table->index(['company_id', 'user_id']);
            $table->foreign(['branch_id', 'company_id'])->references(['id', 'company_id'])->on('branches')->cascadeOnDelete();
            $table->foreign(['company_id', 'user_id'])->references(['company_id', 'user_id'])->on('company_user')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_user');
        Schema::dropIfExists('company_user');
        Schema::dropIfExists('branches');
        Schema::dropIfExists('companies');
        Schema::dropIfExists('tenants');
    }
};
