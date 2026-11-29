<?php

namespace App\Modules\Help\Http\Controllers;

use App\Modules\Help\Models\HelpArticle;
use App\Modules\Help\Models\HelpCategory;
use App\Modules\Help\Services\HelpManager;
use App\Modules\SystemAdministration\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HelpManageController
{
    public function __construct(private HelpManager $manager, private AuditLogger $audit)
    {
    }

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('q', ''));

        $query = HelpArticle::with('category')->withCount('steps');

        if (in_array($status, [HelpArticle::DRAFT, HelpArticle::PUBLISHED], true)) {
            $query->where('status', $status);
        } else {
            $status = '';
        }

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where('title', 'like', $like);
        }

        return view('help.manage_index', [
            'articles' => $query->orderBy('category_id')->orderBy('sort_order')->orderBy('title')->paginate(30)->withQueryString(),
            'status' => $status, 'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('help.form', ['article' => null] + $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        [$data, $steps] = $this->validated($request);

        $article = $this->manager->save($request->user(), $data, $steps);

        return redirect()->route('help.show', $article)->with('success', __('Artikel tersimpan.'));
    }

    public function edit(HelpArticle $article): View
    {
        $article->load('steps.document.currentVersion');

        return view('help.form', ['article' => $article] + $this->formData());
    }

    public function update(Request $request, HelpArticle $article): RedirectResponse
    {
        [$data, $steps] = $this->validated($request);

        $this->manager->save($request->user(), $data, $steps, $article);

        return redirect()->route('help.show', $article)->with('success', __('Artikel diperbarui.'));
    }

    public function status(Request $request, HelpArticle $article): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in([HelpArticle::DRAFT, HelpArticle::PUBLISHED])]]);

        $this->manager->setStatus($article, $request->user(), $data['status']);

        return back()->with('success', $data['status'] === HelpArticle::PUBLISHED ? __('Artikel diterbitkan.') : __('Artikel dikembalikan ke draf.'));
    }

    public function categories(): View
    {
        return view('help.categories', ['categories' => HelpCategory::withCount('articles')->orderBy('sort_order')->orderBy('name')->get()]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'regex:/^[A-Z]{2,6}$/', 'unique:help_categories,code'],
            'name' => ['required', 'string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'code.required' => __('Kode kategori wajib diisi.'),
            'code.regex' => __('Kode kategori 2 sampai 6 huruf besar.'),
            'code.unique' => __('Kode kategori sudah dipakai.'),
            'name.required' => __('Nama kategori wajib diisi.'),
        ]);

        $category = HelpCategory::create(['code' => $data['code'], 'name' => trim($data['name']), 'sort_order' => (int) ($data['sort_order'] ?? 0), 'is_active' => true]);

        $this->audit->record('help.category.created', 'help', [
            'actor' => $request->user(), 'entity_type' => 'help_category', 'entity_id' => $category->id,
            'after' => ['code' => $category->code, 'name' => $category->name],
        ]);

        return redirect()->route('help.categories')->with('success', __('Kategori ditambahkan.'));
    }

    public function toggleCategory(Request $request, HelpCategory $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        $this->audit->record('help.category.toggled', 'help', [
            'actor' => $request->user(), 'entity_type' => 'help_category', 'entity_id' => $category->id,
            'after' => ['is_active' => $category->is_active],
        ]);

        return redirect()->route('help.categories')->with('success', __('Status kategori diperbarui.'));
    }

    /** @return array<string, mixed> */
    private function formData(): array
    {
        return [
            'categories' => HelpCategory::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'roles' => HelpArticle::roleNames(),
        ];
    }

    /** @return array{0: array<string, mixed>, 1: array<int, array<string, mixed>>} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'category_id' => ['required', Rule::exists('help_categories', 'id')],
            'type' => ['required', Rule::in(array_keys(HelpArticle::typeLabels()))],
            'title' => ['required', 'string', 'max:200'],
            'summary' => ['nullable', 'string', 'max:300'],
            'body' => ['nullable', 'string', 'max:20000'],
            'audience' => ['required', Rule::in(array_merge(['all'], array_keys(HelpArticle::roleNames())))],
            'video_url' => ['nullable', 'url:https', 'max:500'],
            'status' => ['required', Rule::in([HelpArticle::DRAFT, HelpArticle::PUBLISHED])],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'steps' => ['nullable', 'array', 'max:20'],
            'steps.*.title' => ['nullable', 'string', 'max:200'],
            'steps.*.body' => ['nullable', 'string', 'max:3000'],
            'steps.*.document_id' => ['nullable', 'integer'],
            'steps.*.remove_image' => ['nullable', 'boolean'],
            'steps.*.image' => ['nullable', 'file', 'max:'.config('archive.max_kb'), 'mimes:jpg,jpeg,png,webp'],
        ], [
            'category_id.required' => __('Kategori wajib dipilih.'),
            'type.required' => __('Jenis artikel wajib dipilih.'),
            'title.required' => __('Judul wajib diisi.'),
            'audience.required' => __('Sasaran wajib dipilih.'),
            'video_url.url' => __('Alamat video harus tautan https yang valid.'),
            'status.required' => __('Status wajib dipilih.'),
            'steps.max' => __('Maksimal 20 langkah.'),
            'steps.*.image.max' => __('Ukuran gambar maksimal 10 MB.'),
            'steps.*.image.mimes' => __('Gambar langkah harus JPG, PNG, atau WEBP.'),
            'steps.*.image.uploaded' => __('Gambar gagal diunggah. Pastikan ukurannya tidak melebihi 10 MB.'),
        ]);

        $steps = [];
        foreach ($request->input('steps', []) as $i => $row) {
            $steps[$i] = [
                'title' => $row['title'] ?? null, 'body' => $row['body'] ?? null,
                'document_id' => $row['document_id'] ?? null, 'remove_image' => $row['remove_image'] ?? null,
                'image' => $request->file("steps.$i.image"),
            ];
        }

        return [$data, $steps];
    }
}
