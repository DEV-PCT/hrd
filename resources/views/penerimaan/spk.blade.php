@extends('penerimaan._cetak')
@php($pl = $p->pelamar)
@php($tgl = $p->tgl_spk ?? now())
@php($kosong = '..................')
@section('judul', 'SPK ' . $pl->nama)
@section('isi')
<h2>SURAT PERJANJIAN KERJA</h2>
<div class="tengah">Nomor : {{ $p->nomor_spk ?: '......../YP.PCT/' . $tgl->format('m/Y') }}</div>

<p>Pada hari ini {{ $tgl->translatedFormat('l') }} tanggal {{ $tgl->translatedFormat('j') }} bulan {{ $tgl->translatedFormat('F') }} tahun {{ $tgl->format('Y') }}, kami yang bertandatangan di bawah ini:</p>
<table class="diktum">
    <tr><td>1.</td><td style="width:170px"><strong>{{ $p->pihak_pertama ?: $kosong }}</strong></td><td>: Ketua Yayasan PalComTech, dalam hal ini bertindak untuk dan atas nama Yayasan PalComTech yang berkedudukan dan berkantor di Jalan Jenderal Sudirman No. 3007 Palembang, selanjutnya disebut PIHAK PERTAMA atau PalComTech.</td></tr>
    <tr><td>2.</td><td><strong>{{ $pl->nama }}</strong></td><td>: Yang beralamat di {{ $pl->alamat ?: $kosong }}, bertindak untuk dan atas nama diri sendiri, yang selanjutnya disebut PIHAK KEDUA.</td></tr>
</table>
<p>Menerangkan bahwa kedua belah pihak telah setuju dan sepakat untuk mengadakan Perjanjian Kerja dengan kesepakatan sebagai berikut:</p>

<h3>Pasal 1<br>STATUS DAN PENEMPATAN TUGAS</h3>
<ol>
    <li>PIHAK KEDUA menyatakan mengikatkan diri pada PIHAK PERTAMA untuk melaksanakan pekerjaan atau tugas yang diberikan oleh PIHAK PERTAMA dengan jabatan sebagai {{ $p->jabatan }}{{ $p->unit ? ($p->dosen() ? ' di Program Studi ' : ' di ') . $p->unit : '' }} di Institut Teknologi dan Bisnis PalComTech{{ $p->hubungan !== 'tetap' ? ' dengan status ' . mb_strtolower(\App\Models\PenerimaanPegawai::HUBUNGAN[$p->hubungan]) : '' }}.</li>
    <li>PIHAK PERTAMA memberikan pekerjaan dan jabatan tersebut kepada PIHAK KEDUA, dan PIHAK KEDUA menerimanya sebagaimana yang tersebut pada Ayat 1 serta bersedia mematuhi segala peraturan dan tata tertib yang berlaku di PalComTech.</li>
    <li>PIHAK KEDUA dalam pelaksanaan tugasnya sebagaimana dimaksud pada Ayat 1 dan 2 tersebut bertanggung jawab langsung kepada Pimpinan di PalComTech.</li>
    <li>PIHAK KEDUA menyatakan bersedia ditempatkan untuk bekerja di PalComTech baik yang berada di Palembang maupun luar kota.</li>
    <li>PIHAK KEDUA menyatakan bersedia menitipkan ijazah terakhir asli kepada PIHAK PERTAMA sebagai syarat pengangkatan {{ $p->dosen() ? 'dosen' : 'pegawai' }} di PalComTech dan akan dikembalikan oleh PIHAK PERTAMA setelah KEDUA PIHAK mengakhiri perjanjian kerja ini dengan baik.</li>
    <li>PIHAK KEDUA menyatakan bersedia melaksanakan tugas dan tanggung jawab yang diberikan oleh PIHAK PERTAMA dan/atau bersedia dimutasi ke posisi atau jabatan lainnya oleh PIHAK PERTAMA sesuai kebutuhan PIHAK PERTAMA.</li>
</ol>

