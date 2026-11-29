<?php

namespace App\Modules\Help\Http\Controllers;

use App\Modules\Help\Models\HelpArticle;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Modules\Tickets\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Menautkan panduan Pusat Bantuan ke tiket pengaduan. */
class TicketGuideController
{
    public function __construct(private AuditLogger $audit)
    {
    }

    public function store(Request $request, Ticket $ticket): RedirectResponse
    {
        abort_unless($ticket->canBeWorkedOnBy($request->user()), 403);

        $data = $request->validate(['article_id' => ['required', 'integer']], ['article_id.required' => __('Pilih panduan yang akan ditautkan.')]);

        $article = HelpArticle::visibleTo($request->user())->where('status', HelpArticle::PUBLISHED)->whereKey($data['article_id'])->first();

        if (! $article) {
            return back()->withErrors(['article_id' => __('Panduan tidak ditemukan.')]);
        }

        $inserted = DB::table('ticket_help_articles')->insertOrIgnore([
            'ticket_id' => $ticket->id, 'article_id' => $article->id, 'linked_by' => $request->user()->id, 'created_at' => now(),
        ]);

        if ($inserted) {
            $this->audit->record('ticket.guide_linked', 'tickets', [
                'actor' => $request->user(), 'entity_type' => 'ticket', 'entity_id' => $ticket->id,
                'after' => ['ticket_code' => $ticket->ticket_code, 'article' => $article->title],
            ]);
        }

        return redirect()->route('tickets.show', $ticket)->with('success', __('Panduan ditautkan ke tiket.'));
    }

    public function destroy(Request $request, Ticket $ticket, HelpArticle $article): RedirectResponse
    {
        abort_unless($ticket->canBeWorkedOnBy($request->user()), 403);

        $deleted = DB::table('ticket_help_articles')->where('ticket_id', $ticket->id)->where('article_id', $article->id)->delete();

        if ($deleted) {
            $this->audit->record('ticket.guide_unlinked', 'tickets', [
                'actor' => $request->user(), 'entity_type' => 'ticket', 'entity_id' => $ticket->id,
                'before' => ['ticket_code' => $ticket->ticket_code, 'article' => $article->title],
            ]);
        }

        return redirect()->route('tickets.show', $ticket)->with('success', __('Tautan panduan dilepas.'));
    }
}
