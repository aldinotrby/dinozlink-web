<?php

namespace App\Support;

/**
 * Konten artikel contoh bawaan DinozLink.
 *
 * Satu sumber kebenaran untuk migration dan DatabaseSeeder: keduanya
 * mengisi artikel tahap 1-3 dari sini hanya bila belum ada, sehingga
 * suntingan admin tidak pernah tertimpa.
 */
class DefaultArticles
{
    /**
     * @return array<int, array{stage:int, slug:string, title:string, excerpt:string, body:string, author_name:string}>
     */
    public static function all(): array
    {
        return [
            [
                'stage' => 1,
                'slug' => 'mengatur-ruang-kerja-digital-yang-rapi',
                'title' => 'Mengatur Ruang Kerja Digital yang Rapi: Langkah Kecil yang Terasa Besar',
                'excerpt' => 'Folder berantakan dan tab yang menumpuk diam-diam menguras fokus. Berikut cara sederhana menata ruang kerja digital agar kepala terasa lebih ringan.',
                'author_name' => 'Redaksi DinozLink',
                'body' => <<<'MD'
Pernah membuka laptop lalu merasa lelah sebelum mulai bekerja? Sering kali penyebabnya bukan beban pekerjaan, melainkan ruang kerja digital yang berantakan: puluhan tab terbuka, berkas tersebar di desktop, dan notifikasi datang tanpa henti. Otak kita membaca kekacauan visual itu sebagai daftar tugas yang belum selesai, sehingga energi habis hanya untuk memilah mana yang penting.

Kabar baiknya, menata ruang kerja digital tidak butuh aplikasi mahal atau waktu seharian. Yang dibutuhkan hanya kebiasaan kecil yang konsisten.

## Mulai dari Satu Tempat

Pilih satu folder utama untuk semua pekerjaan aktif, lalu buat subfolder berdasarkan proyek, bukan berdasarkan jenis berkas. Struktur berbasis proyek membuat Anda menemukan dokumen dari konteksnya, bukan dari ingatan tentang nama berkas. Beri nama berkas dengan pola yang sama, misalnya tanggal diikuti topik, agar urutan kronologis terbaca dengan sendirinya.

Desktop sebaiknya kosong atau hanya berisi berkas yang sedang dikerjakan hari ini. Anggap desktop sebagai meja kerja: semakin sedikit barang di atasnya, semakin mudah berkonsentrasi pada satu hal.

## Aturan Dua Menit untuk Tab dan Notifikasi

Tab peramban yang menumpuk adalah utang perhatian. Biasakan menutup tab begitu selesai dibaca, dan simpan tautan yang masih dibutuhkan ke daftar baca atau bookmark berfolder. Untuk notifikasi, matikan yang tidak mendesak dan jadwalkan waktu khusus untuk memeriksa pesan, misalnya tiga kali sehari. Anda yang mengatur kapan terganggu, bukan aplikasi.

## Ritual Lima Menit di Akhir Hari

Sebelum menutup laptop, luangkan lima menit untuk mengembalikan berkas ke foldernya, menutup tab yang selesai, dan menulis tiga prioritas esok hari. Ritual singkat ini membuat pagi berikutnya dimulai dengan arah yang jelas, bukan dengan kebingungan. Ruang kerja yang rapi bukan soal estetika, melainkan soal memberi otak ruang untuk berpikir.
MD,
            ],
            [
                'stage' => 2,
                'slug' => 'kata-sandi-kuat-dan-autentikasi-dua-faktor',
                'title' => 'Kata Sandi Kuat dan Autentikasi Dua Faktor: Dua Kunci untuk Akun Anda',
                'excerpt' => 'Satu kata sandi yang dipakai di mana-mana adalah undangan terbuka bagi peretas. Kenali cara membuat kata sandi kuat dan mengaktifkan lapisan keamanan kedua.',
                'author_name' => 'Redaksi DinozLink',
                'body' => <<<'MD'
Sebagian besar peretasan akun bukan hasil serangan canggih, melainkan kata sandi yang lemah atau dipakai ulang di banyak layanan. Ketika satu situs bocor datanya, pelaku akan mencoba kombinasi email dan kata sandi yang sama di layanan lain. Kebiasaan memakai satu kata sandi untuk semua akun membuat satu kebocoran berubah menjadi bencana beruntun.

## Membuat Kata Sandi yang Kuat Sekaligus Mudah Diingat

Kata sandi yang baik itu panjang. Frasa sandi yang terdiri dari empat atau lima kata acak, misalnya gabungan kata benda yang tidak berhubungan, jauh lebih sulit ditebak daripada kombinasi pendek berisi simbol. Panjang mengalahkan kerumitan: setiap karakter tambahan memperbesar jumlah kemungkinan yang harus dicoba penyerang secara berlipat.

Namun tidak ada manusia yang sanggup mengingat puluhan frasa sandi unik. Di sinilah pengelola kata sandi (password manager) berperan: Anda cukup mengingat satu kata sandi utama yang sangat kuat, dan aplikasi akan membuat serta menyimpan kata sandi acak yang berbeda untuk setiap akun.

## Lapisan Kedua: Autentikasi Dua Faktor

Autentikasi dua faktor (2FA) menambahkan bukti kedua selain kata sandi, biasanya kode enam digit dari aplikasi autentikator di ponsel Anda. Dengan 2FA aktif, kata sandi yang bocor saja tidak cukup untuk masuk ke akun. Aktifkan fitur ini terutama untuk email utama, layanan keuangan, dan akun media sosial, karena email adalah kunci pemulihan hampir semua akun lain.

Simpan kode cadangan (recovery codes) yang diberikan saat mengaktifkan 2FA di tempat aman, misalnya dicetak dan disimpan di laci terkunci. Kode itu adalah jalan masuk terakhir bila ponsel Anda hilang.

## Kebiasaan Kecil yang Melindungi

Waspadai pesan yang meminta Anda masuk lewat tautan mendesak; periksa alamat situsnya dengan teliti dan lebih aman membuka aplikasi resminya langsung. Perbarui perangkat lunak secara berkala karena pembaruan sering menutup celah keamanan. Dua kunci sederhana, kata sandi unik dan 2FA, sudah menutup sebagian besar jalan masuk penyerang.
MD,
            ],
            [
                'stage' => 3,
                'slug' => 'teknik-fokus-25-menit-untuk-pekerjaan-mendalam',
                'title' => 'Teknik Fokus 25 Menit: Cara Sederhana Menyelesaikan Pekerjaan Mendalam',
                'excerpt' => 'Fokus bukan bakat, melainkan keterampilan yang bisa dilatih. Interval kerja singkat dengan jeda teratur membantu menyelesaikan tugas besar tanpa kelelahan.',
                'author_name' => 'Redaksi DinozLink',
                'body' => <<<'MD'
Tugas besar sering terasa menakutkan bukan karena sulit, melainkan karena tidak jelas harus mulai dari mana. Akibatnya kita menunda, membuka media sosial, lalu merasa bersalah. Teknik fokus berbasis interval menawarkan jalan keluar yang sederhana: bekerja dalam blok waktu pendek yang terukur, diselingi jeda singkat.

## Cara Kerjanya

Pilih satu tugas yang spesifik, misalnya menulis draf laporan atau menyelesaikan sepuluh soal latihan. Atur pengatur waktu selama 25 menit, jauhkan ponsel, dan kerjakan hanya tugas itu sampai waktu habis. Setelahnya, istirahatlah lima menit: berdiri, minum air, atau melihat ke luar jendela. Setelah empat blok kerja, ambil jeda yang lebih panjang sekitar 15 sampai 30 menit.

Angka 25 menit bukan aturan suci. Sebagian orang lebih cocok dengan 40 atau 50 menit. Yang penting adalah polanya: satu tugas, satu rentang waktu yang jelas, lalu jeda yang benar-benar bebas dari layar.

## Mengapa Cara Ini Berhasil

Batas waktu yang pendek menurunkan hambatan untuk memulai, karena otak tahu penderitaannya hanya sebentar. Jeda teratur mencegah kelelahan mental yang membuat kualitas kerja menurun diam-diam. Selain itu, setiap blok yang selesai memberi rasa pencapaian yang nyata, dan momentum itu membuat blok berikutnya terasa lebih ringan.

## Tips Agar Konsisten

Tuliskan tugas untuk setiap blok sebelum memulai, jangan biarkan waktu fokus habis untuk memutuskan. Siapkan daftar gangguan: bila teringat hal lain di tengah blok, catat di kertas dan kembali bekerja. Di akhir hari, hitung berapa blok yang berhasil diselesaikan; angka itu adalah ukuran kemajuan yang jujur dan memotivasi.

Produktivitas bukan soal bekerja lebih lama, melainkan memberi perhatian penuh pada satu hal dalam waktu yang terstruktur. Mulailah dengan satu blok 25 menit hari ini, dan rasakan bedanya.
MD,
            ],
        ];
    }
}
