#!/usr/bin/env bash
# Uji asap Presensi (nomor 3): hak akses, kepemilikan kelas, validasi, rekap, tab mahasiswa.
# Syarat: schema, seed, seed_akademik, migration_presensi, seed_presensi sudah di-import.
# Pakai:  bash tests/smoke_presensi.sh      (atau BASE=http://localhost/nama_folder bash tests/smoke_presensi.sh)
# Tes ini membuat lalu menghapus satu pertemuan (ke-6) di kelas 3KA30-IMK milik taufik@ugconnect.test.
BASE="${BASE:-http://localhost/ug_connect}"
TMP="$(mktemp -d)"; trap 'rm -rf "$TMP"' EXIT
PASS=0; FAIL=0
check() { if [ "$2" == "$3" ]; then PASS=$((PASS+1)); echo "  ok    $1"; else FAIL=$((FAIL+1)); echo "  GAGAL $1  (harapan: $2, hasil: $3)"; fi; }
token()  { curl -s -b "$TMP/$1" -c "$TMP/$1" "$BASE/$2" | grep -o 'name="csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
status() { curl -s -o /dev/null -w '%{http_code}' -b "$TMP/$1" -c "$TMP/$1" "$BASE/$2"; }
page()   { curl -s -b "$TMP/$1" -c "$TMP/$1" "$BASE/$2"; }
has()    { page "$1" "$2" | grep -c -F "$3" | sed -e 's/^0$//' -e 's/^[1-9].*/ada/'; }
login()  { local t; t=$(token "$1" login.php); curl -s -o /dev/null -b "$TMP/$1" -c "$TMP/$1" --data-urlencode "csrf=$t" --data-urlencode "email=$2" --data-urlencode "password=password123" "$BASE/login.php"; }
post()   { local jar=$1 from=$2; shift 2; local t; t=$(token "$jar" "$from"); curl -s -o /dev/null -w '%{http_code}' -b "$TMP/$jar" -c "$TMP/$jar" --data-urlencode "csrf=$t" "$@" "$BASE/dosen/presensi/main.php"; }
sql()    { mysql -u root ug_connect -N -e "$1"; }

KID=$(sql "SELECT id FROM kelas WHERE kode_kelas='3KA30-IMK'")
KLAIN=$(sql "SELECT id FROM kelas WHERE kode_kelas='3KA30-SKTI'")   # milik ana
P="dosen/presensi/main.php"

echo "Akses"
check "pengunjung dialihkan" 302 "$(status anon $P)"
login nur nur@ugconnect.test
check "mahasiswa DILARANG buka presensi dosen" 403 "$(status nur $P)"
login adm admin@ugconnect.test
check "admin DILARANG buka presensi dosen" 403 "$(status adm $P)"

echo "Dosen (taufik, pengampu IMK)"
login ratna taufik@ugconnect.test
check "daftar kelas 200" 200 "$(status ratna $P)"
check "daftar memuat kelas sendiri" ada "$(has ratna $P '3KA30-IMK')"
check "kelas dosen lain TIDAK terdaftar" "" "$(has ratna $P '3KA30-SKTI')"
check "buka kelas lain -> 404" 404 "$(status ratna "$P?kelas_id=$KLAIN")"
check "rekap kelas 200" 200 "$(status ratna "$P?kelas_id=$KID")"
check "rekap memuat Nur 80%" ada "$(has ratna "$P?kelas_id=$KID" '80%')"

echo "Validasi pertemuan"
check "POST tanpa CSRF ditolak" 403 "$(curl -s -o /dev/null -w '%{http_code}' -b "$TMP/ratna" -d aksi=tambah -d kelas_id=$KID -d tanggal=2026-12-01 "$BASE/$P")"
post ratna "$P?kelas_id=$KID" -d aksi=tambah -d kelas_id=$KID -d tanggal=2026-02-31 >/dev/null
check "tanggal tidak ada ditolak" ada "$(has ratna "$P?kelas_id=$KID" 'Tanggal pertemuan tidak valid')"
post ratna "$P?kelas_id=$KLAIN" -d aksi=tambah -d kelas_id=$KLAIN -d tanggal=2026-12-01 >/dev/null
check "tambah di kelas dosen lain ditolak" "0" "$(sql "SELECT COUNT(*) FROM presensi WHERE kelas_id=$KLAIN AND tanggal='2026-12-01'")"

echo "Alur isi presensi"
post ratna "$P?kelas_id=$KID" -d aksi=tambah -d kelas_id=$KID -d tanggal=2026-12-01 --data-urlencode "topik=Uji asap <b>x</b>" >/dev/null
PID=$(sql "SELECT id FROM presensi WHERE kelas_id=$KID AND pertemuan_ke=6")
check "pertemuan ke-6 terbentuk" ada "$([ -n "$PID" ] && echo ada)"
check "topik di-escape (anti XSS)" "" "$(has ratna "$P?kelas_id=$KID" '<b>x</b>')"
check "tanggal ganda ditolak" "1" "$(post ratna "$P?kelas_id=$KID" -d aksi=tambah -d kelas_id=$KID -d tanggal=2026-12-01 >/dev/null; sql "SELECT COUNT(*) FROM presensi WHERE kelas_id=$KID AND tanggal='2026-12-01'")"
MID=$(sql "SELECT id FROM users WHERE email='nur@ugconnect.test'")
check "status tak dikenal ditolak" "0" "$(post ratna "$P?kelas_id=$KID&pertemuan=$PID" -d aksi=simpan -d presensi_id=$PID -d "status[$MID]=bolos" >/dev/null; sql "SELECT COUNT(*) FROM presensi_detail WHERE presensi_id=$PID")"
post ratna "$P?kelas_id=$KID&pertemuan=$PID" -d aksi=simpan -d presensi_id=$PID -d "status[$MID]=alpa" >/dev/null
check "kehadiran tersimpan" "alpa" "$(sql "SELECT status FROM presensi_detail WHERE presensi_id=$PID AND mahasiswa_id=$MID")"
check "dosen lain tak bisa simpan" "alpa" "$(login hendra ana@ugconnect.test; post hendra "$P" -d aksi=simpan -d presensi_id=$PID -d "status[$MID]=hadir" >/dev/null; sql "SELECT status FROM presensi_detail WHERE presensi_id=$PID AND mahasiswa_id=$MID")"
check "hanya pertemuan terakhir boleh dihapus" ada "$(P1=$(sql "SELECT id FROM presensi WHERE kelas_id=$KID AND pertemuan_ke=1"); post ratna "$P?kelas_id=$KID" -d aksi=hapus -d presensi_id=$P1 >/dev/null; sql "SELECT 'ada' FROM presensi WHERE id=$P1")"

echo "Tab mahasiswa (nur)"
check "tab Kehadiran 200" 200 "$(status nur 'mahasiswa/akademik/main.php?tab=kehadiran')"
check "tab Kehadiran tidak memuat isi KRS" "" "$(has nur 'mahasiswa/akademik/main.php?tab=kehadiran' 'Kartu Rencana Studi')"
check "tab KRS tidak memuat isi Kehadiran" "" "$(has nur 'mahasiswa/akademik/main.php?tab=krs' 'Kehadiran kuliah')"
check "peringatan <75% muncul" ada "$(has nur 'mahasiswa/akademik/main.php?tab=kehadiran' 'Kehadiran di bawah 75%')"

post ratna "$P?kelas_id=$KID" -d aksi=hapus -d presensi_id=$PID >/dev/null
check "pertemuan uji dihapus" "0" "$(sql "SELECT COUNT(*) FROM presensi WHERE id=$PID")"
echo; echo "Lulus: $PASS   Gagal: $FAIL"; [ "$FAIL" -eq 0 ]
