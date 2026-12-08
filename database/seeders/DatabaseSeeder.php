<?php
namespace Database\Seeders;

use App\Models\{Branch, Doctor, Medicine, Patient, Role, Schedule, Specialty, User};
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roles = collect(['admin' => 'Administrator', 'pasien' => 'Pasien', 'dokter' => 'Dokter',
            'administrasi' => 'Petugas Administrasi', 'farmasi' => 'Petugas Farmasi', 'manajemen' => 'Manajemen'])
            ->map(fn ($d, $n) => Role::create(['nama_role' => $n, 'deskripsi' => $d]));

        $branches = collect([['Surabaya', 'Jl. Raya Darmo 10'], ['Sidoarjo', 'Jl. Pahlawan 5'], ['Mojokerto', 'Jl. Majapahit 21']])
            ->map(fn ($b) => Branch::create(['nama_branch' => 'RS Nusantara Medika '.$b[0], 'alamat' => $b[1], 'kota' => $b[0]]));

        $umum = Specialty::create(['nama_spesialisasi' => 'Umum']);
        $anak = Specialty::create(['nama_spesialisasi' => 'Anak']);

        $mk = fn (string $role, string $username, ?int $branch = null) => User::create([
            'role_id' => $roles[$role]->id, 'branch_id' => $branch, 'username' => $username,
            'password' => 'password', 'nama_lengkap' => ucfirst($username), 'email' => $username.'@nusantaramedika.test',
        ]);

        $mk('admin', 'admin');
        $mk('administrasi', 'petugas', $branches[0]->id);
        $mk('farmasi', 'farmasi', $branches[0]->id);
        $mk('manajemen', 'manajemen');
        $pasienUser = $mk('pasien', 'pasien');
        Patient::create(['user_id' => $pasienUser->id, 'no_rm' => Patient::nextRm(), 'nama' => 'Pasien Contoh',
            'nik' => '3578010101900001', 'tgl_lahir' => '1990-01-01', 'jenis_kelamin' => 'L',
            'alamat' => 'Surabaya', 'no_hp' => '081234567890']);

        // Akun demo pasien: username calson / password 12345678 (NIK diacak tiap seeding)
        $calson = User::create([
            'role_id' => $roles['pasien']->id, 'username' => 'calson', 'password' => '12345678',
            'nama_lengkap' => 'Calson Matthew Teny', 'email' => 'calson@nusantaramedika.test', 'no_hp' => '081234567891',
        ]);
        Patient::create(['user_id' => $calson->id, 'no_rm' => Patient::nextRm(), 'nama' => 'Calson Matthew Teny',
            'nik' => '3578'.str_pad((string) random_int(0, 999999999999), 12, '0', STR_PAD_LEFT),
            'tgl_lahir' => '2003-05-14', 'jenis_kelamin' => 'L', 'alamat' => 'Surabaya', 'no_hp' => '081234567891']);

        foreach ($branches as $i => $b) {
            $dUser = $mk('dokter', 'dokter'.($i + 1), $b->id);
            $doc = Doctor::create(['user_id' => $dUser->id, 'branch_id' => $b->id, 'specialty_id' => ($i % 2 ? $anak : $umum)->id,
                'nama_dokter' => 'dr. Contoh '.($i + 1), 'no_sip' => 'SIP-00'.($i + 1)]);
            foreach (range(0, 6) as $d) {
                Schedule::create(['doctor_id' => $doc->id, 'branch_id' => $b->id, 'tanggal' => now()->addDays($d)->toDateString(),
                    'jam_mulai' => '08:00', 'jam_selesai' => '12:00', 'kuota' => 20]);
            }
            foreach ([['Paracetamol 500mg', 200, 'tablet'], ['Amoxicillin 500mg', 120, 'kapsul']] as [$n, $s, $u]) {
                Medicine::create(['branch_id' => $b->id, 'nama_obat' => $n, 'stok' => $s, 'satuan' => $u]);
            }
        }

        $this->call(QueueDemoSeeder::class);
    }
}