<h3>Pasal 2<br>JAM KERJA</h3>
<ol>
    <li>Jumlah jam kerja PIHAK KEDUA yang berlaku adalah 40 (empat puluh) jam per minggu yang diatur sesuai dengan kebutuhan di PalComTech.</li>
    <li>Jadwal kerja PIHAK KEDUA akan ditentukan dan disesuaikan dengan tugas dan tanggung jawab yang diberikan oleh Pimpinan di PalComTech.</li>
    <li>Kelebihan jam kerja PIHAK KEDUA yang diberikan dan yang disetujui secara tertulis oleh pimpinan PalComTech akan dikompensasikan dengan uang lembur. Uang lembur tidak dibayarkan apabila kelebihan jam kerja dikarenakan kelalaian atau keterlambatan pelaksanaan pekerjaan yang disebabkan oleh PIHAK KEDUA.</li>
    <li>Pengaturan dan pelaksanaan jam kerja, jadwal kerja dan lembur akan disesuaikan dengan kebutuhan di PalComTech.</li>
</ol>

<h3>Pasal 3<br>UPAH DAN TUNJANGAN</h3>
<ol>
    <li>PIHAK PERTAMA akan memberikan imbalan berupa gaji dan tunjangan disesuaikan dengan tugas dan jabatan PIHAK KEDUA.</li>
    <li>PIHAK KEDUA juga diberikan jaminan sosial sesuai dengan peraturan ketenagakerjaan yang berlaku di Indonesia dan iuran dan/atau biaya yang dikenakan akibat jaminan sosial akan dihitung sesuai dengan peraturan ketenagakerjaan yang berlaku di Indonesia.</li>
</ol>

<h3>Pasal 4<br>PAJAK</h3>
<p>Pajak yang timbul dari penghasilan yang diperoleh PIHAK KEDUA menjadi beban PIHAK KEDUA yang diperhitungkan sesuai peraturan perpajakan yang berlaku di Indonesia.</p>

<h3>Pasal 5<br>KELENGKAPAN KERJA</h3>
<ol>
    <li>PIHAK KEDUA diberikan fasilitas kelengkapan kerja sesuai dengan tugas dan jabatan.</li>
    <li>PIHAK KEDUA wajib menggunakan dan memelihara fasilitas yang diberikan, serta memakai pakaian kerja dan tanda pengenal yang diberikan oleh PIHAK PERTAMA.</li>
</ol>

<h3>Pasal 6<br>HAK DAN KEWAJIBAN MASING-MASING PIHAK</h3>
<ol>
    <li>PIHAK KEDUA menyatakan setuju dan wajib mematuhi setiap butir pasal peraturan yang dikeluarkan oleh PalComTech dan bersedia menerima sanksi sesuai peraturan yang telah ditetapkan oleh PalComTech apabila ternyata PIHAK KEDUA melanggar peraturan tersebut.</li>
    <li>PIHAK KEDUA wajib mematuhi dan melaksanakan setiap pekerjaan yang ditugaskan oleh PIHAK PERTAMA dalam rangka pelaksanaan setiap kegiatan kerja di PalComTech.</li>
    <li>PIHAK KEDUA harus senantiasa menjaga dan meningkatkan kualitas dirinya sendiri serta sistem kerja yang berlaku di PalComTech guna meningkatkan mutu pendidikan di PalComTech.</li>
    <li>PalComTech berkewajiban membayar dan melunasi gaji kepada PIHAK KEDUA atas aktivitasnya yang ditetapkan berdasarkan Surat Keputusan Pimpinan Yayasan PalComTech.</li>
    <li>Semua inventaris PalComTech yang dipercayakan kepada PIHAK KEDUA harus dipelihara atau dirawat dengan sebaik-baiknya dan digunakan semaksimal mungkin dalam rangka pelaksanaan pekerjaan, penyelenggaraan program kerja dan pelayanan di PalComTech. PIHAK KEDUA wajib mengembalikan semua inventaris tersebut kepada PIHAK PERTAMA dalam keadaan baik apabila diminta oleh PIHAK PERTAMA dan/atau saat Surat Perjanjian Kerja ini dinyatakan berakhir.</li>
</ol>

