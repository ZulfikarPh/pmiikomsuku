<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProfilKomisariat extends Model
{
    protected $table = 'profil_komisariat';

    protected $guarded = ['id'];

    public static function utama(): self
    {
        return static::query()->first() ?? new static([
            'nama_komisariat' => 'PMII Komisariat Sunan Kudus',
            'tagline' => 'Pergerakan Mahasiswa Islam Indonesia Komisariat Sunan Kudus',
            'periode' => 'Masa Khidmat ' . date('Y'),
            'deskripsi' => 'Wadah kaderisasi, gerakan intelektual, dan pengabdian mahasiswa berlandaskan nilai Ahlussunnah wal Jamaah an-Nahdliyah di lingkungan PMII Komisariat Sunan Kudus.',
            'visi_misi' => "Visi:\nTerwujudnya kader PMII yang bertaqwa, berilmu, cakap, dan bertanggung jawab dalam mengamalkan kemanusiaan serta keindonesiaan.\n\nMisi:\n1. Menyelenggarakan kaderisasi berjenjang yang sistematis dan kritis.\n2. Mengembangkan tradisi literasi, riset, dan kajian keislaman-keindonesiaan.\n3. Memperkuat sinergi lintas Rayon serta pemberdayaan masyarakat.",
            'sekretariat' => 'Kabupaten Kudus, Jawa Tengah',
            'email_resmi' => 'redaksi@pmiikomsuku.or.id',
            'kontak_resmi' => '-',
        ]);
    }
}
