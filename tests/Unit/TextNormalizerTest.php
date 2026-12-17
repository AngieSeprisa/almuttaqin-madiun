<?php

namespace Tests\Unit;

use App\Support\TextNormalizer;
use PHPUnit\Framework\TestCase;

class TextNormalizerTest extends TestCase
{
    public function test_title_case_merapikan_nama_orang_all_caps_lowercase_dan_campuran(): void
    {
        $this->assertSame('Rasza Fitri Arum', TextNormalizer::titleCase('RASZA FITRI ARUM'));
        $this->assertSame('Mila Kusnul Kotimah', TextNormalizer::titleCase('MILA KUSNUL KOTIMAH'));
        $this->assertSame('Adi Kara Prabowo', TextNormalizer::titleCase('adi kara prabowo'));
        $this->assertSame('Riki Anjas Pramutia', TextNormalizer::titleCase('Riki anjas Pramutia'));
        $this->assertSame('Firla Niswatin Nur H', TextNormalizer::titleCase('FIRLA NISWATIN NUR H'));
        $this->assertSame('Rusdi Nurmanakib, S.Pd.I', TextNormalizer::titleCase('RUSDI NURMANAKIB, s.pd.i'));
        $this->assertSame('K.H. Ahmad Fauzan, M.Pd', TextNormalizer::titleCase('k.h. ahmad fauzan, m.pd'));
        $this->assertSame('Dr. Siti Aisyah, S.Ag', TextNormalizer::titleCase('dr. SITI AISYAH, s.ag'));
    }

    public function test_title_case_menjaga_akronim_romawi_kelas_dan_apostrof_kitab(): void
    {
        $this->assertSame("Al-Qur'an Lambatan", TextNormalizer::titleCase("al-qur'an lambatan"));
        $this->assertSame("K. Da'wat", TextNormalizer::titleCase("k. da'wat"));
        $this->assertSame('Kitabu Sholatinawafil', TextNormalizer::titleCase('kitabu sholatinawafil'));
        $this->assertSame('Hidayatul Mustafid', TextNormalizer::titleCase('hidayatul mustafid'));
        $this->assertSame('SMP Al Muttaqin', TextNormalizer::titleCase('SMP AL MUTTAQIN'));
        $this->assertSame('SD IT Al Muttaqin', TextNormalizer::titleCase('sd it al muttaqin'));
        $this->assertSame('RA Al Muttaqin Kota Madiun', TextNormalizer::titleCase('RA AL MUTTAQIN KOTA MADIUN'));
        $this->assertSame('Kelas VII A', TextNormalizer::titleCase('kelas vii a'));
        $this->assertSame('7A', TextNormalizer::titleCase('7a'));
        $this->assertSame('10 IPA 1', TextNormalizer::titleCase('10 ipa 1'));
        $this->assertSame('SMP/MTs', TextNormalizer::titleCase('smp/mts'));
        $this->assertSame('-', TextNormalizer::titleCase(' - '));
        $this->assertNull(TextNormalizer::titleCase(null));
    }

    public function test_sentence_case_memperbaiki_all_caps_lowercase_dan_title_case_paksa(): void
    {
        $this->assertSame(
            'Menunjukkan pemahaman yang baik. Perlu lebih teliti saat mengerjakan latihan.',
            TextNormalizer::sentenceCase('MENUNJUKKAN PEMAHAMAN YANG BAIK. PERLU LEBIH TELITI SAAT MENGERJAKAN LATIHAN.')
        );

        $this->assertSame(
            'Pertahankan prestasi belajar. Tingkatkan kedisiplinan mengaji di masjid!',
            TextNormalizer::sentenceCase('pertahankan prestasi belajar. tingkatkan kedisiplinan mengaji di masjid!')
        );

        $this->assertSame(
            'Siswa sangat rajin belajar dan disiplin di kelas.',
            TextNormalizer::sentenceCase('Siswa Sangat Rajin Belajar Dan Disiplin Di Kelas.')
        );

        $this->assertSame(
            "Menunjukkan pemahaman yang baik dalam membaca Al-Qur'an dan kitab di SMP.",
            TextNormalizer::sentenceCase("MENUNJUKKAN PEMAHAMAN YANG BAIK DALAM MEMBACA AL-QUR'AN DAN KITAB DI SMP.")
        );

        // Multi-baris / paragraf tetap terjaga
        $this->assertSame(
            "Pertahankan hafalan.\nTingkatkan kedisiplinan sholat berjamaah.",
            TextNormalizer::sentenceCase("pertahankan hafalan.\ntingkatkan kedisiplinan sholat berjamaah.")
        );
    }

    public function test_sentence_case_mempertahankan_nama_diri_di_tengah_kalimat_yang_sudah_wajar(): void
    {
        $input = 'Menunjukkan pemahaman yang baik terhadap materi Microsoft Word, mampu mengenal fungsi menu dan ikon pada Ribbon.';
        $this->assertSame($input, TextNormalizer::sentenceCase($input));

        // Jika hanya huruf pertama yang kecil, cukup awal kalimat yang dinaikkan tanpa merusak Microsoft Word
        $this->assertSame(
            'Menunjukkan pemahaman terhadap materi Microsoft Word dengan baik.',
            TextNormalizer::sentenceCase('menunjukkan pemahaman terhadap materi Microsoft Word dengan baik.')
        );

        // Singkatan dll. / no. tidak memicu huruf kapital setelah titiknya
        $this->assertSame(
            'Membawa buku, pena, dll. untuk keperluan belajar.',
            TextNormalizer::sentenceCase('membawa buku, pena, dll. untuk keperluan belajar.')
        );
    }

    public function test_tp_clause_memperbaiki_all_caps_dan_menjaga_akronim(): void
    {
        $this->assertSame(
            'memahami operasi hitung bilangan bulat',
            TextNormalizer::tpClause('MEMAHAMI OPERASI HITUNG BILANGAN BULAT.')
        );
        $this->assertSame(
            'NKRI sebagai negara kesatuan',
            TextNormalizer::tpClause('NKRI sebagai negara kesatuan.')
        );
        $this->assertSame(
            'menganalisis teks laporan hasil observasi',
            TextNormalizer::tpClause('Peserta didik mampu menganalisis teks laporan hasil observasi.')
        );
    }
}
