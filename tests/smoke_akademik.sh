#!/usr/bin/env bash
# Uji asap modul Akademik (nomor 3): halaman, hak akses, Smart Planner, validasi admin.
# Syarat: schema.sql, seed.sql, dan seed_akademik.sql sudah di-import; Apache + MySQL menyala.
# Pakai:  bash tests/smoke_akademik.sh      (atau BASE=http://localhost/nama_folder bash tests/smoke_akademik.sh)
# Tes ini menambah lalu menghapus satu tugas planner milik siti@ugconnect.test.
BASE="${BASE:-http://localhost/ug_connect}"
TMP="$(mktemp -d)"; trap 'rm -rf "$TMP"' EXIT
PASS=0; FAIL=0
check() { if [ "$2" == "$3" ]; then PASS=$((PASS+1)); echo "  ok    $1"; else FAIL=$((FAIL+1)); echo "  GAGAL $1  (harapan: $2, hasil: $3)"; fi; }
token()  { curl -s -b "$TMP/$1" -c "$TMP/$1" "$BASE/$2" | grep -o 'name="csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
status() { curl -s -o /dev/null -w '%{http_code}' -b "$TMP/$1" -c "$TMP/$1" "$BASE/$2"; }
where()  { curl -s -o /dev/null -w '%{redirect_url}' -b "$TMP/$1" -c "$TMP/$1" "$BASE/$2" | sed "s#^https\?://[^/]*##"; }
page()   { curl -s -b "$TMP/$1" -c "$TMP/$1" "$BASE/$2"; }
has()    { page "$1" "$2" | grep -c -F "$3" | sed -e 's/^0$//' -e 's/^[1-9].*/ada/'; }
login()  { local t; t=$(token "$1" login.php); curl -s -o /dev/null -b "$TMP/$1" -c "$TMP/$1" --data-urlencode "csrf=$t" --data-urlencode "email=$2" --data-urlencode "password=password123" "$BASE/login.php"; }
post()   { local jar=$1 from=$2 to=$3; shift 3; local t; t=$(token "$jar" "$from"); curl -s -o /dev/null -w '%{http_code}' -b "$TMP/$jar" -c "$TMP/$jar" --data-urlencode "csrf=$t" "$@" "$BASE/$to"; }
path()   { echo "$(echo "$BASE" | sed 's#^https\?://[^/]*##')/$1"; }

echo "Pengunjung"
for h in mahasiswa/akademik/main.php mahasiswa/planner/main.php admin/akademik/main.php admin/pengumuman/main.php; do
  check "$h dialihkan ke login" "$(path login.php)" "$(where anon $h)"
done

echo "Mahasiswa (siti)"
login siti siti@ugconnect.test
check "Dashboard 200" 200 "$(status siti mahasiswa/dashboard.php)"
for t in jadwal kalender nilai krs; do check "Akademik tab $t 200" 200 "$(status siti "mahasiswa/akademik/main.php?tab=$t")"; done
check "Smart Planner 200" 200 "$(status siti mahasiswa/planner/main.php)"
check "Dashboard memuat statistik" ada "$(has siti mahasiswa/dashboard.php 'Tugas Aktif')"
check "Mahasiswa DILARANG buka Kelola Akademik" 403 "$(status siti admin/akademik/main.php)"
check "Mahasiswa DILARANG buka Kelola Pengumuman" 403 "$(status siti admin/pengumuman/main.php)"
check "POST planner tanpa CSRF ditolak" 403 "$(curl -s -o /dev/null -w '%{http_code}' -b "$TMP/siti" -d aksi=hapus -d id=1 "$BASE/mahasiswa/planner/main.php")"
JUDUL="Tugas uji smoke $$"
post siti "mahasiswa/planner/main.php?tambah=1" mahasiswa/planner/main.php -d aksi=tambah --data-urlencode "judul=$JUDUL" -d deadline=2030-01-15T10:00 >/dev/null
check "tugas planner baru tampil" ada "$(has siti mahasiswa/planner/main.php "$JUDUL")"
ID=$(page siti mahasiswa/planner/main.php | grep -A12 -F "$JUDUL" | grep -o 'name="id" value="[0-9]*"' | head -1 | grep -o '[0-9]*')
post siti mahasiswa/planner/main.php mahasiswa/planner/main.php -d aksi=hapus -d id="${ID:-0}" >/dev/null
check "tugas planner uji terhapus" "" "$(has siti mahasiswa/planner/main.php "$JUDUL")"
post siti "mahasiswa/planner/main.php?tambah=1" mahasiswa/planner/main.php -d aksi=tambah -d judul= -d deadline=2030-01-15T10:00 >/dev/null
check "judul kosong ditolak" ada "$(has siti 'mahasiswa/planner/main.php?tambah=1' 'wajib diisi')"

echo "Admin"
login adm admin@ugconnect.test
for t in matkul kelas jadwal krs kalender nilai; do check "Kelola Akademik tab $t 200" 200 "$(status adm "admin/akademik/main.php?tab=$t")"; done
check "Kelola Pengumuman 200" 200 "$(status adm admin/pengumuman/main.php)"
check "admin DILARANG buka planner mahasiswa" 403 "$(status adm mahasiswa/planner/main.php)"
check "POST admin tanpa CSRF ditolak" 403 "$(curl -s -o /dev/null -w '%{http_code}' -b "$TMP/adm" -d aksi=simpan -d kode=XX "$BASE/admin/akademik/main.php?tab=matkul")"
post adm "admin/akademik/main.php?tab=matkul" "admin/akademik/main.php?tab=matkul" -d aksi=simpan -d id=0 -d kode=ZZ99 -d nama=Uji -d sks=9 >/dev/null
check "SKS di luar 1-6 ditolak" ada "$(has adm 'admin/akademik/main.php?tab=matkul' 'SKS harus antara 1 dan 6')"

echo; echo "Lulus: $PASS   Gagal: $FAIL"; [ "$FAIL" -eq 0 ]
