<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Finance\Models\Budget;
use App\Modules\Finance\Models\CashTransaction;
use App\Modules\Finance\Models\FundAllocation;
use App\Modules\Finance\Models\FundSource;
use App\Modules\Finance\Models\FundTransfer;
use App\Modules\Finance\Models\FundUsage;
use App\Modules\Finance\Services\FundManager;
use App\Modules\Partnership\Models\PartnerSupport;
use App\Modules\Partnership\Models\Partnership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FundController
{
    public function __construct(private FundManager $manager)
    {
    }

    public function index(Request $request): View
    {
        $year = (int) $request->query('year', now()->year);
        $sources = FundSource::with('support.partnership.partner')->orderByDesc('id')->get()->each(function ($s) {
            $s->setAttribute('allocated', $this->manager->money($this->manager->allocatedCents($s)));
            $s->setAttribute('unallocated', $this->manager->money($this->manager->unallocatedCents($s)));
        });

        // Anggaran dibandingkan dengan alokasi aktif per modul (semua tahun sumber dana, informasi saja).
        $allocatedByModule = FundAllocation::where('status', 'active')
            ->whereHas('source', fn ($q) => $q->where('status', 'active')->whereYear('received_on', $year))
            ->selectRaw('module, SUM(amount) AS total')->groupBy('module')->pluck('total', 'module');

        $budgets = Budget::where('year', $year)->pluck('amount', 'module');

        return view('finance.funds', [
            'sources' => $sources,
            'year' => $year,
            'budgets' => $budgets,
            'allocatedByModule' => $allocatedByModule,
            'modules' => Partnership::modules(),
        ]);
    }

    public function create(): View
    {
        $taken = FundSource::where('status', 'active')->pluck('partner_support_id');

        $supports = PartnerSupport::with('partnership.partner')
            ->where('kind', 'money')->where('status', 'recorded')->whereNotNull('cash_transaction_id')
            ->whereNotIn('id', $taken)
            ->orderByDesc('id')->get();

        return view('finance.fund_create', ['supports' => $supports]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'partner_support_id' => ['required', 'integer', Rule::exists('partner_supports', 'id')],
            'name' => ['required', 'string', 'max:150'],
            'restricted' => ['required', Rule::in(['1', '0'])],
            'transfer_allowed' => ['nullable', Rule::in(['1', '0'])],
            'restriction_terms' => ['nullable', 'string', 'max:2000'],
            'agreement_number' => ['nullable', 'string', 'max:100'],
        ], [
            'partner_support_id.required' => __('Pilih dukungan uang.'),
            'name.required' => __('Nama sumber dana wajib diisi.'),
            'restricted.required' => __('Pilih jenis dana.'),
        ]);

        $source = $this->manager->createSource($request->user(), PartnerSupport::findOrFail($data['partner_support_id']), [
            'name' => $data['name'],
            'restricted' => $data['restricted'] === '1',
            'transfer_allowed' => ($data['transfer_allowed'] ?? '0') === '1',
            'restriction_terms' => $data['restriction_terms'] ?? null,
            'agreement_number' => $data['agreement_number'] ?? null,
        ]);

        return redirect()->route('finance.funds.show', $source)->with('success', __('Sumber dana :code dibuat.', ['code' => $source->source_code]));
    }

    public function show(FundSource $source): View
    {
        $allocations = FundAllocation::where('fund_source_id', $source->id)->orderBy('id')->get()->each(function ($a) {
            $a->setAttribute('remaining', $this->manager->money($this->manager->remainingCents($a)));
            $a->setAttribute('used', $this->manager->money($this->manager->usedCents($a)));
            $a->setAttribute('available', $this->manager->money($this->manager->availableForTransferCents($a)));
        });

        $usedTx = FundUsage::where('status', 'recorded')->pluck('cash_transaction_id');

        return view('finance.fund_show', [
            'source' => $source->load('support.partnership.partner'),
            'allocations' => $allocations,
            'usages' => FundUsage::with(['allocation', 'transaction'])->whereIn('allocation_id', $allocations->pluck('id'))->orderByDesc('id')->get(),
            'transfers' => FundTransfer::with(['from', 'to', 'requester'])->where('fund_source_id', $source->id)->orderByDesc('id')->get(),
            'allocated' => $this->manager->money($this->manager->allocatedCents($source)),
            'unallocated' => $this->manager->money($this->manager->unallocatedCents($source)),
            'eligible' => CashTransaction::where('direction', 'out')->where('status', 'posted')->where(fn ($w) => $w->whereNull('source_type')->orWhere('source_type', 'purchase'))
                ->whereNotIn('id', $usedTx)->orderByDesc('id')->limit(100)->get(),
            'modules' => Partnership::modules(),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function cancel(Request $request, FundSource $source): RedirectResponse
    {
        $this->manager->cancelSource($request->user(), $source, $this->reason($request));

        return redirect()->route('finance.funds.index')->with('success', __('Sumber dana :code dibatalkan.', ['code' => $source->source_code]));
    }

    public function allocate(Request $request, FundSource $source): RedirectResponse
    {
        $data = $request->validate([
            'module' => ['required', Rule::in(array_keys(Partnership::modules()))],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999999'],
            'purpose' => ['nullable', 'string', 'max:255'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ], [
            'module.required' => __('Pilih modul tujuan.'),
            'module.in' => __('Modul tujuan tidak valid.'),
            'amount.required' => __('Nominal wajib diisi.'),
            'amount.numeric' => __('Nominal harus berupa angka.'),
            'amount.min' => __('Nominal harus lebih dari nol.'),
            'amount.max' => __('Nominal terlalu besar.'),
            'idempotency_key.required' => __('Formulir tidak valid. Muat ulang halaman lalu coba lagi.'),
        ]);

        $allocation = $this->manager->allocate($request->user(), $source, $data['module'], $data['amount'], $data['purpose'] ?? null, $data['idempotency_key']);

        return redirect()->route('finance.funds.show', $source)->with('success', __('Alokasi :code dibuat.', ['code' => $allocation->allocation_code]));
    }

    public function cancelAllocation(Request $request, FundAllocation $allocation): RedirectResponse
    {
        $this->manager->cancelAllocation($request->user(), $allocation, $this->reason($request));

        return redirect()->route('finance.funds.show', $allocation->fund_source_id)->with('success', __('Alokasi :code dibatalkan.', ['code' => $allocation->allocation_code]));
    }

    public function useFund(Request $request, FundAllocation $allocation): RedirectResponse
    {
        $data = $request->validate([
            'cash_transaction_id' => ['required', 'integer', Rule::exists('cash_transactions', 'id')],
            'purpose' => ['nullable', 'string', 'max:255'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ], [
            'cash_transaction_id.required' => __('Pilih pengeluaran kas.'),
            'idempotency_key.required' => __('Formulir tidak valid. Muat ulang halaman lalu coba lagi.'),
        ]);

        $usage = $this->manager->recordUsage($request->user(), $allocation, CashTransaction::findOrFail($data['cash_transaction_id']), $data['purpose'] ?? null, $data['idempotency_key']);

        return redirect()->route('finance.funds.show', $allocation->fund_source_id)->with('success', __('Penggunaan :code dicatat.', ['code' => $usage->usage_code]));
    }

    public function reverseUsage(Request $request, FundUsage $usage): RedirectResponse
    {
        $this->manager->reverseUsage($request->user(), $usage, $this->reason($request));

        return redirect()->route('finance.funds.show', $usage->allocation->fund_source_id)->with('success', __('Penggunaan :code dibatalkan.', ['code' => $usage->usage_code]));
    }

    public function requestTransfer(Request $request, FundSource $source): RedirectResponse
    {
        $data = $request->validate([
            'from_allocation_id' => ['required', 'integer', Rule::exists('fund_allocations', 'id')],
            'to_allocation_id' => ['required', 'integer', Rule::exists('fund_allocations', 'id')],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999999'],
            'agreement_number' => ['nullable', 'string', 'max:100'],
            'reason' => ['required', 'string', 'max:1000'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ], [
            'from_allocation_id.required' => __('Pilih alokasi asal.'),
            'to_allocation_id.required' => __('Pilih alokasi tujuan.'),
            'amount.required' => __('Nominal wajib diisi.'),
            'amount.numeric' => __('Nominal harus berupa angka.'),
            'amount.min' => __('Nominal harus lebih dari nol.'),
            'amount.max' => __('Nominal terlalu besar.'),
            'reason.required' => __('Alasan wajib diisi.'),
            'idempotency_key.required' => __('Formulir tidak valid. Muat ulang halaman lalu coba lagi.'),
        ]);

        $from = FundAllocation::findOrFail($data['from_allocation_id']);
        $to = FundAllocation::findOrFail($data['to_allocation_id']);

        // Alokasi harus milik sumber dana pada URL.
        if ((int) $from->fund_source_id !== (int) $source->id || (int) $to->fund_source_id !== (int) $source->id) {
            abort(404);
        }

        $transfer = $this->manager->requestTransfer($request->user(), $from, $to, $data['amount'], $data['agreement_number'] ?? null, $data['reason'], $data['idempotency_key']);

        return redirect()->route('finance.funds.show', $source)->with('success', __('Mutasi :code diajukan dan menunggu persetujuan orang lain.', ['code' => $transfer->transfer_code]));
    }

    public function approveTransfer(Request $request, FundTransfer $transfer): RedirectResponse
    {
        $this->manager->approveTransfer($request->user(), $transfer);

        return redirect()->route('finance.funds.show', $transfer->fund_source_id)->with('success', __('Mutasi :code disetujui. Kas tidak berubah.', ['code' => $transfer->transfer_code]));
    }

    public function rejectTransfer(Request $request, FundTransfer $transfer): RedirectResponse
    {
        $this->manager->rejectTransfer($request->user(), $transfer, $this->reason($request));

        return redirect()->route('finance.funds.show', $transfer->fund_source_id)->with('success', __('Mutasi :code ditolak.', ['code' => $transfer->transfer_code]));
    }

    public function cancelTransfer(Request $request, FundTransfer $transfer): RedirectResponse
    {
        $this->manager->cancelTransfer($request->user(), $transfer, $this->reason($request));

        return redirect()->route('finance.funds.show', $transfer->fund_source_id)->with('success', __('Mutasi :code dibatalkan.', ['code' => $transfer->transfer_code]));
    }

    public function saveBudget(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'module' => ['required', Rule::in(array_keys(Partnership::modules()))],
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'amount' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'module.required' => __('Pilih modul tujuan.'),
            'module.in' => __('Modul tujuan tidak valid.'),
            'year.required' => __('Tahun wajib diisi.'),
            'amount.required' => __('Nominal wajib diisi.'),
            'amount.numeric' => __('Nominal harus berupa angka.'),
        ]);

        $this->manager->setBudget($request->user(), $data['module'], (int) $data['year'], $data['amount'], $data['notes'] ?? null);

        return redirect()->route('finance.funds.index', ['year' => $data['year']])->with('success', __('Anggaran disimpan.'));
    }

    private function reason(Request $request): string
    {
        return $request->validate(['reason' => ['required', 'string', 'max:500']], [
            'reason.required' => __('Alasan wajib diisi.'),
        ])['reason'];
    }
}
