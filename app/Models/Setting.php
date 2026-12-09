<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /** Ambil nilai pengaturan. Contoh: Setting::get('denda_per_hari', 0) */
    public static function get(string $key, $default = null)
    {
        return static::where('key', $key)->value('value') ?? $default;
    }

    /** Normalisasi nomor HP/WA lokal (08...) menjadi digit internasional awalan 62. */
    public static function formatWhatsappDigits(?string $raw, string $default = ''): string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw);
        if ($digits === '') {
            return $default;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return $digits;
    }

    /** Ambil nomor WhatsApp Admin dalam format digit internasional (awalan 62). */
    public static function whatsappDigits(string $default = '6282151986621'): string
    {
        $raw = (string) (static::get('no_wa') ?: static::get('whatsapp') ?: $default);

        return static::formatWhatsappDigits($raw, $default);
    }

    /** URL wa.me Admin untuk konfirmasi dan bantuan pelanggan. */
    public static function whatsappUrl(string $default = '6282151986621'): string
    {
        return 'https://wa.me/' . static::whatsappDigits($default);
    }

    /** Bentuk tautan wa.me ke nomor tertentu lengkap dengan teks pesan otomatis (opsional). */
    public static function whatsappUrlFor(?string $phone, string $message = ''): ?string
    {
        $digits = static::formatWhatsappDigits($phone);
        if (strlen($digits) < 9) {
            return null;
        }

        $url = 'https://wa.me/' . $digits;

        return $message !== '' ? $url . '?text=' . rawurlencode($message) : $url;
    }

    /** Format tampilan nomor WhatsApp lokal (08xx-xxxx-xxxx) untuk footer publik. */
    public static function whatsappDisplay(string $default = '6282151986621'): string
    {
        $digits = static::whatsappDigits($default);
        $local = str_starts_with($digits, '62') ? '0' . substr($digits, 2) : $digits;

        return preg_replace('/^(\d{4})(\d{4})(\d+)$/', '$1-$2-$3', $local) ?: $local;
    }

    /** Daftar seluruh rekening bank / e-wallet aktif dari pengaturan Admin. */
    public static function paymentAccounts(): array
    {
        $rawJson = static::get('rekening_list');
        if (!empty($rawJson)) {
            $decoded = json_decode((string) $rawJson, true);
            if (is_array($decoded) && !empty($decoded)) {
                return array_values(array_filter(array_map(function ($row) {
                    return [
                        'bank'      => trim((string) ($row['bank'] ?? '')),
                        'nomor'     => trim((string) ($row['nomor'] ?? '')),
                        'atas_nama' => trim((string) ($row['atas_nama'] ?? '')),
                    ];
                }, $decoded), fn ($r) => $r['bank'] !== '' && $r['nomor'] !== ''));
            }
        }

        return [[
            'bank'      => (string) static::get('bank_nama', 'BCA'),
            'nomor'     => (string) static::get('bank_rekening', '1234567890'),
            'atas_nama' => (string) static::get('bank_atas_nama', 'WB Adventure Subang'),
        ]];
    }

    /** Informasi rekening utama (kompatibilitas dengan caller tunggal). */
    public static function paymentInfo(): array
    {
        $primary = static::paymentAccounts()[0] ?? [
            'bank'      => 'BCA',
            'nomor'     => '1234567890',
            'atas_nama' => 'WB Adventure Subang',
        ];

        return [
            'bank_nama'      => $primary['bank'],
            'bank_rekening'  => $primary['nomor'],
            'bank_atas_nama' => $primary['atas_nama'],
        ];
    }

    /** Informasi QRIS pembayaran dari pengaturan Admin. */
    public static function qrisInfo(): array
    {
        $path = (string) static::get('qris_image', '');

        return [
            'enabled' => $path !== '',
            'image'   => $path,
            'label'   => (string) static::get('qris_label', 'QRIS WB Adventure (Semua E-Wallet & M-Banking)'),
        ];
    }

    /** Informasi operasional basecamp & aturan sewa dari pengaturan Admin. */
    public static function operationalInfo(): array
    {
        $tipe = (string) static::get('denda_tipe', 'persentase');
        if (!in_array($tipe, ['persentase', 'nominal'], true)) {
            $tipe = 'persentase';
        }

        return [
            'nama_toko'            => (string) static::get('nama_toko', 'WB Adventure Outdoor Rental'),
            'alamat_basecamp'      => (string) static::get('alamat_basecamp', 'Cijambe, Kabupaten Subang, Jawa Barat'),
            'jam_operasional'      => (string) static::get('jam_operasional', '08.00 - 21.00 WIB'),
            'syarat_jaminan'       => (string) static::get('syarat_jaminan', 'KTP / SIM Asli yang masih berlaku'),
            'denda_tipe'           => $tipe,
            'denda_persen'         => (int) static::get('denda_persen', 50),
            'denda_telat_per_hari' => (int) static::get('denda_telat_per_hari', 15000),
            'dp_minimal_persen'    => (int) static::get('dp_minimal_persen', 50),
        ];
    }

    /**
     * Hitung jumlah hari terlambat berdasarkan tanggal kembali (telat di hari yang sama = 0 hari).
     */
    public static function calculateLateDays(Carbon|string $endDate, Carbon|string|null $returnedAt = null): int
    {
        $end    = Carbon::parse($endDate)->startOfDay();
        $actual = ($returnedAt ? Carbon::parse($returnedAt) : now())->startOfDay();

        return max(0, (int) $end->diffInDays($actual, false));
    }

    /**
     * Hitung nominal denda keterlambatan (Rp) berdasarkan pengaturan aktif (persentase atau nominal tetap).
     */
    public static function calculateLateFee(int $totalPrice, int $totalDays, int $lateDays): int
    {
        if ($lateDays <= 0) {
            return 0;
        }

        $info = static::operationalInfo();

        if ($info['denda_tipe'] === 'persentase') {
            $dailyRate = $totalDays > 0 ? ($totalPrice / $totalDays) : $totalPrice;
            return (int) round($dailyRate * ($info['denda_persen'] / 100) * $lateDays);
        }

        return $info['denda_telat_per_hari'] * $lateDays;
    }
}
