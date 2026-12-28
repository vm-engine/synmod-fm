<?php

declare(strict_types=1);

namespace VmEngine\Fm\Support;

use Illuminate\Validation\ValidationException;

/**
 * The current owner's storage limit, taken from the CRM feature STORAGE_MB when synmod-crm-tenancy is installed.
 * No limit applies without it, in central, or to a tenant whose services give no number.
 */
class StorageQuota
{
    public const CODE = 'STORAGE_MB';

    /** @return array{limit: float|null, used: int|float, remaining: float|null}|null null: no limit applies */
    public function status(): ?array
    {
        return function_exists('quota') ? quota(self::CODE) : null;
    }

    /**
     * Refuses before anything is written to disk.
     *
     * ponytail: checked, not reserved; two simultaneous uploads can overshoot by one file.
     */
    public function ensureFits(int $bytes): void
    {
        $status = $this->status();

        if ($status !== null && $status['remaining'] !== null && $bytes > $status['remaining'] * 1048576) {
            throw ValidationException::withMessages([
                'quota' => __('fm::labels.storage_full', ['limit' => $status['limit']]),
            ]);
        }
    }
}
