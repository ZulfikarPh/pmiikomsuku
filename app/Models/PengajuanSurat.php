<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanSurat extends Model
{
    protected $table = 'pengajuan_surat';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'tanggal_dibutuhkan' => 'date',
            'tanggal_terbit' => 'date',
            'tanggal_acc_ketua' => 'datetime',
        ];
    }

    public function pemohon()
    {
        return $this->belongsTo(User::class, 'pemohon_id');
    }

    public function rayon()
    {
        return $this->belongsTo(Rayon::class, 'rayon_id');
    }

    public function pemroses()
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    public function penandatanganKetua()
    {
        return $this->belongsTo(User::class, 'ditandatangani_oleh');
    }

    /**
     * Bangun draf isi surat resmi otomatis berdasarkan jenis pengajuan dan data pemohon.
     */
    public static function buatTemplateIsiSurat(
        ?string $jenis,
        User $pemohon,
        ?ProfilAnggota $profil,
        ?string $perihal,
        ?string $tujuan,
        ?string $keperluan
    ): string {
        $jenis = $jenis ?: 'Surat Pengantar';
        $perihal = $perihal ?: '-';
        $tujuan = $tujuan ?: '-';
        $keperluan = $keperluan ?: '-';

        $nama = $pemohon->name;
        $nim = $profil?->nim ?? '-';
        $prodi = $profil?->program_studi ?? '-';
        $rayonNama = $profil?->rayon?->nama_rayon ?? 'PMII Komisariat Sunan Kudus';
        $jenjang = $profil?->jenjang_terakhir ?? 'Anggota';
        $nia = $profil?->nia ?? '-';

        return match ($jenis) {
            'Surat Rekomendasi' => "Assalamu'alaikum Warahmatullahi Wabarakatuh.\n\nSalam silaturrahim teriring do'a kami sampaikan semoga Sahabat senantiasa dalam lindungan Allah SWT dalam menjalankan aktivitas sehari-hari.\n\nDengan ini Pengurus PMII Komisariat Sunan Kudus memberikan rekomendasi kepada:\nNama : {$nama}\nNIM : {$nim}\nProgram Studi : {$prodi}\nAsal Rayon : {$rayonNama}\nJenjang Kaderisasi : {$jenjang} (NIA: {$nia})\n\nUntuk mengikuti / melaksanakan kegiatan: {$perihal} yang ditujukan kepada {$tujuan} ({$keperluan}).\n\nDemikian surat rekomendasi ini dibuat dengan sebenar-benarnya untuk dapat dipergunakan sebagaimana mestinya.\n\nWallahul Muwaffiq Ila Aqwamith Tharieq.\nWassalamu'alaikum Warahmatullahi Wabarakatuh.",
            'Surat Mandat' => "Assalamu'alaikum Warahmatullahi Wabarakatuh.\n\nPengurus PMII Komisariat Sunan Kudus dengan ini memberikan mandat resmi kepada:\nNama : {$nama}\nAsal Rayon : {$rayonNama}\nJenjang / NIA : {$jenjang} / {$nia}\n\nUntuk bertindak sebagai delegasi / perwakilan resmi organisasi dalam agenda: {$perihal} ({$keperluan}) bertempat / ditujukan kepada {$tujuan}.\n\nPenerima mandat berkewajiban menjaga nama baik organisasi serta melaporkan hasil pelaksanaan tugas kepada pengurus.\n\nWallahul Muwaffiq Ila Aqwamith Tharieq.\nWassalamu'alaikum Warahmatullahi Wabarakatuh.",
            'Surat Keterangan Aktif' => "Assalamu'alaikum Warahmatullahi Wabarakatuh.\n\nYang bertanda tangan di bawah ini Pengurus PMII Komisariat Sunan Kudus menerangkan bahwa:\nNama : {$nama}\nNIM : {$nim}\nProgram Studi : {$prodi}\nAsal Rayon : {$rayonNama}\nJenjang Terakhir : {$jenjang}\nNIA : {$nia}\n\nAdalah benar kader aktif Pergerakan Mahasiswa Islam Indonesia (PMII) Komisariat Sunan Kudus. Surat keterangan ini diterbitkan untuk keperluan {$perihal} ({$keperluan}) yang ditujukan kepada {$tujuan}.\n\nWallahul Muwaffiq Ila Aqwamith Tharieq.\nWassalamu'alaikum Warahmatullahi Wabarakatuh.",
            default => "Assalamu'alaikum Warahmatullahi Wabarakatuh.\n\nSehubungan dengan {$perihal} ({$keperluan}), bersama ini kami sampaikan permohonan / pengantar resmi kepada {$tujuan} atas nama {$nama} ({$rayonNama}).\n\nDemikian surat ini disampaikan, atas perhatian dan kerjasamanya kami ucapkan terima kasih.\n\nWallahul Muwaffiq Ila Aqwamith Tharieq.\nWassalamu'alaikum Warahmatullahi Wabarakatuh.",
        };
    }
}
