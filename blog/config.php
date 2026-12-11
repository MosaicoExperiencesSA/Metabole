<?php
/*
 * Blog di metabole.eu — collegamento a SteadyPost.
 *
 * SP_SPAZIO è l'identificativo dello spazio di lavoro SteadyPost di metabole.eu: si legge nella
 * pagina «Collega il tuo sito» di SteadyPost, è il valore dopo ?s= nella riga sito.js.
 * Non è un segreto (è lo stesso che starebbe in chiaro nella riga sito.js), per questo sta nel repo.
 * Vuoto = il blog esce vuoto, in noindex, e nel log del server resta scritto perché.
 *
 * La funzione accetta solo chiamate che dichiarano il dominio collegato allo spazio: SP_DOMINIO
 * deve essere lo stesso dominio scritto in SteadyPost, o risponde «Sito non collegato a questo spazio».
 */
const SP_SPAZIO   = '704e0472-4a72-4c67-b12c-2b16be4995ff';
const SP_FUNZIONE = 'https://lyfsriwuqutpsgsydupw.supabase.co/functions/v1/sp-sito';
const SP_DOMINIO  = 'https://metabole.eu';
const SP_LINGUA   = 'it';

/* Ogni quanto si rilegge SteadyPost, e quanto si aspetta una risposta. */
const SP_CACHE_SECONDI   = 600;
const SP_TIMEOUT_SECONDI = 5;

/* Host da cui il proxy delle immagini accetta di scaricare. */
const SP_HOST_IMMAGINI = ['images.unsplash.com', 'lyfsriwuqutpsgsydupw.supabase.co'];
