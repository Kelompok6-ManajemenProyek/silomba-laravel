@extends('layouts.app')

@section('title', 'Pengajuan Lomba')

@section('content')
    <section class="page-header">
        <div>
            <h1 class="page-title">Pengajuan Lomba</h1>
            <p class="page-description">Periksa pengajuan PIC, berikan keputusan, dan kelola status publikasi lomba.</p>
        </div>
    </section>

    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Daftar Pengajuan</h2>
                <p class="card-description">Pilih status untuk memfilter data lomba.</p>
            </div>
            <form method="GET" action="{{ route('akama.competitions.index') }}">
                <label class="sr-only" for="status-filter">Filter status</label>
                <select class="form-control" id="status-filter" name="status" onchange="this.form.submit()">
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected($filter === $status)>
                            {{ ucfirst(str_replace('_', ' ', $status)) }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>

        @if (session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
        @endif

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Lomba</th>
                        <th>Penyelenggara</th>
                        <th>PIC Pengaju</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Status</th>
                        <th>Detail / Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($competitions as $competition)
                        @php
                            $statusClass = match ($competition->status) {
                                'menunggu' => 'badge-menunggu',
                                'disetujui' => 'badge-disetujui',
                                'ditolak' => 'badge-ditolak',
                                'siap_publikasi' => 'badge-siap-publikasi',
                                'dipublikasikan' => 'badge-dipublikasikan',
                                'selesai' => 'badge-selesai',
                                default => 'badge-secondary',
                            };
                        @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $competition->judul }}</td>
                            <td>{{ $competition->penyelenggara }}</td>
                            <td>
                                {{ $competition->nama_pic ?? '-' }}<br>
                                <small>{{ $competition->email_pic ?? '-' }}</small>
                            </td>
                            <td>{{ \Illuminate\Support\Carbon::parse($competition->created_at)->format('d-m-Y') }}</td>
                            <td><span class="badge {{ $statusClass }}">{{ ucfirst(str_replace('_', ' ', $competition->status)) }}</span></td>
                            <td>
                                <details>
                                    <summary class="btn btn-sm btn-outline">Periksa</summary>
                                    <div class="detail-panel">
                                        <p><strong>Kategori:</strong> {{ $competition->kategori ?? '-' }}</p>
                                        <p><strong>Tingkat:</strong> {{ $competition->tingkat ?? '-' }}</p>
                                        <p><strong>Lokasi:</strong> {{ $competition->lokasi ?? '-' }}</p>
                                        <p><strong>Deskripsi:</strong><br>{{ $competition->deskripsi }}</p>
                                        <p><strong>Periode:</strong> {{ $competition->tanggal_mulai }} sampai {{ $competition->tanggal_selesai }}</p>
                                        <p><strong>Deadline:</strong> {{ $competition->deadline_pendaftaran }}</p>
                                        <p><strong>Catatan verifikasi:</strong> {{ $competition->catatan_verifikasi ?? '-' }}</p>

                                        @if ($competition->poster)
                                            <p><a href="{{ route('posters.show', basename($competition->poster)) }}" target="_blank" rel="noopener">Lihat Poster</a></p>
                                        @endif
                                        @foreach (['Link Pendaftaran' => 'link_pendaftaran', 'Link Panduan' => 'link_panduan'] as $label => $field)
                                            @php
                                                $linkScheme = parse_url($competition->{$field} ?? '', PHP_URL_SCHEME);
                                            @endphp
                                            @if ($competition->{$field} && in_array($linkScheme, ['http', 'https'], true))
                                                <p><strong>{{ $label }}:</strong> <a href="{{ $competition->{$field} }}" target="_blank" rel="noopener noreferrer">{{ $competition->{$field} }}</a></p>
                                            @endif
                                        @endforeach
                                        @if ($competition->kontak_person)
                                            <p><strong>Kontak Person:</strong> {{ $competition->kontak_person }}</p>
                                        @endif

                                        @if ($competition->status === 'menunggu')
                                            <form method="POST" action="{{ route('akama.competitions.act', $competition->id) }}">
                                                @csrf
                                                <input type="hidden" name="filter" value="{{ $filter }}">
                                                <div class="form-group">
                                                    <label for="catatan-{{ $competition->id }}">Catatan verifikasi</label>
                                                    <textarea class="form-control" id="catatan-{{ $competition->id }}" name="catatan" rows="2" placeholder="Isi catatan jika diperlukan"></textarea>
                                                </div>
                                                <div class="form-actions">
                                                    <button class="btn btn-primary" type="submit" name="aksi" value="setujui">Setujui</button>
                                                    <button class="btn btn-danger" type="submit" name="aksi" value="tolak">Tolak</button>
                                                </div>
                                            </form>
                                        @elseif ($competition->status === 'siap_publikasi')
                                            <form method="POST" action="{{ route('akama.competitions.act', $competition->id) }}">
                                                @csrf
                                                <input type="hidden" name="filter" value="{{ $filter }}">
                                                <button class="btn btn-primary" type="submit" name="aksi" value="publikasikan">Publikasikan</button>
                                            </form>
                                        @elseif ($competition->status === 'dipublikasikan')
                                            <form method="POST" action="{{ route('akama.competitions.act', $competition->id) }}">
                                                @csrf
                                                <input type="hidden" name="filter" value="{{ $filter }}">
                                                <button class="btn btn-outline" type="submit" name="aksi" value="selesaikan">Tandai Selesai</button>
                                            </form>
                                        @endif

                                        @if (in_array($competition->status, ['menunggu', 'ditolak', 'selesai'], true))
                                            <form method="POST" action="{{ route('akama.competitions.act', $competition->id) }}" data-validate>
                                                @csrf
                                                <input type="hidden" name="filter" value="{{ $filter }}">
                                                <button class="btn btn-danger" type="submit" name="aksi" value="hapus" data-confirm="Hapus lomba ini? Data pendaftaran dan sertifikat terkait juga akan dihapus permanen.">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty-state">Tidak ada lomba pada status ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
