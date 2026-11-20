<?php

namespace App\Services;

use App\Models\GlampingPackage;

class GlampingPackageService
{
    /**
     * @return array<int, array{
     *     id:string,
     *     name:string,
     *     duration_hours:int,
     *     price:float,
     *     includes:array<int, string>,
     *     facilities:array<int, string>,
     *     requirements:?string,
     *     notes:?string
     * }>
     */
    public static function all(): array
    {
        try {
            return GlampingPackage::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (GlampingPackage $p): array => self::toArray($p))
                ->values()
                ->all();
        } catch (\Throwable) {
            return array_map(fn (array $p): array => [
                'id' => (string) $p['id'],
                'name' => (string) $p['name'],
                'duration_hours' => (int) $p['duration_hours'],
                'price' => (float) $p['price'],
                'includes' => array_values($p['includes'] ?? []),
                'facilities' => array_values($p['facilities'] ?? []),
                'requirements' => $p['requirements'] ?? null,
                'notes' => $p['notes'] ?? null,
            ], config('glamping_packages', []));
        }
    }

    /**
     * @return array{
     *     id:string,
     *     name:string,
     *     duration_hours:int,
     *     price:float,
     *     includes:array<int, string>,
     *     facilities:array<int, string>,
     *     requirements:?string,
     *     notes:?string
     * }|null
     */
    public static function find(?string $id): ?array
    {
        if ($id === null || $id === '') {
            return null;
        }

        foreach (self::all() as $package) {
            if ($package['id'] === $id) {
                return $package;
            }
        }

        return null;
    }

    /**
     * @return array{
     *     id:string,
     *     name:string,
     *     duration_hours:int,
     *     price:float,
     *     includes:array<int, string>,
     *     facilities:array<int, string>,
     *     requirements:?string,
     *     notes:?string
     * }
     */
    public static function toArray(GlampingPackage $p): array
    {
        return [
            'id' => (string) $p->code,
            'name' => (string) $p->name,
            'duration_hours' => (int) $p->duration_hours,
            'price' => (float) $p->price,
            'includes' => array_values($p->includes ?? []),
            'facilities' => array_values($p->facilities ?? []),
            'requirements' => $p->requirements,
            'notes' => $p->notes,
        ];
    }
}
