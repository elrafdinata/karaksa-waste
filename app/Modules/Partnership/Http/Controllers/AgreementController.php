<?php

namespace App\Modules\Partnership\Http\Controllers;

use App\Modules\Partnership\Models\Partner;
use App\Modules\Partnership\Models\Partnership;
use App\Modules\Partnership\Services\PartnershipManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AgreementController
{
    public function __construct(private PartnershipManager $manager)
    {
    }

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->query('status');

        $partnerships = Partnership::query()
            ->with('partner')
            ->withCount(['supports' => fn ($q) => $q->where('status', 'recorded')])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($w) use ($search) {
                    $w->where('partnership_code', 'like', "%{$search}%")
                        ->orWhere('agreement_number', 'like', "%{$search}%")
                        ->orWhereHas('partner', fn ($p) => $p->where('name', 'like', "%{$search}%"));
                });
            })
            ->when(in_array($status, ['active', 'ended', 'cancelled'], true), fn ($q) => $q->where('status', $status))
            ->orderByRaw("FIELD(status, 'active', 'ended', 'cancelled')")
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('partnership.partnerships', [
            'partnerships' => $partnerships,
            'search' => $search,
            'status' => is_string($status) ? $status : null,
        ]);
    }

    public function create(): View
    {
        return view('partnership.partnership_form', [
            'partnership' => null,
            'partners' => Partner::where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, true);

        $partnership = $this->manager->savePartnership($request->user(), null, $data);

        return redirect()->route('partnership.partnerships.index')->with('success', __('Perjanjian :code ditambahkan.', ['code' => $partnership->partnership_code]));
    }

    public function edit(Partnership $partnership): View
    {
        return view('partnership.partnership_form', [
            'partnership' => $partnership->load('partner'),
            'partners' => collect(),
        ]);
    }

    public function update(Request $request, Partnership $partnership): RedirectResponse
    {
        $this->manager->savePartnership($request->user(), $partnership, $this->validated($request, false));

        return redirect()->route('partnership.partnerships.index')->with('success', __('Perjanjian diperbarui.'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, bool $creating): array
    {
        $rules = [
            'module' => ['required', Rule::in(array_keys(Partnership::modules()))],
            'support_type' => ['required', Rule::in(array_keys(Partnership::supportTypes()))],
            'agreement_number' => ['nullable', 'string', 'max:100'],
            'agreement_summary' => ['nullable', 'string', 'max:2000'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::in(array_keys(Partnership::statuses()))],
        ];

        if ($creating) {
            $rules['partner_id'] = ['required', 'integer', Rule::exists('partners', 'id')];
        }

        return $request->validate($rules, [
            'partner_id.required' => __('Pilih mitra.'),
            'module.required' => __('Pilih modul tujuan.'),
            'module.in' => __('Modul tujuan tidak valid.'),
            'support_type.required' => __('Pilih jenis dukungan.'),
            'support_type.in' => __('Jenis dukungan tidak valid.'),
            'start_date.required' => __('Tanggal mulai wajib diisi.'),
            'start_date.date' => __('Tanggal mulai tidak valid.'),
            'end_date.date' => __('Tanggal berakhir tidak valid.'),
            'end_date.after_or_equal' => __('Tanggal berakhir tidak boleh sebelum tanggal mulai.'),
            'status.required' => __('Pilih status.'),
            'status.in' => __('Status tidak valid.'),
        ]);
    }
}
