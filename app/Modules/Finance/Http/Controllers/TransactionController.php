<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Finance\Models\CashAccount;
use App\Modules\Finance\Models\CashTransaction;
use App\Modules\Finance\Models\FinanceCategory;
use App\Modules\Finance\Services\CashLinker;
use App\Modules\Finance\Services\CashTransactionManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransactionController
{
    public function __construct(
        private CashTransactionManager $manager,
        private CashLinker $linker,
    ) {
    }

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->query('status');
        $direction = $request->query('direction');

        $transactions = CashTransaction::query()
            ->with(['account', 'category', 'creator'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($w) use ($search) {
                    $w->where('transaction_code', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('counterparty', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, ['pending', 'posted', 'rejected', 'cancelled', 'reversed'], true), fn ($q) => $q->where('status', $status))
            ->when(in_array($direction, ['in', 'out'], true), fn ($q) => $q->where('direction', $direction))
            ->orderByRaw("FIELD(status, 'pending', 'posted', 'reversed', 'rejected', 'cancelled')")
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('finance.transactions', [
            'transactions' => $transactions,
            'search' => $search,
            'status' => is_string($status) ? $status : null,
            'direction' => is_string($direction) ? $direction : null,
        ]);
    }

    public function create(): View
    {
        return view('finance.transaction_create', [
            'accounts' => CashAccount::where('is_active', true)->orderBy('id')->get(),
            'categories' => FinanceCategory::where('is_active', true)->where('is_system', false)->orderBy('direction')->orderBy('name')->get(),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'cash_account_id' => ['required', 'integer', Rule::exists('cash_accounts', 'id')],
            'category_id' => ['required', 'integer', Rule::exists('finance_categories', 'id')],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999999'],
            'occurred_on' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['required', 'string', 'max:255'],
            'counterparty' => ['nullable', 'string', 'max:150'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ], [
            'cash_account_id.required' => __('Pilih rekening kas.'),
            'category_id.required' => __('Pilih kategori.'),
            'amount.required' => __('Nominal wajib diisi.'),
            'amount.numeric' => __('Nominal harus berupa angka.'),
            'amount.min' => __('Nominal harus lebih dari nol.'),
            'amount.max' => __('Nominal terlalu besar.'),
            'occurred_on.required' => __('Tanggal transaksi wajib diisi.'),
            'occurred_on.date' => __('Tanggal transaksi tidak valid.'),
            'occurred_on.before_or_equal' => __('Tanggal transaksi tidak boleh di masa depan.'),
            'description.required' => __('Keterangan wajib diisi.'),
            'idempotency_key.required' => __('Formulir tidak valid. Muat ulang halaman lalu coba lagi.'),
        ]);

        $transaction = $this->manager->request($request->user(), $data, $data['idempotency_key']);

        return redirect()->route('finance.transactions.index')->with(
            'success',
            __('Transaksi :code diajukan dan menunggu persetujuan orang lain. Kas belum berubah.', ['code' => $transaction->transaction_code])
        );
    }

    public function approve(Request $request, CashTransaction $transaction): RedirectResponse
    {
        $this->manager->approve($request->user(), $transaction);

        return redirect()->route('finance.transactions.index')->with(
            'success',
            __('Transaksi :code disetujui dan masuk ke buku kas.', ['code' => $transaction->transaction_code])
        );
    }

    public function reject(Request $request, CashTransaction $transaction): RedirectResponse
    {
        $this->manager->reject($request->user(), $transaction, $this->reason($request));

        return redirect()->route('finance.transactions.index')->with('success', __('Transaksi :code ditolak.', ['code' => $transaction->transaction_code]));
    }

    public function cancel(Request $request, CashTransaction $transaction): RedirectResponse
    {
        $this->manager->cancel($request->user(), $transaction, $this->reason($request));

        return redirect()->route('finance.transactions.index')->with('success', __('Transaksi :code dibatalkan.', ['code' => $transaction->transaction_code]));
    }

    public function reverse(Request $request, CashTransaction $transaction): RedirectResponse
    {
        $this->manager->reverse($request->user(), $transaction, $this->reason($request));

        return redirect()->route('finance.transactions.index')->with('success', __('Transaksi :code di-reversal. Buku kas dikoreksi.', ['code' => $transaction->transaction_code]));
    }

    public function unrecorded(): View
    {
        return view('finance.unrecorded', [
            'items' => $this->linker->unrecorded(),
        ]);
    }

    public function record(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'source_type' => ['required', Rule::in(array_keys(CashLinker::MODELS))],
            'source_id' => ['required', 'integer', 'min:1'],
        ], [
            'source_type.required' => __('Jenis sumber tidak valid.'),
            'source_type.in' => __('Jenis sumber tidak valid.'),
            'source_id.required' => __('Sumber tidak valid.'),
        ]);

        $transaction = $this->linker->record($request->user(), $data['source_type'], (int) $data['source_id']);

        return redirect()->route('finance.unrecorded')->with('success', __('Dicatat ke kas sebagai :code.', ['code' => $transaction->transaction_code]));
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