<h3>Pasal 7<br>KERAHASIAAN</h3>
<ol>
    <li>Sistem tata kelola, standar operasional, prosedur, sistem kerja, user name, password dan ketentuan-ketentuan di PalComTech adalah bersifat rahasia.</li>
    <li>Setiap dokumen, file, arsip, user name, password, data baik hardcopy ataupun softcopy yang ada di PalComTech adalah bersifat rahasia.</li>
    <li>Penggunaan data, dokumen, sistem tata kelola, standar operasional, prosedur, user name, password dan lain-lain terbatas hanya untuk lingkungan kerja PalComTech saja dan tidak boleh digunakan di luar lingkungan kerja PalComTech.</li>
    <li>PIHAK KEDUA diwajibkan menjaga keamanan dan kerahasiaan data, dokumen, sistem tata kelola, standar operasional, prosedur, user name, password dan ketentuan lain milik PalComTech.</li>
    <li>PIHAK KEDUA dilarang keras menggunakan, menyebarkan data, dokumen, sistem bisnis tata kelola, standar operasional, prosedur, user name, password dan ketentuan lain milik PalComTech untuk kepentingan pribadi atau dipakai pihak luar.</li>
    <li>Yang dimaksud dengan rahasia adalah tidak boleh dipublikasikan atau disebarluaskan atau diberikan kepada pihak lain dalam bentuk apapun juga tanpa izin resmi dan tertulis dari PalComTech.</li>
    <li>Pelanggaran atas perjanjian ini dapat dikenakan sanksi dari PIHAK PERTAMA dan/atau PalComTech dan dapat dituntut secara hukum.</li>
</ol>

<h3>Pasal 8<br>MENGUNDURKAN DIRI</h3>
<ol>
    <li>PIHAK KEDUA dapat mengundurkan diri dengan terlebih dahulu mengirimkan Surat permohonan pengunduran diri secara tertulis dan diajukan kepada PIHAK PERTAMA sekurang-kurangnya 2 (dua) bulan sebelumnya dengan alasan:
        <ol type="a"><li>PIHAK KEDUA merasa tidak sanggup lagi untuk melaksanakan tugas/kerja yang diberikan oleh PIHAK PERTAMA, dengan bukti-bukti kuat.</li>
        <li>PIHAK KEDUA menghadapi kondisi di mana tidak memungkinkan lagi untuk terus bekerja di PalComTech dengan bukti-bukti kuat.</li></ol></li>
    <li>PIHAK KEDUA hanya dapat mengundurkan diri apabila mendapat persetujuan tertulis dari PIHAK PERTAMA.</li>
    <li>PIHAK KEDUA sekarang untuk pada waktu menyatakan mengundurkan diri apabila terdapat kondisi-kondisi sebagai berikut:
        <ol type="i">
            <li>Tidak dapat mencapai standar prestasi kerja dan/atau;</li>
            <li>Jika berdasarkan hasil evaluasi yang dilakukan secara berkala, terdapat penurunan kualitas kerja atau tidak berhasil menjalankan tugas pekerjaan yang diberikan dan/atau;</li>
            <li>Mangkir tidak masuk kerja selama 5 (lima) hari kerja berturut-turut tanpa pemberitahuan tertulis dan/atau;</li>
            <li>Masa sakit yang berkepanjangan lebih dari 3 (tiga) bulan, sehingga tidak dapat melaksanakan tugas dan/atau;</li>
            <li>Melakukan pelanggaran atau tindakan kejahatan dan/atau;</li>
            <li>Melakukan tindak pidana dan/atau;</li>
            <li>Melanggar ketentuan dan/atau peraturan PalComTech dan/atau;</li>
            <li>Melalaikan tugas dan kewajiban yang dipercayakan dan/atau;</li>
            <li>Tidak melaksanakan atau menolak tugas dan kewajibannya dan/atau;</li>
            <li>Memberikan keterangan palsu atau yang dipalsukan sehingga merugikan PalComTech dan/atau;</li>
            <li>Mabuk, minum minuman keras yang memabukkan, memakai atau mengedarkan narkotika, psikotropika dan zat adiktif lainnya di lingkungan kerja dan/atau;</li>
            <li>Dengan ceroboh atau sengaja merusak dan/atau membiarkan dalam keadaan bahaya barang milik PalComTech yang menimbulkan kerugian bagi PalComTech dan/atau;</li>
            <li>Dengan ceroboh dan/atau sengaja membiarkan teman sekerja atau pimpinan dalam keadaan bahaya di tempat kerja dan/atau;</li>
            <li>Membongkar dan membocorkan rahasia PalComTech.</li>
        </ol></li>
    <li>Jika PIHAK KEDUA mengundurkan diri tanpa melalui prosedur dan persetujuan tertulis dari PIHAK PERTAMA serta tidak disertai dengan bukti-bukti yang kuat seperti yang tercantum pada pasal 8 ayat 1 dan/atau terdapat kondisi sesuai pasal 8 ayat 2, maka PIHAK KEDUA dapat dituntut secara hukum dan PIHAK PERTAMA berhak mengajukan ganti rugi kepada PIHAK KEDUA.</li>
