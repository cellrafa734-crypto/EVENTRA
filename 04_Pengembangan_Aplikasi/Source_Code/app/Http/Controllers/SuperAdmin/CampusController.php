<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CampusController extends Controller
{
    public function index(Request $request)
    {
        $campuses = Campus::withCount(['students', 'events', 'facilities'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('city', 'like', "%$s%")->orWhere('email', 'like', "%$s%")))
            ->latest()->paginate(10)->withQueryString();

        return view('super.campuses.index', ['campuses' => $campuses, 'counts' => Campus::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status')]);
    }

    public function show(Campus $campus)
    {
        $campus->loadCount(['students', 'events', 'facilities'])->load(['admins', 'verifier']);

        return view('super.campuses.show', compact('campus'));
    }

    /** Dokumen identitas hanya dapat diunduh Super Admin lewat route ini (disk privat). */
    public function document(Campus $campus)
    {
        abort_unless($campus->identity_document && Storage::disk('local')->exists($campus->identity_document), 404, 'Dokumen tidak ditemukan.');

        return Storage::disk('local')->response($campus->identity_document);
    }

    public function approve(Campus $campus)
    {
        abort_if($campus->status === 'approved', 422, 'Kampus sudah disetujui.');
        DB::transaction(function () use ($campus) {
            $campus->update(['status' => 'approved', 'rejection_reason' => null, 'verified_by' => auth()->id(), 'verified_at' => now()]);
            $campus->admins()->update(['is_active' => true]);
            $campus->admins->each(fn ($a) => NotificationService::send($a, 'campus', 'Kampus disetujui', 'Selamat, kampus Anda telah disetujui. Anda dapat mulai mengelola event dan fasilitas.', route('admin.dashboard')));
        });

        return redirect()->route('super.campuses.show', $campus)->with('success', "Kampus {$campus->name} disetujui dan akun Admin Kampus diaktifkan.");
    }

    public function reject(Request $request, Campus $campus)
    {
        $v = $request->validate(['rejection_reason' => 'required|string|min:5|max:1000'], ['rejection_reason.required' => 'Alasan penolakan wajib diisi.', 'rejection_reason.min' => 'Alasan penolakan minimal 5 karakter.']);
        DB::transaction(function () use ($campus, $v) {
            $campus->update(['status' => 'rejected', 'rejection_reason' => $v['rejection_reason'], 'verified_by' => auth()->id(), 'verified_at' => now()]);
            $campus->admins()->update(['is_active' => false]);
        });

        return redirect()->route('super.campuses.show', $campus)->with('success', "Pendaftaran {$campus->name} ditolak.");
    }
}
