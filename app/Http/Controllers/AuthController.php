<?php
namespace App\Http\Controllers;

use App\Models\{Patient, Role, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function showLogin() { return view('auth.login'); }

    public function login(Request $request)
    {
        $cred = $request->validate(['username' => ['required', 'string', 'max:40'], 'password' => ['required', 'string']]);
        if (! Auth::attempt($cred, $request->boolean('remember'))) {
            return back()->withErrors(['username' => 'Username atau password salah.'])->onlyInput('username');
        }
        $request->session()->regenerate();
        $this->issueToken($request);
        return redirect()->intended(route('dashboard'));
    }

    public function showRegister() { return view('auth.register'); }

    public function register(Request $request)
    {
        $d = $request->validate([
            'username' => ['required', 'alpha_dash', 'max:40', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'nama' => ['required', 'string', 'max:100'],
            'nik' => ['required', 'digits:16', Rule::unique('patients', 'nik')],
            'tgl_lahir' => ['required', 'date', 'before:today'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'alamat' => ['required', 'string', 'max:255'],
            'no_hp' => ['required', 'regex:/^(\+62|0)[0-9]{8,13}$/'],
        ], ['nik.unique' => 'NIK sudah terdaftar di salah satu cabang.']);

        $user = DB::transaction(function () use ($d) {
            $user = User::create([
                'role_id' => Role::where('nama_role', 'pasien')->firstOrFail()->id,
                'username' => $d['username'], 'email' => $d['email'], 'password' => $d['password'],
                'nama_lengkap' => $d['nama'], 'no_hp' => $d['no_hp'],
            ]);
            Patient::create([
                'user_id' => $user->id, 'no_rm' => Patient::nextRm(), 'nama' => $d['nama'], 'nik' => $d['nik'],
                'tgl_lahir' => $d['tgl_lahir'], 'jenis_kelamin' => $d['jenis_kelamin'], 'alamat' => $d['alamat'], 'no_hp' => $d['no_hp'],
            ]);
            return $user;
        });
        Auth::login($user);
        $request->session()->regenerate();
        $this->issueToken($request);
        return redirect()->route('dashboard');
    }

    public function logout(Request $request)
    {
        $request->user()?->update(['api_token' => null]);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    /** Token API untuk fetch() di halaman; hanya hash-nya yang disimpan di DB. */
    private function issueToken(Request $request): void
    {
        $plain = Str::random(60);
        $request->user()->update(['api_token' => hash('sha256', $plain)]);
        $request->session()->put('api_token', $plain);
    }
}
