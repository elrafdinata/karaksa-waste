<?php

namespace App\Modules\Operations\Http\Controllers;

use App\Modules\Operations\Models\AnnouncementCategory;
use App\Modules\SystemAdministration\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnouncementCategoryController
{
    public function __construct(private AuditLogger $audit)
    {
    }

    public function index(): View
    {
        return view('operations.announcements.categories', [
            'categories' => AnnouncementCategory::withCount('announcements')->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'regex:/^[A-Z]{2,6}$/', 'unique:announcement_categories,code'],
            'name' => ['required', 'string', 'max:100'],
        ], [
            'code.required' => __('Kode kategori wajib diisi.'),
            'code.regex' => __('Kode kategori 2 sampai 6 huruf besar.'),
            'code.unique' => __('Kode kategori sudah dipakai.'),
            'name.required' => __('Nama kategori wajib diisi.'),
        ]);

        $category = AnnouncementCategory::create(['code' => $data['code'], 'name' => trim($data['name']), 'is_active' => true]);

        $this->audit->record('announcement.category.created', 'operations', [
            'actor' => $request->user(), 'entity_type' => 'announcement_category', 'entity_id' => $category->id,
            'after' => ['code' => $category->code, 'name' => $category->name],
        ]);

        return redirect()->route('announcements.categories')->with('success', __('Kategori ditambahkan.'));
    }

    public function toggle(Request $request, AnnouncementCategory $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        $this->audit->record('announcement.category.toggled', 'operations', [
            'actor' => $request->user(), 'entity_type' => 'announcement_category', 'entity_id' => $category->id,
            'after' => ['is_active' => $category->is_active],
        ]);

        return redirect()->route('announcements.categories')->with('success', __('Status kategori diperbarui.'));
    }
}
