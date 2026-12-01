<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class FacilityController extends Controller
{
    private function own(Facility $f): Facility { abort_unless($f->campus_id === $this->cid(), 404); return $f; }

    public function index(Request $request)
    {
        $facilities = Facility::where('campus_id', $this->cid())
            ->withCount(['schedules as upcoming' => fn ($q) => $q->where('status', 'scheduled')->whereDate('use_date', '>=', today())])
            ->when($request->q, fn ($q, $s) => $q->where('name', 'like', "%$s%"))
            ->when($request->type, fn ($q, $s) => $q->where('type', $s))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->orderBy('name')->paginate(9)->withQueryString();

        return view('admin.facilities.index', compact('facilities'));
    }

    public function create() { return view('admin.facilities.form', ['facility' => null]); }
    public function edit(Facility $facility) { return view('admin.facilities.form', ['facility' => $this->own($facility)]); }

    public function show(Request $request, Facility $facility)
    {
        $this->own($facility);
        $date = $request->query('date', today()->format('Y-m-d'));
        try { $date = \Carbon\Carbon::parse($date)->format('Y-m-d'); } catch (\Throwable) { $date = today()->format('Y-m-d'); }

        return view('admin.facilities.show', [
            'facility' => $facility, 'date' => $date,
            'daySchedules' => $facility->schedules()->with('event')->where('status', 'scheduled')->whereDate('use_date', $date)->orderBy('start_time')->get(),
            'upcoming' => $facility->schedules()->with('event')->where('status', 'scheduled')->whereDate('use_date', '>', $date)->orderBy('use_date')->orderBy('start_time')->take(8)->get(),
        ]);
    }

    private function rules(): array
    {
        return [
            'name' => 'required|string|max:255', 'type' => ['required', Rule::in(array_keys(Facility::TYPES))],
            'capacity' => 'required|integer|min:1|max:100000', 'location' => 'required|string|max:255', 'description' => 'nullable|string|max:2000',
            'status' => ['required', Rule::in(array_keys(Facility::STATUSES))], 'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }

    public function store(Request $request)
    {
        $v = $request->validate($this->rules(), ['photo.max' => 'Ukuran foto maksimal 2 MB.', 'photo.mimes' => 'Foto harus JPG, PNG, atau WEBP.', 'photo.image' => 'Berkas harus berupa gambar.']);
        if ($request->hasFile('photo')) $v['photo'] = $request->file('photo')->store('facilities', 'public');
        Facility::create($v + ['campus_id' => $this->cid()]);

        return redirect()->route('admin.facilities.index')->with('success', 'Fasilitas ditambahkan.');
    }

    public function update(Request $request, Facility $facility)
    {
        $this->own($facility);
        $v = $request->validate($this->rules(), ['photo.max' => 'Ukuran foto maksimal 2 MB.']);
        if ($request->hasFile('photo')) {
            $new = $request->file('photo')->store('facilities', 'public');
            if ($facility->photo) Storage::disk('public')->delete($facility->photo);
            $v['photo'] = $new;
        }
        $facility->update($v);

        return redirect()->route('admin.facilities.index')->with('success', 'Fasilitas diperbarui.');
    }

    public function destroy(Facility $facility)
    {
        $this->own($facility);
        if ($facility->schedules()->where('status', 'scheduled')->whereDate('use_date', '>=', today())->exists()) {
            return back()->with('error', 'Fasilitas masih memiliki jadwal penggunaan. Batalkan jadwal terlebih dahulu.');
        }
        if ($facility->photo) Storage::disk('public')->delete($facility->photo);
        $facility->delete();

        return redirect()->route('admin.facilities.index')->with('success', 'Fasilitas dihapus.');
    }
}
