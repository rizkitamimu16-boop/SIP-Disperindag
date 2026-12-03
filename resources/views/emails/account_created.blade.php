<x-mail::message>
# Halo {{ $user->nama }},

Akun Anda untuk **SIP-PERFORMA Disperindag Kota Gorontalo** telah dibuat oleh Administrator.

Berikut adalah informasi akun Anda:
- **Username:** {{ $user->username }}
- **Email:** {{ $user->email }}

Demi keamanan, sistem tidak mengirimkan kata sandi melalui email. Silakan klik tombol di bawah ini untuk membuat kata sandi rahasia Anda sendiri (tautan berlaku selama 24 jam dan hanya dapat digunakan satu kali):

<x-mail::button :url="$setupUrl">
Atur Kata Sandi Saya
</x-mail::button>

Jika Anda tidak merasa mengajukan akun ini, silakan abaikan email ini atau hubungi Administrator Kepegawaian.

Terima kasih,<br>
Admin Disperindag Kota Gorontalo
</x-mail::message>
