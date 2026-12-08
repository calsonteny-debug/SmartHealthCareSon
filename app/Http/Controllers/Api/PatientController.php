<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PatientRequest;
use App\Models\Patient;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        return Patient::when($q, fn ($x) => $x->where('nama', 'like', "%$q%")->orWhere('nik', $q))->latest()->paginate(15);
    }

    public function show(Patient $patient) { return $patient; }

    public function store(PatientRequest $request)
    {
        return response()->json(Patient::create($request->validated() + ['no_rm' => Patient::nextRm()]), 201);
    }

    public function update(PatientRequest $request, Patient $patient)
    {
        $patient->update($request->validated());
        return $patient;
    }

    public function destroy(Patient $patient)
    {
        if ($patient->registrations()->exists()) {
            return response()->json(['message' => 'Pasien punya riwayat pendaftaran, tidak dapat dihapus.'], 409);
        }
        $patient->delete();
        return response()->noContent();
    }
}
