<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use VmEngine\Fm\Config\FmConfig;
use VmEngine\Fm\Models\FmFile;
use VmEngine\Fm\Services\FileManagerService;
use VmEngine\Fm\Support\StorageQuota;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('public');

    $ref = new ReflectionProperty(FmConfig::class, 'config');
    $ref->setValue(null, [
        'disk' => 'public',
        'folders' => [['path' => 'fm/public', 'name' => 'Public', 'permissions' => ['admin' => ['read', 'upload', 'copy']]]],
        'image' => ['thumbnail_width' => 200, 'thumbnail_height' => 200],
        'upload' => ['max_size_kb' => 10240, 'allowed_extensions' => ['pdf']],
        'trash' => ['auto_purge_days' => 30],
    ]);

    $devRole = Role::factory()->create(['name' => 'Developer', 'slug' => 'dev', 'level' => 0, 'can_access_backend' => true]);
    $user = User::factory()->create();
    $user->roles()->attach($devRole);
    $this->actingAs($user);

    // Stands in for the CRM limit: $remaining megabytes are left.
    $this->leave = function (?float $remaining): void {
        app()->instance(StorageQuota::class, new class($remaining) extends StorageQuota
        {
            public function __construct(private readonly ?float $remaining) {}

            public function status(): ?array
            {
                return ['limit' => 10.0, 'used' => 9, 'remaining' => $this->remaining];
            }
        });
    };

    $this->existing = app(FileManagerService::class)->upload(UploadedFile::fake()->create('big.pdf', 2048, 'application/pdf'), 'fm/public');
    ($this->leave)(1.0);
});

afterEach(function (): void {
    (new ReflectionProperty(FmConfig::class, 'config'))->setValue(null, null);
});

function fmNothingAdded(): void
{
    expect(FmFile::count())->toBe(1)
        ->and(Storage::disk('public')->allFiles())->toBe(['fm/public/big.pdf']);
}

it('refuses an upload that does not fit, before writing it', function (): void {
    expect(fn () => app(FileManagerService::class)->upload(UploadedFile::fake()->create('a.pdf', 2048, 'application/pdf'), 'fm/public'))
        ->toThrow(ValidationException::class);
    fmNothingAdded();
});

it('accepts an upload that fits, and any upload when there is no number', function (): void {
    app(FileManagerService::class)->upload(UploadedFile::fake()->create('a.pdf', 100, 'application/pdf'), 'fm/public');
    ($this->leave)(null);
    app(FileManagerService::class)->upload(UploadedFile::fake()->create('b.pdf', 4096, 'application/pdf'), 'fm/public');

    expect(FmFile::count())->toBe(3);
});

it('refuses a copy that does not fit', function (): void {
    expect(fn () => app(FileManagerService::class)->copy([$this->existing->id], 'fm/public', 'copies'))
        ->toThrow(ValidationException::class);
    fmNothingAdded();
});

it('refuses an archive that does not fit', function (): void {
    ($this->leave)(0.0);

    expect(fn () => app(FileManagerService::class)->compress([$this->existing->id], [], 'fm/public', '', null))
        ->toThrow(ValidationException::class);
    fmNothingAdded();
});

it('tells the file manager user instead of failing', function (string $action): void {
    ($this->leave)(0.0);

    $component = Livewire::test('fm::file-manager');

    match ($action) {
        'upload' => $component->set('uploadFiles', [UploadedFile::fake()->create('a.pdf', 1, 'application/pdf')]),
        'paste' => $component->set('clipboard', ['mode' => 'copy', 'files' => [$this->existing->id]])->call('paste', 'copies'),
        'compress' => $component->call('selectOnly', 'file', $this->existing->delete_token)->call('compressSelected'),
    };

    $component->assertDispatched('notify', variant: 'danger', message: __('fm::labels.storage_full', ['limit' => 10]))
        ->assertNotDispatched('notify', variant: 'success');
    fmNothingAdded();
})->with(['upload', 'paste', 'compress']);

it('shows how much storage is used', function (): void {
    Livewire::test('fm::file-manager')->assertSee(__('fm::labels.storage_used', ['used' => '9', 'limit' => '10']));
});
