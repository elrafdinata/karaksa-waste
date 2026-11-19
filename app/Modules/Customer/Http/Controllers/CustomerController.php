<?php

namespace App\Modules\Customer\Http\Controllers;

use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\CustomerCategory;
use App\Modules\Customer\Services\CustomerManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController
{
    public function __construct(private CustomerManager $manager)
    {
    }

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->query('status');
        $categoryId = $request->query('category');
        $categoryId = is_string($categoryId) && ctype_digit($categoryId) ? (int) $categoryId : null;

        $customers = Customer::query()
            ->with('category')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($w) use ($search) {
                    $w->where('name', 'like', "%{$search}%")
                        ->orWhere('member_code', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, ['active', 'inactive'], true), fn ($query) => $query->where('status', $status))
            ->when($categoryId !== null, fn ($query) => $query->where('customer_category_id', $categoryId))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('customers.index', [
            'customers' => $customers,
            'categories' => CustomerCategory::orderBy('name')->get(),
            'search' => $search,
            'status' => is_string($status) ? $status : null,
            'categoryId' => $categoryId,
        ]);
    }

    public function create(): View
    {
        return view('customers.create', [
            'categories' => CustomerCategory::where('is_active', true)->orderBy('name')->get(),
            'customer' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules(), $this->messages());

        $customer = $this->manager->create($request->user(), $data);

        return redirect()->route('customers.index')->with(
            'success',
            __('Nasabah :name berhasil dibuat dengan kode :code.', [
                'name' => $customer->name,
                'code' => $customer->member_code,
            ])
        );
    }

    public function edit(Customer $customer): View
    {
        return view('customers.edit', [
            'customer' => $customer,
            'categories' => CustomerCategory::where('is_active', true)
                ->orWhere('id', $customer->customer_category_id)
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate($this->rules(), $this->messages());

        $this->manager->update($request->user(), $customer, $data);

        return redirect()->route('customers.index')->with(
            'success',
            __('Data nasabah :code berhasil diperbarui.', ['code' => $customer->member_code])
        );
    }

    public function status(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,inactive'],
            'reason' => [Rule::requiredIf($request->input('status') === 'inactive'), 'nullable', 'string', 'max:500'],
        ], $this->messages());

        $this->manager->setStatus($request->user(), $customer, $data['status'], $data['reason'] ?? null);

        return redirect()->route('customers.index')->with(
            'success',
            $data['status'] === 'inactive'
                ? __('Nasabah :code dinonaktifkan.', ['code' => $customer->member_code])
                : __('Nasabah :code diaktifkan kembali.', ['code' => $customer->member_code])
        );
    }

    /** @return array<string, mixed> */
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'customer_category_id' => [
                'required',
                'integer',
                Rule::exists('customer_categories', 'id')->where('is_active', true),
            ],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s]{6,30}$/'],
            'address' => ['nullable', 'string', 'max:500'],
            'joined_at' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'name.required' => __('Nama wajib diisi.'),
            'customer_category_id.required' => __('Pilih kategori nasabah.'),
            'customer_category_id.exists' => __('Kategori nasabah tidak valid.'),
            'phone.regex' => __('Nomor telepon hanya boleh angka, spasi, tanda + dan -.'),
            'joined_at.required' => __('Tanggal bergabung wajib diisi.'),
            'joined_at.date' => __('Tanggal bergabung tidak valid.'),
            'joined_at.before_or_equal' => __('Tanggal bergabung tidak boleh di masa depan.'),
            'reason.required' => __('Alasan wajib diisi untuk menonaktifkan nasabah.'),
        ];
    }
}
