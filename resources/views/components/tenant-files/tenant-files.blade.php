@use('VmEngine\Tenancy\Support\SelectOptions')
<div x-data="{ pageName: @js($this->title()) }">
    <x-synapse-breadcrumbs :breadcrumbs="$this->breadcrumbs" />

    <x-synapse-confirm-dialog />

    <x-synapse-panel :title="__('fm::labels.tenant_files')">
        <x-slot:toolbar>
            <a
                class="btn w-full justify-center sm:w-auto"
                href="{{ backend_route('fm.index') }}"
                wire:navigate
            >
                <span class="ph ph-arrow-left" aria-hidden="true"></span>
                {{ __('fm::labels.file_manager') }}
            </a>
        </x-slot:toolbar>

        <div class="syn-panel-body space-y-4">
            <x-synapse-field name="tenantId" :label="__('fm::labels.tenant')">
                <x-synapse-adv-select
                    aria-labelledby="f-tenantId-label"
                    id="f-tenantId"
                    wire-model="tenantId"
                    :live="true"
                    empty-value=""
                    :options="SelectOptions::of(collect($this->tenants), __('fm::labels.choose_tenant'))"
                />
            </x-synapse-field>

            @if ($this->storage !== null)
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    {{ __('fm::labels.tenant_usage', ['used' => $this->storage['used'], 'count' => $this->storage['files']->total()]) }}
                    @if ($this->storage['limit'] !== null)
                        · {{ __('fm::labels.tenant_limit', ['limit' => round($this->storage['limit'], 1)]) }}
                    @endif
                </p>

                <div class="max-w-full overflow-x-auto">
                    <table class="datatable min-w-full">
                        <thead>
                            <tr>
                                <th><p>{{ __('fm::labels.name') }}</p></th>
                                <th><p>{{ __('fm::labels.size') }}</p></th>
                                <th class="datatable-col-actions"><p>{{ __('fm::labels.actions') }}</p></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->storage['files'] as $file)
                                <tr wire:key="tenant-file-{{ $tenantId }}-{{ $file['id'] }}">
                                    <td>
                                        <a
                                            class="text-brand-600 hover:underline dark:text-brand-400"
                                            href="{{ $file['url'] }}"
                                            target="_blank"
                                            rel="noopener"
                                        >{{ $file['name'] }}</a>
                                        <p class="font-mono text-xs break-all text-gray-500 dark:text-gray-400">{{ $file['path'] }}</p>
                                        @if ($file['trashed'])
                                            <x-synapse-badge color="warning" size="sm">{{ __('fm::labels.trash') }}</x-synapse-badge>
                                        @endif
                                    </td>
                                    <td><p class="whitespace-nowrap">{{ $file['size'] }}</p></td>
                                    <td>
                                        <div class="flex items-center justify-center">
                                            @canAccess('fm.tenant.delete')
                                                <x-synapse-confirm-button
                                                    method="delete"
                                                    :token="$file['token']"
                                                    icon="ph ph-trash"
                                                    color="danger"
                                                    :label="__('fm::labels.delete_permanently')"
                                                    :confirm-text="__('fm::labels.delete_permanently')"
                                                    :title="__('fm::labels.delete_permanently')"
                                                    :message="__('fm::labels.tenant_delete_message', ['name' => $file['name']])"
                                                    :component="$this->getId()"
                                                />
                                            @endcanAccess
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3">
                                        <x-synapse-empty-state icon="ph ph-folder-open" :title="__('fm::labels.tenant_no_files')" />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $this->storage['files']->links() }}
            @endif
        </div>
    </x-synapse-panel>
</div>
