<?php

namespace App\Modules\Operations\Http\Controllers;

use App\Modules\Archive\Services\DocumentFileSender;
use App\Modules\Customer\Models\CustomerCategory;
use App\Modules\Operations\Models\Announcement;
use App\Modules\Operations\Models\AnnouncementAttachment;
use App\Modules\Operations\Models\AnnouncementCategory;
use App\Modules\Operations\Models\AnnouncementRead;
use App\Modules\Operations\Services\AnnouncementManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AnnouncementController
{
    public function __construct(private AnnouncementManager $manager, private DocumentFileSender $sender)
    {
    }

    private function manages(Request $request): bool
    {
        $u = $request->user();

        return $u->hasPermission('announcements.create') || $u->hasPermission('announcements.edit') || $u->hasPermission('announcements.manage');
    }

    public function index(Request $request): View
    {
        $manages = $this->manages($request);
        $phase = (string) $request->query('phase', '');
        $categoryId = (int) $request->query('category', 0);

        $query = Announcement::with(['category'])->withCount('reads');

        if (! $manages) {
            $query->active();
            $phase = '';
        } elseif (array_key_exists($phase, Announcement::phaseLabels())) {
            $this->filterPhase($query, $phase);
        } else {
            $phase = '';
        }

        if ($categoryId > 0) {
            $query->where('category_id', $categoryId);
        }

        return view('operations.announcements.index', [
            'announcements' => $query->orderByRaw('COALESCE(publish_at, created_at) DESC')->orderByDesc('id')->paginate(15)->withQueryString(),
            'readIds' => AnnouncementRead::where('user_id', $request->user()->id)->pluck('announcement_id')->all(),
            'categories' => AnnouncementCategory::orderBy('name')->get(),
            'manages' => $manages, 'phase' => $phase, 'categoryId' => $categoryId,
        ]);
    }

    public function create(): View
    {
        return view('operations.announcements.form', ['announcement' => null] + $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules(), $this->messages());
        $publish = $request->input('intent') === 'publish';

        $announcement = $this->manager->create($request->user(), $data, $publish);
        $failed = $this->manager->attachFiles($announcement, $request->user(), $request->file('files', []));

        return redirect()->route('announcements.show', $announcement)
            ->with('success', $publish ? __('Pengumuman diterbitkan.') : __('Draf pengumuman tersimpan.'))
            ->with('attach_errors', $failed);
    }

    public function show(Request $request, Announcement $announcement): View
    {
        $manages = $this->manages($request);
        abort_unless($manages || $announcement->isActive(), 404);

        $announcement->load(['category', 'creator', 'withdrawer', 'attachments.document.currentVersion']);

        if ($announcement->isActive()) {
            $this->manager->markRead($announcement, $request->user());
        }

        return view('operations.announcements.show', [
            'announcement' => $announcement,
            'manages' => $manages,
            'customerCategory' => $announcement->customer_category_id ? CustomerCategory::find($announcement->customer_category_id) : null,
            'readers' => $request->user()->hasPermission('announcements.manage')
                ? AnnouncementRead::with('user')->where('announcement_id', $announcement->id)->orderByDesc('read_at')->limit(50)->get()
                : collect(),
            'readCount' => $announcement->reads()->count(),
        ]);
    }

    public function edit(Announcement $announcement): View
    {
        return view('operations.announcements.form', ['announcement' => $announcement] + $this->formData());
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $data = $request->validate($this->rules(), $this->messages());
        $publish = $request->input('intent') === 'publish';

        $this->manager->update($announcement, $request->user(), $data, $publish);
        $failed = $this->manager->attachFiles($announcement, $request->user(), $request->file('files', []));

        return redirect()->route('announcements.show', $announcement)
            ->with('success', __('Pengumuman diperbarui.'))
            ->with('attach_errors', $failed);
    }

    public function withdraw(Request $request, Announcement $announcement): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']], ['reason.required' => __('Alasan wajib diisi.')]);

        $this->manager->withdraw($announcement, $request->user(), $data['reason']);

        return redirect()->route('announcements.show', $announcement)->with('success', __('Pengumuman ditarik.'));
    }

    public function republish(Request $request, Announcement $announcement): RedirectResponse
    {
        $this->manager->republish($announcement, $request->user());

        return redirect()->route('announcements.show', $announcement)->with('success', __('Pengumuman diterbitkan kembali.'));
    }

    public function destroyAttachment(Request $request, Announcement $announcement, AnnouncementAttachment $attachment): RedirectResponse
    {
        $this->manager->detach($announcement, $request->user(), $attachment);

        return redirect()->route('announcements.edit', $announcement)->with('success', __('Lampiran dilepas.'));
    }

    public function attachment(Request $request, Announcement $announcement, AnnouncementAttachment $attachment): Response
    {
        abort_unless($this->manages($request) || $announcement->isActive(), 404);
        abort_unless((int) $attachment->announcement_id === (int) $announcement->id, 404);

        $document = $attachment->document;
        $version = $document?->currentVersion;
        abort_if($version === null, 404);

        return $this->sender->send($request, $document, $version);
    }

    private function filterPhase($query, string $phase): void
    {
        match ($phase) {
            'draft' => $query->where('status', Announcement::STATUS_DRAFT),
            'withdrawn' => $query->where('status', Announcement::STATUS_WITHDRAWN),
            'scheduled' => $query->where('status', Announcement::STATUS_PUBLISHED)->where('publish_at', '>', now()),
            'expired' => $query->where('status', Announcement::STATUS_PUBLISHED)->where('publish_at', '<=', now())->whereNotNull('expires_at')->where('expires_at', '<=', now()),
            'active' => $query->active(),
        };
    }

    /** @return array<string, mixed> */
    private function formData(): array
    {
        return [
            'categories' => AnnouncementCategory::where('is_active', true)->orderBy('name')->get(),
            'customerCategories' => CustomerCategory::orderBy('name')->get(),
        ];
    }

    /** @return array<string, mixed> */
    private function rules(): array
    {
        return [
            'category_id' => ['required', Rule::exists('announcement_categories', 'id')],
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:10000'],
            'target_scope' => ['required', Rule::in(array_keys(Announcement::scopeLabels()))],
            'customer_category_id' => ['nullable', 'integer', Rule::exists(CustomerCategory::class, 'id')],
            'priority' => ['required', Rule::in(array_keys(Announcement::priorityLabels()))],
            'publish_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:publish_at'],
            'files' => ['nullable', 'array', 'max:5'],
            'files.*' => ['file', 'max:'.config('archive.max_kb'), 'mimes:'.implode(',', config('archive.extensions'))],
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'category_id.required' => __('Kategori wajib dipilih.'),
            'title.required' => __('Judul wajib diisi.'),
            'body.required' => __('Isi pengumuman wajib diisi.'),
            'target_scope.required' => __('Sasaran wajib dipilih.'),
            'priority.required' => __('Prioritas wajib dipilih.'),
            'publish_at.date' => __('Waktu terbit tidak valid.'),
            'expires_at.date' => __('Masa berlaku tidak valid.'),
            'expires_at.after' => __('Masa berlaku harus setelah waktu terbit.'),
            'files.max' => __('Maksimal 5 file sekali unggah.'),
            'files.*.uploaded' => __('File gagal diunggah. Pastikan ukurannya tidak melebihi 10 MB.'),
            'files.*.max' => __('Ukuran file maksimal 10 MB.'),
            'files.*.mimes' => __('Jenis file harus PDF, Word, Excel, CSV, atau gambar (JPG, PNG, WEBP).'),
        ];
    }
}
