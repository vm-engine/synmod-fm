<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use VmEngine\Fm\Config\FmConfig;
use VmEngine\Fm\Models\FmFile;
use VmEngine\Fm\Services\FileManagerService;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;
use VmEngine\Tenancy\Traits\TenantAware;

$tenancyHelpers = InstalledVersions::isInstalled('vm-engine/synapps-tenancy')
    ? InstalledVersions::getInstallPath('vm-engine/synapps-tenancy').'/tests/helpers.php'
    : null;

if ($tenancyHelpers === null || ! file_exists($tenancyHelpers) || ! trait_exists(TenantAware::class)) {
    test('tenancy is not installed')->skip('vm-engine/synapps-tenancy is not installed');

    return;
}

require_once $tenancyHelpers;

beforeEach(function (): void {
    // Storage::fake() swaps one disk instance; the tenant disk is built from config, so point config at a temp root.
    $this->root = storage_path('framework/testing/disks/fm-tenancy');
    File::deleteDirectory($this->root);
    config(['filesystems.disks.public.root' => $this->root]);
    Storage::forgetDisk('public');

    setUpTenancy(dbMode: 3);
    $this->tenant = createMode3Tenant(); // activates it, which defines its disk from the config above
});

afterEach(function (): void {
    File::deleteDirectory($this->root);
    cleanUpTenantDatabases();
});

it('gives each tenant its own file rows and disk root', function (): void {
    $service = app(FileManagerService::class);
    $central = $service->upload(UploadedFile::fake()->create('a.pdf', 1, 'application/pdf'), 'docs');

    actingInTenant($this->tenant, function () use ($service, $central): void {
        expect(FmFile::query()->count())->toBe(0)
            ->and(FmConfig::getDisk())->toBe('fm_t'.$this->tenant->id);

        $file = $service->upload(UploadedFile::fake()->create('a.pdf', 1, 'application/pdf'), 'docs');

        expect($file->relative_path)->toBe($central->relative_path) // not renamed: central's a.pdf is another disk root
            ->and(Storage::disk($file->disk)->exists($file->getStoragePath()))->toBeTrue()
            ->and(Storage::disk('public')->exists('tenants/'.$this->tenant->id.'/docs/'.$file->relative_path))->toBeTrue()
            ->and($file->getUrl())->toContain('/tenants/'.$this->tenant->id.'/docs/');
    });

    expect(FmFile::query()->count())->toBe(1);
});

/** A central user holding fm.tenant actions through a role of their own. */
function fmCentralUser(array $actions): User
{
    $role = Role::factory()->create(['slug' => 'files-'.implode('-', $actions), 'level' => 5, 'can_access_backend' => true]);
    RolePermission::factory()->forRole($role)->forModule('fm', 'tenant')->withActions($actions)->create();
    $user = User::factory()->create();
    $user->roles()->attach($role);

    return $user;
}

/** Uploads a file inside the tenant; returns it with the token the central page would render. */
function fmTenantFile(object $test): array
{
    return actingInTenant($test->tenant, function (): array {
        $file = app(FileManagerService::class)->upload(UploadedFile::fake()->create('tenant-only.pdf', 1, 'application/pdf'), 'docs');

        return [$file, $file->delete_token];
    });
}

it('lets central see a tenant\'s files and delete one for good', function (): void {
    [$file, $token] = fmTenantFile($this);
    $this->actingAs(fmCentralUser(['read', 'delete']));

    Livewire::test('fm::tenant-files')
        ->assertDontSee('tenant-only.pdf')
        ->set('tenantId', $this->tenant->id)
        ->assertSee('tenant-only.pdf')
        ->call('delete', $token)
        ->assertDispatched('notify', variant: 'success')
        ->assertDontSee('tenant-only.pdf');

    expect(Storage::disk('public')->exists('tenants/'.$this->tenant->id.'/docs/'.$file->relative_path))->toBeFalse();
    actingInTenant($this->tenant, fn () => expect(FmFile::count())->toBe(0));
});

it('deletes nothing with a forged token or without the delete permission', function (array $actions, bool $forge): void {
    [, $token] = fmTenantFile($this);
    $this->actingAs(fmCentralUser($actions));

    Livewire::test('fm::tenant-files')
        ->set('tenantId', $this->tenant->id)
        ->call('delete', $forge ? 'forged' : $token)
        ->assertDispatched('notify', variant: 'danger');

    actingInTenant($this->tenant, fn () => expect(FmFile::count())->toBe(1));
})->with([
    'forged token' => [['read', 'delete'], true],
    'read only' => [['read'], false],
]);

it('is closed to a tenant and to users without the permission', function (): void {
    $this->actingAs(fmCentralUser(['delete']));
    // The app turns a 403 into a redirect.
    Livewire::test('fm::tenant-files')->assertRedirect();

    $this->actingAs(fmCentralUser(['read']));
    actingInTenant($this->tenant, fn () => Livewire::test('fm::tenant-files')->assertStatus(404));
});

it('offers no tenant files before tenancy is set up', function (): void {
    config(['synapps.tenancy' => null]);
    $this->actingAs(fmCentralUser(['read']));

    Livewire::test('fm::tenant-files')->assertStatus(404);
    Livewire::test('fm::file-manager')->assertDontSee(__('fm::labels.tenant_files'));
});
