<?php

namespace Tests\Feature;

use App\Filament\Widgets\ConsuntivoAnnoPrecedente;
use App\Filament\Widgets\StatisticheEventiCorsi;
use App\Models\ComitatoLocale;
use App\Models\Corso;
use App\Models\Evento;
use App\Models\Iscrizione;
use App\Models\IscrizioneStaff;
use App\Models\Socio;
use App\Models\User;
use Database\Seeders\PermessiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/** Dashboard «Corsi ed eventi»: stesso perimetro degli elenchi, annullati e ritirati esclusi. */
class StatisticheEventiCorsiTest extends TestCase
{
    use RefreshDatabase;

    private int $regioneA;

    private ComitatoLocale $l1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermessiSeeder::class);
        $this->travelTo('2026-06-15 10:00:00');
        $now = now();

        $this->regioneA = DB::table('comitati_regionali')->insertGetId(['nome' => 'CR A', 'codice' => 'RA', 'attivo' => true, 'created_at' => $now, 'updated_at' => $now]);
        $regioneB = DB::table('comitati_regionali')->insertGetId(['nome' => 'CR B', 'codice' => 'RB', 'attivo' => true, 'created_at' => $now, 'updated_at' => $now]);
        $this->l1 = ComitatoLocale::create(['comitato_regionale_id' => $this->regioneA, 'nome' => 'Loc 1', 'codice' => 'L1', 'attivo' => true]);
        $l2 = ComitatoLocale::create(['comitato_regionale_id' => $this->regioneA, 'nome' => 'Loc 2', 'codice' => 'L2', 'attivo' => true]);

        $evento = fn (int $regione, ?int $locale, string $dal, string $al) => Evento::create([
            'nome' => 'E', 'comitato_regionale_id' => $regione, 'comitato_locale_id' => $locale,
            'data_inizio' => $dal, 'data_fine' => $al, 'giorni_evento' => array_values(array_unique([$dal, $al])), 'sede' => 's', 'indirizzo' => 'i',
        ]);
        $n = 0;
        $corso = function (Evento $e, string $giorno, bool $annullato = false) use (&$n) {
            $n++;

            return Corso::create([
                'evento_id' => $e->id, 'nome' => "Corso {$n}", 'numero_protocollo' => "X/{$n}",
                'data_inizio' => $giorno, 'ora_inizio' => '09:00', 'data_fine' => $giorno, 'ora_fine' => '18:00',
            ] + ($annullato ? ['annullato_at' => now()] : []));
        };

        $inCorsoL1 = $evento($this->regioneA, $this->l1->id, '2026-06-14', '2026-06-16');
        $evento($this->regioneA, null, '2026-06-25', '2026-06-25');               // prossimo (regionale)
        $settembreL2 = $evento($this->regioneA, $l2->id, '2026-09-01', '2026-09-02'); // nell'anno, oltre 30 giorni
        $scorso = $evento($this->regioneA, $l2->id, '2025-05-01', '2025-05-01');  // anno scorso
        $inCorsoB = $evento($regioneB, null, '2026-06-15', '2026-06-15');         // altra regione

        $futuro = $corso($settembreL2, '2026-09-01');
        $corso($settembreL2, '2026-09-02', annullato: true);
        $corso($inCorsoL1, '2026-06-14');                                         // già iniziato
        $corso($inCorsoB, '2026-09-01');

        $soci = [];
        foreach (['pending', 'form_completato', 'ritirato'] as $i => $stato) {
            $soci[$i] = Socio::create(['nome' => 'S', 'cognome' => "C{$i}", 'codice_fiscale' => sprintf('SCXXXX80A01H5%02dX', $i)]);
            Iscrizione::create(['corso_id' => $futuro->id, 'partecipante_id' => $soci[$i]->id, 'stato' => $stato, 'token' => (string) Str::uuid()]);
        }

        // Anno scorso: socio 0 su due corsi, socio 1 su uno, socio 2 ritirato; corso annullato escluso.
        $iscrivi = fn (Corso $c, Socio $s, string $stato = 'checkin_fatto') => Iscrizione::create(['corso_id' => $c->id, 'partecipante_id' => $s->id, 'stato' => $stato, 'token' => (string) Str::uuid()]);
        $a = $corso($scorso, '2025-05-01');
        $b = $corso($scorso, '2025-05-01');
        $annullato = $corso($scorso, '2025-05-01', annullato: true);
        $iscrivi($a, $soci[0]);
        $iscrivi($b, $soci[0]);
        $iscrivi($a, $soci[1], 'pending');
        $iscrivi($a, $soci[2], 'ritirato');
        $iscrivi($annullato, $soci[1]);
        $staff = fn (Evento $e, Socio $s, string $ruolo) => IscrizioneStaff::create(['evento_id' => $e->id, 'partecipante_id' => $s->id, 'ruolo' => $ruolo, 'token' => (string) Str::uuid()]);
        $staff($scorso, $soci[0], 'docenza');
        $staff($scorso, $soci[1], 'docenza');
        $staff($scorso, $soci[2], 'logistica');
        $staff($inCorsoL1, $soci[2], 'docenza');                                  // anno in corso: fuori
    }

    public function test_consuntivo_dell_anno_precedente(): void
    {
        $this->come('admin', ['comitato_regionale_id' => $this->regioneA]);
        $this->assertSame([
            'eventi' => 1, 'docenti' => 2, 'logistica' => 1,
            'corsi' => 2, 'annullati' => 1, 'iscritti' => 3, 'persone' => 2,
        ], StatisticheEventiCorsi::consuntivo(2025));

        $this->come('admin_locale', ['comitato_regionale_id' => $this->regioneA, 'comitato_locale_id' => $this->l1->id]);
        $this->assertSame([
            'eventi' => 0, 'docenti' => 0, 'logistica' => 0,
            'corsi' => 0, 'annullati' => 0, 'iscritti' => 0, 'persone' => 0,
        ], StatisticheEventiCorsi::consuntivo(2025));

        $this->assertFalse(ConsuntivoAnnoPrecedente::canView());   // nessun evento del 2025 nel comitato

        $this->come('admin', ['comitato_regionale_id' => $this->regioneA]);
        $this->assertTrue(ConsuntivoAnnoPrecedente::canView());
        Livewire::test(ConsuntivoAnnoPrecedente::class)
            ->assertSee('Consuntivo 2025')->assertSee('Eventi svolti')->assertSee('Persone iscritte')->assertSee('annullati: 1');
    }

    private function come(string $ruolo, array $extra = []): User
    {
        $user = User::create($extra + ['name' => $ruolo, 'email' => $ruolo . uniqid() . '@t.it', 'password' => 'x', 'ruolo' => $ruolo, 'attivo' => true]);
        $this->actingAs($user);

        return $user;
    }

    public function test_numeri_per_territorio(): void
    {
        $this->come('admin', ['comitato_regionale_id' => $this->regioneA]);
        $this->assertSame([
            'eventi_in_corso' => 1, 'eventi_prossimi' => 1, 'eventi_anno' => 3,
            'corsi_in_programma' => 1, 'iscritti' => 2, 'corsi_anno' => 2, 'corsi_annullati' => 1,
        ], StatisticheEventiCorsi::conteggi());

        $this->come('admin_locale', ['comitato_regionale_id' => $this->regioneA, 'comitato_locale_id' => $this->l1->id]);
        $this->assertSame([
            'eventi_in_corso' => 1, 'eventi_prossimi' => 0, 'eventi_anno' => 1,
            'corsi_in_programma' => 0, 'iscritti' => 0, 'corsi_anno' => 1, 'corsi_annullati' => 0,
        ], StatisticheEventiCorsi::conteggi());

        $this->come('superadmin');
        $this->assertSame(2, StatisticheEventiCorsi::conteggi()['eventi_in_corso']);
        $this->assertSame(2, StatisticheEventiCorsi::conteggi()['corsi_in_programma']);
    }

    public function test_visibilita_per_permessi(): void
    {
        $operatore = $this->come('operatore', ['comitato_regionale_id' => $this->regioneA]);
        $this->assertFalse(StatisticheEventiCorsi::canView());

        $operatore->givePermissionTo('eventi.view');
        $this->assertTrue(StatisticheEventiCorsi::canView());
        $this->assertSame(['eventi_in_corso', 'eventi_prossimi', 'eventi_anno'], array_keys(StatisticheEventiCorsi::conteggi()));

        $this->come('admin', ['comitato_regionale_id' => $this->regioneA]);
        Livewire::test(StatisticheEventiCorsi::class)
            ->assertSee('Corsi ed eventi')->assertSee('Prossimi eventi')->assertSee('Iscritti ai corsi in programma')->assertSee("Eventi dell'anno in corso")->assertSee('nel 2026; annullati: 1');
    }
}
