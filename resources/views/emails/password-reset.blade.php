
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
</head>
<body style="margin:0;padding:32px 16px;background:#f4f7fc;font-family:Arial,sans-serif;color:#263750">
    <div style="max-width:560px;margin:0 auto;padding:32px;background:#fff;border:1px solid #e5ebf3;border-radius:16px">
        <p style="margin:0 0 8px;color:#a38312;font-size:12px;font-weight:bold;letter-spacing:2px">
            SIMTARU · KUTAI BARAT
        </p>

        <h2 style="margin:0 0 16px;color:#17366b">
            Pengaturan Ulang Password
        </h2>

        <p>Halo <strong>{{ $username }}</strong>,</p>

        <p>
            Kami menerima permintaan untuk mengatur ulang password akun SIMTARU Anda.
            Klik tombol berikut untuk membuat password baru.
        </p>

        <p style="margin:28px 0">
            <a href="{{ $resetUrl }}"
               style="display:inline-block;padding:13px 22px;border-radius:9px;background:#17366b;color:#fff;text-decoration:none;font-weight:bold">
                Atur Ulang Password
            </a>
        </p>

        <p style="font-size:13px;color:#66758b">
            Tautan berlaku selama {{ $expiresInMinutes }} menit dan hanya dapat digunakan satu kali.
        </p>

        <p style="font-size:13px;color:#66758b">
            Jika tombol tidak berfungsi, salin tautan ini ke browser:
        </p>

        <p style="font-size:12px;word-break:break-all">
            <a href="{{ $resetUrl }}">{{ $resetUrl }}</a>
        </p>

        <hr style="border:0;border-top:1px solid #e8edf4;margin:26px 0">

        <p style="font-size:12px;color:#98a4b4">
            Jika Anda tidak meminta pengaturan ulang password, abaikan email ini.
            Password Anda tidak akan berubah.
        </p>
    </div>
</body>
</html>
