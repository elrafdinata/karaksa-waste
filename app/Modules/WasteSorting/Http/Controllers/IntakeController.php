<?php

namespace App\Modules\WasteSorting\Http\Controllers;

use App\Modules\Customer\Models\Customer;
use App\Modules\WasteSorting\Models\WasteCategory;
use App\Modules\WasteSorting\Models\WasteIntake;
use App\Modules\WasteSorting\Services\IntakeManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class IntakeController
{
    public function __construct(private IntakeManager $manager)
    {
    }

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->query('status');

        $intakes = WasteIntake::query()
            ->with(['customer', 'operator'])
            ->withCount('items')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($w) use ($search) {
                    $w->where('intake_code', 'like', "%{$search}%")
                        ->orWhere('source_name', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($c) use ($search) {
                            $c->where('name', 'like', "%{$search}%")
                                ->orWhere('member_code', 'like', "%{$search}%");
                        });
                });
            })
            ->when(in_array($status, ['draft', 'confirmed', 'cancelled'], true), fn ($query) => $query->where('status', $status))
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('sorting.index', [
            'intakes' => $intakes,
            'search' => $search,
            'status' => is_string($status) ? $status : null,
        ]);
    }

    public function show(WasteIntake $intake): View
    {
        $intake->load(['customer.category', 'operator', 'confirmer', 'canceller', 'items.category', 'items.specialRecord', 'items.deposit', 'items.organicIntake', 'items.residualRecord']);

        return view('sorting.show', ['intake' => $intake]);
    }

    public function create(): View
    {
        return view('sorting.create', $this->formData(null));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules(), $this->messages());

        $intake = $this->manager->createDraft($request->user(), $data);

        return redirect()->route('sorting.show', $intake)->with(
            'success',
            __('Intake :code disimpan sebagai draft.', ['code' => $intake->intake_code])
        );
    }

    public function edit(WasteIntake $intake): View|RedirectResponse
    {
        if (! $intake->isDraft()) {
            return redirect()->route('sorting.show', $intake)
                ->withErrors(['intake' => __('Hanya intake draft yang dapat diubah.')]);
        }

        $intake->load('items');

        return view('sorting.edit', $this->formData($intake));
    }

    public function update(Request $request, WasteIntake $intake): RedirectResponse
    {
        $data = $request->validate($this->rules(), $this->messages());

        $this->manager->updateDraft($request->user(), $intake, $data);

        return redirect()->route('sorting.show', $intake)->with(
            'success',
            __('Intake :code diperbarui.', ['code' => $intake->intake_code])
        );
    }

    public function confirm(Request $request, WasteIntake $intake): RedirectResponse
    {
        $this->manager->confirm($request->user(), $intake);

        return redirect()->route('sorting.show', $intake)->with(
            'success',
            __('Intake :code dikonfirmasi.', ['code' => $intake->intake_code])
        );
    }

    public function cancel(Request $request, WasteIntake $intake): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => __('Alasan pembatalan wajib diisi.'),
        ]);

        $this->manager->cancel($request->user(), $intake, $data['reason']);

        return redirect()->route('sorting.show', $intake)->with(
            'success',
            __('Intake :code dibatalkan.', ['code' => $intake->intake_code])
        );
    }

    /** @return array<string, mixed> */
    private function formData(?WasteIntake $intake): array
    {
        return [
            'intake' => $intake,
            'categories' => WasteCategory::where('is_active', true)
                ->orderByRaw("FIELD(classification, 'bernilai', 'organik', 'residu', 'b3_khusus')")
                ->orderBy('name')
                ->get(),
            'customers' => Customer::where('status', 'active')
                ->when($intake?->customer_id, fn ($query, $id) => $query->orWhere('id', $id))
                ->orderBy('name')
                ->get(),
        ];
    }

    /** @return array<string, mixed> */
    private function rules(): array
    {
        return [
            'source_type' => ['required', 'in:customer,general,partner'],
            'customer_id' => [
                'required_if:source_type,customer',
                'nullable',
                'integer',
                Rule::exists('customers', 'id')->where('status', 'active'),
            ],
            'source_name' => ['required_if:source_type,general,partner', 'nullable', 'string', 'max:150'],
            'received_at' => ['required', 'date', 'before_or_equal:now'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.waste_category_id' => [
                'required',
                'integer',
                Rule::exists('waste_categories', 'id')->where('is_active', true),
            ],
            'items.*.weight' => ['required', 'numeric', 'min:0.001', 'max:9999999.999'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'source_type.required' => __('Pilih jenis sumber.'),
            'source_type.in' => __('Jenis sumber tidak valid.'),
            'customer_id.required_if' => __('Pilih nasabah.'),
            'customer_id.exists' => __('Nasabah tidak valid atau tidak aktif.'),
            'source_name.required_if' => __('Nama sumber wajib diisi.'),
            'received_at.required' => __('Waktu terima wajib diisi.'),
            'received_at.date' => __('Waktu terima tidak valid.'),
            'received_at.before_or_equal' => __('Waktu terima tidak boleh di masa depan.'),
            'items.required' => __('Tambahkan minimal satu item sampah.'),
            'items.min' => __('Tambahkan minimal satu item sampah.'),
            'items.max' => __('Maksimal 50 item per intake.'),
            'items.*.waste_category_id.required' => __('Pilih kategori pada setiap baris item.'),
            'items.*.waste_category_id.exists' => __('Kategori pada salah satu baris tidak valid.'),
            'items.*.weight.required' => __('Berat wajib diisi pada setiap baris item.'),
            'items.*.weight.numeric' => __('Berat harus berupa angka.'),
            'items.*.weight.min' => __('Berat harus lebih dari nol.'),
            'items.*.weight.max' => __('Berat terlalu besar.'),
        ];
    }
}
