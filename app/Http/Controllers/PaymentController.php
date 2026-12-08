<?php
namespace App\Http\Controllers;

use App\Models\Registration;
use App\Services\BpjsService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index()
    {
        $registrations = Registration::with(['patient', 'queue', 'payment'])
            ->where('status', '!=', 'batal')
            ->where(fn ($q) => $q->doesntHave('payment')->orWhereHas('payment', fn ($p) => $p->where('status', 'pending_bpjs')))
            ->latest()->paginate(10);
        return view('payments.index', compact('registrations'));
    }

    public function store(Request $request, Registration $registration, BpjsService $bpjs)
    {
        $d = $request->validate(['metode_bayar' => ['required', 'in:tunai,transfer,bpjs'], 'jumlah' => ['required', 'integer', 'min:0', 'max:100000000']]);
        if ($d['metode_bayar'] === 'bpjs') {
            $p = $bpjs->claim($registration, $d['jumlah']);
            $msg = $p->status === 'lunas' ? 'Klaim BPJS berhasil ('.$p->bpjs_reference.').'
                : 'API BPJS tidak merespons. Pembayaran dicatat sementara dan akan diklaim ulang.';
        } else {
            $registration->payment()->updateOrCreate([], $d + ['status' => 'lunas', 'tanggal_bayar' => now()]);
            $msg = 'Pembayaran tercatat.';
        }
        return back()->with('ok', $msg);
    }
}
