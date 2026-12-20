<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Piagam Kaderisasi</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; margin: 24px; }
        .bingkai { border: 6px solid #1e3a8a; padding: 36px; text-align: center; }
        .sub-bingkai { border: 2px solid #eab308; padding: 28px; }
        .judul { font-size: 28px; font-weight: bold; color: #1e3a8a; letter-spacing: 2px; margin-top: 8px; }
        .nomor { font-size: 12px; color: #475569; margin-top: 6px; }
        .nama { font-size: 24px; font-weight: bold; color: #0f172a; margin: 18px 0 8px; text-decoration: underline; }
        .teks { font-size: 13px; line-height: 1.6; color: #334155; }
        .kegiatan { font-size: 18px; font-weight: bold; color: #1e3a8a; margin: 12px 0; }
        .ttd { margin-top: 36px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="bingkai">
        <div class="sub-bingkai">
            <div style="font-size: 13px; font-weight: bold; color: #1e3a8a;">
                PERGERAKAN MAHASISWA ISLAM INDONESIA<br>
                {{ strtoupper($peserta->kegiatan->rayon->nama_rayon ?? 'KOMISARIAT SUNAN KUDUS') }}
            </div>
            <div class="judul">PIAGAM PENGHARGAAN</div>
            <div class="nomor">Nomor: {{ $peserta->nomor_piagam ?? '-' }}</div>

            <div class="teks" style="margin-top: 18px;">Diberikan kepada Sahabat/Sahabati:</div>
            <div class="nama">{{ $peserta->user->name }}</div>
            <div class="teks">
                Asal Rayon: <strong>{{ $peserta->user->profilAnggota?->rayon?->nama_rayon ?? 'Komisariat Sunan Kudus' }}</strong>
            </div>

            <div class="teks" style="margin-top: 14px;">Atas kelulusan dan keikutsertaan aktif dalam kegiatan kaderisasi:</div>
            <div class="kegiatan">{{ $peserta->kegiatan->nama_kegiatan }}</div>
            <div class="teks">
                Jenis: <strong>{{ $peserta->kegiatan->jenis_kaderisasi }}</strong> • Jenjang: <strong>{{ $peserta->kegiatan->jenjang }}</strong><br>
                Diselenggarakan di {{ $peserta->kegiatan->lokasi }} pada tanggal
                {{ $peserta->kegiatan->tanggal_mulai->format('d M Y') }} s.d. {{ $peserta->kegiatan->tanggal_selesai->format('d M Y') }}.
            </div>

            <div class="ttd">
                Ditetapkan di Kudus • Status: <strong>LULUS / ACC</strong>
            </div>
        </div>
    </div>
</body>
</html>
