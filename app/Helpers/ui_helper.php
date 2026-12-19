<?php
/**
 * Helper tampilan untuk halaman pengguna: ikon garis (Lucide, ISC License),
 * format rupiah, tanggal Indonesia, dan label status request.
 * Muat dengan helper('ui') di view.
 */

if (!function_exists('sr_icon')) {
    function sr_icon(string $name, string $class = ''): string
    {
        static $paths = [
            'coffee'       => '<path d="M10 2v2"/><path d="M14 2v2"/><path d="M6 2v2"/><path d="M16 8a1 1 0 0 1 1 1v8a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V9a1 1 0 0 1 1-1h14a4 4 0 1 1 0 8h-1"/>',
            'music'        => '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>',
            'map-pin'      => '<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
            'arrow-left'   => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
            'arrow-right'  => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
            'chevron-right'=> '<path d="m9 18 6-6-6-6"/>',
            'eye'          => '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>',
            'eye-off'      => '<path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/>',
            'check'        => '<path d="M20 6 9 17l-5-5"/>',
            'info'         => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
            'credit-card'  => '<rect width="20" height="14" x="2" y="5" rx="2"/><path d="M2 10h20"/>',
            'rotate'       => '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>',
            'list-music'   => '<path d="M21 15V6"/><path d="M18.5 18a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z"/><path d="M12 12H3"/><path d="M16 6H3"/><path d="M12 18H3"/>',
            'disc'         => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="2"/>',
        ];
        $svg = $paths[$name] ?? '';
        $cls = trim('sr-icon ' . $class);
        return '<svg class="' . esc($cls, 'attr') . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $svg . '</svg>';
    }
}

if (!function_exists('sr_rupiah')) {
    function sr_rupiah($amount): string
    {
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }
}

if (!function_exists('sr_date')) {
    function sr_date(?string $datetime, bool $withTime = true): string
    {
        if (empty($datetime) || ($ts = strtotime($datetime)) === false) {
            return '-';
        }
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $out = date('j', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
        return $withTime ? $out . ', ' . date('H.i', $ts) : $out;
    }
}

if (!function_exists('sr_request_status')) {
    /**
     * @return array{label: string, tone: string}
     */
    function sr_request_status(?string $status): array
    {
        return match ($status) {
            'pending_payment' => ['label' => 'Menunggu pembayaran', 'tone' => 'wait'],
            'waiting'         => ['label' => 'Dalam antrean', 'tone' => 'queue'],
            'playing'         => ['label' => 'Sedang diputar', 'tone' => 'live'],
            'done'            => ['label' => 'Selesai diputar', 'tone' => 'done'],
            'cancelled'       => ['label' => 'Dibatalkan', 'tone' => 'off'],
            default           => ['label' => ucfirst((string) $status), 'tone' => 'off'],
        };
    }
}

if (!function_exists('sr_can_retry_payment')) {
    function sr_can_retry_payment(array $req): bool
    {
        return ($req['queue_type'] ?? '') === 'priority'
            && in_array($req['status'] ?? '', ['pending_payment', 'cancelled'], true)
            && (($req['payment_status'] ?? null) === null
                || in_array($req['payment_status'], ['pending', 'failed', 'expired'], true));
    }
}

if (!function_exists('sr_cafe_url')) {
    function sr_cafe_url(array $row, string $slugKey = 'slug', string $idKey = 'id'): string
    {
        return !empty($row[$slugKey])
            ? base_url(rawurlencode($row[$slugKey]))
            : '/song-request/request?cafe_id=' . (int) ($row[$idKey] ?? 0);
    }
}
