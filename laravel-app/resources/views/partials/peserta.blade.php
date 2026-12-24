@php $peserta = \Illuminate\Support\Facades\DB::table('peserta')->where('lomba_id', $lomba->id)->orderBy('nama')->get(); @endphp
<div class="card" style="margin-top:16px"><h3 class="card-title">Data Peserta ({{ $peserta->count() }})</h3>
    <div style="max-height:320px;overflow:auto"><table class="table"><tr><th>Nama</th><th>NIM</th><th>Email</th><th>Keterangan</th></tr>
        @foreach ($peserta as $p)<tr><td>{{ $p->nama }}</td><td>{{ $p->nim }}</td><td>{{ $p->email }}</td><td>{{ $p->prodi }}</td></tr>@endforeach
    </table></div>
</div>
