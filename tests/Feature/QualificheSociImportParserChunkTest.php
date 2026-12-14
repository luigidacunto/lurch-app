<?php

namespace Tests\Feature;

use App\Models\CatalogoCorso;
use App\Models\ComitatoLocale;
use App\Models\ComitatoRegionale;
use App\Models\Socio;
use App\Services\QualificheSociImportParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * Lettura a blocchi del parser Excel GAIA: un file più lungo di un blocco deve produrre
 * tutte le righe, con numerazione continua e indice soci valido anche negli ultimi blocchi.
 */
class QualificheSociImportParserChunkTest extends TestCase
{
    use RefreshDatabase;

    public function test_file_su_piu_blocchi_numera_e_risolve_tutte_le_righe(): void
    {
        $regionale = ComitatoRegionale::create(['nome' => 'Regione', 'codice' => 'REG1', 'attivo' => true]);
        $locale = ComitatoLocale::create([
            'comitato_regionale_id' => $regionale->id, 'nome' => 'Locale', 'codice' => 'LOC1', 'attivo' => true,
        ]);
        $socio = Socio::create([
            'nome' => 'Mario', 'cognome' => 'Rossi', 'codice_fiscale' => 'RSSMRA80A01H501U',
            'comitato_regionale_id' => $regionale->id, 'comitato_locale_id' => $locale->id,
        ]);
        CatalogoCorso::forceCreate([
            'codice' => 'TST', 'nome' => 'Corso Test', 'nome_visibile' => 'Corso Test', 'tipo' => 'base',
            'obiettivo' => 'obiettivo test', 'attivo' => true, 'scadenza_tipo' => null,
        ]);

        $totale = 2500; // 3 blocchi da 1000
        $sheet = (new Spreadsheet())->getActiveSheet();
        $sheet->fromArray(['Cognome', 'Nome', 'Codice Fiscale', 'Titoli'], null, 'A1');
        for ($i = 1; $i < $totale; $i++) {
            $sheet->fromArray(["Cognome{$i}", "Nome{$i}", sprintf('XXXXXX00X00X%04d', $i), 'Corso Test - - 2024-03-15'], null, 'A' . ($i + 1));
        }
        // Socio noto nell'ultima riga: cade nel terzo blocco.
        $sheet->fromArray(['Rossi', 'Mario', 'RSSMRA80A01H501U', 'Corso Test - - 2024-03-15'], null, 'A' . ($totale + 1));

        $path = tempnam(sys_get_temp_dir(), 'qs') . '.xlsx';
        (new Xlsx($sheet->getParent()))->save($path);

        try {
            $righe = QualificheSociImportParser::fromFile($path)->righe;
        } finally {
            @unlink($path);
        }

        $this->assertCount($totale, $righe);
        $this->assertSame(range(1, $totale), array_column($righe, 'riga'));

        $ultima = end($righe);
        $this->assertSame($socio->id, $ultima['socio_id']);
        $this->assertSame('inserimento', $ultima['stato']);
        $this->assertSame($totale - 1, count(array_filter($righe, fn ($r) => $r['stato'] === 'errore_cf')));
    }
}
