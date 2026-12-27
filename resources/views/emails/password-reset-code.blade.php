<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kode Verifikasi Reset Password BugarKu</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: Arial, Helvetica, sans-serif; color: #0f172a;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f1f5f9; padding: 24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 560px; background-color: #ffffff; border-radius: 16px; overflow: hidden; border: 1px solid #e2e8f0;">
                    <tr>
                        <td style="background-color: #0f766e; padding: 20px 28px;">
                            <span style="font-size: 22px; font-weight: 800; color: #ffffff; letter-spacing: -0.3px;">Bugar<span style="color: #99f6e4;">Ku</span></span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 28px;">
                            <p style="margin: 0 0 8px; font-size: 16px; font-weight: 700; color: #0f172a;">Halo, {{ $name }}!</p>
                            <p style="margin: 0 0 16px; font-size: 14px; line-height: 1.6; color: #475569;">
                                Kami menerima permintaan untuk mengatur ulang kata sandi akun BugarKu kamu. Masukkan kode verifikasi berikut:
                            </p>
                            <div style="margin: 0 0 16px; padding: 18px 16px; background-color: #f0fdfa; border: 1px solid #99f6e4; border-radius: 12px; text-align: center;">
                                <span style="display: block; font-size: 12px; letter-spacing: 1px; text-transform: uppercase; color: #115e59; margin-bottom: 6px;">Kode Verifikasi</span>
                                <span style="font-size: 34px; line-height: 1.2; font-weight: 800; letter-spacing: 8px; color: #0f766e;">{{ $code }}</span>
                            </div>
                            <p style="margin: 0 0 12px; font-size: 14px; line-height: 1.6; color: #475569;">
                                Kode ini berlaku selama <strong>{{ $expiresInMinutes }} menit</strong>. Demi keamanan akunmu, jangan bagikan kode ini kepada siapa pun, termasuk pihak yang mengaku sebagai tim BugarKu.
                            </p>
                            <p style="margin: 0; font-size: 14px; line-height: 1.6; color: #475569;">
                                Jika kamu tidak merasa meminta reset kata sandi, abaikan email ini. Kata sandi akunmu tidak akan berubah.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 18px 28px; background-color: #f8fafc; border-top: 1px solid #e2e8f0;">
                            <p style="margin: 0; font-size: 12px; line-height: 1.5; color: #64748b;">
                                Salam sehat,<br>Tim BugarKu Nusantara
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
