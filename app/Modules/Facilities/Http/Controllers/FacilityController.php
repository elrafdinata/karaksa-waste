<?php

namespace App\Modules\Facilities\Http\Controllers;

use App\Modules\Facilities\Models\FacilityLocation;
use App\Modules\SystemAdministration\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FacilityController
{
    public function __construct(private AuditLogger $audit)
    {
    }

    public function index(Request $request): View
    {
        $manage = $request->user()->hasPermission('facilities_map.manage');
        $type = (string) $request->query('type', '');
        $search = trim((string) $request->query('q', ''));

        $query = FacilityLocation::query();

        if (! $manage) {
            $query->where('is_active', true);
        }

        if (array_key_exists($type, FacilityLocation::typeLabels())) {
            $query->where('type', $type);
        } else {
            $type = '';
        }

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('address', 'like', $like)->orWhere('description', 'like', $like));
        }

        return view('facilities.index', [
            'facilities' => $query->orderByDesc('is_active')->orderBy('name')->get(),
            'manage' => $manage, 'type' => $type, 'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('facilities.form', ['facility' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $facility = FacilityLocation::create($this->validated($request) + ['is_active' => true, 'created_by' => $request->user()->id]);

        $this->audit->record('facility.created', 'facilities', [
            'actor' => $request->user(), 'entity_type' => 'facility_location', 'entity_id' => $facility->id,
            'after' => $this->snapshot($facility),
        ]);

        return redirect()->route('facilities.index')->with('success', __('Lokasi ditambahkan.'));
    }

    public function edit(FacilityLocation $facility): View
    {
        return view('facilities.form', ['facility' => $facility]);
    }

    public function update(Request $request, FacilityLocation $facility): RedirectResponse
    {
        $before = $this->snapshot($facility);
        $facility->update($this->validated($request));
        $after = $this->snapshot($facility->fresh());

        if ($before != $after) {
            $this->audit->record('facility.updated', 'facilities', [
                'actor' => $request->user(), 'entity_type' => 'facility_location', 'entity_id' => $facility->id,
                'before' => $before, 'after' => $after,
            ]);
        }

        return redirect()->route('facilities.index')->with('success', __('Lokasi diperbarui.'));
    }

    public function toggle(Request $request, FacilityLocation $facility): RedirectResponse
    {
        $facility->update(['is_active' => ! $facility->is_active]);

        $this->audit->record('facility.toggled', 'facilities', [
            'actor' => $request->user(), 'entity_type' => 'facility_location', 'entity_id' => $facility->id,
            'after' => ['name' => $facility->name, 'is_active' => $facility->is_active],
        ]);

        return redirect()->route('facilities.index')->with('success', __('Status lokasi diperbarui.'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(array_keys(FacilityLocation::typeLabels()))],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'address' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'name.required' => __('Nama lokasi wajib diisi.'),
            'type.required' => __('Jenis lokasi wajib dipilih.'),
            'latitude.required' => __('Lintang wajib diisi.'),
            'latitude.numeric' => __('Lintang harus berupa angka.'),
            'latitude.between' => __('Lintang harus antara -90 dan 90.'),
            'longitude.required' => __('Bujur wajib diisi.'),
            'longitude.numeric' => __('Bujur harus berupa angka.'),
            'longitude.between' => __('Bujur harus antara -180 dan 180.'),
        ]);

        $clean = fn ($v) => ($v = trim((string) $v)) === '' ? null : $v;

        return [
            'name' => trim($data['name']), 'type' => $data['type'],
            'latitude' => round((float) $data['latitude'], 7), 'longitude' => round((float) $data['longitude'], 7),
            'address' => $clean($data['address'] ?? null), 'description' => $clean($data['description'] ?? null),
        ];
    }

    /** @return array<string, mixed> */
    private function snapshot(FacilityLocation $f): array
    {
        return ['name' => $f->name, 'type' => $f->type, 'latitude' => $f->latitude, 'longitude' => $f->longitude, 'address' => $f->address, 'is_active' => $f->is_active];
    }
}
