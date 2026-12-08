<?php
namespace App\Http\Controllers;

use App\Models\{Branch, Medicine};

// Halaman farmasi; operasi tambah/ubah/hapus dilakukan via Fetch ke REST API.
class MedicineController extends Controller
{
    public function index()
    {
        $user = request()->user();
        $own = $user->hasRole('farmasi');
        return view('medicines.index', [
            'medicines' => Medicine::with('branch')->when($own, fn ($q) => $q->where('branch_id', $user->branch_id))->orderBy('nama_obat')->get(),
            'branches' => $own ? Branch::whereKey($user->branch_id)->get() : Branch::all(),
        ]);
    }
}
