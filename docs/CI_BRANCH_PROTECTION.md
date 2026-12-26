# CI & Branch Protection DinozLink

Dokumen ini menjelaskan workflow CI (`.github/workflows/ci.yml`) dan
rekomendasi pengaturan branch protection untuk `main` dan `develop`
sebagai solo developer. Strategi branch-nya sendiri ada di
[`BRANCHING.md`](BRANCHING.md).

## Ringkasan CI

Workflow **CI** terpicu pada:

- `pull_request` ke `main`, `develop`, `backend`, atau `frontend`
- `push` ke `main`, `develop`, `backend`, atau `frontend`
- `workflow_dispatch` (run manual dari tab Actions)

Job dan nama check-nya (nama ini stabil, jangan diubah sembarangan karena
dipakai branch protection):

| Nama check persis | Isi |
|---|---|
| `Detect changes` | Mendeteksi apakah `backend/` dan/atau `frontend/` berubah |
| `Backend (PHP 8.3)` | `composer validate`, `composer install`, `php artisan test` |
| `Backend (PHP 8.4)` | Sama, di PHP 8.4 |
| `Frontend (Node 20)` | `npm ci`, `npm run typecheck`, `npm run lint`, `npm run build` |
| `Frontend (Node 22)` | Sama, di Node 22 |
| `CI gate` | Job penutup yang selalu jalan; **inilah required check-nya** |

Catatan isi job:

- Backend memakai PHP 8.3 + 8.4 karena `backend/composer.json` mensyaratkan
  `php: ^8.3` (Laravel 13). Test berjalan dengan env aman khusus CI:
  `APP_ENV=testing`, SQLite `:memory:`, cache/session `array`, queue `sync`,
  mail `array` — tidak menyentuh MySQL Laragon atau database nyata.
  `phpunit.xml` juga memaksa nilai yang sama.
- Frontend memakai Node 20 + 22 (dua LTS yang didukung Vite 8). Script yang
  dijalankan persis script di `frontend/package.json`: `typecheck`
  (`tsc -b`), `lint` (`oxlint`), `build` (`tsc -b && vite build`).
- `permissions: contents: read` — workflow tidak bisa menulis ke repo dan
  tidak membutuhkan secret apa pun.
- Cache: paket Composer di-cache per versi PHP + hash `composer.lock`;
  npm di-cache lewat `setup-node` berdasarkan `package-lock.json`.
- Concurrency: push baru ke PR yang sama membatalkan run lama PR itu.
  Push ke branch permanen tidak dibatalkan agar riwayatnya lengkap.

## Kenapa ada job `CI gate` (path filter yang benar)

Workflow ini **sengaja tidak** memakai filter `paths:` di level trigger.
Alasannya: bila workflow tidak terpicu karena path tidak cocok, required
check-nya tidak pernah dilaporkan dan PR macet selamanya di status
*"Expected — Waiting for status to be reported"* — persis yang terjadi pada
PR docs-only.

Sebagai gantinya:

1. Workflow selalu terpicu untuk PR/push ke branch permanen.
2. Job `Detect changes` menghitung file yang berubah
   (`git diff` dari merge-base, sama seperti tab *Files changed* PR).
3. Job backend hanya jalan bila ada perubahan di `backend/` (atau file
   workflow CI itu sendiri); job frontend hanya bila ada perubahan di
   `frontend/` (atau file workflow). Selain itu job tersebut *skipped*.
4. Job `CI gate` selalu jalan (`if: always()`) dan gagal bila ada job yang
   gagal/dibatalkan, atau bila job deteksi perubahan sendiri gagal.
   Job yang *skipped* karena foldernya tidak berubah dianggap lolos.

Hasilnya per jenis PR:

| Jenis PR | Backend | Frontend | `CI gate` |
|---|---|---|---|
| Hanya backend | jalan | skipped | lolos bila backend hijau |
| Hanya frontend | skipped | jalan | lolos bila frontend hijau |
| Backend + frontend | jalan | jalan | lolos bila keduanya hijau |
| Docs-only (`docs/`, `README.md`, dll.) | skipped | skipped | langsung lolos, PR tidak macet |
| Mengubah `.github/workflows/ci.yml` | jalan | jalan | lolos bila keduanya hijau |

