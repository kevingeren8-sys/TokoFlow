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
                'items' => array_filter([
                    self::item('Kasir', 'pos.index', 'cart3', 'pos.*'),
                    self::item('Riwayat Penjualan', 'sales.index', 'receipt', 'sales.*'),
                    $isAdmin ? self::item('Pelanggan', 'customers.index', 'person-vcard', 'customers.*') : null,
                ]),
            ],
            [
                'title' => 'Inventaris',
                'items' => array_filter([
                    self::item('Produk', 'products.index', 'box-seam', 'products.*'),
                    $isAdmin ? self::item('Kategori', 'categories.index', 'tags', 'categories.*') : null,
                    $isAdmin ? self::item('Barang Keluar', 'stock-outs.index', 'box-arrow-up', 'stock-outs.*') : null,
                    $isAdmin ? self::item('Stok Opname', 'stock-adjustments.index', 'clipboard-check', 'stock-adjustments.*') : null,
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
                'title' => 'Keuangan',
                'items' => [
                    self::item('Utang', 'payables.index', 'wallet2', 'payables.*'),
                    self::item('Piutang', 'receivables.index', 'journal-text', 'receivables.*'),
                    self::item('Pengingat', 'reminders.index', 'bell', 'reminders.*'),
                    self::item('Laporan', 'reports.index', 'graph-up', 'reports.*'),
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
