<?php
/*
 * Blog di metabole.eu — le copertine si servono dal nostro dominio.
 * Così il browser di chi legge non chiama Unsplash né Supabase e i suoi dati non vanno a terzi
 * (istruzioni SteadyPost, «Le immagini»). Scarica SOLO dagli host in SP_HOST_IMMAGINI.
 */
declare(strict_types=1);

require_once __DIR__ . '/lib.php';

const MAX_BYTE = 6 * 1024 * 1024;
const TIPI = ['image/jpeg' => 1, 'image/png' => 1, 'image/webp' => 1, 'image/gif' => 1, 'image/avif' => 1];

function no(int $codice): void { http_response_code($codice); header('Cache-Control: no-store'); exit; }

$u = (string) ($_GET['u'] ?? '');
$parti = parse_url($u);
if (!$parti || strtolower($parti['scheme'] ?? '') !== 'https' || !in_array(strtolower($parti['host'] ?? ''), SP_HOST_IMMAGINI, true) || isset($parti['user']) || isset($parti['port'])) {
    no(400);
}
if (!sp_immagine_ammessa($u)) { no(403); }
/* Unsplash: una larghezza ragionevole, se l'indirizzo non la chiede già. */
if (strtolower($parti['host']) === 'images.unsplash.com' && !preg_match('/[?&]w=\d+/', $u)) {
    $u .= (str_contains($u, '?') ? '&' : '?') . 'w=1600&q=80&auto=format&fit=crop';
}

$dir = sp_cartella_cache() . '/img';
if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
$base = $dir . '/' . sha1($u);

if (!is_file($base . '.bin') || time() - (int) filemtime($base . '.bin') > 7 * 86400) {
    $ch = curl_init($u);
    $dati = '';
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => false,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_WRITEFUNCTION => function ($ch, $pezzo) use (&$dati) {
            $dati .= $pezzo;
            return strlen($dati) > MAX_BYTE ? 0 : strlen($pezzo);
        },
    ]);
    $ok = curl_exec($ch);
    $codice = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $tipo = strtolower(trim(explode(';', (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE))[0]));
    curl_close($ch);
    if (!$ok || $codice !== 200 || !isset(TIPI[$tipo]) || $dati === '') {
        if (!is_file($base . '.bin')) { sp_log("immagine non scaricata: HTTP $codice $tipo"); no(502); }
    } else {
        @file_put_contents($base . '.tmp', $dati);
        @rename($base . '.tmp', $base . '.bin');
        @file_put_contents($base . '.tipo', $tipo);
    }
}

$tipo = is_file($base . '.tipo') ? trim((string) file_get_contents($base . '.tipo')) : '';
if (!isset(TIPI[$tipo])) { no(502); }
header('Content-Type: ' . $tipo);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=604800');
header('Content-Length: ' . filesize($base . '.bin'));
readfile($base . '.bin');
