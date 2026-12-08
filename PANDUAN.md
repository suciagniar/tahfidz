# Aplikasi Tahfidz: panduan pasang (XAMPP)

1. Salin folder `tahfidz` ke `C:\xampp\htdocs\`.
2. Nyalakan Apache dan MySQL di XAMPP.
3. phpMyAdmin > tab Import > pilih `database/tahfidz_lengkap.sql` > Kirim.
   (Membuat ulang semua tabel dan mengisi 3 akun contoh. Backup dulu jika sudah ada data penting.
   Kalau mau mempertahankan database lama, import `database/tambah_fitur.sql` lalu `database/tambah_absen_mandiri.sql`.)
4. Buka `http://localhost/tahfidz/login.php`.

## Akun contoh (langsung bisa dipakai)
| Peran | Username | Password |
|---|---|---|
| Admin | admin | admin123 |
| Pengajar | ustadzah | guru123 |
| Murid | suci | suci123 |

Nama, username, dan password bisa diubah sendiri lewat menu **Profil** (perlu memasukkan password sekarang). Peran tidak dipilih di halaman login: sistem membaca peran akun
lalu mengarahkan ke halaman admin, pengajar, atau murid.

## Menyiapkan akun murid dan guru
Admin > Pengguna. Tambah satu per satu, atau "Impor massal" (lihat `database/contoh_import.csv`).
Password yang dikosongkan dibuatkan acak, lalu tampil di KARTU AKUN yang bisa dicetak (hanya sekali).
Murid harus punya pembimbing (guru) supaya setorannya bisa dinilai dan ia muncul di absen guru.

## Peran
- Admin: kelola akun, atur pembimbing, lihat semua setoran, rekap hafalan, rekap absensi, unduh CSV.
- Pengajar: menilai setoran, input langsung, target mingguan, rapor, serta **absensi** (lihat bagian Absensi di bawah).
- Guru juga bisa membuka detail murid > **Progres hafalan**: klik juz atau surah untuk melihat detail, saring Tuntas / Sebagian / Belum tuntas, dan menandai tuntas atau belum tuntas.
- Menu **Pencapaian** (murid) dan tombol Pencapaian di detail murid (guru): lencana, saran murajaah (surah yang >14 hari belum diulang), dan grafik hafalan serta nilai 6 bulan terakhir.
- Murid: kirim setoran, lihat progres dan nilai, serta lihat **absensi dan materi** tiap pertemuan.

## Absensi (dua cara)
Saat membuat **Pertemuan baru**, guru memilih salah satu:
1. **Guru yang mengabsen**: guru menandai Hadir/Izin/Sakit/Alpa untuk tiap murid, lalu simpan. Tidak ada timer.
2. **Murid absen sendiri (pakai timer)**: guru memilih lama waktu (5 menit sampai 1 jam) lalu menekan "Buka absen".
   - Murid melihat tombol **Saya hadir** di Beranda dan menu Absensi selama timer berjalan.
   - Guru memantau siapa yang sudah/belum absen di halaman "Pantau", bisa **tambah 5 menit** atau **tutup sekarang**.
   - Saat waktu habis, murid yang belum absen otomatis dicatat **Alpa**. Kalau ada yang izin/sakit atau salah catat,
     guru bisa mengoreksinya lewat tombol **Ubah**.
Daftar absensi menampilkan cara tercatatnya: "Absen sendiri 08:03", "Dicatat guru", atau "Tidak absen sebelum waktu habis".

Kalau nama folder bukan `tahfidz`, ubah BASE_URL di koneksi.php.
