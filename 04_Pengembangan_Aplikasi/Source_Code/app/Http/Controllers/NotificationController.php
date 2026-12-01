<?php

namespace App\Http\Controllers;

class NotificationController extends Controller
{
    public function index()
    {
        return view('notifications.index', ['items' => auth()->user()->appNotifications()->latest()->paginate(15)]);
    }

    public function read(string $id)
    {
        $n = auth()->user()->appNotifications()->findOrFail($id);
        $n->update(['read_at' => $n->read_at ?? now()]);

        return $n->url ? redirect($n->url) : back();
    }

    public function readAll()
    {
        auth()->user()->appNotifications()->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
