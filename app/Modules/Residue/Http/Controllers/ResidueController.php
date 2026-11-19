<?php

namespace App\Modules\Residue\Http\Controllers;

use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Residue\Models\ResidualDisposal;
use App\Modules\Residue\Models\ResidualRecord;
use App\Modules\Residue\Services\ResidueManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ResidueController
{
    public function __construct(private ResidueManager $manager)
    {
    }

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->query('status');

        $records = ResidualRecord::query()
            ->with(['category', 'location', 'item.intake'])
            ->withSum(['disposals as disposed_total' => fn ($query) => $query->where('status', 'recorded')], 'quantity')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($w) use ($search) {
                    $w->where('record_code', 'like', "%{$search}%")
                        ->orWhereHas('item.intake', fn ($i) => $i->where('intake_code', 'like', "%{$search}%")->orWhere('source_name', 'like', "%{$search}%"));
                });
            })
            ->when(in_array($status, ['pending', 'stored', 'cancelled'], true), fn ($query) => $query->where('status', $status))
            ->orderByRaw("FIELD(status, 'pending', 'stored', 'cancelled')")
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('residue.index', [
            'records' => $records,
            'search' => $search,
            'status' => is_string($status) ? $status : null,
        ]);
    }

    public function show(ResidualRecord $record): View
    {
        $record->load(['category', 'location', 'confirmer', 'item.intake.customer']);

        return view('residue.show', [
            'record' => $record,
            'disposals' => $record->disposals()->with('creator')->orderByDesc('id')->get(),
            'remaining' => $this->manager->remaining($record),
            'locations' => StockLocation::where('is_active', true)->orderBy('name')->get(),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function confirm(Request $request, ResidualRecord $record): RedirectResponse
    {
        $data = $request->validate([
            'accepted_weight' => ['required', 'numeric', 'min:0.001', 'max:9999999.999'],
            'location_id' => ['required', 'integer', Rule::exists('stock_locations', 'id')->where('is_active', true)],
            'handling_method' => ['required', 'string', 'max:200'],
            'evidence_note' => ['nullable', 'string', 'max:1000'],
        ], [
            'accepted_weight.required' => __('Berat diterima wajib diisi.'),
            'accepted_weight.numeric' => __('Berat diterima harus berupa angka.'),
            'accepted_weight.min' => __('Berat diterima harus lebih dari nol.'),
            'accepted_weight.max' => __('Berat terlalu besar.'),
            'location_id.required' => __('Pilih lokasi.'),
            'location_id.exists' => __('Lokasi tidak valid.'),
            'handling_method.required' => __('Tindakan penanganan wajib diisi.'),
        ]);

        $this->manager->confirm($request->user(), $record, $data);

        return redirect()->route('residue.show', $record)->with(
            'success',
            __('Catatan residu :code dikonfirmasi.', ['code' => $record->record_code])
        );
    }

    public function dispose(Request $request, ResidualRecord $record): RedirectResponse
    {
        $data = $request->validate([
            'disposal_date' => ['required', 'date', 'before_or_equal:today'],
            'destination' => ['required', 'string', 'max:150'],
            'quantity' => ['required', 'numeric', 'min:0.001', 'max:9999999.999'],
            'document_reference' => ['nullable', 'string', 'max:150'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ], [
            'disposal_date.required' => __('Tanggal pembuangan wajib diisi.'),
            'disposal_date.date' => __('Tanggal pembuangan tidak valid.'),
            'disposal_date.before_or_equal' => __('Tanggal pembuangan tidak boleh di masa depan.'),
            'destination.required' => __('Tujuan atau penyedia wajib diisi.'),
            'quantity.required' => __('Jumlah wajib diisi.'),
            'quantity.numeric' => __('Jumlah harus berupa angka.'),
            'quantity.min' => __('Jumlah harus lebih dari nol.'),
            'quantity.max' => __('Jumlah terlalu besar.'),
            'idempotency_key.required' => __('Formulir tidak valid. Muat ulang halaman lalu coba lagi.'),
        ]);

        $disposal = $this->manager->recordDisposal($request->user(), $record, $data, $data['idempotency_key']);

        return redirect()->route('residue.show', $record)->with(
            'success',
            __('Pembuangan :code dicatat.', ['code' => $disposal->disposal_code])
        );
    }

    public function reverseDisposal(Request $request, ResidualRecord $record, ResidualDisposal $disposal): RedirectResponse
    {
        abort_unless($disposal->record_id === $record->id, 404);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => __('Alasan wajib diisi.'),
        ]);

        $this->manager->reverseDisposal($request->user(), $disposal, $data['reason']);

        return redirect()->route('residue.show', $record)->with(
            'success',
            __('Pembuangan :code di-reversal. Sisa residu bertambah.', ['code' => $disposal->disposal_code])
        );
    }
}
