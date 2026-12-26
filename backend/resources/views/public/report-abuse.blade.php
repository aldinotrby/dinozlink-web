@extends('layouts.public')

@section('title', 'Laporkan tautan')

@section('content')
<section class="wrap page">
    <div class="prose">
        <span class="eyebrow">Report abuse</span>
        <h1>Laporkan tautan berbahaya.</h1>
        <p>Bantu kami meninjau shortlink yang diduga phishing, malware, perjudian ilegal, pelanggaran hak cipta, spam, atau konten ilegal.</p>
    </div>
    <form id="abuse-form" class="card" style="max-width:820px">
        <div id="abuse-success" class="success" hidden></div>
        <label for="reported_url">URL atau kode shortlink</label>
        <input id="reported_url" name="reported_url" required maxlength="2048" placeholder="https://go.example.com/abc1234">
        <label for="category">Kategori</label>
        <select id="category" name="category" required>
            <option value="phishing">Phishing</option>
            <option value="malware">Malware</option>
            <option value="gambling">Judi online</option>
            <option value="copyright">Hak cipta</option>
            <option value="illegal">Konten ilegal</option>
            <option value="spam">Spam</option>
            <option value="other">Lainnya</option>
        </select>
        <label for="reporter_email">Email pelapor (opsional)</label>
        <input id="reporter_email" name="reporter_email" type="email" maxlength="255">
        <label for="description">Penjelasan</label>
        <textarea id="description" name="description" required minlength="10" maxlength="3000" placeholder="Jelaskan mengapa tautan ini berbahaya."></textarea>
        <div id="abuse-error" class="error" role="alert"></div>
        <div class="actions"><button class="btn" type="submit">Kirim laporan</button></div>
    </form>
</section>
@endsection

@push('scripts')
<script>
document.getElementById('abuse-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = event.currentTarget;
    const button = form.querySelector('button[type="submit"]');
    const error = document.getElementById('abuse-error');
    const success = document.getElementById('abuse-success');
    error.textContent = '';
    success.hidden = true;
    button.disabled = true;
    try {
        await fetch('/sanctum/csrf-cookie', {credentials: 'same-origin'});
        const xsrf = document.cookie.split('; ').find(row => row.startsWith('XSRF-TOKEN='))?.split('=')[1];
        const response = await fetch('/api/abuse-reports', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-XSRF-TOKEN': xsrf ? decodeURIComponent(xsrf) : ''
            },
            body: JSON.stringify(Object.fromEntries(new FormData(form)))
        });
        const payload = await response.json();
        if (!response.ok) {
            const first = payload.errors ? Object.values(payload.errors).flat()[0] : payload.message;
            throw new Error(first || 'Laporan gagal dikirim.');
        }
        success.textContent = payload.message || 'Laporan diterima.';
        success.hidden = false;
        form.reset();
    } catch (err) {
        error.textContent = err.message;
    } finally {
        button.disabled = false;
    }
});
</script>
@endpush
