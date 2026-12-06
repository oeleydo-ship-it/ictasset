<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactMessageController extends Controller
{
    public function index(Request $request): View
    {
        $query = ContactMessage::query()->latest();

        if ($request->filled('status') && array_key_exists((string) $request->input('status'), ContactMessage::STATUSES)) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('topic') && array_key_exists((string) $request->input('topic'), ContactMessage::TOPICS)) {
            $query->where('topic', (string) $request->input('topic'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('company', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%");
            });
        }

        $messages = $query->paginate(20)->withQueryString();

        $counts = [
            'all' => ContactMessage::query()->count(),
            'new' => ContactMessage::query()->where('status', 'new')->count(),
            'in_progress' => ContactMessage::query()->where('status', 'in_progress')->count(),
            'resolved' => ContactMessage::query()->where('status', 'resolved')->count(),
        ];

        return view('superadmin.support-messages.index', compact('messages', 'counts'));
    }

    public function show(ContactMessage $contactMessage): View
    {
        return view('superadmin.support-messages.show', ['message' => $contactMessage]);
    }

    public function update(Request $request, ContactMessage $contactMessage): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:new,in_progress,resolved,archived'],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $resolvedAt = $validated['status'] === 'resolved'
            ? ($contactMessage->resolved_at ?? now())
            : null;

        $contactMessage->update([
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? null,
            'resolved_at' => $resolvedAt,
        ]);

        return redirect()
            ->route('superadmin.support-messages.show', $contactMessage)
            ->with('success', 'Support inquiry updated.');
    }

    public function destroy(ContactMessage $contactMessage): RedirectResponse
    {
        $contactMessage->delete();

        return redirect()
            ->route('superadmin.support-messages.index')
            ->with('success', 'Support inquiry deleted.');
    }
}
