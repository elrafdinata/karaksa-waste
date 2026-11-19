{{-- Variabel: $intake (WasteIntake|null), $categories, $customers --}}
@php
    $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';

    $blankRow = ['waste_category_id' => '', 'weight' => '', 'notes' => ''];

    if (old('items')) {
        $initialItems = collect(old('items'))->map(fn ($row) => [
            'waste_category_id' => (string) ($row['waste_category_id'] ?? ''),
            'weight' => (string) ($row['weight'] ?? ''),
            'notes' => (string) ($row['notes'] ?? ''),
        ])->values()->all();
    } elseif ($intake) {
        $initialItems = $intake->items->map(fn ($item) => [
            'waste_category_id' => (string) $item->waste_category_id,
            'weight' => rtrim(rtrim((string) $item->weight, '0'), '.'),
            'notes' => (string) ($item->notes ?? ''),
        ])->values()->all();
    } else {
        $initialItems = [$blankRow];
    }

    $receivedAt = old('received_at', ($intake?->received_at ?? now())->format('Y-m-d\TH:i'));
    $sourceType = old('source_type', $intake->source_type ?? 'customer');
@endphp

@if ($errors->any())
    <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
        <p class="font-medium">{{ __('Periksa kembali isian berikut:') }}</p>
        <ul class="mt-1 list-disc pl-5">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div x-data="{
        source: @js($sourceType),
        items: @js($initialItems).map((row, n) => ({ ...row, uid: n })),
        nextUid: {{ count($initialItems) }},
        add() { this.items.push({ waste_category_id: '', weight: '', notes: '', uid: this.nextUid++ }); },
        remove(index) { if (this.items.length > 1) { this.items.splice(index, 1); } }
     }">

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="source_type" class="text-sm font-medium">{{ __('Jenis sumber') }} <span class="text-muted">({{ __('wajib') }})</span></label>
            <select id="source_type" name="source_type" x-model="source" required class="{{ $field }}">
                <option value="customer">{{ __('Nasabah') }}</option>
                <option value="general">{{ __('Umum') }}</option>
                <option value="partner">{{ __('Mitra/Lembaga') }}</option>
            </select>
        </div>

        <div>
            <label for="received_at" class="text-sm font-medium">{{ __('Waktu terima') }} <span class="text-muted">({{ __('wajib') }})</span></label>
            <input id="received_at" name="received_at" type="datetime-local" required value="{{ $receivedAt }}" class="{{ $field }}">
        </div>

        <div x-show="source === 'customer'">
            <label for="customer_id" class="text-sm font-medium">{{ __('Nasabah') }} <span class="text-muted">({{ __('wajib') }})</span></label>
            <select id="customer_id" name="customer_id" class="{{ $field }}">
                <option value="">{{ __('— pilih —') }}</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" @selected((int) old('customer_id', $intake->customer_id ?? 0) === $customer->id)>{{ $customer->member_code }} — {{ $customer->name }}</option>
                @endforeach
            </select>
        </div>

        <div x-show="source !== 'customer'" x-cloak>
            <label for="source_name" class="text-sm font-medium">{{ __('Nama sumber') }} <span class="text-muted">({{ __('wajib') }})</span></label>
            <input id="source_name" name="source_name" type="text" maxlength="150" value="{{ old('source_name', $intake->source_name ?? '') }}" class="{{ $field }}">
        </div>
    </div>

    <h3 class="mt-6 text-sm font-semibold">{{ __('Item sampah') }}</h3>
    <p class="text-xs text-muted">{{ __('Satu baris untuk setiap jenis sampah. Tujuan ditentukan otomatis dari kategori.') }}</p>

    <div class="mt-3 space-y-3">
        <template x-for="(row, index) in items" :key="row.uid">
            <div class="rounded-xl border border-line p-3">
                <div>
                    <label class="text-sm font-medium">{{ __('Kategori') }}</label>
                    <select :name="'items[' + index + '][waste_category_id]'" x-model="row.waste_category_id" required class="{{ $field }}">
                        <option value="">{{ __('— pilih —') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }} ({{ $category->unit }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="text-sm font-medium">{{ __('Berat') }}</label>
                        <input :name="'items[' + index + '][weight]'" x-model="row.weight" type="number" required min="0.001" step="0.001" inputmode="decimal" class="{{ $field }}">
                    </div>
                    <div>
                        <label class="text-sm font-medium">{{ __('Catatan') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                        <input :name="'items[' + index + '][notes]'" x-model="row.notes" type="text" maxlength="255" class="{{ $field }}">
                    </div>
                </div>

                <button type="button" @click="remove(index)" x-show="items.length > 1"
                        class="mt-3 rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Hapus baris') }}</button>
            </div>
        </template>
    </div>

    <button type="button" @click="add()" class="mt-3 rounded-xl border border-line px-3 py-2 text-sm hover:bg-brand-soft">{{ __('Tambah baris') }}</button>

    <div class="mt-6">
        <label for="notes" class="text-sm font-medium">{{ __('Catatan intake') }} <span class="text-muted">({{ __('opsional') }})</span></label>
        <textarea id="notes" name="notes" rows="2" maxlength="1000" class="{{ $field }}">{{ old('notes', $intake->notes ?? '') }}</textarea>
    </div>
</div>
