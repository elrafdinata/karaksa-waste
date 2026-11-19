<?php

namespace App\Modules\Catfish\Http\Controllers;

use App\Modules\Catfish\Models\FishHarvest;
use App\Modules\Catfish\Models\FishMortality;
use App\Modules\Catfish\Models\FishObservation;
use App\Modules\Catfish\Models\FishPond;
use App\Modules\Catfish\Models\FishPopulationMovement;
use App\Modules\Catfish\Models\FishStocking;
use App\Modules\Catfish\Services\CatfishManager;
use App\Modules\Catfish\Services\PondManager;
use App\Modules\Catfish\Services\PopulationLedger;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\OrganicMaggot\Models\MaggotStockOut;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PondController
{
    public function __construct(
        private PondManager $ponds,
        private CatfishManager $catfish,
        private PopulationLedger $population,
    ) {
    }

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->query('status');

        $ponds = FishPond::query()
            ->with('location')
            ->addSelect([
                'population' => FishPopulationMovement::select('balance_after')
                    ->whereColumn('pond_id', 'fish_ponds.id')
                    ->orderByDesc('id')
                    ->limit(1),
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($w) use ($search) {
                    $w->where('pond_code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, ['active', 'inactive'], true), fn ($query) => $query->where('status', $status))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('catfish.ponds', [
            'ponds' => $ponds,
            'search' => $search,
            'status' => is_string($status) ? $status : null,
        ]);
    }

    public function create(): View
    {
        return view('catfish.pond_form', ['pond' => null, 'locations' => $this->locations()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $pond = $this->ponds->create($request->user(), $request->validate($this->pondRules(), $this->pondMessages()));

        return redirect()->route('catfish.ponds.show', $pond)->with(
            'success',
            __('Kolam :code dibuat.', ['code' => $pond->pond_code])
        );
    }

    public function edit(FishPond $pond): View
    {
        return view('catfish.pond_form', ['pond' => $pond, 'locations' => $this->locations()]);
    }

    public function update(Request $request, FishPond $pond): RedirectResponse
    {
        $data = $request->validate($this->pondRules() + ['status' => ['required', 'in:active,inactive']], $this->pondMessages());

        $this->ponds->update($request->user(), $pond, $data);

        return redirect()->route('catfish.ponds.show', $pond)->with(
            'success',
            __('Kolam :code diperbarui.', ['code' => $pond->pond_code])
        );
    }

    public function show(FishPond $pond): View
    {
        $pond->load(['location', 'creator']);

        return view('catfish.pond_show', [
            'pond' => $pond,
            'population' => $this->population->population($pond),
            'isEstimate' => $this->population->isEstimate($pond),
            'stockings' => FishStocking::with('operator')->where('pond_id', $pond->id)->orderByDesc('id')->get(),
            'observations' => FishObservation::with('operator')->where('pond_id', $pond->id)->orderByDesc('id')->limit(20)->get(),
            'mortalities' => FishMortality::with('operator')->where('pond_id', $pond->id)->orderByDesc('id')->get(),
            'feeds' => MaggotStockOut::with(['batch', 'product'])->where('pond_id', $pond->id)->where('kind', 'feed_usage')->orderByDesc('id')->limit(20)->get(),
            'harvests' => FishHarvest::with('operator')->where('pond_id', $pond->id)->orderByDesc('id')->get(),
            'movements' => FishPopulationMovement::with('actor')->where('pond_id', $pond->id)->orderByDesc('id')->limit(30)->get(),
            'keys' => [
                'stock' => (string) Str::uuid(),
                'mortality' => (string) Str::uuid(),
                'harvest' => (string) Str::uuid(),
            ],
        ]);
    }

    public function stock(Request $request, FishPond $pond): RedirectResponse
    {
        $data = $request->validate([
            'stocked_on' => ['required', 'date', 'before_or_equal:today'],
            'seed_source' => ['nullable', 'string', 'max:150'],
            'initial_count' => ['required', 'integer', 'min:1', 'max:100000000'],
            'avg_weight_g' => ['nullable', 'numeric', 'min:0.01', 'max:999999'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ], $this->recordMessages());

        $data['is_estimate'] = $request->boolean('is_estimate');
        $stocking = $this->catfish->stock($request->user(), $pond, $data, $data['idempotency_key']);

        return $this->back($pond, __('Tebar :code dicatat. Populasi bertambah.', ['code' => $stocking->stocking_code]));
    }

    public function observe(Request $request, FishPond $pond): RedirectResponse
    {
        $data = $request->validate([
            'observed_on' => ['required', 'date', 'before_or_equal:today'],
            'estimated_population' => ['required', 'integer', 'min:0', 'max:100000000'],
            'avg_weight_g' => ['nullable', 'numeric', 'min:0.01', 'max:999999'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], $this->recordMessages());

        $observation = $this->catfish->observe($request->user(), $pond, $data);

        return $this->back($pond, __('Observasi :code dicatat.', ['code' => $observation->observation_code]));
    }

    public function mortality(Request $request, FishPond $pond): RedirectResponse
    {
        $data = $request->validate([
            'occurred_on' => ['required', 'date', 'before_or_equal:today'],
            'dead_count' => ['required', 'integer', 'min:1', 'max:100000000'],
            'reason' => ['required', 'string', 'max:500'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ], $this->recordMessages());

        $data['is_estimate'] = $request->boolean('is_estimate');
        $mortality = $this->catfish->mortality($request->user(), $pond, $data, $data['idempotency_key']);

        return $this->back($pond, __('Kematian :code dicatat. Populasi berkurang.', ['code' => $mortality->mortality_code]));
    }

    public function harvest(Request $request, FishPond $pond): RedirectResponse
    {
        $data = $request->validate([
            'harvested_on' => ['required', 'date', 'before_or_equal:today'],
            'harvest_count' => ['required', 'integer', 'min:1', 'max:100000000'],
            'weight_kg' => ['required', 'numeric', 'min:0.001', 'max:999999999.999'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ], $this->recordMessages());

        $data['is_estimate'] = $request->boolean('is_estimate');
        $harvest = $this->catfish->harvest($request->user(), $pond, $data, $data['idempotency_key']);

        return $this->back($pond, __('Panen :code dicatat. Populasi berkurang.', ['code' => $harvest->harvest_code]));
    }

    public function reverseStocking(Request $request, FishPond $pond, FishStocking $stocking): RedirectResponse
    {
        abort_unless($stocking->pond_id === $pond->id, 404);
        $this->catfish->reverseStocking($request->user(), $stocking, $this->reason($request));

        return $this->back($pond, __('Tebar :code di-reversal.', ['code' => $stocking->stocking_code]));
    }

    public function reverseMortality(Request $request, FishPond $pond, FishMortality $mortality): RedirectResponse
    {
        abort_unless($mortality->pond_id === $pond->id, 404);
        $this->catfish->reverseMortality($request->user(), $mortality, $this->reason($request));

        return $this->back($pond, __('Kematian :code di-reversal.', ['code' => $mortality->mortality_code]));
    }

    public function reverseHarvest(Request $request, FishPond $pond, FishHarvest $harvest): RedirectResponse
    {
        abort_unless($harvest->pond_id === $pond->id, 404);
        $this->catfish->reverseHarvest($request->user(), $harvest, $this->reason($request));

        return $this->back($pond, __('Panen :code di-reversal.', ['code' => $harvest->harvest_code]));
    }

    private function locations()
    {
        return StockLocation::where('is_active', true)->orderBy('name')->get();
    }

    private function back(FishPond $pond, string $message): RedirectResponse
    {
        return redirect()->route('catfish.ponds.show', $pond)->with('success', $message);
    }

    private function reason(Request $request): string
    {
        return $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => __('Alasan wajib diisi.'),
        ])['reason'];
    }

    /** @return array<string, mixed> */
    private function pondRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'capacity_count' => ['nullable', 'integer', 'min:1', 'max:100000000'],
            'location_id' => ['nullable', 'integer', Rule::exists('stock_locations', 'id')->where('is_active', true)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    private function pondMessages(): array
    {
        return [
            'name.required' => __('Nama kolam wajib diisi.'),
            'capacity_count.integer' => __('Kapasitas harus bilangan bulat.'),
            'capacity_count.min' => __('Kapasitas harus lebih dari nol.'),
            'location_id.exists' => __('Lokasi tidak valid.'),
        ];
    }

    /** @return array<string, string> */
    private function recordMessages(): array
    {
        return [
            'stocked_on.required' => __('Tanggal wajib diisi.'),
            'observed_on.required' => __('Tanggal wajib diisi.'),
            'occurred_on.required' => __('Tanggal wajib diisi.'),
            'harvested_on.required' => __('Tanggal wajib diisi.'),
            'stocked_on.before_or_equal' => __('Tanggal tidak boleh di masa depan.'),
            'observed_on.before_or_equal' => __('Tanggal tidak boleh di masa depan.'),
            'occurred_on.before_or_equal' => __('Tanggal tidak boleh di masa depan.'),
            'harvested_on.before_or_equal' => __('Tanggal tidak boleh di masa depan.'),
            'initial_count.required' => __('Jumlah ekor wajib diisi.'),
            'initial_count.min' => __('Jumlah ekor harus lebih dari nol.'),
            'dead_count.required' => __('Jumlah ekor wajib diisi.'),
            'dead_count.min' => __('Jumlah ekor harus lebih dari nol.'),
            'harvest_count.required' => __('Jumlah ekor wajib diisi.'),
            'harvest_count.min' => __('Jumlah ekor harus lebih dari nol.'),
            'estimated_population.required' => __('Estimasi populasi wajib diisi.'),
            'reason.required' => __('Alasan wajib diisi.'),
            'weight_kg.required' => __('Berat panen wajib diisi.'),
            'weight_kg.min' => __('Berat panen harus lebih dari nol.'),
            'idempotency_key.required' => __('Formulir tidak valid. Muat ulang halaman lalu coba lagi.'),
        ];
    }
}
