<?php

namespace App\Modules\Partnership\Http\Controllers;

use App\Modules\Partnership\Models\PartnerSupport;
use App\Modules\Partnership\Models\Partnership;
use App\Modules\Partnership\Services\PartnershipManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupportController
{
    public function __construct(private PartnershipManager $manager)
    {
    }

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->query('status');
        $kind = $request->query('kind');

        $supports = PartnerSupport::query()
            ->with('partnership.partner')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($w) use ($search) {
                    $w->where('support_code', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('partnership.partner', fn ($p) => $p->where('name', 'like', "%{$search}%"));
                });
            })
            ->when(in_array($status, ['recorded', 'cancelled'], true), fn ($q) => $q->where('status', $status))
            ->when(in_array($kind, ['money', 'goods', 'service'], true), fn ($q) => $q->where('kind', $kind))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('partnership.supports', [
            'supports' => $supports,
            'search' => $search,
            'status' => is_string($status) ? $status : null,
            'kind' => is_string($kind) ? $kind : null,
        ]);
    }

    public function create(): View
    {
        return view('partnership.support_form', [
            'partnerships' => Partnership::with('partner')->where('status', 'active')->orderByDesc('id')->get(),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'partnership_id' => ['required', 'integer', Rule::exists('partnerships', 'id')],
            'kind' => ['required', Rule::in(['money', 'goods', 'service'])],
            'module' => ['nullable', Rule::in(array_keys(Partnership::modules()))],
            'description' => ['required', 'string', 'max:255'],
            'quantity' => [Rule::requiredIf($request->input('kind') === 'goods'), 'nullable', 'numeric', 'min:0.001', 'max:999999999.999'],
            'unit' => [Rule::requiredIf($request->input('kind') === 'goods'), 'nullable', 'string', 'max:20'],
            'amount' => [Rule::requiredIf($request->input('kind') === 'money'), 'nullable', 'numeric', 'min:0.01', 'max:9999999999999'],
            'received_on' => ['required', 'date', 'before_or_equal:today'],
            'purpose' => ['nullable', 'string', 'max:500'],
            'item_condition' => ['nullable', 'string', 'max:100'],
            'evidence_note' => ['nullable', 'string', 'max:255'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ], [
            'partnership_id.required' => __('Pilih perjanjian.'),
            'kind.required' => __('Pilih jenis dukungan.'),
            'kind.in' => __('Jenis dukungan tidak valid.'),
            'module.in' => __('Modul tujuan tidak valid.'),
            'description.required' => __('Uraian dukungan wajib diisi.'),
            'quantity.required' => __('Jumlah barang wajib diisi.'),
            'quantity.numeric' => __('Jumlah harus berupa angka.'),
            'quantity.min' => __('Jumlah harus lebih dari nol.'),
            'unit.required' => __('Satuan barang wajib diisi.'),
            'amount.required' => __('Nominal dana wajib diisi.'),
            'amount.numeric' => __('Nominal harus berupa angka.'),
            'amount.min' => __('Nominal harus lebih dari nol.'),
            'amount.max' => __('Nominal terlalu besar.'),
            'received_on.required' => __('Tanggal diterima wajib diisi.'),
            'received_on.date' => __('Tanggal diterima tidak valid.'),
            'received_on.before_or_equal' => __('Tanggal diterima tidak boleh di masa depan.'),
            'idempotency_key.required' => __('Formulir tidak valid. Muat ulang halaman lalu coba lagi.'),
        ]);

        $support = $this->manager->recordSupport(
            $request->user(),
            Partnership::findOrFail($data['partnership_id']),
            $data,
            $data['idempotency_key'],
        );

        return redirect()->route('partnership.supports.index')->with(
            'success',
            $support->kind === 'money'
                ? __('Dukungan :code dicatat. Dana masuk buku kas setelah dicatat di menu Keuangan.', ['code' => $support->support_code])
                : __('Dukungan :code dicatat.', ['code' => $support->support_code])
        );
    }

    public function cancel(Request $request, PartnerSupport $support): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']], [
            'reason.required' => __('Alasan wajib diisi.'),
        ]);

        $this->manager->cancelSupport($request->user(), $support, $data['reason']);

        return redirect()->route('partnership.supports.index')->with('success', __('Dukungan :code dibatalkan.', ['code' => $support->support_code]));
    }
}