</ol>

<h3>Pasal 9<br>PUTUSNYA HUBUNGAN KERJA</h3>
<p>Hubungan kerja dapat putus karena PIHAK KEDUA sebagai berikut:</p>
<ol>
    <li>Meninggal dunia atau;</li><li>Melanggar ketentuan dan/atau peraturan PalComTech dan/atau;</li><li>Melanggar perundang-undangan yang berlaku di Indonesia dan/atau;</li>
    <li>Tidak memenuhi kewajiban sesuai perjanjian dan/atau;</li><li>Tidak menjalankan tugas dan/atau pekerjaan yang diberikan PIHAK PERTAMA dan/atau;</li>
    <li>Mengundurkan diri, seperti yang diatur dalam Pasal 8 atau</li><li>Telah mencapai masa pensiun yaitu pada usia 65 tahun.</li>
</ol>

<h3>Pasal 10<br>AKIBAT PUTUSNYA HUBUNGAN KERJA</h3>
<ol>
    <li>Akibat dari putusnya hubungan kerja, segala hutang PIHAK KEDUA harus dilunasi sekaligus. Dalam hal tidak terlunasi hutang tersebut, putusnya hubungan kerja tidak berarti membebaskan PIHAK KEDUA dari kewajiban-kewajibannya dan/atau hutang-hutangnya.</li>
    <li>Akibat dari putusnya hubungan kerja, PIHAK KEDUA menyatakan tidak berarti membebaskan PIHAK KEDUA dari segala tanggung jawab profesi PIHAK KEDUA semasa menjabat sebagai karyawan, termasuk pertanggungjawaban atas hal-hal yang berhubungan dengan pelaksanaan segala tugas dan tanggung jawab yang pernah PIHAK KEDUA jalankan maupun keputusan-keputusan yang pernah PIHAK KEDUA ambil selama PIHAK KEDUA bekerja di PalComTech.</li>
    <li>Akibat dari putusnya hubungan kerja, PIHAK KEDUA berkewajiban mendelegasikan tugas dan tanggung jawab PIHAK KEDUA kepada rekan kerja yang ditunjuk oleh PIHAK PERTAMA dan PIHAK KEDUA akan memberikan pelatihan, petunjuk dan pengarahan hingga yang bersangkutan dapat melaksanakan tugas dan tanggung jawabnya secara profesional, dan apabila di masa mendatang dibutuhkan, PIHAK KEDUA bersedia memberikan informasi dan bantuan atas segala hal yang pernah PIHAK KEDUA jalani selama bekerja di PalComTech.</li>
</ol>

<h3>Pasal 11<br>BERAKHIRNYA PERJANJIAN</h3>
@if ($p->tgl_selesai)
    <p>Perjanjian ini berlaku sejak tanggal {{ $p->tgl_mulai->translatedFormat('j F Y') }} sampai dengan tanggal {{ $p->tgl_selesai->translatedFormat('j F Y') }}{{ $p->hubungan === 'percobaan' ? ' sebagai masa percobaan; di akhir masa percobaan dilakukan evaluasi kerja untuk menentukan dapat tidaknya PIHAK KEDUA diangkat menjadi karyawan tetap' : '' }}, atau berakhir lebih awal apabila terjadi pemutusan hubungan kerja sesuai pasal 9.</p>
@else
    <p>Perjanjian ini berlaku sejak tanggal {{ $p->tgl_mulai->translatedFormat('j F Y') }} dan berakhir apabila terjadi pemutusan hubungan kerja sesuai pasal 9.</p>
@endif

