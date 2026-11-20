<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\GlampingPackage;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GlampingPackageController extends Controller
{
    public function index(): JsonResponse
    {
        $packages = GlampingPackage::query()->orderBy('sort_order')->orderBy('id')->get();

        return response()->json(['data' => $packages->map(fn (GlampingPackage $p): array => $this->present($p))->values()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateData($request, true);
        $package = GlampingPackage::create($validated);

        AuditLogger::log('glamping_package.created', 'Paket glamping dibuat: '.$package->name, $package, [
            'package' => $package->only($this->auditableFields()),
        ], $request, null, $package->name);

        return response()->json(['message' => 'Paket glamping dibuat.', 'data' => $this->present($package)], 201);
    }

    public function update(Request $request, GlampingPackage $glampingPackage): JsonResponse
    {
        $validated = $this->validateData($request, false);
        $before = $glampingPackage->only($this->auditableFields());
        $glampingPackage->update($validated);

        AuditLogger::log('glamping_package.updated', 'Paket glamping diperbarui: '.$glampingPackage->name, $glampingPackage, [
            'before' => $before,
            'after' => $glampingPackage->fresh()->only($this->auditableFields()),
        ], $request, null, $glampingPackage->name);

        return response()->json(['message' => 'Paket glamping diperbarui.', 'data' => $this->present($glampingPackage->fresh())]);
    }

    public function destroy(GlampingPackage $glampingPackage): JsonResponse
    {
        $snapshot = $glampingPackage->only(['id', 'code', 'name', 'duration_hours', 'price']);
        $glampingPackage->delete();

        AuditLogger::log('glamping_package.deleted', 'Paket glamping dihapus: '.$snapshot['name'], null, [
            'deleted_package' => $snapshot,
        ], request(), null, $snapshot['name']);

        return response()->json(['success' => true, 'message' => 'Paket glamping dihapus.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateData(Request $request, bool $isCreate): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'duration_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'price' => ['required', 'numeric', 'min:0'],
            'includes' => ['nullable', 'array'],
            'includes.*' => ['nullable', 'string', 'max:255'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['nullable', 'string', 'max:255'],
            'requirements' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];

        if ($isCreate) {
            $rules['code'] = ['required', 'string', 'max:50', 'alpha_dash', 'unique:glamping_packages,code'];
        }

        $validated = $request->validate($rules);
        $validated['includes'] = $this->cleanStringList($validated['includes'] ?? []);
        $validated['facilities'] = $this->cleanStringList($validated['facilities'] ?? []);
        $validated['requirements'] = isset($validated['requirements']) && trim((string) $validated['requirements']) !== '' ? trim((string) $validated['requirements']) : null;
        $validated['notes'] = isset($validated['notes']) && trim((string) $validated['notes']) !== '' ? trim((string) $validated['notes']) : null;

        return $validated;
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<int, string>
     */
    private function cleanStringList(array $items): array
    {
        return array_values(array_filter(array_map(
            static fn ($item): string => trim((string) $item),
            $items
        ), static fn (string $item): bool => $item !== ''));
    }

    /**
     * @return array<string, mixed>
     */
    private function present(GlampingPackage $p): array
    {
        return [
            'id' => $p->id,
            'code' => $p->code,
            'name' => $p->name,
            'duration_hours' => (int) $p->duration_hours,
            'price' => (float) $p->price,
            'includes' => array_values($p->includes ?? []),
            'facilities' => array_values($p->facilities ?? []),
            'requirements' => $p->requirements,
            'notes' => $p->notes,
            'is_active' => (bool) $p->is_active,
            'sort_order' => (int) $p->sort_order,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function auditableFields(): array
    {
        return ['id', 'code', 'name', 'duration_hours', 'price', 'includes', 'facilities', 'requirements', 'notes', 'is_active', 'sort_order'];
    }
}
