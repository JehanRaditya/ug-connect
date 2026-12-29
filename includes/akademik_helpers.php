<?php
// Fungsi bantu modul Akademik (nomor 3).
// Dipakai oleh: Dashboard Mahasiswa, Akademik, Smart Planner, Admin Akademik, Admin Pengumuman.
// Semua query memakai prepared statement lewat query_all / query_one / execute.
require_once __DIR__ . '/helpers.php';

date_default_timezone_set('Asia/Jakarta');

const AK_HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const AK_HARI_PENDEK = ['Senin' => 'Sen', 'Selasa' => 'Sel', 'Rabu' => 'Rab', 'Kamis' => 'Kam', 'Jumat' => 'Jum', 'Sabtu' => 'Sab', 'Minggu' => 'Min'];
const AK_BULAN_PENDEK = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const AK_BULAN_PANJANG = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

/** Bobot nilai huruf untuk menghitung IPS dan IPK. */
const AK_BOBOT_HURUF = ['A' => 4.0, 'A-' => 3.7, 'B+' => 3.3, 'B' => 3.0, 'B-' => 2.7, 'C+' => 2.3, 'C' => 2.0, 'D' => 1.0, 'E' => 0.0];

// =====================================================================
// WAKTU DAN FORMAT
// =====================================================================

function ak_sekarang(): DateTimeImmutable
{
    return new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
}

function ak_dt(string|DateTimeInterface $nilai): DateTimeImmutable
{
    if ($nilai instanceof DateTimeImmutable) {
        return $nilai;
    }
    if ($nilai instanceof DateTime) {
        return DateTimeImmutable::createFromMutable($nilai);
    }
    return new DateTimeImmutable($nilai, new DateTimeZone('Asia/Jakarta'));
}

