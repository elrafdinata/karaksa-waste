<?php

namespace App\Modules\OrganicMaggot\Http\Controllers;

use App\Modules\Customer\Models\Customer;
use App\Modules\OrganicMaggot\Models\MaggotBatch;
use App\Modules\OrganicMaggot\Models\MaggotLedgerEntry;
use App\Modules\OrganicMaggot\Models\MaggotProduct;
use App\Modules\OrganicMaggot\Models\MaggotRedemption;
use App\Modules\OrganicMaggot\Services\MaggotStock;
use App\Modules\OrganicMaggot\Services\RedemptionManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RedemptionController
{
    public function __construct(
        private RedemptionManager $manager,
        private MaggotStock $stock,
    ) {
    }

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->query('status');

        $redemptions = MaggotRedemption::query()
            ->with(['customer', 'batch', 'product', 'operator'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($w) use ($search) {
                    $w->where('redemption_code', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($c) use ($search) {
                            $c->where('name', 'like', "%{$search}%")->orWhere('member_code', 'like', "%{$search}%");
                        });
                });
            })
            ->when(in_array($status, ['recorded', 'reversed'], true), fn ($query) => $query->where('status', $status))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('maggot.redemptions', [
            'redemptions' => $redemptions,
            'search' => $search,
            'status' => is_string($status) ? $status : null,
        ]);
    }

    public function create(): View
    {
        $minimum = RedemptionManager::MINIMUM_GRAMS;

        $customers = Customer::query()
            ->addSelect([
                'maggot_balance' => MaggotLedgerEntry::select('balance_after')
                    ->whereColumn('customer_id', 'customers.id')
                    ->orderByDesc('id')
                    ->limit(1),
            ])
            ->where('status', 'active')
            ->orderBy('name')
            ->get()
            ->filter(fn (Customer $customer) => (float) $customer->maggot_balance >= $minimum)
            ->values();

        return view('maggot.redemption_create', [
            'customers' => $customers,
            'stockOptions' => $this->stockOptions(),
            'idempotencyKey' => (string) Str::uuid(),
            'minimum' => $minimum,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')->where('status', 'active')],
            'source' => ['required', 'regex:/^\d+-\d+$/'],
            'grams' => ['required', 'integer', 'min:'.RedemptionManager::MINIMUM_GRAMS, 'max:100000000'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ], [
            'customer_id.required' => __('Pilih nasabah.'),
            'customer_id.exists' => __('Nasabah tidak valid atau tidak aktif.'),
            'source.required' => __('Pilih sumber stok.'),
            'source.regex' => __('Sumber stok tidak valid.'),
            'grams.required' => __('Jumlah gram wajib diisi.'),
            'grams.integer' => __('Jumlah gram harus bilangan bulat.'),
            'grams.min' => __('Penebusan minimum :min gram.', ['min' => RedemptionManager::MINIMUM_GRAMS]),
            'grams.max' => __('Jumlah gram terlalu besar.'),
            'idempotency_key.required' => __('Formulir tidak valid. Muat ulang halaman lalu coba lagi.'),
        ]);

        [$batchId, $productId] = array_map('intval', explode('-', $data['source']));

        $redemption = $this->manager->redeem(
            $request->user(),
            Customer::findOrFail($data['customer_id']),
            MaggotBatch::findOrFail($batchId),
            MaggotProduct::findOrFail($productId),
            (int) $data['grams'],
            $data['idempotency_key'],
        );

        return redirect()->route('maggot.redemptions.index')->with(
            'success',
            __('Penebusan :code dicatat. Kredit nasabah dan stok batch berkurang.', ['code' => $redemption->redemption_code])
        );
    }

    public function reverse(Request $request, MaggotRedemption $redemption): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => __('Alasan wajib diisi.'),
        ]);

        $this->manager->reverse($request->user(), $redemption, $data['reason']);

        return redirect()->route('maggot.redemptions.index')->with(
            'success',
            __('Penebusan :code di-reversal. Kredit dan stok dikembalikan.', ['code' => $redemption->redemption_code])
        );
    }

    private function stockOptions()
    {
        return $this->stock->currentStock()
            ->filter(fn ($m) => (float) $m->balance_after > 0)
            ->sortBy(fn ($m) => $m->batch->batch_code)
            ->values();
    }
}
