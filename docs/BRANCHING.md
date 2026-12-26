# Strategi Branch DinozLink

Dokumen ini adalah aturan kerja Git untuk repo `aldinotrby/dinozlink-web`.
Tujuannya memisahkan tanggung jawab frontend, backend, integrasi, dan rilis
tanpa memecah monorepo menjadi salinan kode yang sulit digabungkan.

## Branch permanen

| Branch | Fungsi | Aturan |
|---|---|---|
| `main` | Versi stabil yang siap dirilis | Hanya menerima merge dari `develop`, `release/*`, atau `hotfix/*` yang sudah teruji. Jangan commit fitur langsung ke `main`. |
| `develop` | Integrasi frontend + backend | Tempat menggabungkan pekerjaan yang sudah lolos review sebelum masuk `main`. |
| `backend` | Jalur kerja backend Laravel | Fokus perubahan di `backend/`. Perubahan kontrak API harus didokumentasikan agar frontend dapat menyesuaikan. |
| `frontend` | Jalur kerja frontend React | Fokus perubahan di `frontend/`. Jangan mengubah logika bisnis backend dari branch ini. |

Semua branch permanen tetap berisi monorepo lengkap (`backend/` dan
`frontend/`). Pemisahan dilakukan berdasarkan tanggung jawab perubahan,
bukan dengan menghapus folder sisi lain. Cara ini menjaga merge tetap aman
dan setiap branch tetap dapat menjalankan aplikasi secara utuh.

## Branch fitur awal

| Branch | Dibuat dari | Cakupan |
|---|---|---|
| `feature/backend-account-security` | `backend` | Email verification, reset password, 2FA admin, Turnstile, dan pengerasan sesi. |
| `feature/backend-ad-reconciliation` | `backend` | Adapter jaringan iklan/sponsor, impor laporan, rekonsiliasi, reversal, dan cadangan invalid traffic. |
| `feature/backend-anti-fraud` | `backend` | GeoIP, Safe Browsing/URLhaus, risk scoring, fraud alert, dan banding. |
| `feature/frontend-publisher-experience` | `frontend` | Penyempurnaan dashboard publisher, analytics, wallet, withdrawal, dan responsivitas. |
| `feature/frontend-admin-experience` | `frontend` | Penyempurnaan panel admin, moderasi, rekonsiliasi, dan laporan operasional. |
| `feature/devops-ci-deployment` | `develop` | CI, deployment, backup/restore, monitoring, dan konfigurasi dual-domain. |

Branch fitur di atas adalah antrean kerja terencana. Bila sebuah fitur
belum mulai dikerjakan, jangan menumpuk commit tidak terkait di branch
tersebut. Setelah fitur selesai dan ter-merge, branch fitur boleh dihapus.

## Pola penamaan branch baru

Gunakan huruf kecil dan tanda hubung:

```text
feature/backend-<nama-fitur>
feature/frontend-<nama-fitur>
feature/fullstack-<nama-fitur>
fix/backend-<masalah>
fix/frontend-<masalah>
fix/fullstack-<masalah>
docs/<topik>
chore/<pekerjaan>
release/v<versi>
hotfix/v<versi>-<masalah>
```

Contoh:

```text
feature/backend-referral-system
feature/frontend-custom-domain
feature/fullstack-public-api
fix/backend-double-withdrawal
fix/frontend-mobile-navigation
release/v1.1.0
hotfix/v1.0.1-redirect-token
```

## Alur merge

```text
feature/backend-*  ──PR──> backend  ──PR──┐
                                          ├──> develop ──PR──> main
feature/frontend-* ──PR──> frontend ──PR──┘

feature/fullstack-* ──PR──> develop ──PR──> main
feature/devops-*    ──PR──> develop ──PR──> main
hotfix/*            ──PR──> main, lalu back-merge ke develop/backend/frontend
```

Aturan praktis:

1. Fitur backend murni dibuat dari `backend` dan di-PR kembali ke `backend`.
2. Fitur frontend murni dibuat dari `frontend` dan di-PR kembali ke `frontend`.
3. Fitur yang mengubah kontrak API dan UI sekaligus memakai
   `feature/fullstack-*` dari `develop`.
4. Setelah `backend` atau `frontend` stabil, gabungkan ke `develop` melalui PR.
5. `develop` hanya masuk `main` setelah test backend, typecheck, dan build
   frontend lulus.
6. Hotfix produksi dibuat dari `main`, lalu hasilnya digabungkan kembali ke
   `develop`, `backend`, dan `frontend` agar tidak hilang pada rilis berikutnya.

## Syarat sebelum merge

Backend:

```powershell
cd backend
php artisan test
```

Frontend:

```powershell
cd frontend
npm run typecheck
npm run build
```

Perubahan yang menyentuh saldo, earning, withdrawal, autentikasi, redirect,
atau anti-fraud wajib menyertakan test regresi. Perubahan kontrak API wajib
menyebutkan endpoint, request, response, dan dampaknya ke frontend di PR.

## Commit

Gunakan Conventional Commits:

```text
feat(backend): add email verification
feat(frontend): add earnings chart filter
fix(backend): prevent duplicate billable event
fix(frontend): repair withdrawal form validation
docs: document branch strategy
chore(devops): add deployment health check
```

Satu commit sebaiknya berisi satu perubahan logis. Jangan mencampur refactor
besar, perubahan fitur, dan formatting massal dalam commit yang sama.
