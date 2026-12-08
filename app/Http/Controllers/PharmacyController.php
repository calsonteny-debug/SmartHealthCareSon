<?php
namespace App\Http\Controllers;

use App\Models\{Prescription, PrescriptionDetail};
use Illuminate\Http\Request;

// Modul farmasi: Resep Masuk, penyerahan obat, riwayat Pengeluaran Obat.
class PharmacyController extends Controller
{
    private function visible(Request $request)
    {
        $user = $request->user();

        return Prescription::query()
            ->with(['medicalRecord.registration.patient', 'medicalRecord.registration.branch', 'medicalRecord.doctor', 'details.medicine'])
            ->when($user->hasRole('farmasi'), fn ($q) => $q->whereHas(
                'medicalRecord.registration', fn ($r) => $r->where('branch_id', $user->branch_id)
            ));
    }

    public function prescriptions(Request $request)
    {
        return view('pharmacy.prescriptions', [
            'prescriptions' => $this->visible($request)->where('status', Prescription::MENUNGGU)->oldest()->get(),
        ]);
    }

    public function dispense(Request $request, Prescription $prescription)
    {
        $found = $this->visible($request)->whereKey($prescription->id)->first();
        abort_if(! $found, 403, 'Resep ini bukan dari cabang Anda.');

        if ($found->status === Prescription::DISERAHKAN) {
            return back()->withErrors(['resep' => 'Resep ini sudah diserahkan sebelumnya.']);
        }
        $found->update([
            'status' => Prescription::DISERAHKAN,
            'diserahkan_at' => now(),
            'diserahkan_by' => $request->user()->id,
        ]);

        return back()->with('ok', 'Obat untuk '.$found->medicalRecord->registration->patient->nama.' sudah diserahkan.');
    }

    public function dispensed(Request $request)
    {
        $list = $this->visible($request)->where('status', Prescription::DISERAHKAN)
            ->with('dispenser')->orderByDesc('diserahkan_at')->limit(100)->get();

        $hariIni = PrescriptionDetail::query()
            ->whereIn('prescription_id', $list->filter(fn ($p) => $p->diserahkan_at?->isToday())->pluck('id'))
            ->with('medicine')->get()
            ->groupBy('medicine_id')
            ->map(fn ($rows) => ['obat' => $rows->first()->medicine->nama_obat, 'satuan' => $rows->first()->medicine->satuan, 'jumlah' => $rows->sum('jumlah')])
            ->sortBy('obat')->values();

        return view('pharmacy.dispensed', ['prescriptions' => $list, 'hariIni' => $hariIni]);
    }
}
