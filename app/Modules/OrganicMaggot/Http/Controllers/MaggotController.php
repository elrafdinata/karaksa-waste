<?php

namespace App\Modules\OrganicMaggot\Http\Controllers;

use App\Modules\Customer\Models\Customer;
use App\Modules\OrganicMaggot\Models\MaggotLedgerEntry;
use App\Modules\OrganicMaggot\Models\OrganicIntake;
use App\Modules\OrganicMaggot\Services\MaggotLedger;
use App\Modules\OrganicMaggot\Services\OrganicIntakeManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaggotController
{
    public function __construct(
        private OrganicIntakeManager $organic,
        private MaggotLedger $ledger,
    ) {
    }

    public function intakes(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->query('status');

        $intakes = OrganicIntake::query()
            ->with(['customer', 'item.category', 'item.intake'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($w) use ($search) {
                    $w->where('organic_code', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($c) use ($search) {
                            $c->where('name', 'like', "%{$search}%")
                                ->orWhere('member_code', 'like', "%{$search}%");
                        })
                        ->orWhereHas('item.intake', function ($i) use ($search) {
                            $i->where('intake_code', 'like', "%{$search}%")->orWhere('source_name', 'like', "%{$search}%");
                        });
                });
            })
            ->when(in_array($status, ['pending', 'confirmed', 'rejected', 'cancelled', 'reversed'], true), fn ($query) => $query->where('status', $status))
            ->orderByRaw("FIELD(status, 'pending', 'confirmed', 'reversed', 'rejected', 'cancelled')")
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        // Tandai intake nasabah yang belum bisa dikonfirmasi karena aturan konversi belum ada.
        foreach ($intakes as $row) {
            $row->rule_missing = $row->status === 'pending'
                && $row->customer_id
                && ! $this->organic->ruleFor((int) $row->item->waste_category_id, $row->item->intake->received_at->toDateString());
        }

        return view('maggot.intakes', [
            'intakes' => $intakes,
            'search' => $search,
            'status' => is_string($status) ? $status : null,
        ]);
    }

    public function confirm(Request $request, OrganicIntake $organic): RedirectResponse
    {
        $data = $request->validate([
            'accepted_weight' => ['required', 'numeric', 'min:0.001', 'max:9999999.999'],
        ], [
            'accepted_weight.required' => __('Berat diterima wajib diisi.'),
            'accepted_weight.numeric' => __('Berat diterima harus berupa angka.'),
            'accepted_weight.min' => __('Berat diterima harus lebih dari nol.'),
            'accepted_weight.max' => __('Berat terlalu besar.'),
        ]);

        $this->organic->confirm($request->user(), $organic, $data['accepted_weight']);

        return redirect()->route('maggot.intakes.index')->with(
            'success',
            __('Intake organik :code dikonfirmasi.', ['code' => $organic->organic_code])
        );
    }

    public function reject(Request $request, OrganicIntake $organic): RedirectResponse
    {
        $this->organic->reject($request->user(), $organic, $this->reason($request));

        return redirect()->route('maggot.intakes.index')->with(
            'success',
            __('Intake organik :code ditolak.', ['code' => $organic->organic_code])
        );
    }

    public function reverse(Request $request, OrganicIntake $organic): RedirectResponse
    {
        $this->organic->reverse($request->user(), $organic, $this->reason($request));

        return redirect()->route('maggot.intakes.index')->with(
            'success',
            __('Intake organik :code di-reversal. Kredit nasabah berkurang.', ['code' => $organic->organic_code])
        );
    }

    public function balances(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();

        $customers = Customer::query()
            ->addSelect([
                'maggot_balance' => MaggotLedgerEntry::select('balance_after')
                    ->whereColumn('customer_id', 'customers.id')
                    ->orderByDesc('id')
                    ->limit(1),
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($w) use ($search) {
                    $w->where('name', 'like', "%{$search}%")->orWhere('member_code', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('maggot.balances', ['customers' => $customers, 'search' => $search]);
    }

    public function ledger(Customer $customer): View
    {
        $entries = MaggotLedgerEntry::query()
            ->with('actor')
            ->where('customer_id', $customer->id)
            ->orderByDesc('id')
            ->paginate(20);

        $codes = OrganicIntake::whereIn(
            'id',
            $entries->getCollection()->where('reference_type', 'organic_intake')->pluck('reference_id')
        )->pluck('organic_code', 'id');

        return view('maggot.ledger', [
            'customer' => $customer->load('category'),
            'entries' => $entries,
            'balance' => $this->ledger->balance($customer),
            'codes' => $codes,
            'pendingCount' => OrganicIntake::where('customer_id', $customer->id)->where('status', 'pending')->count(),
        ]);
    }

    private function reason(Request $request): string
    {
        return $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => __('Alasan wajib diisi.'),
        ])['reason'];
    }
}
