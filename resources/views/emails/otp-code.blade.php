<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $code }} adalah kode verifikasi LaundryKu Anda</title>
</head>
<body style="margin:0;padding:24px 12px;background-color:#F6F3EE;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;color:#2C2825;">
    <span style="display:none!important;visibility:hidden;mso-hide:all;font-size:1px;line-height:1px;max-height:0;max-width:0;opacity:0;overflow:hidden;">
        {{ $code }} adalah kode verifikasi LaundryKu Anda (berlaku {{ $expiryMinutes }} menit).
    </span>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:520px;margin:0 auto;background-color:#FFFFFF;border-radius:16px;border:1px solid #E4DDD3;">
        <tr>
            <td style="padding:28px 26px;">
                <p style="margin:0 0 6px 0;font-size:12px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#B85D3B;">LaundryKu</p>
                <h1 style="margin:0 0 12px 0;font-size:20px;line-height:1.35;color:#2C2825;">Halo, {{ $recipientName }}</h1>
                <p style="margin:0 0 18px 0;font-size:14px;line-height:1.6;color:#4F4842;">
                    Gunakan kode berikut untuk menyelesaikan <strong>{{ $purposeLabel }}</strong> akun LaundryKu Anda:
                </p>
                <div style="background-color:#F6F3EE;border-radius:12px;padding:18px 16px;text-align:center;margin:0 0 10px 0;border:1px solid #DED6CA;">
                    <span style="display:inline-block;font-family:'SFMono-Regular',Consolas,'Liberation Mono',Menlo,monospace;font-size:32px;font-weight:700;letter-spacing:8px;padding-left:8px;color:#1F2937;user-select:all;-webkit-user-select:all;-moz-user-select:all;">{{ $code }}</span>
                </div>
                <p style="margin:0 0 18px 0;text-align:center;font-size:12px;line-height:1.4;color:#6B635B;">
                    Ketuk dua kali atau tekan tahan kode di atas untuk menyalin.
                </p>
                <p style="margin:0 0 12px 0;font-size:13px;line-height:1.55;color:#4F4842;">
                    Kode ini berlaku selama <strong>{{ $expiryMinutes }} menit</strong> dan maksimal 5 kali percobaan.
                </p>
                <p style="margin:0 0 20px 0;font-size:12px;line-height:1.55;color:#766D64;">
                    Demi keamanan akun Anda, jangan pernah membagikan kode ini kepada siapa pun. Jika Anda tidak merasa meminta verifikasi ini, abaikan saja email ini.
                </p>
                <div style="border-top:1px solid #EFEAE2;padding-top:14px;font-size:12px;line-height:1.5;color:#847B72;">
                    <strong>LaundryKu</strong><br>
                    Plumbon, Kabupaten Cirebon, Jawa Barat
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
