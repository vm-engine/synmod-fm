<?php

declare(strict_types=1);

use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use VmEngine\Fm\Models\FmFile;
use VmEngine\Fm\Services\FileManagerService;
use VmEngine\Fm\Support\StorageQuota;
use VmEngine\Synapse\Services\Helper\Breadcrumbs;
use VmEngine\SynAuth\Facades\SynAuth;
use VmEngine\Tenancy\Enums\TenantStatus;
use VmEngine\Tenancy\Facades\CurrentTenant;
use VmEngine\Tenancy\Models\Tenant;
use VmEngine\Tenancy\TenancyManager;

/** Central's view of each tenant's files: usage, the list and permanent delete, nothing else. */
new class extends Component
{
    use WithPagination;

    #[Url(as: 'tenant')]
    public ?int $tenantId = null;

    public function boot(): void
    {
        abort_unless(class_exists(TenancyManager::class) && config('synapps.tenancy') !== null && app(TenancyManager::class)->getTenant() === null, 404);
        abort_unless(can_access('fm.tenant.read'), 403);
    }

    public function mount(): void
    {
        synav()->setActiveMenu('backend.fm.index');
    }

    public function title(): string
    {
        return __('fm::labels.tenant_files');
    }

    #[Computed]
    public function breadcrumbs(): Breadcrumbs
    {
        return Breadcrumbs::make(label: __('fm::labels.tenant_files'), icon: 'ph ph-buildings');
    }

    public function render()
    {
        return $this->view()->title(page_title($this->title()));
    }

    public function updatedTenantId(): void
    {
        $this->resetPage();
    }

    /** @return array<int, string> */
    #[Computed]
    public function tenants(): array
    {
        return Tenant::query()->whereIn('status', [TenantStatus::Active, TenantStatus::Suspended])
            ->orderBy('name')->pluck('name', 'id')->all();
    }

    /** @return array{used: string, limit: float|null, files: LengthAwarePaginator<int, array<string, mixed>>}|null */
    #[Computed]
    public function storage(): ?array
    {
        $tenant = $this->selectedTenant();

        // Everything is read and turned into plain values while the tenant is active.
        return $tenant === null ? null : CurrentTenant::switch($tenant, fn (): array => [
            'used' => FmFile::formatBytes((int) FmFile::query()->sum('size')),
            'limit' => app(StorageQuota::class)->status()['limit'] ?? null,
            'files' => FmFile::query()->orderByDesc('size')->orderBy('id')->paginate(25)->through(fn (FmFile $file): array => [
                'id' => $file->id,
                'name' => $file->filename,
                'path' => $file->getStoragePath(),
                'size' => $file->getHumanSize(),
                'trashed' => $file->is_trashed,
                'url' => $file->getUrl(),
                'token' => $file->delete_token,
            ]),
        ]);
    }

    public function delete(string $token): void
    {
        $tenant = $this->selectedTenant();

        if ($tenant === null || ! can_access('fm.tenant.delete')) {
            $this->refuse(__('fm::labels.no_permission'));

            return;
        }

        $path = CurrentTenant::switch($tenant, function () use ($token): ?string {
            $id = FmFile::validateDeleteToken($token);
            $file = $id === false ? null : FmFile::query()->find($id);

            if ($file === null) {
                return null;
            }

            $path = $file->getStoragePath();
            // The actor is a central user, so nothing is written to the tenant's activity log.
            app(FileManagerService::class)->purge($file, log: false);

            return $path;
        });

        if ($path === null) {
            $this->refuse(__('fm::labels.invalid_delete_token'));

            return;
        }

        SynAuth::logActivity((int) auth()->id(), 'fm.tenant.purge', "Permanently deleted {$path} of tenant {$tenant->slug}", 'tenant', 'fm');
        unset($this->storage);
        $this->dispatch('notify', variant: 'success', title: __('fm::labels.success'), message: __('fm::labels.purge_success'));
        $this->dispatch('synapse-confirmed');
    }

    private function selectedTenant(): ?Tenant
    {
        return $this->tenantId !== null && array_key_exists($this->tenantId, $this->tenants)
            ? Tenant::query()->find($this->tenantId)
            : null;
    }

    private function refuse(string $message): void
    {
        $this->dispatch('notify', variant: 'danger', title: __('fm::labels.error'), message: $message);
        $this->dispatch('synapse-confirmed');
    }
};
