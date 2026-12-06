<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kode OTP LaundryKu</title>
</head>
<body style="margin:0;padding:24px;background-color:#EAE4DC;font-family:'Plus Jakarta Sans',Arial,sans-serif;color:#2C2825;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:540px;margin:0 auto;background-color:#F0EBE3;border-radius:20px;border:1px solid #DED5C9;">
        <tr>
            <td style="padding:32px;">
                <p style="margin:0 0 8px 0;font-size:13px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#B85D3B;">LaundryKu · Keamanan Akun</p>
                <h1 style="margin:0 0 12px 0;font-size:22px;color:#2C2825;">Halo, {{ $recipientName }}</h1>
                <p style="margin:0 0 20px 0;font-size:15px;line-height:1.6;color:#5C544D;">
                    Gunakan kode OTP 6 digit di bawah ini untuk menyelesaikan proses <strong>{{ $purposeLabel }}</strong> Anda:
                </p>
                <div style="background-color:#E5DED5;border-radius:14px;padding:18px 24px;text-align:center;margin:0 0 20px 0;border:1px solid #D5CCC0;">
                    <span style="font-family:'Courier New',monospace;font-size:32px;font-weight:700;letter-spacing:10px;color:#2C2825;">{{ $code }}</span>
                </div>
                <p style="margin:0 0 12px 0;font-size:13px;line-height:1.5;color:#5C544D;">
                    Kode ini hanya berlaku selama <strong>{{ $expiryMinutes }} menit</strong> dan maksimal 5 kali percobaan.
                </p>
                <p style="margin:0;font-size:12px;line-height:1.5;color:#766D64;">
                    Demi keamanan akun Anda, jangan pernah membagikan kode ini kepada siapa pun termasuk staf LaundryKu. Jika Anda tidak merasa meminta kode ini, abaikan email ini.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
