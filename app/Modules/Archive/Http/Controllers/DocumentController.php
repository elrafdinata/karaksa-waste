<?php

namespace App\Modules\Archive\Http\Controllers;

use App\Modules\Archive\Models\Document;
use App\Modules\Archive\Models\DocumentAccessLog;
use App\Modules\Archive\Models\DocumentCategory;
use App\Modules\Archive\Models\DocumentLink;
use App\Modules\Archive\Services\DocumentManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DocumentController
{
    public function __construct(private DocumentManager $manager)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));
        $categoryId = (int) $request->query('category', 0);
        $showArchived = $request->boolean('archived') && $user->hasPermission('documents.manage');

        $query = Document::visibleTo($user)->with(['category', 'currentVersion', 'uploader']);

        if ($showArchived) {
            $query->whereNotNull('archived_at');
        } elseif ($user->hasPermission('documents.manage')) {
            $query->whereNull('archived_at');
        }

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function ($q) use ($like) {
                $q->where('title', 'like', $like)->orWhere('document_code', 'like', $like)->orWhere('description', 'like', $like);
            });
        }

        if ($categoryId > 0) {
            $query->where('category_id', $categoryId);
        }

        if ($request->filled('from') && strtotime((string) $request->query('from'))) {
            $query->whereDate('document_date', '>=', $request->query('from'));
        }

        if ($request->filled('to') && strtotime((string) $request->query('to'))) {
            $query->whereDate('document_date', '<=', $request->query('to'));
        }

        return view('archive.index', [
            'documents' => $query->orderByDesc('document_date')->orderByDesc('id')->paginate(20)->withQueryString(),
            'categories' => DocumentCategory::orderBy('name')->get(),
            'search' => $search,
            'categoryId' => $categoryId,
            'showArchived' => $showArchived,
            'from' => (string) $request->query('from', ''),
            'to' => (string) $request->query('to', ''),
        ]);
    }

    public function create(): View
    {
        return view('archive.create', ['categories' => DocumentCategory::where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules(true), $this->messages());

        $document = $this->manager->create($request->user(), $data, $request->file('file'), null);

        return redirect()->route('archive.show', $document)
            ->with('success', __('Dokumen :code tersimpan.', ['code' => $document->document_code]));
    }

    public function show(Request $request, Document $document): View
    {
        $user = $request->user();
        abort_unless($document->canBeSeenBy($user), 404);

        $document->load(['category', 'currentVersion', 'uploader', 'archiver', 'versions.uploader', 'links']);

        DocumentAccessLog::record($document, $document->currentVersion, $user, DocumentAccessLog::ACTION_VIEW);

        $canManage = $user->hasPermission('documents.manage');

        return view('archive.show', [
            'document' => $document,
            'canModify' => $document->canBeChangedBy($user),
            'canManage' => $canManage,
            'categories' => DocumentCategory::where('is_active', true)->orWhere('id', $document->category_id)->orderBy('name')->get(),
            'linkTargets' => DocumentLink::targets(),
            'accessLogs' => $canManage
                ? DocumentAccessLog::with(['user', 'version'])->where('document_id', $document->id)->orderByDesc('id')->limit(30)->get()
                : collect(),
        ]);
    }

    public function update(Request $request, Document $document): RedirectResponse
    {
        abort_unless($document->canBeChangedBy($request->user()), 403);

        $data = $request->validate($this->rules(false, $document), $this->messages());

        $this->manager->updateDetails($document, $request->user(), $data);

        return redirect()->route('archive.show', $document)->with('success', __('Data dokumen diperbarui.'));
    }

    public function storeVersion(Request $request, Document $document): RedirectResponse
    {
        abort_unless($document->canBeChangedBy($request->user()), 403);

        $data = $request->validate([
            'file' => $this->fileRules(),
            'change_note' => ['required', 'string', 'max:500'],
        ], $this->messages() + ['change_note.required' => __('Catatan perubahan wajib diisi.')]);

        $version = $this->manager->addVersion($document, $request->user(), $request->file('file'), $data['change_note']);

        return redirect()->route('archive.show', $document)
            ->with('success', __('Versi :v ditambahkan.', ['v' => $version->version_number]));
    }

    public function storeLink(Request $request, Document $document): RedirectResponse
    {
        abort_unless($document->canBeChangedBy($request->user()), 403);

        $data = $request->validate([
            'link_type' => ['required', Rule::in(array_keys(DocumentLink::targets()))],
            'link_code' => ['required', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:300'],
        ], [
            'link_type.required' => __('Jenis tautan wajib dipilih.'),
            'link_type.in' => __('Jenis tautan tidak dikenal.'),
            'link_code.required' => __('Kode data wajib diisi.'),
        ]);

        $this->manager->addLink($document, $request->user(), $data['link_type'], $data['link_code'], $data['note'] ?? null);

        return redirect()->route('archive.show', $document)->with('success', __('Tautan ditambahkan.'));
    }

    public function destroyLink(Request $request, Document $document, DocumentLink $link): RedirectResponse
    {
        abort_unless($document->canBeChangedBy($request->user()), 403);

        $this->manager->removeLink($document, $request->user(), $link);

        return redirect()->route('archive.show', $document)->with('success', __('Tautan dilepas.'));
    }

    public function archive(Request $request, Document $document): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']], ['reason.required' => __('Alasan wajib diisi.')]);

        $this->manager->archive($document, $request->user(), $data['reason']);

        return redirect()->route('archive.index')->with('success', __('Dokumen :code diarsipkan.', ['code' => $document->document_code]));
    }

    public function restore(Request $request, Document $document): RedirectResponse
    {
        $this->manager->restore($document, $request->user());

        return redirect()->route('archive.show', $document)->with('success', __('Dokumen dipulihkan.'));
    }

    /** @return array<string, mixed> */
    private function rules(bool $withFile, ?Document $document = null): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:200'],
            'category_id' => ['required', Rule::exists('document_categories', 'id')->where(function ($q) use ($document) {
                $q->where(function ($w) use ($document) {
                    $w->where('is_active', true);
                    if ($document) {
                        $w->orWhere('id', $document->category_id);
                    }
                });
            })],
            'document_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:2000'],
            'access_scope' => ['required', Rule::in([Document::SCOPE_STAFF, Document::SCOPE_RESTRICTED])],
        ];

        if ($withFile) {
            $rules['file'] = $this->fileRules();
        }

        return $rules;
    }

    /** @return list<string> */
    private function fileRules(): array
    {
        return ['required', 'file', 'max:'.config('archive.max_kb'), 'mimes:'.implode(',', config('archive.extensions'))];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'title.required' => __('Judul wajib diisi.'),
            'category_id.required' => __('Kategori wajib dipilih.'),
            'category_id.exists' => __('Kategori tidak valid atau tidak aktif.'),
            'document_date.required' => __('Tanggal dokumen wajib diisi.'),
            'document_date.date' => __('Tanggal dokumen tidak valid.'),
            'access_scope.required' => __('Tingkat akses wajib dipilih.'),
            'file.required' => __('File wajib dipilih.'),
            'file.uploaded' => __('File gagal diunggah. Pastikan ukurannya tidak melebihi 10 MB.'),
            'file.max' => __('Ukuran file maksimal 10 MB.'),
            'file.mimes' => __('Jenis file harus PDF, Word, Excel, CSV, atau gambar (JPG, PNG, WEBP).'),
        ];
    }
}
