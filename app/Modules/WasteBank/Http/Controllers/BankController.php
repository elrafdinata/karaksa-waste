<?php

namespace App\Modules\WasteBank\Http\Controllers;

use App\Modules\Customer\Models\Customer;
use App\Modules\WasteBank\Models\BankDeposit;
use App\Modules\WasteBank\Models\BankLedgerEntry;
use App\Modules\WasteBank\Models\BankPayout;
use App\Modules\WasteBank\Models\BankWithdrawal;
use App\Modules\WasteBank\Services\BankLedger;
use App\Modules\WasteBank\Services\DepositManager;
use App\Modules\WasteBank\Services\WithdrawalManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BankController
{
    public function __construct(
        private DepositManager $deposits,
        private BankLedger $ledger,
        private WithdrawalManager $withdrawals,
    ) {
    }

    public function deposits(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->query('status');

        $deposits = BankDeposit::query()
            ->with(['customer', 'item.category', 'item.intake'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($w) use ($search) {
                    $w->where('deposit_code', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($c) use ($search) {
                            $c->where('name', 'like', "%{$search}%")
                                ->orWhere('member_code', 'like', "%{$search}%");
                        })
                        ->orWhereHas('item.intake', fn ($i) => $i->where('intake_code', 'like', "%{$search}%"));
                });
            })
            ->when(in_array($status, ['pending', 'verified', 'cancelled', 'reversed'], true), fn ($query) => $query->where('status', $status))
            ->orderByRaw("FIELD(status, 'pending', 'verified', 'reversed', 'cancelled')")
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('bank.deposits', [
            'deposits' => $deposits,
            'search' => $search,
            'status' => is_string($status) ? $status : null,
        ]);
    }

    public function verify(Request $request, BankDeposit $deposit): RedirectResponse
    {
        $this->deposits->verify($request->user(), $deposit);

        return redirect()->route('bank.deposits.index')->with(
            'success',
            __('Setoran :code diverifikasi. Saldo nasabah bertambah.', ['code' => $deposit->deposit_code])
        );
    }

    public function reverse(Request $request, BankDeposit $deposit): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => __('Alasan reversal wajib diisi.'),
        ]);

        $this->deposits->reverse($request->user(), $deposit, $data['reason']);

        return redirect()->route('bank.deposits.index')->with(
            'success',
            __('Setoran :code di-reversal. Saldo nasabah berkurang.', ['code' => $deposit->deposit_code])
        );
    }

    public function balances(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();

        $customers = Customer::query()
            ->addSelect([
                'balance' => BankLedgerEntry::select('balance_after')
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

        return view('bank.balances', ['customers' => $customers, 'search' => $search]);
    }

    public function ledger(Customer $customer): View
    {
        $entries = BankLedgerEntry::query()
            ->with('actor')
            ->where('customer_id', $customer->id)
            ->orderByDesc('id')
            ->paginate(20);

        $depositCodes = BankDeposit::whereIn(
            'id',
            $entries->getCollection()->where('reference_type', 'bank_deposit')->pluck('reference_id')
        )->pluck('deposit_code', 'id');

        $payoutCodes = BankPayout::with('withdrawal')
            ->whereIn('id', $entries->getCollection()->where('reference_type', 'bank_payout')->pluck('reference_id'))
            ->get()
            ->mapWithKeys(fn (BankPayout $payout) => [$payout->id => $payout->withdrawal->request_code]);

        return view('bank.ledger', [
            'available' => $this->withdrawals->available($customer),
            'openWithdrawals' => BankWithdrawal::where('customer_id', $customer->id)->whereIn('status', ['pending', 'approved'])->count(),
            'payoutCodes' => $payoutCodes,
            'customer' => $customer->load('category'),
            'entries' => $entries,
            'balance' => $this->ledger->balance($customer),
            'depositCodes' => $depositCodes,
            'pendingCount' => BankDeposit::where('customer_id', $customer->id)->where('status', 'pending')->count(),
        ]);
    }
}
