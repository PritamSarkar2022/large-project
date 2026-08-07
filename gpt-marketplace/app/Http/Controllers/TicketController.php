<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $query = Ticket::where('user_id', Auth::id());

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $tickets = $query->with(['category'])
            ->orderBy('updated_at', 'desc')
            ->paginate(20);

        return view('support.tickets.index', compact('tickets'));
    }

    public function create()
    {
        $categories = \App\Models\TicketCategory::where('active', true)->get();
        return view('support.tickets.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:255',
            'category_id' => 'required|exists:ticket_categories,id',
            'priority' => 'required|in:low,medium,high',
            'message' => 'required|string|max:5000',
            'attachments.*' => 'nullable|file|max:5120',
        ]);

        DB::beginTransaction();
        try {
            $ticket = Ticket::create([
                'user_id' => Auth::id(),
                'subject' => $request->subject,
                'category_id' => $request->category_id,
                'priority' => $request->priority,
                'status' => 'open',
                'ticket_number' => 'TKT-' . strtoupper(uniqid()),
            ]);

            $attachmentPaths = [];
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $attachmentPaths[] = $file->store('ticket-attachments', 'public');
                }
            }

            TicketMessage::create([
                'ticket_id' => $ticket->id,
                'user_id' => Auth::id(),
                'message' => $request->message,
                'attachments' => $attachmentPaths,
                'is_admin' => false,
            ]);

            DB::commit();

            return redirect()->route('tickets.show', $ticket)
                ->with('success', 'Ticket created successfully. Ticket Number: ' . $ticket->ticket_number);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    public function show(Ticket $ticket)
    {
        if ($ticket->user_id !== Auth::id()) {
            abort(403);
        }

        $ticket->load(['messages.user', 'category']);
        
        return view('support.tickets.show', compact('ticket'));
    }

    public function reply(Request $request, Ticket $ticket)
    {
        if ($ticket->user_id !== Auth::id()) {
            abort(403);
        }

        if ($ticket->status === 'closed') {
            return back()->withErrors(['error' => 'Cannot reply to closed ticket']);
        }

        $request->validate([
            'message' => 'required|string|max:5000',
            'attachments.*' => 'nullable|file|max:5120',
        ]);

        DB::beginTransaction();
        try {
            $attachmentPaths = [];
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $attachmentPaths[] = $file->store('ticket-attachments', 'public');
                }
            }

            TicketMessage::create([
                'ticket_id' => $ticket->id,
                'user_id' => Auth::id(),
                'message' => $request->message,
                'attachments' => $attachmentPaths,
                'is_admin' => false,
            ]);

            // Reopen if was on hold
            if ($ticket->status === 'on_hold') {
                $ticket->update(['status' => 'open']);
            }

            DB::commit();

            return back()->with('success', 'Reply sent successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function close(Ticket $ticket)
    {
        if ($ticket->user_id !== Auth::id()) {
            abort(403);
        }

        $ticket->update(['status' => 'closed']);

        return back()->with('success', 'Ticket closed');
    }
}
