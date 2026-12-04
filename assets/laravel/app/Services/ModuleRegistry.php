<?php

namespace App\Services;

/**
 * Single source of truth ของ module
 * ใช้โดย: DefaultRolesSeeder · CheckModulePermission · HandleInertiaRequests · AppLayout.vue
 * เพิ่ม module → เพิ่มที่นี่ แล้วรัน db:seed --class=DefaultRolesSeeder
 */
class ModuleRegistry
{
    public const ACTIONS = ['view', 'create', 'update', 'delete', 'approve', 'export'];

    private const ICON = [
        'dashboard' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
        'form'      => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        'user'      => 'M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 7a4 4 0 100 8 4 4 0 000-8zM16 11l2 2 4-4',
    ];

    public static function all(): array
    {
        return [
            ['key' => 'dashboard', 'label' => 'แดชบอร์ด', 'color' => '#5B5FED', 'route' => 'dashboard',
             'desc' => 'ภาพรวม', 'icon' => self::ICON['dashboard'], 'group' => 'main', 'in_home' => true],
            ['key' => 'purchase_order', 'label' => 'ใบสั่งซื้อ', 'color' => '#0284C7', 'route' => 'purchase_order.index',
             'desc' => 'สร้าง ติดตาม และอนุมัติใบสั่งซื้อ', 'icon' => self::ICON['form'], 'group' => 'main', 'in_home' => true],
            ['key' => 'user', 'label' => 'ผู้ใช้งานและสิทธิ์', 'color' => '#475569', 'route' => 'user.index',
             'desc' => 'บัญชีผู้ใช้ บทบาท สิทธิ์', 'icon' => self::ICON['user'], 'group' => 'system', 'in_home' => true],
        ];
    }

    public static function keys(): array
    {
        return array_column(self::all(), 'key');
    }

    public static function find(string $key): ?array
    {
        foreach (self::all() as $m) {
            if ($m['key'] === $key) {
                return $m;
            }
        }

        return null;
    }

    public static function forHome(): array
    {
        return array_values(array_filter(self::all(), fn ($m) => $m['in_home']));
    }
}
