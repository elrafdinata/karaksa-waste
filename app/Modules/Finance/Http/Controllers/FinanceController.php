<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Finance\Models\CashAccount;
use App\Modules\Finance\Models\CashLedgerEntry;
use App\Modules\Finance\Models\CashTransaction;
use App\Modules\Finance\Models\FinanceCategory;
use App\Modules\Finance\Services\CashLedger;
use App\Modules\Finance\Services\CashLinker;
use App\Modules\SystemAdministration\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FinanceController
{
    public function __construct(
        private CashLedger $ledger,
        private CashLinker $linker,
        private AuditLogger $audit,
    ) {
    }

    public function index(): View
    {
        $accounts = CashAccount::orderBy('id')->get()->each(fn ($a) => $a->setAttribute('balance', $this->ledger->balance($a)));

        return view('finance.index', [
            'accounts' => $accounts,
            'pendingCount' => CashTransaction::where('status', 'pending')->count(),
            'unrecordedCount' => $this->linker->unrecorded()->count(),
            'recent' => CashTransaction::with(['account', 'category'])->whereIn('status', ['posted', 'reversed'])->orderByDesc('id')->limit(8)->get(),
        ]);
    }

    public function ledger(Request $request): View
    {
        $accounts = CashAccount::orderBy('id')->get();
        $accountId = (int) $request->query('account', $accounts->first()?->id);

        $entries = CashLedgerEntry::query()
            ->with(['transaction.category', 'actor'])
            ->where('cash_account_id', $accountId)
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('finance.ledger', [
            'accounts' => $accounts,
            'accountId' => $accountId,
            'entries' => $entries,
            'balance' => $accountId ? $this->ledger->balance($accountId) : '0.00',
        ]);
    }

    public function settings(): View
    {
        return view('finance.settings', [
            'accounts' => CashAccount::orderBy('id')->get(),
            'categories' => FinanceCategory::orderBy('direction')->orderBy('name')->get(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'direction' => ['required', Rule::in(['in', 'out'])],
        ], [
            'name.required' => __('Nama kategori wajib diisi.'),
            'direction.required' => __('Pilih arah kategori.'),
            'direction.in' => __('Arah kategori tidak valid.'),
        ]);

        $code = 'KAT-'.strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));

        $category = FinanceCategory::create([
            'code' => $code,
            'name' => $data['name'],
            'direction' => $data['direction'],
            'is_system' => false,
            'is_active' => true,
        ]);

        $this->audit->record('finance_category.created', 'finance', [
            'actor' => $request->user(),
            'entity_type' => 'finance_category',
            'entity_id' => $category->id,
            'after' => ['code' => $category->code, 'name' => $category->name, 'direction' => $category->direction],
        ]);

        return redirect()->route('finance.settings')->with('success', __('Kategori :name ditambahkan.', ['name' => $category->name]));
    }

    public function toggleCategory(Request $request, FinanceCategory $category): RedirectResponse
    {
        if ($category->is_system) {
            return redirect()->route('finance.settings')->withErrors(['category' => __('Kategori sistem tidak dapat dinonaktifkan.')]);
        }

        $before = ['is_active' => $category->is_active];
        $category->update(['is_active' => ! $category->is_active]);

        $this->audit->record('finance_category.toggled', 'finance', [
            'actor' => $request->user(),
            'entity_type' => 'finance_category',
            'entity_id' => $category->id,
            'before' => $before,
            'after' => ['is_active' => $category->is_active],
        ]);

        return redirect()->route('finance.settings')->with('success', __('Status kategori diperbarui.'));
    }
}
