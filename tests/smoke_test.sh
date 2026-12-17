#!/usr/bin/env bash
# Uji asap (smoke test) untuk login, peran, CSRF, dan Kelola Pengguna.
# Syarat: Apache + MySQL menyala, schema.sql dan seed.sql sudah di-import, ada curl.
# Pakai (Git Bash / Linux / macOS):
#   bash tests/smoke_test.sh
#   BASE=http://localhost/nama_folder bash tests/smoke_test.sh
# Tes ini sempat menonaktifkan lalu mengaktifkan lagi akun andi@ugconnect.test.
BASE="${BASE:-http://localhost/ug_connect}"
TMP="$(mktemp -d)"; trap 'rm -rf "$TMP"' EXIT
PASS=0; FAIL=0

check() {   # check "nama tes" "yang diharapkan" "hasil sebenarnya"
  if [ "$2" == "$3" ]; then PASS=$((PASS+1)); echo "  ok    $1"
  else FAIL=$((FAIL+1)); echo "  GAGAL $1  (harapan: $2, hasil: $3)"; fi
}
token() { curl -s -b "$TMP/$1" -c "$TMP/$1" "$BASE/$2" | grep -o 'name="csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
status() { curl -s -o /dev/null -w '%{http_code}' -b "$TMP/$1" -c "$TMP/$1" "$BASE/$2"; }
where()  { curl -s -o /dev/null -w '%{redirect_url}' -b "$TMP/$1" -c "$TMP/$1" "$BASE/$2" | sed "s#^https\?://[^/]*##"; }
login() {   # login <jar> <email> <password>  -> alamat tujuan redirect
  local t; t=$(token "$1" login.php)
  curl -s -o /dev/null -w '%{redirect_url}' -b "$TMP/$1" -c "$TMP/$1" \
    --data-urlencode "csrf=$t" --data-urlencode "email=$2" --data-urlencode "password=$3" "$BASE/login.php" | sed "s#^https\?://[^/]*##"
}
post() {    # post <jar> <halaman-asal-token> <halaman-tujuan> <data...>
  local jar=$1 from=$2 to=$3; shift 3
  local t; t=$(token "$jar" "$from")
  curl -s -o /dev/null -w '%{http_code}' -b "$TMP/$jar" -c "$TMP/$jar" --data-urlencode "csrf=$t" "$@" "$BASE/$to"
}
path() { echo "$(echo "$BASE" | sed 's#^https\?://[^/]*##')/$1"; }

echo "Pengunjung (belum login)"
check "admin/users.php dialihkan ke login"      "$(path login.php)" "$(where anon admin/users.php)"
check "mahasiswa/dashboard.php dialihkan"       "$(path login.php)" "$(where anon mahasiswa/dashboard.php)"
check "login dengan kata sandi salah ditolak"   "$(path login.php)" "$(login anon siti@ugconnect.test salah)"

echo "Admin"
check "login admin ke admin/dashboard.php"      "$(path admin/dashboard.php)" "$(login adm admin@ugconnect.test password123)"
check "admin boleh buka Kelola Pengguna"        "200" "$(status adm admin/users.php)"
check "admin boleh buka Pengaturan"             "200" "$(status adm admin/settings.php)"
check "admin tidak boleh buka dashboard mahasiswa" "403" "$(status adm mahasiswa/dashboard.php)"
check "POST tanpa token CSRF ditolak"           "403" "$(curl -s -o /dev/null -w '%{http_code}' -b "$TMP/adm" -c "$TMP/adm" -d 'id=4' "$BASE/admin/users.php")"
check "admin tidak bisa mengubah peran sendiri" "$(path admin/user_form.php)?id=1" \
  "$(t=$(token adm admin/user_form.php?id=1); curl -s -o /dev/null -w '%{redirect_url}' -b "$TMP/adm" -c "$TMP/adm" --data-urlencode "csrf=$t" -d 'id=1&nama=Admin&email=admin@ugconnect.test&role=mahasiswa' "$BASE/admin/user_form.php" | sed 's#^https\?://[^/]*##')"
check "admin tidak bisa menonaktifkan diri sendiri" "302" "$(post adm admin/users.php admin/users.php -d 'id=1')"
check "admin masih aktif sesudahnya"            "$(path admin/dashboard.php)" "$(where adm dashboard.php)"

echo "Mahasiswa"
check "login mahasiswa ke dashboardnya"         "$(path mahasiswa/dashboard.php)" "$(login mhs siti@ugconnect.test password123)"
check "mahasiswa boleh buka dashboardnya"       "200" "$(status mhs mahasiswa/dashboard.php)"
check "mahasiswa DILARANG buka admin/users.php" "403" "$(status mhs admin/users.php)"
check "mahasiswa DILARANG buka admin/settings.php" "403" "$(status mhs admin/settings.php)"
check "mahasiswa DILARANG buka dashboard dosen" "403" "$(status mhs dosen/dashboard.php)"
check "logout lewat GET tidak mengeluarkan"     "200" "$(curl -s -o /dev/null -b "$TMP/mhs" -c "$TMP/mhs" "$BASE/logout.php"; status mhs mahasiswa/dashboard.php)"

echo "Dosen"
check "login dosen ke dashboardnya"             "$(path dosen/dashboard.php)" "$(login dsn dosen@ugconnect.test password123)"
check "dosen DILARANG buka dashboard admin"     "403" "$(status dsn admin/dashboard.php)"

echo "Pendaftaran"
EMAIL="smoke$RANDOM@ugconnect.test"
post anon register.php register.php -d "nama=Smoke&email=$EMAIL&role=admin&nim_nip=S$RANDOM&password=abcd1234&password2=abcd1234" >/dev/null
check "daftar dengan peran admin ditolak"       "$(path login.php)" "$(login anon2 "$EMAIL" abcd1234)"

echo "Akun dinonaktifkan"
login nonaktif andi@ugconnect.test password123 >/dev/null
post adm admin/users.php admin/users.php -d 'id=4' >/dev/null      # nonaktifkan andi
check "akun nonaktif langsung dikeluarkan"      "$(path login.php)" "$(where nonaktif mahasiswa/dashboard.php)"
check "pesan 'tidak aktif' tampil"              "1" "$(curl -s -b "$TMP/nonaktif" -c "$TMP/nonaktif" "$BASE/login.php" | grep -c 'tidak aktif')"
post adm admin/users.php admin/users.php -d 'id=4' >/dev/null      # aktifkan kembali
check "akun aktif kembali bisa login"           "$(path mahasiswa/dashboard.php)" "$(login andi2 andi@ugconnect.test password123)"

echo
echo "Lulus: $PASS   Gagal: $FAIL"
[ "$FAIL" -eq 0 ]