Karena itu branch protection cukup mensyaratkan **satu** check: `CI gate`.
Jangan jadikan `Backend (PHP 8.3)` dst. sebagai required check terpisah —
memang job yang *skipped* lewat kondisi `if` dihitung sukses oleh GitHub,
tetapi nama check matrix akan berubah setiap kali versi PHP/Node ditambah
atau diganti, dan branch protection harus diedit ulang setiap kali.
`CI gate` namanya tetap apa pun isi matrix-nya.

## Rekomendasi branch protection (solo developer)

Berlaku untuk `main` dan `develop`, dengan satu perbedaan di baris
"branch harus up to date".

| Pengaturan | `main` | `develop` | Alasan |
|---|---|---|---|
| Require a pull request before merging | ✅ | ✅ | Tidak ada commit langsung; semua perubahan lewat PR sesuai `BRANCHING.md` |
| Required approvals | **0** (jangan centang "Require approvals", atau isi 0) | **0** | GitHub melarang approve PR sendiri; mensyaratkan ≥1 approval membuat solo developer tidak bisa merge sama sekali |
| Dismiss stale pull request approvals when new commits are pushed | ✅ (aktif untuk masa depan) | ✅ | Tidak berpengaruh selama approval = 0, tapi sudah benar bila nanti ada kolaborator |
| Require status checks to pass before merging | ✅ | ✅ | Inti perlindungan CI |
| Required status check | `CI gate` | `CI gate` | Satu-satunya check yang disyaratkan (lihat alasan di atas) |
| Require branches to be up to date before merging | ✅ | ❌ | Di `main` menjamin hasil merge persis yang diuji CI. Di `develop` dimatikan agar tidak bolak-balik update branch + re-run CI untuk pekerjaan integrasi sehari-hari |
| Require conversation resolution before merging | ✅ | ✅ | Komentar review (termasuk dari diri sendiri saat self-review) harus diselesaikan, tidak terlupakan |
| Require linear history | Opsional | Opsional | Aktifkan hanya bila memang selalu squash/rebase merge; matikan bila ingin merge commit PR `develop` → `main` tetap terlihat |
| Do not allow bypassing the above settings (include administrators) | ✅ | ✅ | Lihat pertimbangan admin bypass di bawah |
| Allow force pushes | ❌ (jangan centang) | ❌ | Force push ke `main`/`develop` dilarang untuk semua orang, termasuk pemilik |
| Allow deletions | ❌ (jangan centang) | ❌ | Branch permanen tidak bisa terhapus tidak sengaja |
| Lock branch | ❌ | ❌ | Branch harus tetap bisa menerima merge PR |
| Require signed commits | ❌ | ❌ | Beban setup GPG/SSH signing tidak sebanding untuk solo developer saat ini |
| Require deployments / code scanning | ❌ | ❌ | Belum ada environment deployment / CodeQL; tambahkan nanti bila sudah ada |

Untuk branch `backend` dan `frontend` (opsional, lebih ringan): cukup buat
rule dengan pola branch tersebut, centang *Require status checks* =
`CI gate`, dan biarkan force push/deletion tetap terlarang. PR tetap
direkomendasikan sesuai alur di `BRANCHING.md`, tetapi tidak wajib
dipaksakan di kedua branch jalur kerja ini.

### Pertimbangan admin bypass

Sebagai pemilik repo, secara bawaan admin bisa melewati branch protection
(direct push, merge walau check merah) kecuali *Do not allow bypassing the
above settings* dicentang. Rekomendasinya **dicentang** untuk `main` dan
`develop`: perlindungan yang bisa dilewati tanpa sengaja oleh diri sendiri
saat terburu-buru pada dasarnya bukan perlindungan, dan alur PR + `CI gate`
memang alur kerja normal DinozLink.

Konsekuensinya: hotfix darurat pun harus lewat PR. Itu disengaja — PR
hotfix tetap cepat (CI gate beberapa menit). Bila suatu saat benar-benar
ada keadaan darurat yang mengharuskan bypass (mis. CI GitHub down total
saat produksi rusak), prosedurnya: buka Settings → Branches, hilangkan
centang *Do not allow bypassing* untuk rule tersebut, lakukan merge,
lalu **segera centang kembali** dan catat alasannya di PR/commit terkait.
Jangan membiarkan bypass terbuka permanen.

## Langkah mengatur di web UI GitHub

Urutan penting: required check hanya bisa dipilih setelah check itu pernah
muncul minimal sekali. Jadi pasang CI dulu, baru branch protection.

