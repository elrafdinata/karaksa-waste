<?php

namespace App\Modules\Operations\Http\Controllers;

use App\Models\User;
use App\Modules\Archive\Models\DocumentLink;
use App\Modules\Archive\Services\DocumentFileSender;
use App\Modules\Operations\Models\OperationalLog;
use App\Modules\Operations\Models\OperationalLogAttachment;
use App\Modules\Operations\Services\OperationalLogManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class OperationalLogController
{
    public function __construct(private OperationalLogManager $manager, private DocumentFileSender $sender)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $module = (string) $request->query('module', '');
        $status = (string) $request->query('status', '');

        $query = OperationalLog::with(['pic'])->withCount('attachments');

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function ($q) use ($like) {
                $q->where('activity_code', 'like', $like)->orWhere('activity', 'like', $like)
                    ->orWhere('description', 'like', $like)->orWhere('issues', 'like', $like);
            });
        }

        if (array_key_exists($module, OperationalLog::moduleLabels())) {
            $query->where('module', $module);
        } else {
            $module = '';
        }

        if (array_key_exists($status, OperationalLog::statusLabels())) {
            $query->where('status', $status);
        } else {
            $status = '';
        }

        if ($request->filled('from') && strtotime((string) $request->query('from'))) {
            $query->whereDate('activity_at', '>=', $request->query('from'));
        }

        if ($request->filled('to') && strtotime((string) $request->query('to'))) {
            $query->whereDate('activity_at', '<=', $request->query('to'));
        }

        return view('operations.logs.index', [
            'logs' => $query->orderByDesc('activity_at')->orderByDesc('id')->paginate(20)->withQueryString(),
            'search' => $search, 'module' => $module, 'status' => $status,
            'from' => (string) $request->query('from', ''), 'to' => (string) $request->query('to', ''),
        ]);
    }

    public function create(Request $request): View
    {
        return view('operations.logs.form', ['log' => null] + $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules(true), $this->messages());

        $log = $this->manager->create($request->user(), $data);

        $failed = $this->manager->attachFiles($log, $request->user(), $request->file('files', []));

        return redirect()->route('oplog.show', $log)
            ->with('success', __('Catatan :code tersimpan.', ['code' => $log->activity_code]))
            ->with('attach_errors', $failed);
    }

    public function show(Request $request, OperationalLog $log): View
    {
        $log->load(['pic', 'creator', 'attachments.document.currentVersion']);

        return view('operations.logs.show', [
            'log' => $log,
            'canChange' => $log->canBeChangedBy($request->user()),
        ]);
    }

    public function edit(Request $request, OperationalLog $log): View
    {
        abort_unless($log->canBeChangedBy($request->user()), 403);

        return view('operations.logs.form', ['log' => $log] + $this->formData());
    }

    public function update(Request $request, OperationalLog $log): RedirectResponse
    {
        abort_unless($log->canBeChangedBy($request->user()), 403);

        $data = $request->validate($this->rules(false), $this->messages());

        $this->manager->update($log, $request->user(), $data);

        return redirect()->route('oplog.show', $log)->with('success', __('Catatan diperbarui.'));
    }

    public function storeAttachment(Request $request, OperationalLog $log): RedirectResponse
    {
        abort_unless($log->canBeChangedBy($request->user()), 403);

        $request->validate([
            'files' => ['nullable', 'array', 'max:5'],
            'files.*' => $this->fileRules(),
            'document_code' => ['nullable', 'string', 'max:30'],
        ], $this->messages());

        $files = $request->file('files', []);
        $code = trim((string) $request->input('document_code', ''));

        if ($files === [] && $code === '') {
            return back()->withErrors(['files' => __('Pilih file atau isi kode dokumen arsip.')]);
        }

        $failed = $this->manager->attachFiles($log, $request->user(), $files);

        if ($code !== '') {
            $this->manager->attachExisting($log, $request->user(), $code);
        }

        return redirect()->route('oplog.show', $log)->with('success', __('Lampiran diproses.'))->with('attach_errors', $failed);
    }

    public function destroyAttachment(Request $request, OperationalLog $log, OperationalLogAttachment $attachment): RedirectResponse
    {
        abort_unless($log->canBeChangedBy($request->user()), 403);

        $this->manager->detach($log, $request->user(), $attachment);

        return redirect()->route('oplog.show', $log)->with('success', __('Lampiran dilepas dari catatan.'));
    }

    public function attachment(Request $request, OperationalLog $log, OperationalLogAttachment $attachment): Response
    {
        abort_unless((int) $attachment->log_id === (int) $log->id, 404);

        $document = $attachment->document;
        $version = $document?->currentVersion;
        abort_if($version === null, 404);

        return $this->sender->send($request, $document, $version);
    }

    /** @return array<string, mixed> */
    private function formData(): array
    {
        return [
            'users' => User::orderBy('name')->get()->filter(fn (User $u) => $u->hasPermission('daily_logs.create'))->values(),
            'linkTargets' => DocumentLink::targets(),
        ];
    }

    /** @return array<string, mixed> */
    private function rules(bool $withFiles): array
    {
        $rules = [
            'module' => ['required', Rule::in(array_keys(OperationalLog::moduleLabels()))],
            'activity_at' => ['required', 'date', 'before_or_equal:now'],
            'activity' => ['required', 'string', 'max:200'],
            'pic_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'description' => ['required', 'string', 'max:5000'],
            'result' => ['nullable', 'string', 'max:3000'],
            'issues' => ['nullable', 'string', 'max:3000', 'required_if:status,'.OperationalLog::STATUS_ISSUE],
            'status' => ['required', Rule::in(array_keys(OperationalLog::statusLabels()))],
            'ref_type' => ['nullable', Rule::in(array_keys(DocumentLink::targets()))],
            'ref_code' => ['nullable', 'string', 'max:50'],
        ];

        if ($withFiles) {
            $rules['files'] = ['nullable', 'array', 'max:5'];
            $rules['files.*'] = $this->fileRules();
        }

        return $rules;
    }

    /** @return list<string> */
    private function fileRules(): array
    {
        return ['file', 'max:'.config('archive.max_kb'), 'mimes:'.implode(',', config('archive.extensions'))];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'module.required' => __('Modul wajib dipilih.'),
            'activity_at.required' => __('Waktu kegiatan wajib diisi.'),
            'activity_at.date' => __('Waktu kegiatan tidak valid.'),
            'activity_at.before_or_equal' => __('Waktu kegiatan tidak boleh di masa depan.'),
            'activity.required' => __('Nama kegiatan wajib diisi.'),
            'pic_id.required' => __('PIC wajib dipilih.'),
            'description.required' => __('Deskripsi wajib diisi.'),
            'status.required' => __('Status wajib dipilih.'),
            'issues.required_if' => __('Kendala wajib diisi bila status Terkendala.'),
            'files.max' => __('Maksimal 5 file sekali unggah.'),
            'files.*.uploaded' => __('File gagal diunggah. Pastikan ukurannya tidak melebihi 10 MB.'),
            'files.*.max' => __('Ukuran file maksimal 10 MB.'),
            'files.*.mimes' => __('Jenis file harus PDF, Word, Excel, CSV, atau gambar (JPG, PNG, WEBP).'),
        ];
    }
}
