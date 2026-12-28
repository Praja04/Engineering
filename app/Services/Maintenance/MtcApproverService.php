<?php

namespace App\Services\Maintenance;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MtcApproverService
{
    /**
     * Canonical department code => lowercase aliases across users.departemen and mtc_master_mesin.dept.
     */
    private const DEPT_ALIAS_GROUPS = [
        'ENG'  => ['eng', 'engineering', 'eut', 'epr'],
        'PRD'  => ['prd', 'produksi', 'production', 'prod'],
        'WRH'  => ['wrh', 'warehouse', 'gudang', 'wh'],
        'QC'   => ['qc', 'quality control', 'quality_control', 'quality-control', 'Quality Control (QC)'],
        'HRGA' => ['hrga', 'hr', 'ga', 'hrd', 'human resource', 'human resources'],
        'EXP'  => ['exp', 'expedisi', 'ekspedisi'],
        'IT'   => ['it'],
    ];

    public function normalizeDeptCode(?string $departemen): string
    {
        $clean = strtolower(trim((string) $departemen));
        if ($clean === '') {
            return '';
        }

        foreach (self::DEPT_ALIAS_GROUPS as $code => $aliases) {
            if (in_array($clean, $aliases, true)) {
                return $code;
            }
        }

        if (
            str_contains($clean, 'quality control')
            || str_contains($clean, 'quality assurance')
            || preg_match('/\b(qc|qa)\b/i', $clean)
        ) {
            return 'QC';
        }

        return strtoupper($clean);
    }

    /**
     * Resolve all lowercase aliases equivalent to the given department name/code.
     */
    public function resolveDeptAliases(?string $departemen): array
    {
        $clean = strtolower(trim((string) $departemen));
        if ($clean === '') {
            return [];
        }

        foreach (self::DEPT_ALIAS_GROUPS as $aliases) {
            if (in_array($clean, $aliases, true)) {
                return $aliases;
            }
        }

        $code = $this->normalizeDeptCode($departemen);
        if ($code !== '' && isset(self::DEPT_ALIAS_GROUPS[$code])) {
            return array_values(array_unique(array_merge(self::DEPT_ALIAS_GROUPS[$code], [$clean])));
        }

        return [$clean];
    }

    /**
     * Fetch users having a given permission, optionally filtered by department aliases,
     * and attach a canonical `dept_code` attribute to each user.
     */
    public function getApproversByPermission(
        string $permissionName,
        ?string $departemen = null,
        array $columns = ['id', 'username', 'departemen']
    ): Collection {
        $query = User::where(function ($q) use ($permissionName) {
            $q->whereHas('directPermissions', function ($p) use ($permissionName) {
                $p->where('name', $permissionName);
            })->orWhereHas('customRoles.permissions', function ($p) use ($permissionName) {
                $p->where('name', $permissionName);
            });
        });

        $aliases = $this->resolveDeptAliases($departemen);
        if (!empty($aliases)) {
            $query->whereIn(DB::raw('LOWER(TRIM(COALESCE(departemen, "")))'), $aliases);
        }

        if (!in_array('departemen', $columns, true)) {
            $columns[] = 'departemen';
        }

        return $query->orderBy('username')
            ->get($columns)
            ->map(function ($user) {
                $user->dept_code = $this->normalizeDeptCode($user->departemen);
                return $user;
            });
    }
}
