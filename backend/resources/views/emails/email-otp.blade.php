<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kode OTP verifikasi email DinozLink</title>
</head>
<body style="margin:0;padding:0;background-color:#eef7fa;font-family:Arial,Helvetica,sans-serif;color:#0b2a3f;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#eef7fa;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background-color:#ffffff;border:1px solid #cfe8f0;border-radius:20px;overflow:hidden;">
                    <tr>
                        <td style="background-color:#0b2a3f;padding:22px 28px;">
                            <span style="font-size:24px;font-weight:800;letter-spacing:-0.5px;color:#ffffff;">Dinoz<span style="color:#38c8ee;">Link</span></span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 14px;font-size:16px;line-height:1.6;">Halo {{ $name }},</p>
                            <p style="margin:0 0 18px;font-size:16px;line-height:1.6;">
                                Masukkan kode OTP berikut di menu <strong>Pengaturan &rarr; Keamanan akun</strong>
                                untuk memverifikasi alamat email akun DinozLink Anda. Email terverifikasi
                                adalah syarat untuk mengajukan withdrawal.
                            </p>
                            <div style="background-color:#eef7fa;border:1px solid #bfe3ef;border-radius:16px;padding:20px;text-align:center;">
                                <span style="font-size:36px;font-weight:800;letter-spacing:10px;color:#0e8fa8;">{{ $code }}</span>
                            </div>
                            <p style="margin:18px 0 0;font-size:14px;line-height:1.6;color:#47657a;">
                                Kode berlaku selama <strong>{{ $expiresInMinutes }} menit</strong> dan hanya dapat
                                dipakai sekali. Jangan bagikan kode ini kepada siapa pun, termasuk yang
                                mengaku admin DinozLink.
                            </p>
                            <p style="margin:12px 0 0;font-size:14px;line-height:1.6;color:#47657a;">
                                Abaikan email ini bila Anda tidak meminta verifikasi email DinozLink.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#eef7fa;padding:16px 28px;font-size:12px;color:#47657a;">
                            DinozLink &middot; Email otomatis, mohon tidak dibalas.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