/** Nama hari bahasa Indonesia dari tanggal (Senin ... Minggu). */
function ak_nama_hari(string|DateTimeInterface $tanggal): string
{
    $n = (int) ak_dt($tanggal)->format('N');
    return [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'][$n];
}

/** "10 Nov 2026" (atau "10 Nov" bila $tahun false). */
function ak_tgl(string|DateTimeInterface $tanggal, bool $tahun = true): string
{
    $d = ak_dt($tanggal);
    $teks = $d->format('j') . ' ' . AK_BULAN_PENDEK[(int) $d->format('n')];
    return $tahun ? $teks . ' ' . $d->format('Y') : $teks;
}

/** "Selasa, 10 Nov" */
function ak_tgl_hari(string|DateTimeInterface $tanggal): string
{
    return ak_nama_hari($tanggal) . ', ' . ak_tgl($tanggal, false);
}

/** "08.00" dari "08:00:00" */
function ak_jam(string $jam): string
{
    return str_replace(':', '.', substr($jam, 0, 5));
}

/** Angka IP/IPK format Indonesia: 3,45 (atau "-" bila belum ada). */
function ak_format_ip(?float $ip): string
{
    return $ip === null ? '-' : number_format($ip, 2, ',', '.');
}

// =====================================================================
// PERIODE AKADEMIK
// =====================================================================

/** Periode berjalan menurut tanggal: ganjil = Sep-Feb, genap = Mar-Agu. */
function ak_periode_sekarang(?DateTimeInterface $kapan = null): array
{
    $d = $kapan ? ak_dt($kapan) : ak_sekarang();
    $y = (int) $d->format('Y');
    $m = (int) $d->format('n');
    if ($m >= 9) {
        return ['tahun_ajaran' => $y . '/' . ($y + 1), 'semester' => 'ganjil'];
    }
    if ($m <= 2) {
        return ['tahun_ajaran' => ($y - 1) . '/' . $y, 'semester' => 'ganjil'];
    }
    return ['tahun_ajaran' => ($y - 1) . '/' . $y, 'semester' => 'genap'];
}

function ak_periode_label(string $tahun_ajaran, string $semester): string
{
    return $tahun_ajaran . ' ' . ucfirst($semester);
}

/** Angka pengurut kronologis: makin besar makin baru. */
function ak_periode_urut(string $tahun_ajaran, string $semester): int
{
    return ((int) substr($tahun_ajaran, 0, 4)) * 2 + ($semester === 'genap' ? 1 : 0);
}

/** Tahun ajaran valid berbentuk 2026/2027 (tahun kedua = tahun pertama + 1). */
function ak_valid_tahun_ajaran(string $ta): bool
{
    if (!preg_match('/^(\d{4})\/(\d{4})$/', $ta, $m)) {
        return false;
    }
    return (int) $m[2] === (int) $m[1] + 1;
}

/**
 * Periode yang dipakai untuk menampilkan jadwal/KRS mahasiswa.
 * Memakai periode berjalan bila mahasiswa punya KRS di sana; bila tidak,
 * memakai periode terbaru yang pernah ia ambil.
 */
function ak_periode_mahasiswa(int $mahasiswa_id): array
{
    $sekarang = ak_periode_sekarang();
    $ada = query_one(
        "SELECT 1 AS ok FROM krs WHERE mahasiswa_id = ? AND tahun_ajaran = ? AND semester = ? AND status <> 'batal' LIMIT 1",
        [$mahasiswa_id, $sekarang['tahun_ajaran'], $sekarang['semester']]
    );
    if ($ada) {
        return $sekarang;
    }
    $terbaru = query_one(
        "SELECT tahun_ajaran, semester FROM krs WHERE mahasiswa_id = ? AND status <> 'batal'
         ORDER BY tahun_ajaran DESC, FIELD(semester, 'genap', 'ganjil') LIMIT 1",
        [$mahasiswa_id]
    );
    return $terbaru ?: $sekarang;
}

// =====================================================================
// JADWAL, KRS, KALENDER
// =====================================================================

/** Jadwal kuliah mahasiswa pada satu periode, urut hari lalu jam. */
function ak_jadwal_mahasiswa(int $mahasiswa_id, string $tahun_ajaran, string $semester): array
{
    return query_all(
        "SELECT j.id, j.hari, j.jam_mulai, j.jam_selesai, j.ruang,
                mk.kode AS kode_mk, mk.nama AS matkul, mk.sks,
                k.kode_kelas, d.nama AS dosen
         FROM krs kr
         JOIN kelas k ON k.id = kr.kelas_id
         JOIN mata_kuliah mk ON mk.id = k.mata_kuliah_id
         JOIN jadwal j ON j.kelas_id = k.id
         LEFT JOIN users d ON d.id = k.dosen_id
         WHERE kr.mahasiswa_id = ? AND kr.status = 'aktif'
           AND kr.tahun_ajaran = ? AND kr.semester = ?
         ORDER BY FIELD(j.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), j.jam_mulai",
        [$mahasiswa_id, $tahun_ajaran, $semester]
    );
}

/** KRS mahasiswa pada satu periode (termasuk yang dibatalkan, supaya riwayat terlihat). */
function ak_krs_mahasiswa(int $mahasiswa_id, string $tahun_ajaran, string $semester): array
{
    return query_all(
        "SELECT kr.id, kr.status, mk.kode AS kode_mk, mk.nama AS matkul, mk.sks,
                k.kode_kelas, d.nama AS dosen
         FROM krs kr
         JOIN kelas k ON k.id = kr.kelas_id
         JOIN mata_kuliah mk ON mk.id = k.mata_kuliah_id
         LEFT JOIN users d ON d.id = k.dosen_id
         WHERE kr.mahasiswa_id = ? AND kr.tahun_ajaran = ? AND kr.semester = ?
         ORDER BY mk.nama",
        [$mahasiswa_id, $tahun_ajaran, $semester]
    );
}

/** Daftar periode yang pernah diambil mahasiswa (terbaru dulu). */
function ak_daftar_periode_mahasiswa(int $mahasiswa_id): array
{
    return query_all(
        "SELECT DISTINCT tahun_ajaran, semester FROM krs WHERE mahasiswa_id = ? AND status <> 'batal'
         ORDER BY tahun_ajaran DESC, FIELD(semester, 'genap', 'ganjil')",
        [$mahasiswa_id]
    );
}

function ak_kalender_akademik(string $tahun_ajaran): array
{
    return query_all(
        'SELECT id, judul, deskripsi, tanggal_mulai, tanggal_selesai, tipe
         FROM kalender_akademik WHERE tahun_ajaran = ?
         ORDER BY tanggal_mulai, id',
        [$tahun_ajaran]
    );
}

/** Rentang tanggal kegiatan: "10 Nov 2026" atau "10 - 14 Nov 2026". */
function ak_rentang_tanggal(string $mulai, ?string $selesai): string
{
    if (!$selesai || $selesai === $mulai) {
        return ak_tgl($mulai);
    }
    $a = ak_dt($mulai);
    $b = ak_dt($selesai);
    if ($a->format('Y-m') === $b->format('Y-m')) {
        return $a->format('j') . ' - ' . ak_tgl($b);
    }
    return ak_tgl($a, $a->format('Y') !== $b->format('Y')) . ' - ' . ak_tgl($b);
}

// =====================================================================
// NILAI, IPS, IPK
// =====================================================================

/** Konversi angka ke huruf. Sama persis dengan Penilaian dosen (nomor 4). */
function ak_huruf_dari_angka(float $angka): string
{
    return match (true) {
        $angka >= 85 => 'A',
        $angka >= 80 => 'A-',
        $angka >= 75 => 'B+',
        $angka >= 70 => 'B',
        $angka >= 65 => 'B-',
        $angka >= 60 => 'C',
        $angka >= 50 => 'D',
        default      => 'E',
    };
}

/** Semua nilai mahasiswa, urut periode lalu nama mata kuliah. */
function ak_nilai_mahasiswa(int $mahasiswa_id): array
{
    return query_all(
        "SELECT kr.id AS krs_id, kr.tahun_ajaran, kr.semester, mk.kode AS kode_mk, mk.nama AS matkul, mk.sks,
                n.nilai_angka, n.nilai_huruf
         FROM krs kr
         JOIN kelas k ON k.id = kr.kelas_id
         JOIN mata_kuliah mk ON mk.id = k.mata_kuliah_id
         LEFT JOIN nilai n ON n.krs_id = kr.id
         WHERE kr.mahasiswa_id = ? AND kr.status <> 'batal'
         ORDER BY kr.tahun_ajaran, FIELD(kr.semester, 'ganjil', 'genap'), mk.nama",
        [$mahasiswa_id]
    );
}

/** Kelompokkan baris nilai per periode (urut kronologis). */
function ak_nilai_per_periode(array $baris): array
{
    $grup = [];
    foreach ($baris as $b) {
        $kunci = $b['tahun_ajaran'] . '|' . $b['semester'];
        $grup[$kunci]['tahun_ajaran'] = $b['tahun_ajaran'];
        $grup[$kunci]['semester'] = $b['semester'];
        $grup[$kunci]['baris'][] = $b;
    }
    uasort($grup, fn($a, $b) => ak_periode_urut($a['tahun_ajaran'], $a['semester']) <=> ak_periode_urut($b['tahun_ajaran'], $b['semester']));
    foreach ($grup as &$g) {
        $g['ip'] = ak_hitung_ip($g['baris']);
        $g['sks'] = array_sum(array_map(fn($x) => $x['nilai_huruf'] ? (int) $x['sks'] : 0, $g['baris']));
    }
    return array_values($grup);
}

/** IP = jumlah(bobot x SKS) / jumlah SKS, hanya untuk mata kuliah yang sudah bernilai. */
function ak_hitung_ip(array $baris): ?float
{
    $poin = 0.0;
    $sks = 0;
    foreach ($baris as $b) {
        if (empty($b['nilai_huruf']) || !isset(AK_BOBOT_HURUF[$b['nilai_huruf']])) {
            continue;
        }
        $poin += AK_BOBOT_HURUF[$b['nilai_huruf']] * (int) $b['sks'];
        $sks += (int) $b['sks'];
    }
    return $sks > 0 ? $poin / $sks : null;
}

/**
 * Ringkasan untuk kartu "Ringkasan nilai": IPS semester lalu dan IPK.
 * "Semester lalu" = periode bernilai terbaru sebelum periode berjalan.
 */
function ak_ringkasan_nilai(int $mahasiswa_id): array
{
    $baris = ak_nilai_mahasiswa($mahasiswa_id);
    $grup = ak_nilai_per_periode($baris);
    $sekarang = ak_periode_sekarang();
    $urut_sekarang = ak_periode_urut($sekarang['tahun_ajaran'], $sekarang['semester']);

    $lalu = null;
    foreach ($grup as $g) {
        if ($g['ip'] !== null && ak_periode_urut($g['tahun_ajaran'], $g['semester']) < $urut_sekarang) {
            $lalu = $g;   // grup sudah urut kronologis, jadi yang terakhir = terbaru
        }
    }
    return [
        'ips_lalu'    => $lalu['ip'] ?? null,
        'periode_lalu' => $lalu ? ak_periode_label($lalu['tahun_ajaran'], $lalu['semester']) : null,
        'ipk'         => ak_hitung_ip($baris),
        'sks_total'   => array_sum(array_map(fn($b) => $b['nilai_huruf'] ? (int) $b['sks'] : 0, $baris)),
    ];
}

// =====================================================================
// TUGAS, PRIORITAS, SMART PLANNER
// =====================================================================

/** Pengaturan Smart Planner mahasiswa (nilai bawaan bila belum pernah disimpan). */
function ak_pref_planner(int $mahasiswa_id): array
{
    $row = query_one('SELECT ingatkan_sebelum, mode_prioritas FROM planner_preferensi WHERE mahasiswa_id = ?', [$mahasiswa_id]);
    return [
        'ingatkan_sebelum' => $row ? (int) $row['ingatkan_sebelum'] : 1,   // 0 = pengingat mati
        'mode_prioritas'   => $row ? $row['mode_prioritas'] : 'deadline',
    ];
}

/**
 * Semua tugas mahasiswa dalam satu daftar:
 *  - 'planner': tugas yang ia tambahkan sendiri (planner_tugas)
 *  - 'kelas'  : tugas dari dosen (tabel tugas, nomor 4) yang belum ia kumpulkan
 * Tugas kelas yang sudah dikumpulkan tidak dimunculkan (urusannya selesai di Learning Center).
 */
function ak_semua_tugas(int $mahasiswa_id): array
{
    $hasil = [];
    foreach (query_all('SELECT id, judul, deadline, selesai FROM planner_tugas WHERE mahasiswa_id = ?', [$mahasiswa_id]) as $r) {
        $hasil[] = [
            'kunci' => 'p' . $r['id'], 'sumber' => 'planner', 'id' => (int) $r['id'],
            'judul' => $r['judul'], 'deadline' => $r['deadline'], 'selesai' => (bool) $r['selesai'],
            'bobot' => 0.0, 'matkul' => null,
        ];
    }
    $kelas = query_all(
        "SELECT t.id, t.judul, t.deadline, t.bobot, mk.nama AS matkul
         FROM krs kr
         JOIN kelas k ON k.id = kr.kelas_id
         JOIN mata_kuliah mk ON mk.id = k.mata_kuliah_id
         JOIN tugas t ON t.kelas_id = k.id
         LEFT JOIN pengumpulan p ON p.tugas_id = t.id AND p.mahasiswa_id = kr.mahasiswa_id
         WHERE kr.mahasiswa_id = ? AND kr.status = 'aktif' AND t.status = 'aktif' AND p.id IS NULL",
        [$mahasiswa_id]
    );
    foreach ($kelas as $r) {
        $hasil[] = [
            'kunci' => 'k' . $r['id'], 'sumber' => 'kelas', 'id' => (int) $r['id'],
            'judul' => $r['judul'], 'deadline' => $r['deadline'], 'selesai' => false,
            'bobot' => (float) $r['bobot'], 'matkul' => $r['matkul'],
        ];
    }
    return $hasil;
}

/** Sisa hari (pecahan) menuju deadline; negatif bila sudah lewat. */
function ak_sisa_hari(string $deadline, DateTimeImmutable $sekarang): float
{
    return (ak_dt($deadline)->getTimestamp() - $sekarang->getTimestamp()) / 86400;
}

/**
 * Skor prioritas 0-100.
 * Urgensi: 100 bila sisa waktu <= 1 hari (atau sudah lewat), turun 25 poin per hari, 0 pada >= 5 hari.
 * Mode 'bobot': 70% urgensi + 30% bobot tugas (kolom tugas.bobot, 0-100).
 */
function ak_skor_prioritas(array $tugas, DateTimeImmutable $sekarang, string $mode = 'deadline'): float
{
    $hari = ak_sisa_hari($tugas['deadline'], $sekarang);
    $urgensi = max(0.0, min(100.0, 100 - max(0.0, $hari - 1) * 25));
    if ($mode === 'bobot') {
        return 0.7 * $urgensi + 0.3 * max(0.0, min(100.0, (float) $tugas['bobot']));
    }
    return $urgensi;
}

/** Tingkat prioritas dari skor: tinggi (>= 75), sedang (>= 35), rendah. */
function ak_tingkat(float $skor): string
{
    return $skor >= 75 ? 'tinggi' : ($skor >= 35 ? 'sedang' : 'rendah');
}

/**
 * Beri skor dan tingkat pada tiap tugas lalu urutkan otomatis.
 * Mengembalikan [belum_selesai (urut prioritas), selesai].
 */
function ak_urutkan_tugas(array $tugas, DateTimeImmutable $sekarang, string $mode = 'deadline'): array
{
    $belum = [];
    $selesai = [];
    foreach ($tugas as $t) {
        $t['skor'] = ak_skor_prioritas($t, $sekarang, $mode);
        $t['tingkat'] = ak_tingkat($t['skor']);
        $t['terlambat'] = ak_dt($t['deadline']) < $sekarang;
        if ($t['selesai']) {
            $selesai[] = $t;
        } else {
            $belum[] = $t;
        }
    }
    usort($belum, fn($a, $b) => [$b['skor'], $a['deadline'], $a['judul']] <=> [$a['skor'], $b['deadline'], $b['judul']]);
    usort($selesai, fn($a, $b) => strcmp($b['deadline'], $a['deadline']));
    return [$belum, $selesai];
}

/** Teks batas waktu: "besok, 23.59", "Rabu, 11 Nov", "Terlambat 2 hari". */
function ak_batas_teks(string $deadline, DateTimeImmutable $sekarang): string
{
    $dl = ak_dt($deadline);
    if ($dl < $sekarang) {
        $hari = (int) $sekarang->setTime(0, 0)->diff($dl->setTime(0, 0))->format('%a');
        return $hari === 0 ? 'Terlambat hari ini' : 'Terlambat ' . $hari . ' hari';
    }
    $selisih = (int) $sekarang->setTime(0, 0)->diff($dl->setTime(0, 0))->format('%r%a');
    $jam = $dl->format('H.i');
    if ($selisih === 0) {
        return 'hari ini, ' . $jam;
    }
    if ($selisih === 1) {
        return 'besok, ' . $jam;
    }
    return ak_tgl_hari($dl) . ($jam === '23.59' ? '' : ', ' . $jam);
}

/** Teks singkat untuk dashboard: "besok", "3 hari lagi", "hari ini". */
function ak_sisa_teks(string $deadline, DateTimeImmutable $sekarang): string
{
    $dl = ak_dt($deadline);
    if ($dl < $sekarang) {
        return 'terlambat';
    }
    $selisih = (int) $sekarang->setTime(0, 0)->diff($dl->setTime(0, 0))->format('%r%a');
    return match (true) {
        $selisih === 0 => 'hari ini',
        $selisih === 1 => 'besok',
        default        => $selisih . ' hari lagi',
    };
}

/**
 * Deteksi bentrok deadline: tugas yang belum selesai dan jatuh tempo berdekatan
 * (selisih <= $batas_jam jam dari tugas sebelumnya). Tugas yang sudah lewat tidak dihitung.
 * Mengembalikan daftar kelompok; tiap kelompok berisi >= 2 tugas urut deadline.
 */
function ak_deteksi_bentrok(array $belum_selesai, DateTimeImmutable $sekarang, int $batas_jam = 48): array
{
    $aktif = array_values(array_filter($belum_selesai, fn($t) => ak_dt($t['deadline']) >= $sekarang));
    usort($aktif, fn($a, $b) => strcmp($a['deadline'], $b['deadline']));

    $kelompok = [];
    $sekarang_kel = [];
    foreach ($aktif as $t) {
        if ($sekarang_kel) {
            $terakhir = end($sekarang_kel);
            $selisih_jam = (ak_dt($t['deadline'])->getTimestamp() - ak_dt($terakhir['deadline'])->getTimestamp()) / 3600;
            if ($selisih_jam <= $batas_jam) {
                $sekarang_kel[] = $t;
                continue;
            }
            if (count($sekarang_kel) >= 2) {
                $kelompok[] = $sekarang_kel;
            }
        }
        $sekarang_kel = [$t];
    }
    if (count($sekarang_kel) >= 2) {
        $kelompok[] = $sekarang_kel;
    }
    return $kelompok;
}

/**
 * "Atur ulang jadwal": usulan hari pengerjaan, satu tugas per hari bila memungkinkan.
 * Algoritma: tugas diurut dari deadline terdekat. Hari target = sehari sebelum deadline
 * (atau hari ini bila sudah terlalu dekat). Bila hari itu sudah terisi tugas lain,
 * mundur ke hari kosong terdekat sebelumnya (tidak lebih awal dari hari ini); bila tidak ada,
 * maju ke hari kosong sebelum deadline; bila tetap penuh, hari itu dipakai bersama.
 */
function ak_susun_rencana(array $belum_selesai, DateTimeImmutable $sekarang): array
{
    $hari_ini = $sekarang->setTime(0, 0);
    $urut = $belum_selesai;
    usort($urut, fn($a, $b) => strcmp($a['deadline'], $b['deadline']));

    $terpakai = [];
    $rencana = [];
    foreach ($urut as $t) {
        $dl = ak_dt($t['deadline']);
        $hari_dl = $dl->setTime(0, 0);
        $target = $hari_dl->modify('-1 day');
        if ($target < $hari_ini) {
            $target = $hari_ini;
        }
        $pilih = null;
        for ($d = $target; $d >= $hari_ini; $d = $d->modify('-1 day')) {      // mundur
            if (!isset($terpakai[$d->format('Y-m-d')])) {
                $pilih = $d;
                break;
            }
        }
        if ($pilih === null) {
            for ($d = $target->modify('+1 day'); $d <= $hari_dl; $d = $d->modify('+1 day')) {   // maju sampai hari deadline
                if (!isset($terpakai[$d->format('Y-m-d')])) {
                    $pilih = $d;
                    break;
                }
            }
        }
        $bersama = $pilih === null;
        $pilih ??= $target;
        $terpakai[$pilih->format('Y-m-d')] = true;
        $rencana[] = ['tugas' => $t, 'hari' => $pilih, 'bersama' => $bersama, 'terlambat' => $dl < $sekarang];
    }
    usort($rencana, fn($a, $b) => $a['hari'] <=> $b['hari']);
    return $rencana;
}

/** Tugas yang perlu diingatkan: belum selesai dan deadline <= $hari_sebelum hari lagi. */
function ak_perlu_diingatkan(array $belum_selesai, DateTimeImmutable $sekarang, int $hari_sebelum): array
{
    if ($hari_sebelum <= 0) {
        return [];
    }
    $batas = $sekarang->modify('+' . $hari_sebelum . ' days');
    return array_values(array_filter($belum_selesai, fn($t) => ak_dt($t['deadline']) <= $batas));
}

/**
 * Susun kisi kalender bulan (minggu mulai Senin). Tiap sel: tanggal, apakah bulan ini,
 * apakah hari ini, dan daftar judul deadline pada hari itu.
 */
function ak_kisi_kalender(int $tahun, int $bulan, array $deadline_per_hari, DateTimeImmutable $sekarang): array
{
    $awal = new DateTimeImmutable(sprintf('%04d-%02d-01', $tahun, $bulan), new DateTimeZone('Asia/Jakarta'));
    $selisih_awal = (int) $awal->format('N') - 1;            // 0 = bulan mulai hari Senin
    $jumlah_hari = (int) $awal->format('t');
    $jumlah_minggu = (int) ceil(($selisih_awal + $jumlah_hari) / 7);
    $mulai = $awal->modify('-' . $selisih_awal . ' days');
    $hari_ini = $sekarang->format('Y-m-d');

    $minggu = [];
    for ($i = 0; $i < $jumlah_minggu * 7; $i++) {
        $d = $mulai->modify('+' . $i . ' days');
        $kunci = $d->format('Y-m-d');
        $minggu[intdiv($i, 7)][] = [
            'tanggal'   => $d,
            'bulan_ini' => (int) $d->format('n') === $bulan,
            'hari_ini'  => $kunci === $hari_ini,
            'deadline'  => $deadline_per_hari[$kunci] ?? [],
        ];
    }
    return $minggu;
}

// =====================================================================
// DASHBOARD
// =====================================================================

/** Progres belajar: persen tugas kelas yang sudah dikumpulkan (rumus sama dengan Learning Center). */
function ak_progres_belajar(int $mahasiswa_id): int
{
    $r = query_one(
        "SELECT COUNT(t.id) AS total, COUNT(p.id) AS terkumpul
         FROM krs kr
         JOIN tugas t ON t.kelas_id = kr.kelas_id
         LEFT JOIN pengumpulan p ON p.tugas_id = t.id AND p.mahasiswa_id = kr.mahasiswa_id
         WHERE kr.mahasiswa_id = ? AND kr.status = 'aktif'",
        [$mahasiswa_id]
    );
    $total = (int) ($r['total'] ?? 0);
    return $total > 0 ? (int) round(((int) $r['terkumpul'] / $total) * 100) : 0;
}

/**
 * Pengumuman untuk mahasiswa.
 * $filter: 'semua' | 'umum' (ditujukan ke semua mahasiswa) | 'kelas' (hanya kelas yang ia ambil).
 */
function ak_pengumuman_mahasiswa(int $mahasiswa_id, string $filter = 'semua', int $batas = 5): array
{
    $syarat = '';
    if ($filter === 'umum') {
        $syarat = ' AND p.kelas_id IS NULL';
    } elseif ($filter === 'kelas') {
        $syarat = ' AND p.kelas_id IS NOT NULL';
    }
    return query_all(
        "SELECT p.id, p.judul, p.isi, p.kelas_id, COALESCE(p.published_at, p.created_at) AS waktu,
                k.kode_kelas, mk.nama AS matkul, u.nama AS penulis
         FROM pengumuman p
         JOIN users u ON u.id = p.penulis_id
         LEFT JOIN kelas k ON k.id = p.kelas_id
         LEFT JOIN mata_kuliah mk ON mk.id = k.mata_kuliah_id
         WHERE p.status = 'published'
           AND (p.kelas_id IS NULL OR p.kelas_id IN (SELECT kelas_id FROM krs WHERE mahasiswa_id = ? AND status = 'aktif'))
           $syarat
         ORDER BY waktu DESC, p.id DESC
         LIMIT " . max(1, $batas),
        [$mahasiswa_id]
    );
}

/** Jumlah pengumuman yang terbit dalam 7 hari terakhir untuk mahasiswa. */
function ak_pengumuman_baru(int $mahasiswa_id, DateTimeImmutable $sekarang): int
{
    $r = query_one(
        "SELECT COUNT(*) AS n FROM pengumuman p
         WHERE p.status = 'published'
           AND COALESCE(p.published_at, p.created_at) >= ?
           AND (p.kelas_id IS NULL OR p.kelas_id IN (SELECT kelas_id FROM krs WHERE mahasiswa_id = ? AND status = 'aktif'))",
        [$sekarang->modify('-7 days')->format('Y-m-d H:i:s'), $mahasiswa_id]
    );
    return (int) ($r['n'] ?? 0);
}

/** Event disetujui terdekat yang belum lewat (milik nomor 5, hanya dibaca). */
function ak_event_terdekat(DateTimeImmutable $sekarang): ?array
{
    return query_one(
        "SELECT id, judul, tanggal, lokasi, kuota, harga FROM event
         WHERE status = 'disetujui' AND tanggal >= ? ORDER BY tanggal ASC LIMIT 1",
        [$sekarang->format('Y-m-d H:i:s')]
    );
}

/** Potong teks panjang untuk ringkasan (aman untuk UTF-8). */
function ak_ringkas(string $teks, int $panjang = 140): string
{
    $teks = trim(preg_replace('/\s+/', ' ', $teks));
    return mb_strlen($teks) > $panjang ? rtrim(mb_substr($teks, 0, $panjang - 1)) . '…' : $teks;
}

/** Tautan ke halaman bila filenya ada (modul lain mungkin belum di-merge). */
function ak_url_jika_ada(string $path, string $cadangan = ''): string
{
    $file = __DIR__ . '/../' . strtok($path, '?#');
    return is_file($file) ? url($path) : ($cadangan !== '' ? url($cadangan) : '#');
}

/** Atribut " selected" untuk <option> bila nilainya sama (perbandingan sebagai teks). */
function ak_sel(string|int|null $nilai, string|int|null $terpilih): string
{
    return (string) $nilai === (string) $terpilih ? ' selected' : '';
}

// ---------- Lembar cetak KRS dan validasi ----------
/** Kunci pengaman kode validasi KRS (demo). Ganti nilainya bila ingin kode yang berbeda. */
const AK_RAHASIA_KRS = 'ug-connect-krs-v1';

/** Kode 6 karakter heksadesimal untuk KRS satu mahasiswa pada satu periode. */
function ak_kode_validasi(int $mahasiswa_id, string $tahun_ajaran, string $semester): string
{
    return substr(hash_hmac('sha256', $mahasiswa_id . '|' . $tahun_ajaran . '|' . $semester, AK_RAHASIA_KRS), 0, 6);
}

/** Cari KRS (mahasiswa + periode) dari kode validasi. Null bila kode tidak dikenal. */
function ak_cari_krs_dari_kode(string $kode): ?array
{
    if (!preg_match('/^[a-f0-9]{6}$/', $kode)) {
        return null;
    }
    $baris = query_all("SELECT DISTINCT mahasiswa_id, tahun_ajaran, semester FROM krs WHERE status = 'aktif'");
    foreach ($baris as $b) {
        if (hash_equals(ak_kode_validasi((int) $b['mahasiswa_id'], $b['tahun_ajaran'], $b['semester']), $kode)) {
            return $b;
        }
    }
    return null;
}

/** "19 Desember 2026" */
function ak_tgl_panjang(DateTimeInterface $d): string
{
    return $d->format('j') . ' ' . AK_BULAN_PANJANG[(int) $d->format('n')] . ' ' . $d->format('Y');
}

/** Fakultas dari nama prodi. Hanya prodi yang dikenal; selain itu "-" (tabel users belum punya kolom fakultas). */
function ak_fakultas_dari_prodi(?string $prodi): string
{
    $fikti = ['sistem informasi', 'sistem komputer', 'teknik informatika', 'manajemen informatika', 'ilmu komputer'];
    $p = strtolower(trim((string) $prodi));
    foreach ($fikti as $k) {
        if (str_contains($p, $k)) {
            return 'Ilmu Komputer & Teknologi Informasi';
        }
    }
    return '-';
}

/** Data KRS aktif untuk dicetak (diurutkan menurut kode mata kuliah). */
function ak_krs_cetak(int $mahasiswa_id, string $tahun_ajaran, string $semester): array
{
    return query_all(
        "SELECT mk.kode AS kode_mk, mk.nama AS matkul, mk.sks, mk.semester AS smt_mk, k.kode_kelas
         FROM krs kr
         JOIN kelas k ON k.id = kr.kelas_id
         JOIN mata_kuliah mk ON mk.id = k.mata_kuliah_id
         WHERE kr.mahasiswa_id = ? AND kr.tahun_ajaran = ? AND kr.semester = ? AND kr.status = 'aktif'
         ORDER BY mk.kode",
        [$mahasiswa_id, $tahun_ajaran, $semester]
    );
}

/** Kelompok kelas dari kode kelas: "3KA30-IMK" menjadi "3KA30" (seperti kolom "Kelas Ambil" di KRS kampus). */
function ak_kelompok_kelas(string $kode_kelas): string
{
    return explode('-', $kode_kelas, 2)[0];
}
