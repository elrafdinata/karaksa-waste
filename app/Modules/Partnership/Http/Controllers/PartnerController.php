<?php

namespace App\Modules\Partnership\Http\Controllers;

use App\Modules\Partnership\Models\Partner;
use App\Modules\Partnership\Services\PartnershipManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PartnerController
{
    public function __construct(private PartnershipManager $manager)
    {
    }

    public function home(): RedirectResponse
    {
        return redirect()->route('partnership.partners.index');
    }

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->query('status');

        $partners = Partner::query()
            ->withCount('partnerships')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($w) use ($search) {
                    $w->where('name', 'like', "%{$search}%")
                        ->orWhere('partner_code', 'like', "%{$search}%")
                        ->orWhere('pic_name', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, ['active', 'inactive'], true), fn ($q) => $q->where('status', $status))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('partnership.partners', [
            'partners' => $partners,
            'search' => $search,
            'status' => is_string($status) ? $status : null,
        ]);
    }

    public function create(): View
    {
        return view('partnership.partner_form', ['partner' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $partner = $this->manager->savePartner($request->user(), null, $this->validated($request, false));

        return redirect()->route('partnership.partners.index')->with('success', __('Mitra :name ditambahkan.', ['name' => $partner->name]));
    }

    public function edit(Partner $partner): View
    {
        return view('partnership.partner_form', ['partner' => $partner]);
    }

    public function update(Request $request, Partner $partner): RedirectResponse
    {
        $this->manager->savePartner($request->user(), $partner, $this->validated($request, true));

        return redirect()->route('partnership.partners.index')->with('success', __('Data mitra diperbarui.'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, bool $withStatus): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(array_keys(Partner::types()))],
            'pic_name' => ['nullable', 'string', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'status' => [$withStatus ? 'required' : 'nullable', Rule::in(['active', 'inactive'])],
        ], [
            'name.required' => __('Nama mitra wajib diisi.'),
            'type.required' => __('Pilih jenis mitra.'),
            'type.in' => __('Jenis mitra tidak valid.'),
            'contact_email.email' => __('Format email tidak valid.'),
            'status.required' => __('Pilih status.'),
            'status.in' => __('Status tidak valid.'),
        ]) + ['status' => $request->input('status', 'active')];
    }
}
