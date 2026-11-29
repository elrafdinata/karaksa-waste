<?php

namespace App\Modules\Archive\Http\Controllers;

use App\Modules\Archive\Models\DocumentAccessLog;
use App\Modules\Archive\Models\DocumentCategory;
use App\Modules\SystemAdministration\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArchiveSettingsController
{
    public function __construct(private AuditLogger $audit)
    {
    }

    public function categories(): View
    {
        return view('archive.categories', [
            'categories' => DocumentCategory::withCount('documents')->orderBy('code')->get(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'regex:/^[A-Z]{2,6}$/', 'unique:document_categories,code'],
            'name' => ['required', 'string', 'max:100'],
        ], [
            'code.required' => __('Kode kategori wajib diisi.'),
            'code.regex' => __('Kode kategori 2 sampai 6 huruf besar.'),
            'code.unique' => __('Kode kategori sudah dipakai.'),
            'name.required' => __('Nama kategori wajib diisi.'),
        ]);

        $category = DocumentCategory::create(['code' => $data['code'], 'name' => trim($data['name']), 'is_active' => true]);

        $this->audit->record('archive.category.created', 'archive', [
            'actor' => $request->user(), 'entity_type' => 'document_category', 'entity_id' => $category->id,
            'after' => ['code' => $category->code, 'name' => $category->name],
        ]);

        return redirect()->route('archive.categories')->with('success', __('Kategori ditambahkan.'));
    }

    public function toggleCategory(Request $request, DocumentCategory $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        $this->audit->record('archive.category.toggled', 'archive', [
            'actor' => $request->user(), 'entity_type' => 'document_category', 'entity_id' => $category->id,
            'after' => ['is_active' => $category->is_active],
        ]);

        return redirect()->route('archive.categories')->with('success', __('Status kategori diperbarui.'));
    }

    public function logs(Request $request): View
    {
        $action = (string) $request->query('action', '');
        $search = trim((string) $request->query('q', ''));

        $query = DocumentAccessLog::with(['document', 'user', 'version'])->orderByDesc('id');

        if (array_key_exists($action, DocumentAccessLog::actionLabels())) {
            $query->where('action', $action);
        } else {
            $action = '';
        }

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function ($q) use ($like) {
                $q->whereHas('document', fn ($d) => $d->where('document_code', 'like', $like)->orWhere('title', 'like', $like))
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like));
            });
        }

        return view('archive.logs', [
            'logs' => $query->paginate(30)->withQueryString(),
            'action' => $action,
            'search' => $search,
        ]);
    }
}
