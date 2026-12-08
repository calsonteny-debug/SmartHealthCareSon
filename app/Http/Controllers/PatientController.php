<?php
namespace App\Http\Controllers;

use App\Http\Requests\PatientRequest;
use App\Models\Patient;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $patients = Patient::query()
            ->when($q, fn ($x) => $x->where(fn ($w) => $w->where('nama', 'like', "%$q%")->orWhere('nik', $q)->orWhere('no_rm', $q)))
            ->latest()->paginate(10)->withQueryString();
        return view('patients.index', compact('patients', 'q'));
    }

    public function create() { return view('patients.form', ['patient' => new Patient]); }

    public function store(PatientRequest $request)
    {
        Patient::create($request->validated() + ['no_rm' => Patient::nextRm()]);
        return redirect()->route('patients.index')->with('ok', 'Pasien berhasil ditambahkan.');
    }

    public function edit(Patient $patient) { return view('patients.form', compact('patient')); }

    public function update(PatientRequest $request, Patient $patient)
    {
        $patient->update($request->validated());
        return redirect()->route('patients.index')->with('ok', 'Data pasien diperbarui.');
    }

    public function destroy(Patient $patient)
    {
        if ($patient->registrations()->exists()) {
            return back()->withErrors(['hapus' => 'Pasien sudah punya riwayat pendaftaran dan tidak dapat dihapus.']);
        }
        $patient->delete();
        return back()->with('ok', 'Pasien dihapus.');
    }
}
