@extends('layouts.app')
@section('title', 'Pasien')
@section('content')
<h2 class="page-h">Data Pasien</h2>
<form method="get" class="row"><input type="search" name="q" value="{{ $q }}" placeholder="Cari nama / NIK / No. RM"><button class="btn">Cari</button> <a class="btn" href="{{ route('patients.create') }}">+ Pasien</a></form>
<div class="table-wrap"><table>
  <thead><tr><th>No. RM</th><th>Nama</th><th>NIK</th><th>HP</th><th></th></tr></thead>
  <tbody>
  @forelse($patients as $p)
    <tr><td>{{ $p->no_rm }}</td><td>{{ $p->nama }}</td><td>{{ $p->nik }}</td><td>{{ $p->no_hp }}</td>
      <td class="row"><a href="{{ route('patients.edit', $p) }}">Ubah</a>
        <form method="post" action="{{ route('patients.destroy', $p) }}" data-confirm="Hapus pasien {{ $p->nama }}?">@csrf @method('DELETE')<button class="link danger">Hapus</button></form></td></tr>
  @empty <tr><td colspan="5">Tidak ada data.</td></tr> @endforelse
  </tbody></table></div>
{{ $patients->links() }}
@endsection
