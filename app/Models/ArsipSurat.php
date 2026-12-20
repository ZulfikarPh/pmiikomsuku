<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArsipSurat extends Model
{
    protected $table = 'arsip_surat';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'tanggal_surat' => 'date',
            'tanggal_agenda' => 'date',
        ];
    }

    public function rayon()
    {
        return $this->belongsTo(Rayon::class, 'rayon_id');
    }

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /**
     * Generator otomatis nomor surat keluar sesuai struktur Komisariat / Rayon PMII.
     * Format contoh: 001.PK-XXIII.V-04.01-001.A-I.12.2026 atau 001.PR-01.PK-XXIII.V-04.01-001.A-I.12.2026
     */
    public static function generateNomorSuratKeluar(?Rayon $rayon = null, string $kodeKlasifikasi = 'A-I', ?string $tanggal = null): string
    {
        $waktu = $tanggal ? \Carbon\Carbon::parse($tanggal) : now();
        $tahun =$waktu->format('Y');
        $bulan =$waktu->format('m');

        $urutanBerikutnya = static::where('jenis_surat', 'Surat Keluar')
            ->whereYear('tanggal_surat', $tahun)
            ->when($rayon, fn ($q) => $q->where('rayon_id',$rayon->id), fn ($q) =>$q->whereNull('rayon_id'))
            ->count() + 1;

        $nomorUrut = str_pad((string)$urutanBerikutnya, 3, '0', STR_PAD_LEFT);
        $kodeUnit =$rayon
            ? 'PR-' . str_pad((string) $rayon->id, 2, '0', STR_PAD_LEFT) . '.PK-SUNAN-KUDUS'
            : 'PK-SUNAN-KUDUS';

        $kandidat = "{$nomorUrut}.{$kodeUnit}.{$kodeKlasifikasi}.{$bulan}.{$tahun}";

        while (static::where('nomor_surat', $kandidat)->exists()) {$urutanBerikutnya++;
            $nomorUrut = str_pad((string)$urutanBerikutnya, 3, '0', STR_PAD_LEFT);
            $kandidat = "{$nomorUrut}.{$kodeUnit}.{$kodeKlasifikasi}.{$bulan}.{$tahun}";
        }

        return $kandidat;
    }
}
