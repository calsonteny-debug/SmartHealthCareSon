<?php
namespace App\Http\Controllers;

use App\Models\{Branch, Medicine};

// Halaman farmasi; operasi tambah/ubah/hapus dilakukan via Fetch ke REST API.
class MedicineController extends Controller
{
    public function index()
    {
        return view('medicines.index', ['medicines' => Medicine::with('branch')->orderBy('nama_obat')->get(), 'branches' => Branch::all()]);
    }
}
