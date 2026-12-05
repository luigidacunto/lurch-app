<?php

namespace Database\Seeders;

use App\Models\Notizia;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Due notizie fissate di orientamento, una per gli amministratori regionali e una per i locali,
 * con i collegamenti alle pagine della guida nel pannello. Solo creazione: una notizia con lo
 * stesso titolo già presente (anche modificata o archiviata dal pannello) non viene toccata.
 */
class NotizieGuidaSeeder extends Seeder
{
    public function run(): void
    {
        $autore = User::where('ruolo', 'superadmin')->where('attivo', true)->orderBy('id')->value('id');

        foreach ($this->notizie() as $titolo => [$ruolo, $corpo]) {
            if (Notizia::where('titolo', $titolo)->exists()) {
                continue;
            }

            Notizia::create([
                'titolo'            => $titolo,
                'corpo'             => $corpo,
                'autore_id'         => $autore,
                'tutte_le_regioni'  => true,
                'ruoli_destinatari' => [$ruolo],
                'fissata'           => true,
                'pubblicata_at'     => now(),
            ]);
        }
    }

    /** @return array<string, array{0: string, 1: string}> titolo => [ruolo destinatario, testo HTML] */
    private function notizie(): array
    {
        // Collegamenti relativi: valgono su qualsiasi dominio dell'installazione.
        $g = fn (string $pagina, string $testo) => '<a href="/admin/guida/pannello?p=' . $pagina . '">' . $testo . '</a>';

        $apertura = '<p>Benvenuto in L.U.R.C.H. Questa notizia resta fissata in fondo alla Dashboard: tornaci ogni volta che non ricordi un passaggio.</p>'
            . '<p><strong>GAIA resta il gestionale ufficiale</strong>: lì nascono i dati dei soci e i certificati. L.U.R.C.H. li riprende per aggiungere funzioni (corsi, eventi, graduatorie, scadenze delle qualifiche) senza sostituirlo.</p>';

        $chiusura = '<p>La guida completa è nel menu, alla voce <strong>Guida → Pannello di gestione</strong>, e si scarica anche in PDF.</p>';

        return [
            'Guida rapida per l\'amministratore regionale' => ['admin', $apertura
                . '<p><strong>Per cominciare</strong></p><ul>'
                . '<li>' . $g('01-primi-passi/06-da-dove-cominciare-admin-regionale', 'Da dove cominciare: amministratore regionale') . ': i passi in ordine, dai dati della regione all\'import dei soci.</li>'
                . '<li>' . $g('01-primi-passi/01-accesso', 'Accesso al pannello') . ' e ' . $g('01-primi-passi/02-menu-e-dashboard', 'Menu e dashboard') . '.</li>'
                . '<li>' . $g('01-primi-passi/03-ruoli-e-permessi', 'Ruoli e permessi') . ' e ' . $g('04-impostazioni/01-utenti', 'Utenti') . ': gli account degli amministratori della regione.</li>'
                . '</ul><p><strong>Il lavoro di tutti i giorni</strong></p><ul>'
                . '<li>' . $g('03-archivi/01-soci/README', 'Soci') . ': import da GAIA e aggiornamento dell\'archivio.</li>'
                . '<li>' . $g('02-gestione-operativa/05-qualifiche/README', 'Qualifiche') . ': import, ricerca e scadenze.</li>'
                . '<li>' . $g('02-gestione-operativa/02-corsi/README', 'Corsi') . ', ' . $g('02-gestione-operativa/01-eventi/README', 'Eventi') . ', '
                . $g('02-gestione-operativa/04-graduatorie/README', 'Graduatorie') . ' ed ' . $g('02-gestione-operativa/03-esami', 'Esami') . '.</li>'
                . '<li>' . $g('05-strumenti/01-userscript-bridge-gaia/README', 'Userscript bridge GAIA') . ': per portare in L.U.R.C.H. il curriculum dei soci da GAIA.</li>'
                . '</ul>' . $chiusura,
            ],

            'Guida rapida per l\'amministratore locale' => ['admin_locale', $apertura
                . '<p><strong>Per cominciare</strong></p><ul>'
                . '<li>' . $g('01-primi-passi/05-da-dove-cominciare-admin-locale', 'Da dove cominciare: amministratore locale') . ': i passi in ordine, dai soci del comitato alle scadenze delle qualifiche.</li>'
                . '<li>' . $g('01-primi-passi/01-accesso', 'Accesso al pannello') . ' e ' . $g('01-primi-passi/02-menu-e-dashboard', 'Menu e dashboard') . '.</li>'
                . '</ul><p><strong>Il lavoro di tutti i giorni</strong></p><ul>'
                . '<li>' . $g('03-archivi/01-soci/README', 'Soci') . ': import da GAIA e aggiornamento dell\'archivio del comitato.</li>'
                . '<li>' . $g('02-gestione-operativa/05-qualifiche/README', 'Qualifiche') . ': import, ricerca e scadenze.</li>'
                . '<li>' . $g('02-gestione-operativa/02-corsi/README', 'Corsi') . ', ' . $g('02-gestione-operativa/01-eventi/README', 'Eventi')
                . ' e ' . $g('02-gestione-operativa/04-graduatorie/README', 'Graduatorie') . '.</li>'
                . '<li>' . $g('05-strumenti/01-userscript-bridge-gaia/README', 'Userscript bridge GAIA') . ': per portare in L.U.R.C.H. il curriculum dei soci da GAIA.</li>'
                . '</ul>' . $chiusura,
            ],
        ];
    }
}
