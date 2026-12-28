<?php

declare(strict_types=1);

namespace VmEngine\Fm\Support;

use VmEngine\Tenancy\Facades\CurrentTenant;

/** A tenant's files live under tenants/{id} of the configured disk, as a disk of their own. */
final class TenantDisk
{
    /** The disk to use now: $base in central, else "fm_t{id}", defined on first use. */
    public static function name(string $base): string
    {
        $tenantId = class_exists(CurrentTenant::class) ? CurrentTenant::id() : null;

        if ($tenantId === null) {
            return $base;
        }

        $name = "fm_t{$tenantId}";

        if (config("filesystems.disks.{$name}") === null) {
            $disk = (array) config("filesystems.disks.{$base}");
            $suffix = "/tenants/{$tenantId}";

            // Local disks are rooted by "root"; object stores use "root" as a key prefix.
            $disk['root'] = rtrim((string) ($disk['root'] ?? ''), '/').$suffix;

            if (isset($disk['url'])) {
                $disk['url'] = rtrim((string) $disk['url'], '/').$suffix;
            }

            config(["filesystems.disks.{$name}" => $disk]);
        }

        return $name;
    }
}
