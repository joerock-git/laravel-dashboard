<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * ชั้นข้อมูล — middleware กันได้แค่ "เข้าหน้าไหนได้" ตัวนี้กัน "เห็นข้อมูลของใครได้"
 */
class DataScope
{
    private const GLOBAL_ROLES = ['admin', 'viewer'];

    public static function departmentIds(User $user): array
    {
        if (! $user->department_id) {
            return [];
        }

        $ids = $frontier = [(int) $user->department_id];
        while ($frontier !== []) {
            $frontier = DB::table('departments')->whereIn('parent_id', $frontier)
                ->pluck('id')->map(fn ($id) => (int) $id)->all();
            $ids = array_merge($ids, $frontier);
        }

        return array_values(array_unique($ids));
    }

    public static function purchaseOrder($query, User $user, string $alias = 'purchase_orders')
    {
        if ($user->hasAnyRole(self::GLOBAL_ROLES)) {
            return $query;
        }

        return $query->whereIn("{$alias}.department_id", self::departmentIds($user) ?: [0]);
    }

    public static function ownsPurchaseOrder(User $user, ?int $deptId): bool
    {
        if ($user->hasAnyRole(self::GLOBAL_ROLES)) {
            return true;
        }

        return in_array($deptId, self::departmentIds($user), true);
    }
}