1. **Land-kan workflow CI lebih dulu.** Merge PR yang berisi
   `.github/workflows/ci.yml` ke `develop`, lalu `develop` ke `main`
   (atau push file itu mengikuti alur branch yang berlaku). Buka tab
   **Actions** dan pastikan workflow **CI** berjalan hijau, termasuk job
   `CI gate`. Bila perlu, jalankan manual lewat Actions → CI →
   *Run workflow* (`workflow_dispatch` menjalankan backend + frontend
   sekaligus).
2. Buka repo `aldinotrby/dinozlink-web` → **Settings** → **Branches**
   (menu kiri, bagian *Code and automation*).
3. Di *Branch protection rules*, klik **Add branch protection rule**
   (atau **Add rule**). Bila GitHub menawarkan *Rulesets* (Settings →
   Rules → Rulesets), pilihan pengaturannya setara; dokumen ini memakai
   istilah classic branch protection.
4. **Branch name pattern**: isi `main`.
5. Centang **Require a pull request before merging**.
   - **Require approvals**: jangan dicentang / isi `0`.
   - Centang **Dismiss stale pull request approvals when new commits are
     pushed**.
   - Centang **Require conversation resolution before merging** (letaknya
     bisa di bagian bawah daftar, di luar grup pull request).
6. Centang **Require status checks to pass before merging**.
   - Centang **Require branches to be up to date before merging**
     (khusus `main`).
   - Di kolom pencarian status check, ketik `CI gate` lalu pilih check
     **CI gate** dari workflow CI. Bila tidak muncul, berarti workflow
     belum pernah selesai berjalan — kembali ke langkah 1.
7. Centang **Do not allow bypassing the above settings**.
8. Pastikan **Allow force pushes** dan **Allow deletions** **tidak**
   dicentang.
9. Klik **Create** (atau **Save changes**).
10. Ulangi langkah 3–9 untuk pola `develop`, dengan satu perbedaan:
    **Require branches to be up to date before merging** **tidak**
    dicentang.
11. (Opsional) Ulangi versi ringan untuk pola `backend` dan `frontend`:
    hanya *Require status checks* = `CI gate`, force push/deletion tetap
    terlarang.

Pengaturan repo pendukung (Settings → General → *Pull Requests*),
opsional tapi direkomendasikan untuk solo developer:

- **Allow squash merging**: ✅ (riwayat `main`/`develop` ringkas, satu PR
  satu commit). Matikan *Allow merge commits* hanya bila juga mengaktifkan
  *Require linear history*.
- **Automatically delete head branches**: ✅ (branch fitur yang sudah
  ter-merge bersih sendiri; branch permanen tidak terpengaruh).

## Verifikasi setelah dipasang

1. Buat PR docs-only kecil (mis. ubah satu baris `docs/`) ke `develop`.
   Job `Backend (...)` dan `Frontend (...)` harus berstatus *skipped*,
   `CI gate` hijau, dan tombol merge aktif — bukan macet di "Expected".
2. Buat PR yang mengubah `backend/` dengan test yang sengaja gagal di
   branch fitur; pastikan `CI gate` merah dan merge terblokir. Tutup PR
   tanpa merge setelah terverifikasi.
3. Coba `git push origin main` langsung dari lokal; harus ditolak
   (*protected branch*). Begitu juga force push dan penghapusan branch
   `main`/`develop`.

## Troubleshooting

- **Check `CI gate` tidak muncul saat dicari di branch protection.**
  Workflow belum pernah berjalan/selesai di repo ini. Merge file workflow
  dulu dan tunggu satu run hijau (langkah 1), lalu ulangi.
- **PR macet di "Expected — Waiting for status to be reported".**
  Berarti ada required check yang workflow-nya tidak terpicu. Periksa
  apakah ada check lain selain `CI gate` yang ikut disyaratkan, dan apakah
  ada yang menambahkan filter `paths:` ke trigger workflow. Hapus check
  ekstra itu; sisakan `CI gate`.
- **Job backend/frontend skipped padahal merasa mengubah foldernya.**
  Lihat log job `Detect changes`: ia mencetak daftar file dari diff
  merge-base. Perubahan yang hanya ada di commit yang sudah ter-merge ke
  branch tujuan memang tidak dihitung ulang — itu benar.
- **Nama check berubah setelah edit workflow.** Nama job di `ci.yml`
  adalah kontrak dengan branch protection. Bila nama `CI gate` diganti,
  perbarui juga required check di Settings → Branches pada saat yang sama,
  atau PR akan macet menunggu check lama.
