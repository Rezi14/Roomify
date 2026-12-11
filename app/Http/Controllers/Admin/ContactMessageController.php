<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Services\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactMessageController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->input('status');

        $messages = ContactMessage::with('user')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE WHEN status = 'unread' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $unreadCount = ContactMessage::where('status', 'unread')->count();

        return view('Admin.messages.index', compact('messages', 'unreadCount', 'status'));
    }

    public function show(ContactMessage $message): View
    {
        if ($message->status === 'unread') {
            $message->update(['status' => 'read']);
        }

        return view('Admin.messages.show', compact('message'));
    }

    public function reply(Request $request, ContactMessage $message): RedirectResponse
    {
        $validated = $request->validate([
            'admin_reply' => ['required', 'string', 'max:5000'],
        ]);

        $message->update([
            'admin_reply' => $validated['admin_reply'],
            'status' => 'replied',
            'replied_at' => Carbon::now(),
        ]);

        ActivityLogger::log(
            action: 'contact.replied',
            description: "Admin membalas pesan kontak #{$message->id_message} dari {$message->email}.",
            subject: $message
        );

        return redirect()->route('admin.messages.show', $message->id_message)
            ->with('success', 'Balasan berhasil disimpan.');
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        $id = $message->id_message;
        $message->delete();

        ActivityLogger::log(
            action: 'contact.deleted',
            description: "Admin menghapus pesan kontak #{$id}."
        );

        return redirect()->route('admin.messages.index')
            ->with('success', 'Pesan kontak berhasil dihapus.');
    }
}
