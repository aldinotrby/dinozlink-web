# Kontribusi DinozLink

Baca [strategi branch](docs/BRANCHING.md) sebelum mulai bekerja.

## Memilih branch

- Backend Laravel: buat `feature/backend-*` dari `backend`.
- Frontend React: buat `feature/frontend-*` dari `frontend`.
- Perubahan API + UI: buat `feature/fullstack-*` dari `develop`.
- Perbaikan bug: gunakan `fix/backend-*`, `fix/frontend-*`, atau
  `fix/fullstack-*` sesuai cakupannya.
- Jangan commit fitur langsung ke `main`.

## Sebelum membuka pull request

Jalankan pemeriksaan sesuai area yang diubah:

```powershell
cd backend
php artisan test
```

```powershell
cd frontend
npm run typecheck
npm run build
```

Pastikan PR menjelaskan:

1. Masalah atau kebutuhan yang diselesaikan.
2. Perubahan backend/frontend dan kontrak API bila ada.
3. Cara menguji secara manual.
4. Hasil test otomatis.
5. Risiko migrasi database, keamanan, saldo, atau deployment bila relevan.

Jangan commit `.env`, kredensial, token, database lokal, `vendor`,
`node_modules`, log, cache, atau hasil build.
