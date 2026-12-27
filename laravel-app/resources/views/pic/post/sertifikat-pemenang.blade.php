@if ($jenis === 'pemenang')
    @php
        $terkunci = array_filter(['peserta', 'pemenang'], fn ($j) => \App\Http\Controllers\MahasiswaController::sudahAda($lomba, $j));
        $sisa = 2 - count($terkunci);
    @endphp
    <div class="form-group" style="grid-column:1/-1">
        <label class="form-label">Sertifikat <span class="text-muted">(opsional, PDF atau ZIP)</span></label>
        <small class="form-help">Nama file harus NIM atau email, mis. 12345.pdf. Tiap orang hanya bisa mengunduh miliknya.</small>
        @foreach ($terkunci as $j)
            <p class="small">✔ Sertifikat {{ $j }} sudah diunggah.
                <button type="submit" form="hapus-{{ $j }}" class="btn btn-sm btn-outline">Hapus dan unggah ulang</button></p>
            @push('scripts')
                <form id="hapus-{{ $j }}" method="POST" action="{{ route('pic.sertifikat.hapus', [$lomba, $j]) }}" onsubmit="return confirm('Hapus semua sertifikat {{ $j }} lomba ini?')">
                    @csrf @method('DELETE')
                </form>
            @endpush
        @endforeach
        @for ($i = 0; $i < $sisa; $i++)
            <fieldset id="sert-{{ $i }}" style="border:1px solid #cbd5e1;border-radius:12px;padding:16px;margin-top:10px" @if ($i) hidden disabled @endif>
                <label class="form-label">Jenis sertifikat</label>
                <select class="form-control" name="jenis_sert[{{ $i }}]">
                    <option value="">Pilih jenis</option>
                    @foreach (array_diff(['peserta', 'pemenang'], $terkunci) as $j)
                        <option value="{{ $j }}" @selected(old("jenis_sert.$i") === $j)>{{ ucfirst($j) }}</option>
                    @endforeach
                </select>
                <input type="file" class="form-control" name="sertifikat[{{ $i }}][]" accept=".pdf,.zip" multiple style="margin-top:10px">
            </fieldset>
        @endfor
        @if ($sisa === 2)
            <button type="button" class="btn btn-outline" style="margin-top:10px" onclick="const k = document.getElementById('sert-1'); k.hidden = k.disabled = false; this.hidden = true;">+ Tambah jenis sertifikat</button>
        @endif
    </div>
@endif