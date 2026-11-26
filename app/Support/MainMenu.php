<?php

namespace App\Support;

use App\Models\User;

/**
 * Daftar menu aplikasi, dipakai oleh sidebar (laptop) dan halaman Menu (HP).
 * Menu khusus admin hanya muncul untuk admin; aksesnya tetap dicek lagi di server.
 */
class MainMenu
{
    /**
     * @return array<int, array{title: string|null, items: array<int, array{label: string, route: string, icon: string, active: string}>}>
     */
    public static function groupsFor(User $user): array
    {
        $isAdmin = $user->isAdmin();

        $groups = [
            [
                'title' => null,
                'items' => [
                    self::item('Dashboard', 'dashboard', 'speedometer2', 'dashboard'),
                ],
            ],
            [
                'title' => 'Penjualan',
                'items' => [
                    self::item('Kasir', 'pos.index', 'cart3', 'pos.*'),
                    self::item('Riwayat Penjualan', 'sales.index', 'receipt', 'sales.*'),
                ],
            ],
            [
                'title' => 'Inventaris',
                'items' => array_filter([
                    self::item('Produk', 'products.index', 'box-seam', 'products.*'),
                    $isAdmin ? self::item('Kategori', 'categories.index', 'tags', 'categories.*') : null,
                    $isAdmin ? self::item('Riwayat Stok', 'stock-movements.index', 'clock-history', 'stock-movements.*') : null,
                ]),
            ],
        ];

        if ($isAdmin) {
            $groups[] = [
                'title' => 'Pembelian',
                'items' => [
                    self::item('Barang Masuk', 'purchases.index', 'box-arrow-in-down', 'purchases.*'),
                    self::item('Supplier', 'suppliers.index', 'truck', 'suppliers.*'),
                ],
            ];
            $groups[] = [
                'title' => 'Laporan',
                'items' => [
                    self::item('Laporan Penjualan', 'reports.index', 'graph-up', 'reports.*'),
                ],
            ];
            $groups[] = [
                'title' => 'Pengaturan',
                'items' => [
                    self::item('Kelola User', 'users.index', 'people', 'users.*'),
                ],
            ];
        }

        return $groups;
    }

    private static function item(string $label, string $route, string $icon, string $active): array
    {
        return ['label' => $label, 'route' => $route, 'icon' => $icon, 'active' => $active];
    }
}
