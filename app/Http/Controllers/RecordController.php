<?php
namespace App\Http\Controllers;

use App\Enums\QueueStatus;
use App\Models\{Medicine, Registration};
use App\Services\RecordService;
use Illuminate\Http\Request;

class RecordController extends Controller
{
    public function index(Request $request)
    {
        $doctor = $request->user()->doctor()->firstOrFail();
        $registrations = Registration::with(['patient', 'queue', 'branch'])
            ->whereHas('schedule', fn ($q) => $q->where('doctor_id', $doctor->id))
            ->whereIn('status', [QueueStatus::Menunggu->legacyValue(), QueueStatus::Dipanggil->legacyValue()])->get();
        $medicines = Medicine::where('branch_id', $doctor->branch_id)->orderBy('nama_obat')->get();
        return view('records.index', compact('registrations', 'medicines'));
    }

    public function store(Request $request, Registration $registration, RecordService $svc)
    {
        // baris resep kosong diabaikan
        $request->merge(['items' => array_values(array_filter($request->input('items', []), fn ($i) => ! empty($i['medicine_id'])))]);
        $data = $request->validate(RecordService::rules());
        $svc->create($registration->load('schedule'), $request->user()->doctor()->firstOrFail(), $data);
        return back()->with('ok', 'Rekam medis tersimpan.');
    }
}
