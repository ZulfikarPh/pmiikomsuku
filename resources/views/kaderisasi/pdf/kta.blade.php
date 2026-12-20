<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Tanda Anggota</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; padding: 24px; }
        .kartu { width: 420px; margin: 0 auto; border: 2px solid #1e3a8a; border-radius: 12px; overflow: hidden; }
        .header { background-color: #1e3a8a; color: #ffffff; padding: 14px 18px; border-bottom: 4px solid #facc15; }
        .header-judul { font-size: 14px; font-weight: bold; }
        .header-sub { font-size: 10px; color: #fde047; margin-top: 2px; }
        .body { padding: 18px; font-size: 12px; background-color: #f8fafc; }
        .baris { margin-bottom: 8px; }
        .label { color: #64748b; display: inline-block; width: 135px; }
        .nilai { font-weight: bold; color: #0f172a; }
        .footer { background-color: #0f172a; color: #e2e8f0; font-size: 10px; padding: 8px 18px; text-align: center; }
    </style>
</head>
<body>
    <div class="kartu">
        <div class="header">
            <div class="header-judul">KARTU TANDA ANGGOTA (KTA)</div>
            <div class="header-sub">PMII KOMISARIAT SUNAN KUDUS • pmiikomsuku.or.id</div>
        </div>
        <div class="body">
            <div class="baris"><span class="label">NIA</span>: <span class="nilai">{{ $profil->nia }}</span></div>
            <div class="baris"><span class="label">Nama Lengkap</span>: <span class="nilai">{{ $user->name }}</span></div>
            <div class="baris"><span class="label">Rayon / Fakultas</span>: <span class="nilai">{{ $profil->rayon?->nama_rayon ?? '-' }}</span></div>
            <div class="baris"><span class="label">Program Studi</span>: <span class="nilai">{{ $profil->program_studi }}</span></div>
            <div class="baris"><span class="label">Angkatan</span>: <span class="nilai">{{ $profil->angkatan }}</span></div>
            <div class="baris"><span class="label">Jenjang Kaderisasi</span>: <span class="nilai">{{ $profil->jenjang_terakhir }}</span></div>
            <div class="baris"><span class="label">Status</span>: <span class="nilai">{{ $profil->status_keanggotaan }}</span></div>
        </div>
        <div class="footer">
            Dzikir, Fikir, dan Amal Sholeh • Sistem Informasi Sahabat Sunan Kudus
        </div>
    </div>
</body>
</html>
