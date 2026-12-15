<?php

namespace App\Mail;

use App\Models\Pelamar;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Email ke calon pegawai: konfirmasi lamaran, undangan tahap seleksi, hasil seleksi.
class PesanRekrutmen extends Mailable
{
    public function __construct(public Pelamar $pelamar, public string $judul, public array $baris, public ?string $tombol = null)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->judul . ' · ' . $this->pelamar->lowongan->judul . ' · ITB PalComTech');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.rekrutmen');
    }

    // SMTP belum diatur (.env tanpa MAIL_HOST → bawaan mailgun) → jangan coba kirim, supaya halaman tidak menunggu timeout
    public static function aktif(): bool
    {
        $m = config('mail.default');
        return $m && $m !== 'smtp' ? true : config('mail.mailers.smtp.host') !== 'smtp.mailgun.org';
    }

    // Kirim tanpa menggagalkan proses bila SMTP bermasalah; kembalikan berhasil/tidak
    public static function kirim(Pelamar $p, string $judul, array $baris, bool $tombolStatus = true): bool
    {
        if (!static::aktif()) return false;
        try {
            \Illuminate\Support\Facades\Mail::to($p->email)->send(new static($p, $judul, $baris, $tombolStatus ? route('karier.status', ['kode' => $p->kode]) : null));
            return true;
        } catch (\Throwable $e) {
            report($e);
            return false;
        }
    }
}
