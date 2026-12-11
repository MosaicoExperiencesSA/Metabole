<?php
/*
 * Blog di metabole.eu — /blog/ (elenco), /blog/<slug> (articolo), /blog/sitemap.xml.
 * Gli articoli arrivano da SteadyPost, letti dal server (lib.php). Le regole di riscrittura sono in blog/.htaccess.
 */
declare(strict_types=1);

require_once __DIR__ . '/lib.php';

const SITO = SP_DOMINIO;
const FB = 'https://www.facebook.com/profile.php?id=100063812509124';
const IG = 'https://www.instagram.com/metabole_ai/';

function sp_pagina(array $p): void
{
    $titolo = $p['titolo'];
    $desc = $p['desc'];
    $canonical = $p['canonical'];
    $noindex = $p['noindex'] ?? false;
    $og = $p['immagine'] ?? null;
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: public, max-age=300');
    ?><!DOCTYPE html>
<html lang="it"><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($titolo) ?></title>
<meta name="description" content="<?= h($desc) ?>">
<?php if ($noindex): ?><meta name="robots" content="noindex, follow">
<?php endif; ?><?php if ($canonical): ?><link rel="canonical" href="<?= h($canonical) ?>">
<?php endif; ?><meta property="og:site_name" content="MetaboleAI">
<meta property="og:type" content="<?= isset($p['articolo']) ? 'article' : 'website' ?>">
<meta property="og:title" content="<?= h($titolo) ?>">
<meta property="og:description" content="<?= h($desc) ?>">
<?php if ($canonical): ?><meta property="og:url" content="<?= h($canonical) ?>">
<?php endif; ?><?php if ($og): ?><meta property="og:image" content="<?= h($og) ?>">
<?php endif; ?><meta name="twitter:card" content="summary_large_image">
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@2.47.0/tabler-icons.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--teal:#12A386;--deep:#0E5A49;--violet:#6C4CD6;--ink:#16302A;--mut:#5f726c;--bd:#EAECE5;--bg:#FBFAF6;--card:#fff;--serif:'Fraunces',Georgia,serif}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',-apple-system,Segoe UI,Arial,sans-serif;color:var(--ink);background:var(--bg);line-height:1.65}
a{color:inherit;text-decoration:none}
img{display:block;max-width:100%}
.wrap{max-width:1040px;margin:0 auto;padding:0 22px}
.ai{background:linear-gradient(90deg,#6C4CD6,#2F80ED,#12A386,#E86FA6,#6C4CD6);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;font-weight:700;background-size:300% auto;animation:aishine 4s linear infinite}
@keyframes aishine{to{background-position:300% center}}
.rainbow{height:5px;border-radius:100px;background:linear-gradient(90deg,#E23B3B,#E8A11B,#12A386,#2F80ED,#6C4CD6,#E86FA6);background-size:220% auto;animation:aishine 7s linear infinite}
@media(prefers-reduced-motion:reduce){.ai,.rainbow{animation:none}}
.nav{display:flex;align-items:center;gap:14px;height:66px;max-width:1040px;margin:0 auto;padding:0 22px;border-bottom:1px solid var(--bd)}
.logo{font-family:var(--serif);font-weight:600;font-size:21px;color:var(--deep)}
.nav .back{font-size:14px;color:var(--mut)}
.hero{padding:38px 0 6px}
.kick{color:var(--teal);font-weight:600;font-size:13px;letter-spacing:1.2px;text-transform:uppercase}
h1{font-family:var(--serif);font-size:40px;font-weight:600;margin:8px 0 8px;line-height:1.1}
.lead{color:var(--mut);font-size:17px;max-width:640px}
section{padding:24px 0}
.feat{display:grid;grid-template-columns:1.2fr .8fr;gap:26px;align-items:center;background:var(--card);border:1px solid var(--bd);border-radius:22px;overflow:hidden}
.feat .pic{aspect-ratio:16/10;overflow:hidden;background:#EEF3EF}.feat .pic img{width:100%;height:100%;object-fit:cover}
.feat .tx{padding:26px 26px 26px 0}
.feat h2{font-family:var(--serif);font-size:26px;margin:6px 0 8px;line-height:1.2}
.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}
.card{background:var(--card);border:1px solid var(--bd);border-radius:18px;overflow:hidden;transition:transform .15s,box-shadow .15s;display:block}
.card:hover,.feat:hover{transform:translateY(-3px);box-shadow:0 16px 36px rgba(16,64,58,.1)}
.feat{transition:transform .15s,box-shadow .15s}
.card .pic{aspect-ratio:16/9;overflow:hidden;background:#EEF3EF}.card .pic img{width:100%;height:100%;object-fit:cover}
.card .cc{padding:16px}
.card h3{font-family:var(--serif);font-size:17px;margin:5px 0 6px;line-height:1.3}
.card p{font-size:13.5px;color:var(--mut)}
.meta{font-size:12px;color:var(--mut);margin-top:10px;display:flex;align-items:center;gap:6px}
.note{background:#EFEAF9;border:1px solid #DBCFF3;border-radius:14px;padding:14px 16px;font-size:14px;color:#4A37A8;margin-top:8px}
.crumbs{font-size:13px;color:var(--mut);padding-top:26px}.crumbs a{text-decoration:underline;text-underline-offset:2px}
.art{max-width:720px;margin:0 auto}
.art h1{font-size:38px;margin-top:10px}
.art .cover{margin:22px 0 6px;border-radius:18px;overflow:hidden;aspect-ratio:16/9;background:#EEF3EF}.art .cover img{width:100%;height:100%;object-fit:cover}
.art .credit{font-size:12px;color:var(--mut)}.art .credit a{text-decoration:underline}
.prose{font-size:17.5px;line-height:1.75;margin-top:22px}
.prose>*+*{margin-top:1em}
.prose h2,.prose h3,.prose h4{font-family:var(--serif);line-height:1.25;margin-top:1.6em}
.prose h2{font-size:26px}.prose h3{font-size:21px}.prose h4{font-size:18px}
.prose a{color:var(--deep);text-decoration:underline;text-underline-offset:2px}
.prose ul,.prose ol{padding-left:1.3em}.prose li+li{margin-top:.35em}
.prose blockquote{border-left:4px solid var(--teal);padding:4px 0 4px 16px;color:var(--mut)}
.prose img{border-radius:14px;margin:1.2em auto}
.prose code{background:#EEF3EF;border-radius:6px;padding:1px 5px;font-size:.9em}
.cta{margin-top:34px;background:var(--card);border:1px solid var(--bd);border-radius:18px;padding:20px 22px;display:flex;gap:16px;align-items:center;flex-wrap:wrap}
.cta p{flex:1;min-width:220px;color:var(--mut);font-size:15px}
.btn{display:inline-flex;align-items:center;gap:8px;background:var(--teal);color:#fff;border-radius:100px;padding:11px 20px;font-weight:600;font-size:14.5px}
.nl{margin-top:26px;background:var(--card);border:1px solid var(--bd);border-radius:18px;padding:20px 22px}
.nl h2{font-family:var(--serif);font-size:20px;margin-bottom:4px}.nl>p{color:var(--mut);font-size:14px;margin-bottom:12px}
.nl form{display:flex;flex-wrap:wrap;gap:10px;align-items:center}
.nl input[type=email]{flex:1;min-width:220px;border:1.5px solid var(--bd);border-radius:100px;padding:11px 16px;font:inherit;font-size:14.5px}
.nl label{flex-basis:100%;font-size:13px;color:var(--mut);display:flex;gap:8px;align-items:flex-start}.nl label a{text-decoration:underline}
.nl button{border:0;background:var(--teal);color:#fff;border-radius:100px;padding:11px 20px;font:inherit;font-weight:600;font-size:14.5px;cursor:pointer}
.nl [data-esito]{flex-basis:100%;font-size:13.5px;color:var(--deep);min-height:1em}
.vuoto{text-align:center;padding:50px 20px;background:var(--card);border:1px solid var(--bd);border-radius:22px;color:var(--mut)}
.vuoto i{font-size:34px;color:var(--teal)}
footer{padding:30px 0;color:var(--mut);font-size:13px;border-top:1px solid var(--bd);margin-top:40px}
.foot{display:flex;flex-wrap:wrap;gap:16px;align-items:center}.foot .sp{margin-left:auto}
@media(max-width:820px){.feat{grid-template-columns:1fr}.feat .tx{padding:0 22px 24px}.grid{grid-template-columns:1fr}h1,.art h1{font-size:30px}.prose{font-size:16.5px}}
</style>
<?php foreach ($p['jsonld'] ?? [] as $j): ?><script type="application/ld+json"><?= json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endforeach; ?>
</head>
<body>
<header><div class="nav">
  <a class="logo" href="/">Metabole<span class="ai">AI</span></a>
  <a class="back" href="/"><i class="ti ti-arrow-left" style="vertical-align:-2px"></i> Torna al sito</a>
</div></header>
<?= $p['corpo'] ?>
<footer><div class="wrap foot">
  <div class="logo" style="font-size:17px">Metabole<span class="ai">AI</span></div>
  <a href="/">Home</a>
  <a href="/blog/">Blog</a>
  <a href="/Metabole_Lavora.html">Lavora con noi</a>
  <a href="/Metabole_Privacy.html">Privacy</a>
  <a href="/Metabole_Cookie.html">Cookie</a>
  <a href="#" data-preferenze-cookie>Preferenze cookie</a>
  <a href="<?= h(FB) ?>" target="_blank" rel="noopener" style="text-decoration:none" aria-label="MetaboleAI su Facebook" title="Facebook"><i class="ti ti-brand-facebook" style="font-size:20px;vertical-align:middle"></i></a><a href="<?= h(IG) ?>" target="_blank" rel="noopener" style="text-decoration:none" aria-label="MetaboleAI su Instagram" title="Instagram"><i class="ti ti-brand-instagram" style="font-size:20px;vertical-align:middle"></i></a>
  <span class="sp">© <?= date('Y') ?> MetaboleAI · Mosaico Experiences SA · Lugano (CH)</span>
</div></footer>
<script src="/metabole.js" defer></script>
</body></html>
<?php
}

function sp_newsletter(): string
{
    return '<section class="nl" aria-label="Newsletter"><h2>La newsletter di MetaboleAI</h2><p>Un consiglio pratico ogni tanto, niente spam. Ti puoi cancellare con un clic.</p>'
        . '<form data-metabole-newsletter novalidate>'
        . '<input name="email" type="email" required autocomplete="email" aria-label="Email" data-mb-t="nl_email" placeholder="La tua email">'
        . '<button type="submit" data-mb-t="nl_bottone">Iscriviti</button>'
        . '<label><input name="consenso" type="checkbox" required> <span data-mb-t="nl_consenso">Accetto di ricevere la newsletter di MetaboleAI.</span> <a href="/Metabole_Privacy.html">Privacy</a></label>'
        . '<input name="sito_web" style="display:none" tabindex="-1" autocomplete="off" aria-hidden="true">'
        . '<p data-esito role="status"></p></form></section>';
}

function sp_meta_articolo(array $a): string
{
    $pezzi = [];
    if ($d = sp_data_it($a['data'])) { $pezzi[] = '<i class="ti ti-calendar"></i> ' . h($d); }
    return $pezzi ? '<div class="meta">' . implode(' ', $pezzi) . '</div>' : '';
}

function sp_copertina(array $a, string $alt = ''): string
{
    $src = sp_immagine($a['copertina']);
    return $src ? '<img src="' . h($src) . '" alt="' . h($alt) . '" loading="lazy">' : '';
}

function sp_estratto(array $a): string
{
    return $a['estratto'] !== '' ? $a['estratto'] : sp_riassunto($a['testo']);
}

/* ---------- /blog/sitemap.xml ---------- */
function sp_sitemap(): void
{
    $articoli = sp_articoli(200);
    header('Content-Type: application/xml; charset=utf-8');
    header('Cache-Control: public, max-age=600');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    if ($articoli) {
        echo '<url><loc>' . h(SITO . '/blog/') . "</loc></url>\n";
        foreach ($articoli as $a) {
            $lm = $a['data'] && strtotime($a['data']) ? '<lastmod>' . gmdate('Y-m-d', strtotime($a['data'])) . '</lastmod>' : '';
            echo '<url><loc>' . h(SITO . '/blog/' . rawurlencode($a['slug'])) . '</loc>' . $lm . "</url>\n";
        }
    }
    echo "</urlset>\n";
}

/* ---------- /blog/ ---------- */
function sp_elenco(): void
{
    $articoli = sp_articoli(50);
    ob_start(); ?>
<section class="hero"><div class="wrap">
  <div class="rainbow" style="max-width:120px;margin-bottom:16px"></div>
  <div class="kick">Dal blog</div>
  <h1>Consigli e storie di benessere</h1>
  <p class="lead">Piccole guide dai nostri professionisti: alimentazione, abitudini e cultura del cibo. Con l'aiuto di <span class="ai">Gaia</span>, un passo alla volta.</p>
</div></section>
<?php if (!$articoli): ?>
<section><div class="wrap"><div class="vuoto"><i class="ti ti-sparkles"></i><p style="margin-top:8px">Stiamo preparando i primi articoli. Torna a trovarci presto.</p></div></div></section>
<?php else: $primo = array_shift($articoli); ?>
<section><div class="wrap">
  <a class="feat" href="/blog/<?= h(rawurlencode($primo['slug'])) ?>">
    <?php if ($img = sp_copertina($primo)): ?><div class="pic"><?= $img ?></div><?php endif; ?>
    <div class="tx"<?= $img ? '' : ' style="padding:26px;grid-column:1/-1"' ?>>
      <div class="kick">In evidenza<?= $primo['tema'] ? ' · ' . h($primo['tema']) : '' ?></div>
      <h2><?= h($primo['titolo']) ?></h2>
      <p style="color:var(--mut);font-size:14.5px"><?= h(sp_estratto($primo)) ?></p>
      <?= sp_meta_articolo($primo) ?>
    </div>
  </a>
</div></section>
<?php if ($articoli): ?>
<section><div class="wrap"><div class="grid">
<?php foreach ($articoli as $a): ?>
  <a class="card" href="/blog/<?= h(rawurlencode($a['slug'])) ?>">
    <?php if ($img = sp_copertina($a)): ?><div class="pic"><?= $img ?></div><?php endif; ?>
    <div class="cc"><?php if ($a['tema']): ?><div class="kick" style="font-size:11px"><?= h($a['tema']) ?></div><?php endif; ?><h3><?= h($a['titolo']) ?></h3><p><?= h(sp_estratto($a)) ?></p><?= sp_meta_articolo($a) ?></div>
  </a>
<?php endforeach; ?>
</div></div></section>
<?php endif; endif; ?>
<section><div class="wrap"><?= sp_newsletter() ?></div></section>
<?php
    $corpo = (string) ob_get_clean();
    $vuoto = !$articoli && !isset($primo);
    sp_pagina([
        'titolo' => 'Blog — MetaboleAI',
        'desc' => 'Consigli e storie di benessere: alimentazione, abitudini e cultura del cibo dal team di MetaboleAI.',
        'canonical' => SITO . '/blog/',
        'noindex' => $vuoto,
        'corpo' => $corpo,
        'jsonld' => [[
            '@context' => 'https://schema.org', '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => SITO . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => SITO . '/blog/'],
            ],
        ]],
    ]);
}

/* ---------- /blog/<slug> ---------- */
function sp_non_trovato(): void
{
    http_response_code(404);
    sp_pagina([
        'titolo' => 'Articolo non trovato — MetaboleAI',
        'desc' => 'L\'articolo che cercavi non c\'è più o non è mai esistito.',
        'canonical' => null,
        'noindex' => true,
        'corpo' => '<section><div class="wrap"><div class="crumbs"><a href="/">Home</a> › <a href="/blog/">Blog</a></div>'
            . '<div class="vuoto" style="margin-top:20px"><i class="ti ti-file-search"></i><h1 style="font-size:28px">Articolo non trovato</h1>'
            . '<p>Può darsi che sia stato spostato. <a href="/blog/" style="text-decoration:underline">Torna al blog</a>.</p></div></div></section>',
    ]);
}

function sp_mostra_articolo(string $slug): void
{
    $a = sp_validi_o_null($slug);
    if ($a === null) { sp_non_trovato(); return; }
    $url = SITO . '/blog/' . rawurlencode($slug);
    $canonical = sp_url_sicuro($a['canonical']) && preg_match('#^https?://#i', (string) $a['canonical']) ? $a['canonical'] : $url;
    $desc = (string) ($a['seo_desc'] ?: sp_estratto($a));
    $copertinaAssoluta = ($c = sp_immagine($a['copertina'])) ? SITO . $c : null;
    $credito = '';
    if ($a['credito']) {
        $nome = $a['credito']['url'] && sp_url_sicuro($a['credito']['url']) ? '<a href="' . h($a['credito']['url']) . '" rel="noopener" target="_blank">' . h($a['credito']['nome']) . '</a>' : h($a['credito']['nome']);
        $dove = '';
        if ($a['archivio']) {
            $dove = ' su ' . ($a['archivio']['url'] && sp_url_sicuro($a['archivio']['url']) ? '<a href="' . h($a['archivio']['url']) . '" rel="noopener" target="_blank">' . h($a['archivio']['nome']) . '</a>' : h($a['archivio']['nome']));
        }
        $credito = '<div class="credit">Foto di ' . $nome . $dove . '</div>';
    }
    $corpo = '<section><div class="wrap"><article class="art">'
        . '<nav class="crumbs" aria-label="Briciole di pane"><a href="/">Home</a> › <a href="/blog/">Blog</a> › <span>' . h($a['titolo']) . '</span></nav>'
        . ($a['tema'] ? '<div class="kick" style="margin-top:18px">' . h($a['tema']) . '</div>' : '')
        . '<h1>' . h($a['titolo']) . '</h1>'
        . sp_meta_articolo($a)
        . (($img = sp_copertina($a, $a['titolo'])) ? '<div class="cover">' . $img . '</div>' . $credito : '')
        . '<div class="prose">' . sp_testo($a['testo']) . '</div>'
        . '<div class="cta"><p>Un percorso su misura, con una coach vera e il nutrizionista al tuo fianco. I primi 8 giorni sono gratuiti.</p><a class="btn" href="/">Scopri MetaboleAI <i class="ti ti-arrow-right"></i></a></div>'
        . sp_newsletter()
        . '</article></div></section>';
    $articolo = [
        '@context' => 'https://schema.org', '@type' => 'Article',
        'headline' => mb_substr($a['titolo'], 0, 110),
        'description' => $desc,
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonical],
        'author' => ['@type' => 'Organization', 'name' => 'MetaboleAI', 'url' => SITO . '/'],
        'publisher' => ['@type' => 'Organization', 'name' => 'MetaboleAI', 'url' => SITO . '/', 'logo' => ['@type' => 'ImageObject', 'url' => SITO . '/favicon.svg']],
        'inLanguage' => SP_LINGUA,
    ];
    if ($a['data'] && ($ts = strtotime($a['data']))) { $articolo['datePublished'] = gmdate('c', $ts); }
    if ($copertinaAssoluta) { $articolo['image'] = [$copertinaAssoluta]; }
    sp_pagina([
        'titolo' => ($a['seo_titolo'] ?: $a['titolo']) . ' — MetaboleAI',
        'desc' => $desc,
        'canonical' => $canonical,
        'immagine' => $copertinaAssoluta,
        'articolo' => true,
        'corpo' => $corpo,
        'jsonld' => [$articolo, [
            '@context' => 'https://schema.org', '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => SITO . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => SITO . '/blog/'],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $a['titolo'], 'item' => $url],
            ],
        ]],
    ]);
}

function sp_validi_o_null(string $slug): ?array
{
    return sp_slug_valido($slug) ? sp_articolo($slug) : null;
}

/* ---------- /blog/ultimo.json — per il riquadro «Dal blog» della home ---------- */
function sp_ultimo(): void
{
    $articoli = sp_articoli(1);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: public, max-age=300');
    if (!$articoli) { echo 'null'; return; }
    $a = $articoli[0];
    echo json_encode([
        'url' => '/blog/' . rawurlencode($a['slug']),
        'titolo' => $a['titolo'],
        'estratto' => sp_estratto($a),
        'tema' => $a['tema'],
        'copertina' => sp_immagine($a['copertina']),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

/* ---------- smistamento ---------- */
if (isset($_GET['ultimo'])) {
    sp_ultimo();
} elseif (isset($_GET['sitemap'])) {
    sp_sitemap();
} elseif (isset($_GET['slug'])) {
    sp_mostra_articolo((string) $_GET['slug']);
} else {
    sp_elenco();
}
