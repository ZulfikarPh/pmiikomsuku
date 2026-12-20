<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Surat — {{ $pengajuan->nomor_surat_terbit ?? $pengajuan->perihal }}</title>
    <style>
        body {
            font-family: "Times New Roman", Times, serif;
            background: #f1f5f9;
            color: #0f172a;
            margin: 0;
            padding: 24px;
        }
        .toolbar {
            max-width: 820px;
            margin: 0 auto 16px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            font-family: system-ui, -apple-system, sans-serif;
        }
        .btn {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: none;
        }
        .btn-print {
            background: #0f294a;
            color: #ffffff;
        }
        .btn-back {
            background: #ffffff;
            color: #0f294a;
            border: 1px solid #cbd5e1;
        }
        .sheet {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            padding: 48px 56px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.08);
            line-height: 1.65;
            font-size: 15px;
        }
        .kop {
            display: flex;
            align-items: center;
            gap: 18px;
            border-bottom: 3px solid #0f294a;
            padding-bottom: 14px;
            margin-bottom: 24px;
        }
        .kop-logo {
            width: 72px;
            height: 72px;
            object-fit: contain;
        }
        .kop-text h1 {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
            text-transform: uppercase;
            color: #0f294a;
        }
        .kop-text p {
            margin: 2px 0 0 0;
            font-size: 12.5px;
            color: #334155;
        }
        .meta-surat {
            margin-bottom: 20px;
            font-size: 14.5px;
        }
        .meta-surat td {
            padding: 2px 6px 2px 0;
            vertical-align: top;
        }
        .isi-surat {
            white-space: pre-line;
            margin: 20px 0 36px 0;
        }
        .ttd-grid {
            display: flex;
            justify-content: space-between;
            margin-top: 32px;
            gap: 24px;
            font-size: 14px;
        }
        .ttd-box {
            width: 46%;
            text-align: center;
        }
        .ttd-space {
            height: 82px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 6px 0;
        }
        .ttd-space img {
            max-height: 78px;
            max-width: 190px;
            object-fit: contain;
        }
        .acc-badge {
            margin-top: 24px;
            padding: 10px 14px;
            background: #f8fafc;
            border: 1px dashed #94a3b8;
            font-size: 11.5px;
            color: #475569;
            font-family: system-ui, -apple-system, sans-serif;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .toolbar {
                display: none;
            }
            .sheet {
                box-shadow: none;
                padding: 20px 28px;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>

    <div class="toolbar">
        <a href="{{ route('administrasi.index') }}" class="btn btn-back">&larr; Kembali ke Administrasi</a>
        <button type="button" onclick="window.print()" class="btn btn-print">Cetak / Simpan PDF</button>
    </div>

    <div class="sheet">
        <div class="kop">
            @if ($pengajuan->rayon?->logo)
                <img src="{{ asset('storage/' . $pengajuan->rayon->logo) }}" alt="Logo" class="kop-logo">
            @elseif ($komisariat?->logo)
                <img src="{{ asset('storage/' . $komisariat->logo) }}" alt="Logo" class="kop-logo">
            @endif
            <div class="kop-text">
                <h1>{{ $pengajuan->rayon?->nama_rayon ?? ($komisariat?->nama_komisariat ?? 'PMII Komisariat Sunan Kudus') }}</h1>
                <p>Pergerakan Mahasiswa Islam Indonesia • Dzikir, Fikir & Amal Sholeh</p>
                <p>{{ $pengajuan->rayon?->sekretariat ?? ($komisariat?->sekretariat ?? 'Kabupaten Kudus, Jawa Tengah') }}</p>
            </div>
        </div>

        <table class="meta-surat">
            <tr>
                <td width="95">Nomor</td>
                <td width="14">:</td>
                <td><strong>{{ $pengajuan->nomor_surat_terbit ?? '-' }}</strong></td>
            </tr>
            <tr>
                <td>Lampiran</td>
                <td>:</td>
                <td>-</td>
            </tr>
            <tr>
                <td>Hal</td>
                <td>:</td>
                <td><strong>{{ $pengajuan->jenis_pengajuan }} — {{ $pengajuan->perihal }}</strong></td>
            </tr>
            <tr>
                <td>Kepada</td>
                <td>:</td>
                <td>{{ $pengajuan->tujuan_surat ?? '-' }}</td>
            </tr>
        </table>

        <div class="isi-surat">{{ $pengajuan->isi_surat_resmi }}</div>

        <div style="text-align: right; margin-bottom: 12px; font-size: 14px;">
            Kudus, {{ ($pengajuan->tanggal_terbit ?? now())->translatedFormat('d F Y') }}
        </div>

        <div class="ttd-grid">
            <div class="ttd-box">
                <div>Ketua,</div>
                <div class="ttd-space">
                    @if (! empty($pengajuan->tanda_tangan_ketua))
                        <img src="{{ $pengajuan->tanda_tangan_ketua }}" alt="Tanda Tangan Ketua">
                    @endif
                </div>
                <div><strong><u>{{ $pengajuan->nama_penandatangan_ketua ?? ($pengajuan->rayon?->ketua_nama ?: ($komisariat?->ketua_nama ?? 'Ketua')) }}</u></strong></div>
            </div>

            <div class="ttd-box">
                <div>Sekretaris,</div>
                <div class="ttd-space"></div>
                <div><strong><u>{{ $pengajuan->rayon?->sekretaris_nama ?? ($komisariat?->sekretaris_nama ?? 'Sekretaris') }}</u></strong></div>
            </div>
        </div>

        @if ($pengajuan->tanggal_acc_ketua)
            <div class="acc-badge">
                Catatan Pengesahan Sistem: Di-ACC & ditandatangani oleh <strong>{{ $pengajuan->nama_penandatangan_ketua }}</strong> pada {{ $pengajuan->tanggal_acc_ketua->translatedFormat('d F Y H:i') }} WIB (pengesahan internal organisasi).
            </div>
        @endif
    </div>

</body>
</html>