<h3>Pasal 12<br>PERSELISIHAN</h3>
<p>Setiap perselisihan yang timbul akibat perjanjian ini akan diselesaikan oleh kedua belah pihak secara kekeluargaan, musyawarah untuk mufakat. Bila perselisihan masih juga belum terselesaikan maka kedua belah pihak memilih domisili hukum yang tetap pada Kepaniteraan Pengadilan Negeri di Palembang.</p>

<h3>Pasal 13<br>PERNYATAAN</h3>
<ol>
    <li>PIHAK KEDUA menyatakan telah membaca dan menyetujui seluruh isi perjanjian ini dan peraturan PalComTech yang berlaku sehingga demikian PIHAK KEDUA wajib mematuhi dan menjalankan keduanya dengan baik dan bertanggung jawab.</li>
    <li>PIHAK PERTAMA dan PIHAK KEDUA bersama-sama menyatakan sepakat untuk terikat dengan Perjanjian ini beserta Peraturan PalComTech.</li>
    <li>Dalam hal putus hubungan kerja atau mengundurkan diri PIHAK KEDUA sekarang untuk pada waktu menyatakan bersedia tidak menerima semua hak-hak yang diperoleh sesuai ketentuan yang ditetapkan oleh Pemerintah dan menyatakan tidak akan menuntut pesangon, penghargaan masa kerja ataupun ganti rugi dalam sebutan, bentuk dan cara apapun dari PIHAK PERTAMA dan/atau PalComTech.</li>
</ol>

<h3>Pasal 14<br>LAIN-LAIN</h3>
<ol>
    <li>Surat Perjanjian ini dibuat dan ditandatangani oleh kedua belah pihak dan apabila dikemudian hari terdapat kekeliruan dan/atau kekurangan, maka akan diadakan perbaikan sebagaimana mestinya.</li>
    <li>Apabila selama masa perjanjian ini terjadi hal-hal yang di luar kuasa kedua belah pihak (force majeur) seperti bencana alam, kerusuhan, banjir, kebakaran, gempa bumi yang mengakibatkan PIHAK PERTAMA merugi, maka Surat Perjanjian Kerja ini dinyatakan berakhir dan PIHAK KEDUA tidak dapat menuntut apapun dari PIHAK PERTAMA atau PalComTech dalam sebutan, bentuk dan cara apapun juga.</li>
    <li>Hal-hal lain yang tidak tertera dalam Surat Perjanjian Kerja ini dapat diatur dengan tetap mengacu pada Peraturan yang berlaku di Yayasan PalComTech.</li>
    <li>Dalam hal salah satu atau beberapa isi dari perjanjian ini ternyata atau dinyatakan tidak berlaku oleh peraturan dan perundangan, maka isi lainnya masih tetap berlaku dan mengikat kedua belah pihak untuk dilaksanakan sebagaimana mestinya.</li>
    <li>Dengan ditandatangani Surat Perjanjian Kerja ini oleh PIHAK PERTAMA dan PIHAK KEDUA, maka Surat Perjanjian Kerja yang pernah dikeluarkan dan/atau disetujui dan disepakati PIHAK PERTAMA dan PIHAK KEDUA pada tanggal dan/atau waktu sebelumnya dinyatakan tidak berlaku lagi.</li>
</ol>

<h3>Pasal 15<br>PENUTUP</h3>
<p>Demikian Surat Perjanjian Kerja ini dibuat pada hari dan tanggal yang sama dengan di atas, dengan disaksikan oleh para saksi dan ditandatangani tanpa paksaan dari pihak manapun juga dalam rangkap dua di atas meterai yang cukup yang masing-masing rangkap mempunyai kekuatan hukum yang sama untuk menguatkan serta untuk dipergunakan sebagaimana mestinya.</p>

<table class="ttd">
    <tr><td>Pihak Pertama</td><td>Pihak Kedua</td></tr>
    <tr><td style="height:80px"></td><td style="vertical-align:middle;color:#888;font-size:9pt">meterai</td></tr>
    <tr><td><strong><u>{{ $p->pihak_pertama ?: $kosong }}</u></strong><br>Ketua Yayasan</td><td><strong><u>{{ $pl->nama }}</u></strong></td></tr>
    <tr><td colspan="2" style="padding-top:24px">Saksi :<br><br><br><br><strong><u>{{ $p->saksi ?: $kosong }}</u></strong><br>HRD</td></tr>
</table>
@endsection
