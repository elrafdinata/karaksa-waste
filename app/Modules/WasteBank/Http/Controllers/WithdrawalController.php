<?php

namespace App\Modules\WasteBank\Http\Controllers;

use App\Modules\Customer\Models\Customer;
use App\Modules\WasteBank\Models\BankWithdrawal;
use App\Modules\WasteBank\Services\WithdrawalManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WithdrawalController
{
    public function __construct(private WithdrawalManager $manager)
    {
    }

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->query('status');

        $withdrawals = BankWithdrawal::query()
            ->with(['customer', 'requester'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($w) use ($search) {
                    $w->where('request_code', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($c) use ($search) {
                            $c->where('name', 'like', "%{$search}%")
                                ->orWhere('member_code', 'like', "%{$search}%");
                        });
                });
            })
            ->when(in_array($status, ['pending', 'approved', 'rejected', 'paid', 'cancelled'], true), fn ($query) => $query->where('status', $status))
            ->orderByRaw("FIELD(status, 'pending', 'approved', 'paid', 'rejected', 'cancelled')")
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('bank.withdrawals', [
            'withdrawals' => $withdrawals,
            'search' => $search,
            'status' => is_string($status) ? $status : null,
        ]);
    }

    public function create(): View
    {
        $minimumCents = WithdrawalManager::MINIMUM * 100;

        $customers = Customer::where('status', 'active')
            ->orderBy('name')
            ->get()
            ->map(function (Customer $customer) {
                $customer->available_amount = $this->manager->available($customer);

                return $customer;
            })
            ->filter(fn (Customer $customer) => (int) round(((float) $customer->available_amount) * 100) >= $minimumCents)
            ->values();

        return view('bank.withdrawal_create', [
            'customers' => $customers,
            'idempotencyKey' => (string) Str::uuid(),
            'minimum' => WithdrawalManager::MINIMUM,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $minimumText = number_format(WithdrawalManager::MINIMUM, 0, ',', '.');

        $data = $request->validate([
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')->where('status', 'active')],
            'amount' => ['required', 'numeric', 'min:'.WithdrawalManager::MINIMUM, 'max:9999999999999'],
            'idempotency_key' => ['required', 'string', 'max:64'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'customer_id.required' => __('Pilih nasabah.'),
            'customer_id.exists' => __('Nasabah tidak valid atau tidak aktif.'),
            'amount.required' => __('Jumlah penarikan wajib diisi.'),
            'amount.numeric' => __('Jumlah penarikan harus berupa angka.'),
            'amount.min' => __('Penarikan minimum Rp :min.', ['min' => $minimumText]),
            'amount.max' => __('Jumlah penarikan terlalu besar.'),
            'idempotency_key.required' => __('Formulir tidak valid. Muat ulang halaman lalu coba lagi.'),
        ]);

        $withdrawal = $this->manager->request(
            $request->user(),
            Customer::findOrFail($data['customer_id']),
            $data['amount'],
            $data['idempotency_key'],
            $data['note'] ?? null,
        );

        return redirect()->route('bank.withdrawals.show', $withdrawal)->with(
            'success',
            __('Permintaan penarikan :code dicatat. Saldo belum berkurang sampai dibayar.', ['code' => $withdrawal->request_code])
        );
    }

    public function show(BankWithdrawal $withdrawal): View
    {
        $withdrawal->load(['customer', 'requester', 'reviewer', 'payout.payer']);

        return view('bank.withdrawal_show', ['withdrawal' => $withdrawal]);
    }

    public function approve(Request $request, BankWithdrawal $withdrawal): RedirectResponse
    {
        $this->manager->approve($request->user(), $withdrawal);

        return $this->back($withdrawal, __('Permintaan :code disetujui.', ['code' => $withdrawal->request_code]));
    }

    public function reject(Request $request, BankWithdrawal $withdrawal): RedirectResponse
    {
        $this->manager->reject($request->user(), $withdrawal, $this->reason($request));

        return $this->back($withdrawal, __('Permintaan :code ditolak.', ['code' => $withdrawal->request_code]));
    }

    public function cancel(Request $request, BankWithdrawal $withdrawal): RedirectResponse
    {
        $this->manager->cancel($request->user(), $withdrawal, $this->reason($request));

        return $this->back($withdrawal, __('Permintaan :code dibatalkan.', ['code' => $withdrawal->request_code]));
    }

    public function pay(Request $request, BankWithdrawal $withdrawal): RedirectResponse
    {
        $data = $request->validate([
            'payment_reference' => ['required', 'string', 'max:100'],
        ], [
            'payment_reference.required' => __('Referensi pembayaran wajib diisi.'),
        ]);

        $this->manager->pay($request->user(), $withdrawal, $data['payment_reference']);

        return $this->back($withdrawal, __('Permintaan :code dibayar. Saldo nasabah berkurang.', ['code' => $withdrawal->request_code]));
    }

    private function reason(Request $request): string
    {
        return $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => __('Alasan wajib diisi.'),
        ])['reason'];
    }

    private function back(BankWithdrawal $withdrawal, string $message): RedirectResponse
    {
        return redirect()->route('bank.withdrawals.show', $withdrawal)->with('success', $message);
    }
}
