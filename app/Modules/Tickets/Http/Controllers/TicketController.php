<?php

namespace App\Modules\Tickets\Http\Controllers;

use App\Models\User;
use App\Modules\Archive\Services\DocumentFileSender;
use App\Modules\Tickets\Models\Ticket;
use App\Modules\Tickets\Models\TicketAttachment;
use App\Modules\Tickets\Services\TicketManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class TicketController
{
    public function __construct(private TicketManager $manager, private DocumentFileSender $sender)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $category = (string) $request->query('category', '');
        $module = (string) $request->query('module', '');
        $scope = (string) $request->query('scope', '');

        $query = Ticket::visibleTo($user)->with(['customer', 'assignee']);

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function ($q) use ($like) {
                $q->where('ticket_code', 'like', $like)->orWhere('subject', 'like', $like)->orWhere('reporter_name', 'like', $like)
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $like)->orWhere('member_code', 'like', $like));
            });
        }

        if (array_key_exists($status, Ticket::statusLabels())) {
            $query->where('status', $status);
        } elseif ($status === 'open') {
            $query->whereNotIn('status', [Ticket::DONE, Ticket::REJECTED]);
        } else {
            $status = '';
        }

        $category = array_key_exists($category, Ticket::categoryLabels()) ? $category : '';
        $module = array_key_exists($module, Ticket::moduleLabels()) ? $module : '';

        if ($category !== '') {
            $query->where('category', $category);
        }

        if ($module !== '') {
            $query->where('module', $module);
        }

        if ($scope === 'mine') {
            $query->where('assigned_to', $user->id);
        } elseif ($scope === 'unassigned') {
            $query->whereNull('assigned_to');
        } else {
            $scope = '';
        }

        $counts = Ticket::visibleTo($user)->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status');

        return view('tickets.index', [
            'tickets' => $query->orderByRaw("CASE WHEN status IN ('selesai','ditolak') THEN 1 ELSE 0 END")->orderByDesc('id')->paginate(20)->withQueryString(),
            'counts' => $counts,
            'search' => $search, 'status' => $status, 'category' => $category, 'module' => $module, 'scope' => $scope,
        ]);
    }

    public function create(): View
    {
        return view('tickets.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'member_code' => ['nullable', 'string', 'max:30'],
            'reporter_name' => ['nullable', 'string', 'max:150'],
            'category' => ['required', Rule::in(array_keys(Ticket::categoryLabels()))],
            'module' => ['required', Rule::in(array_keys(Ticket::moduleLabels()))],
            'subject' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:5000'],
            'files' => ['nullable', 'array', 'max:5'],
            'files.*' => $this->fileRules(),
        ], $this->messages());

        $ticket = $this->manager->create($request->user(), $data);
        $failed = $this->manager->attachFiles($ticket, $request->user(), $request->file('files', []));

        return redirect()->route('tickets.show', $ticket)
            ->with('success', __('Tiket :code dibuat.', ['code' => $ticket->ticket_code]))
            ->with('attach_errors', $failed);
    }

    public function show(Request $request, Ticket $ticket): View
    {
        $user = $request->user();
        abort_unless($ticket->canBeSeenBy($user), 404);

        $ticket->load(['customer', 'assignee', 'creator', 'messages.sender', 'messages.attachments.document.currentVersion', 'attachments.document.currentVersion', 'histories.actor']);

        $manage = $user->hasPermission('tickets.manage');

        return view('tickets.show', [
            'ticket' => $ticket,
            'canWork' => $ticket->canBeWorkedOnBy($user),
            'canManage' => $manage,
            'assignable' => $manage
                ? User::orderBy('name')->get()->filter(fn (User $u) => $u->hasPermission('tickets.edit'))->values()
                : collect(),
        ]);
    }

    public function message(Request $request, Ticket $ticket): RedirectResponse
    {
        abort_unless($ticket->canBeWorkedOnBy($request->user()), 403);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:5000'],
            'is_internal' => ['nullable', 'boolean'],
            'files' => ['nullable', 'array', 'max:3'],
            'files.*' => $this->fileRules(),
        ], $this->messages());

        $message = $this->manager->addMessage($ticket, $request->user(), $data['message'], (bool) ($data['is_internal'] ?? false));
        $failed = $this->manager->attachFiles($ticket, $request->user(), $request->file('files', []), $message);

        return redirect()->route('tickets.show', $ticket)->with('success', __('Pesan terkirim.'))->with('attach_errors', $failed);
    }

    public function status(Request $request, Ticket $ticket): RedirectResponse
    {
        abort_unless($ticket->canBeWorkedOnBy($request->user()), 403);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Ticket::statusLabels()))],
            'note' => ['nullable', 'string', 'max:1000'],
        ], ['status.required' => __('Status wajib dipilih.')]);

        $this->manager->changeStatus($ticket, $request->user(), $data['status'], $data['note'] ?? null);

        return redirect()->route('tickets.show', $ticket)->with('success', __('Status tiket diperbarui.'));
    }

    /** Petugas mengambil tiket yang belum ditugaskan. */
    public function take(Request $request, Ticket $ticket): RedirectResponse
    {
        abort_unless($ticket->canBeWorkedOnBy($request->user()) && $ticket->assigned_to === null, 403);

        $this->manager->assign($ticket, $request->user(), $request->user()->id);

        return redirect()->route('tickets.show', $ticket)->with('success', __('Tiket sekarang menjadi tanggung jawab Anda.'));
    }

    public function assign(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate(['assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')]]);

        $this->manager->assign($ticket, $request->user(), isset($data['assigned_to']) ? (int) $data['assigned_to'] : null);

        return redirect()->route('tickets.show', $ticket)->with('success', __('Penugasan diperbarui.'));
    }

    public function reopen(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']], ['reason.required' => __('Alasan wajib diisi.')]);

        $this->manager->reopen($ticket, $request->user(), $data['reason']);

        return redirect()->route('tickets.show', $ticket)->with('success', __('Tiket dibuka kembali.'));
    }

    public function attachment(Request $request, Ticket $ticket, TicketAttachment $attachment): Response
    {
        abort_unless($ticket->canBeSeenBy($request->user()), 404);
        abort_unless((int) $attachment->ticket_id === (int) $ticket->id, 404);

        $document = $attachment->document;
        $version = $document?->currentVersion;
        abort_if($version === null, 404);

        return $this->sender->send($request, $document, $version);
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
            'category.required' => __('Kategori wajib dipilih.'),
            'module.required' => __('Modul wajib dipilih.'),
            'subject.required' => __('Perihal wajib diisi.'),
            'description.required' => __('Uraian wajib diisi.'),
            'message.required' => __('Pesan wajib diisi.'),
            'files.max' => __('Jumlah file melebihi batas.'),
            'files.*.uploaded' => __('File gagal diunggah. Pastikan ukurannya tidak melebihi 10 MB.'),
            'files.*.max' => __('Ukuran file maksimal 10 MB.'),
            'files.*.mimes' => __('Jenis file harus PDF, Word, Excel, CSV, atau gambar (JPG, PNG, WEBP).'),
        ];
    }
}
