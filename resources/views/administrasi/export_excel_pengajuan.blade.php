<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 11pt; }
        th, td { border: 1px solid #333; padding: 6px 8px; }
        th { background-color: #1e3a8a; color: #ffffff; font-weight: bold; }
        .teks { mso-number-format:"\@"; }
    </style>
</head>
<body>
    <h3>REKAP PENGAJUAN & PENERBITAN SURAT — PMII KOMISARIAT SUNAN KUDUS</h3>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Pemohon</th>
                <th>Unit Tujuan</th>
                <th>Jenis Pengajuan</th>
                <th>Tujuan Surat</th>
                <th>Perihal</th>
                <th>Rincian Keperluan</th>
                <th>Status</th>
                <th>Nomor Surat Terbit</th>
                <th>Tanggal Terbit</th>
                <th>Diproses Oleh</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $row->pemohon?->name ?? '-' }}</td>
                    <td>{{ $row->rayon?->nama_rayon ?? 'Komisariat Sunan Kudus' }}</td>
                    <td>{{ $row->jenis_pengajuan }}</td>
                    <td>{{ $row->tujuan_surat }}</td>
                    <td>{{ $row->perihal }}</td>
                    <td>{{ $row->rincian_keperluan }}</td>
                    <td>{{ $row->status_pengajuan }}</td>
                    <td class="teks">{{ $row->nomor_surat_terbit ?? '-' }}</td>
                    <td class="teks">{{ $row->tanggal_terbit?->format('Y-m-d') ?? '-' }}</td>
                    <td>{{ $row->pemroses?->name ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>

