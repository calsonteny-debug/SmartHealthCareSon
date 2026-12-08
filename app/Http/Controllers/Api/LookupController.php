<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\{Branch, Doctor, Queue, Registration, Schedule};
use Illuminate\Http\Request;

class LookupController extends Controller
{
    public function branches(Request $request)
    {
        return Branch::query()
            ->when($request->user()->hasRole('administrasi'), fn ($q) => $q->whereKey($request->user()->branch_id))
            ->orderBy('nama_branch')->get(['id', 'nama_branch', 'kota']);
    }

    public function doctors(Request $request)
    {
        $request->validate(['branch_id' => 'required|integer|exists:branches,id']);
        abort_unless(
            ! $request->user()->hasRole('administrasi') || (int) $request->branch_id === (int) $request->user()->branch_id,
            403,
            'Petugas hanya dapat melihat dokter dari cabangnya.'
        );
        return Doctor::with('specialty:id,nama_spesialisasi')->where('branch_id', $request->branch_id)
            ->get(['id', 'nama_dokter', 'specialty_id']);
    }

    public function schedules(Request $request)
    {
        $request->validate(['doctor_id' => 'required|integer|exists:doctors,id']);
        abort_unless(
            ! $request->user()->hasRole('administrasi')
                || Doctor::whereKey($request->doctor_id)->where('branch_id', $request->user()->branch_id)->exists(),
            403,
            'Petugas hanya dapat melihat jadwal dokter dari cabangnya.'
        );
        return Schedule::where('doctor_id', $request->doctor_id)->where('status', 'aktif')
            ->whereDate('tanggal', '>=', today())->orderBy('tanggal')->get()
            ->map(fn ($s) => [
                'id' => $s->id, 'tanggal' => $s->tanggal->toDateString(), 'jam' => substr($s->jam_mulai, 0, 5).'-'.substr($s->jam_selesai, 0, 5),
                'sisa_kuota' => max(0, $s->kuota - Queue::whereHas('registration', fn ($q) => $q->where('schedule_id', $s->id))->count()),
            ]);
    }

    /** Status antrean untuk polling oleh pasien (hanya miliknya sendiri; staf boleh semua). */
    public function queue(Request $request, Registration $registration)
    {
        $u = $request->user();
        $own = $registration->patient()->where('user_id', $u->id)->exists();
        $doctorOwns = $u->hasRole('dokter')
            && $registration->schedule()->whereHas('doctor', fn ($q) => $q->where('user_id', $u->id))->exists();
        abort_unless(
            ($u->hasRole('pasien') && $own)
            || ($u->hasRole('dokter') && $doctorOwns)
            || $u->hasRole('admin', 'administrasi'),
            403,
            'Anda tidak dapat melihat antrean ini.'
        );
        $q = $registration->queue;
        return ['registration_id' => $registration->id, 'status_pendaftaran' => $registration->status,
            'nomor_antrean' => $q?->nomor_antrean, 'status_antrean' => $q?->effectiveStatus(),
            'status_antrean_label' => $q?->statusLabel()];
    }
}
