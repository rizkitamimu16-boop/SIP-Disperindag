<x-mail::message>
# Halo {{ $user->nama }},

Administrator telah melakukan permintaan pengaturan ulang kata sandi untuk akun **SIP-PERFORMA Disperindag** Anda (**Username:** {{ $user->username }}).

Kata sandi lama Anda telah dinonaktifkan. Silakan atur kata sandi baru melalui tautan satu kali berikut (berlaku selama 60 menit):

<x-mail::button :url="$resetUrl">
Buat Kata Sandi Baru
</x-mail::button>

Jika Anda tidak meminta pengaturan ulang kata sandi ini, segera hubungi Administrator Kepegawaian.

Terima kasih,<br>
Admin Disperindag Kota Gorontalo
</x-mail::message>
