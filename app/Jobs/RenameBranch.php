<?php

namespace App\Jobs;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Gate;

class RenameBranch implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $userId,
        public readonly int $tenantId,
        public readonly int $companyId,
        public readonly int $branchId,
        public readonly string $name,
    ) {}

    public function handle(): void
    {
        $user = User::query()->findOrFail($this->userId);
        $tenant = Tenant::query()->findOrFail($this->tenantId);
        $company = $tenant->companies()->findOrFail($this->companyId);
        $branch = $company->branches()->findOrFail($this->branchId);

        Gate::forUser($user)->authorize('update', $branch);

        $branch->update(['name' => $this->name]);
    }
}
