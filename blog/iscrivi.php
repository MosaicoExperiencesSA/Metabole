<?php
/*
 * metabole.eu — iscrizione alla newsletter SteadyPost DAL SERVER.
 * Così il modulo funziona anche per chi ha rifiutato le statistiche (sito.js non caricato):
 * istruzioni SteadyPost, punto 4. La conferma (doppio opt-in) la manda SteadyPost.
 * Riceve JSON {email, nome?, consenso:true, versione, lingua, pagina} e risponde {ok:true} o {errore}.
 */
declare(strict_types=1);

require_once __DIR__ . '/lib.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function rispondi(int $codice, array $corpo): void { http_response_code($codice); echo json_encode($corpo, JSON_UNESCAPED_UNICODE); exit; }

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { rispondi(405, ['errore' => 'Metodo non ammesso']); }

/* Solo dal nostro sito: un modulo su un altro dominio non deve poter iscrivere a nome nostro. */
$origine = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
$ammesse = [SP_DOMINIO, str_replace('https://', 'https://www.', SP_DOMINIO)];
if (getenv('SP_ORIGINE_PROVA')) { $ammesse[] = (string) getenv('SP_ORIGINE_PROVA'); }   /* solo per le prove in locale */
if ($origine !== '' && !in_array($origine, $ammesse, true)) {
    rispondi(403, ['errore' => 'Origine non ammessa']);
}

$d = json_decode((string) file_get_contents('php://input', false, null, 0, 8192), true);
if (!is_array($d)) { rispondi(400, ['errore' => 'Richiesta non valida']); }
if (!empty($d['sito_web'])) { rispondi(200, ['ok' => true]); }   /* campo trappola: si finge di accettare */
if (($d['consenso'] ?? null) !== true) { rispondi(400, ['errore' => 'Serve il consenso']); }

$email = trim((string) ($d['email'] ?? ''));
if ($email === '' || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) { rispondi(400, ['errore' => 'Email non valida']); }
$nome = isset($d['nome']) ? mb_substr(trim((string) $d['nome']), 0, 80) : null;
$lingua = preg_match('/^[a-z]{2}$/', (string) ($d['lingua'] ?? '')) ? (string) $d['lingua'] : SP_LINGUA;
$versione = mb_substr(trim((string) ($d['versione'] ?? '')), 0, 300);
$pagina = mb_substr((string) ($d['pagina'] ?? ''), 0, 200);

/* Al massimo 5 iscrizioni all'ora dallo stesso indirizzo IP (l'IP non si salva: solo la sua impronta). */
$dir = sp_cartella_cache() . '/iscrizioni';
if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
$f = $dir . '/' . sha1('metabole' . ($_SERVER['REMOTE_ADDR'] ?? '')) . '.txt';
$adesso = time();
$tentativi = array_filter(array_map('intval', is_file($f) ? explode("\n", (string) file_get_contents($f)) : []), fn ($t) => $t > $adesso - 3600);
if (count($tentativi) >= 5) { rispondi(429, ['errore' => 'Troppi tentativi: riprova tra un po\'.']); }
$tentativi[] = $adesso;
@file_put_contents($f, implode("\n", $tentativi));

$errore = null;
$r = sp_chiama(array_filter([
    'azione' => 'iscrivi',
    'email' => $email,
    'nome' => $nome ?: null,
    'lingua' => $lingua,
    'consenso' => true,
    'versione_consenso' => $versione ?: null,
    'origine' => ['fonte' => 'sito', 'pagina' => $pagina ?: null],
], fn ($v) => $v !== null), $errore);

if ($r === null || isset($r['_assente'])) { rispondi(502, ['errore' => $errore ?: 'Non è andata: riprova tra poco.']); }
rispondi(200, ['ok' => true]);
