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
    <h3>BUKU AGENDA ARSIP PERSURATAN — PMII KOMISARIAT SUNAN KUDUS</h3>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Jenis Surat</th>
                <th>Nomor Surat</th>
                <th>Klasifikasi</th>
                <th>Unit Organisasi</th>
                <th>Tanggal Surat</th>
                <th>Tanggal Agenda</th>
                <th>Pengirim / Tujuan</th>
                <th>Perihal</th>
                <th>Ringkasan Isi</th>
                <th>Status Arsip</th>
                <th>Dicatat Oleh</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $row->jenis_surat }}</td>
                    <td class="teks">{{ $row->nomor_surat }}</td>
                    <td>{{ $row->klasifikasi }}</td>
                    <td>{{ $row->rayon?->nama_rayon ?? 'Komisariat Sunan Kudus' }}</td>
                    <td class="teks">{{ $row->tanggal_surat?->format('Y-m-d') }}</td>
                    <td class="teks">{{ $row->tanggal_agenda?->format('Y-m-d') }}</td>
                    <td>{{ $row->asal_atau_tujuan }}</td>
                    <td>{{ $row->perihal }}</td>
                    <td>{{ $row->ringkasan_isi }}</td>
                    <td>{{ $row->status_arsip }}</td>
                    <td>{{ $row->pembuat?->name ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
