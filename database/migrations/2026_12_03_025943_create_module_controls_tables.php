<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_module_admins', function (Blueprint $table): void {
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['tenant_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::create('tenant_module_controls', function (Blueprint $table): void {
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->string('module', 64);
            $table->boolean('allowed')->default(true);
            $table->date('licensed_through')->nullable();
            $table->primary(['tenant_id', 'module']);
        });

        Schema::create('company_module_permissions', function (Blueprint $table): void {
            $table->foreignId('company_id');
            $table->foreignId('user_id');
            $table->string('module', 64);
            $table->string('feature', 64);
            $table->boolean('allowed');
            $table->primary(['company_id', 'user_id', 'module', 'feature'], 'company_module_permissions_pk');
            $table->foreign(['company_id', 'user_id'], 'company_module_permissions_membership_fk')
                ->references(['company_id', 'user_id'])->on('company_user')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_module_permissions');
        Schema::dropIfExists('tenant_module_controls');
        Schema::dropIfExists('tenant_module_admins');
    }
};
