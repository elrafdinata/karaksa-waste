<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\Purchase;
use App\Modules\Inventory\Models\PurchaseReceipt;
use App\Modules\Inventory\Models\PurchaseRequest;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Inventory\Services\ProcurementManager;
use App\Modules\Inventory\Services\StockLedger;
use App\Modules\Partnership\Models\Partnership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProcurementController
{
    public function __construct(private ProcurementManager $manager, private StockLedger $ledger)
    {
    }

    public function index(Request $request): View
    {
        $status = $request->query('status');

        return view('inventory.procurement', [
            'requests' => PurchaseRequest::with('requester')->withCount('items')
                ->when(is_string($status) && $status !== '', fn ($q) => $q->where('status', $status))
                ->orderByRaw("FIELD(status, 'pending', 'approved', 'purchased', 'completed', 'rejected', 'cancelled')")
                ->orderByDesc('id')->paginate(15)->withQueryString(),
            'status' => is_string($status) ? $status : null,
        ]);
    }

    public function create(): View
    {
        return view('inventory.procurement_create', [
            'items' => InventoryItem::where('is_active', true)->orderBy('name')->get(),
            'modules' => Partnership::modules(),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'idempotency_key' => ['required', 'string', 'max:64'],
            'module' => ['required', 'string', 'max:30'],
            'purpose' => ['required', 'string', 'max:2000'],
            'items' => ['required', 'array'],
        ], [
            'module.required' => __('Pilih modul tujuan.'),
            'purpose.required' => __('Tujuan permintaan wajib diisi.'),
            'items.required' => __('Tambahkan minimal satu barang.'),
        ]);

        $pr = $this->manager->createRequest($request->user(), $data['module'], $data['purpose'], $data['items'], $data['idempotency_key']);

        return redirect()->route('inventory.procurement.show', $pr)->with('success', __('Permintaan :code diajukan dan menunggu persetujuan orang lain.', ['code' => $pr->request_code]));
    }

    public function show(PurchaseRequest $purchaseRequest): View
    {
        $purchaseRequest->load(['items.item', 'approvals.approver', 'requester']);
        $purchases = Purchase::with(['receipts.items.item', 'receipts.location', 'receipts.receiver'])
            ->where('request_id', $purchaseRequest->id)->orderBy('id')->get();

        return view('inventory.procurement_show', [
            'pr' => $purchaseRequest,
            'review' => $this->manager->budgetReview($purchaseRequest),
            'purchases' => $purchases,
            'activePurchase' => $purchases->firstWhere('status', 'recorded'),
            'remaining' => $this->manager->remaining($purchaseRequest),
            'locations' => StockLocation::where('is_active', true)->orderBy('name')->get(),
            'modules' => Partnership::modules(),
            'ledger' => $this->ledger,
        ]);
    }

    public function approve(Request $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        $this->manager->approve($request->user(), $purchaseRequest);

        return $this->back($purchaseRequest, __('Permintaan :code disetujui. Stok dan kas belum berubah.', ['code' => $purchaseRequest->request_code]));
    }

    public function reject(Request $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        $this->manager->reject($request->user(), $purchaseRequest, $this->reason($request));

        return $this->back($purchaseRequest, __('Permintaan :code ditolak.', ['code' => $purchaseRequest->request_code]));
    }

    public function cancel(Request $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        $this->manager->cancel($request->user(), $purchaseRequest, $this->reason($request));

        return $this->back($purchaseRequest, __('Permintaan :code dibatalkan.', ['code' => $purchaseRequest->request_code]));
    }

    public function purchase(Request $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        $data = $request->validate([
            'idempotency_key' => ['required', 'string', 'max:64'],
            'vendor' => ['required', 'string', 'max:150'],
            'purchased_on' => ['required', 'date', 'before_or_equal:today'],
            'total_amount' => ['required', 'numeric', 'min:0.01', 'max:99999999999'],
            'evidence_note' => ['nullable', 'string', 'max:255'],
        ], [
            'vendor.required' => __('Nama penyedia wajib diisi.'),
            'purchased_on.required' => __('Tanggal pembelian wajib diisi.'),
            'purchased_on.date' => __('Tanggal pembelian tidak valid.'),
            'purchased_on.before_or_equal' => __('Tanggal pembelian tidak boleh di masa depan.'),
            'total_amount.required' => __('Total pembelian wajib diisi.'),
            'total_amount.numeric' => __('Total pembelian harus berupa angka.'),
            'total_amount.min' => __('Total pembelian harus lebih dari nol.'),
        ]);

        $purchase = $this->manager->recordPurchase($request->user(), $purchaseRequest, $data['vendor'], $data['purchased_on'], $data['total_amount'], $data['evidence_note'] ?? null, $data['idempotency_key']);

        return $this->back($purchaseRequest, __('Pembelian :code dicatat. Catat ke kas dilakukan di menu Keuangan, Belum Dicatat ke Kas.', ['code' => $purchase->purchase_code]));
    }

    public function cancelPurchase(Request $request, Purchase $purchase): RedirectResponse
    {
        $this->manager->cancelPurchase($request->user(), $purchase, $this->reason($request));

        return redirect()->route('inventory.procurement.show', $purchase->request_id)->with('success', __('Pembelian :code dibatalkan.', ['code' => $purchase->purchase_code]));
    }

    public function receive(Request $request, Purchase $purchase): RedirectResponse
    {
        $data = $request->validate([
            'idempotency_key' => ['required', 'string', 'max:64'],
            'location_id' => ['required', 'integer'],
            'received_on' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'qty' => ['required', 'array'],
        ], [
            'location_id.required' => __('Pilih lokasi.'),
            'received_on.required' => __('Tanggal penerimaan wajib diisi.'),
            'received_on.date' => __('Tanggal penerimaan tidak valid.'),
            'received_on.before_or_equal' => __('Tanggal penerimaan tidak boleh di masa depan.'),
            'qty.required' => __('Isi jumlah diterima minimal satu barang.'),
        ]);

        $receipt = $this->manager->receive($request->user(), $purchase, (int) $data['location_id'], $data['received_on'], $data['qty'], $data['notes'] ?? null, $data['idempotency_key']);

        return redirect()->route('inventory.procurement.show', $purchase->request_id)->with('success', __('Penerimaan :code dicatat. Stok bertambah.', ['code' => $receipt->receipt_code]));
    }

    public function cancelReceipt(Request $request, PurchaseReceipt $receipt): RedirectResponse
    {
        $this->manager->cancelReceipt($request->user(), $receipt, $this->reason($request));

        return redirect()->route('inventory.procurement.show', $receipt->purchase->request_id)->with('success', __('Penerimaan :code dibatalkan.', ['code' => $receipt->receipt_code]));
    }

    private function back(PurchaseRequest $pr, string $message): RedirectResponse
    {
        return redirect()->route('inventory.procurement.show', $pr)->with('success', $message);
    }

    private function reason(Request $request): string
    {
        return $request->validate(['reason' => ['required', 'string', 'max:500']], ['reason.required' => __('Alasan wajib diisi.')])['reason'];
    }
}
