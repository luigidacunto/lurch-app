<?php

namespace Tests\Feature;

use App\Filament\Widgets\ComitatiPiuNumerosi;
use App\Filament\Widgets\StatisticheQualifiche;
use App\Filament\Widgets\StatisticheSoci;
use App\Models\CatalogoCorso;
use App\Models\ComitatoLocale;
use App\Models\Socio;
use App\Models\User;
use App\Services\StatisticheDashboard;
use Database\Seeders\PermessiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Numeri della dashboard: territorio dell'utente, soci attivi, aggregatori esclusi. */
class StatisticheDashboardTest extends TestCase
{
    use RefreshDatabase;

    private int $regioneA;

    private ComitatoLocale $l1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermessiSeeder::class);
        $now = now();

        $this->regioneA = DB::table('comitati_regionali')->insertGetId(['nome' => 'CR A', 'codice' => 'RA', 'attivo' => true, 'created_at' => $now, 'updated_at' => $now]);
        $regioneB = DB::table('comitati_regionali')->insertGetId(['nome' => 'CR B', 'codice' => 'RB', 'attivo' => true, 'created_at' => $now, 'updated_at' => $now]);
        $this->l1 = ComitatoLocale::create(['comitato_regionale_id' => $this->regioneA, 'nome' => 'Loc 1', 'codice' => 'L1', 'attivo' => true]);
        $l2 = ComitatoLocale::create(['comitato_regionale_id' => $this->regioneA, 'nome' => 'Loc 2', 'codice' => 'L2', 'attivo' => true]);
        $lb = ComitatoLocale::create(['comitato_regionale_id' => $regioneB, 'nome' => 'Loc B', 'codice' => 'LB', 'attivo' => true]);
        $s1 = DB::table('comitato_sottosedi')->insertGetId(['comitato_locale_id' => $this->l1->id, 'nome' => 'Sotto 1', 'created_at' => $now, 'updated_at' => $now]);

        $n = 0;
        $socio = function (array $dati) use (&$n) {
            $n++;

            return Socio::create($dati + [
                'nome' => 'S', 'cognome' => "C{$n}", 'codice_fiscale' => sprintf('SCXXXX80A01H5%02dX', $n),
                'email' => "s{$n}@t.it", 'gaia_persona_id' => 1000 + $n,
            ]);
        };
        $vol = fn (ComitatoLocale $l) => ['comitato_locale_id' => $l->id, 'comitato_regionale_id' => $l->comitato_regionale_id];

        $v1 = $socio($vol($this->l1) + ['sottosede_appartenenza_id' => $s1]);
        $socio($vol($this->l1) + ['email' => null, 'gaia_persona_id' => null]);
        $v3 = $socio($vol($l2));
        $socio($vol($lb) + ['comitato_locale_estensione_id' => $this->l1->id, 'comitato_regionale_estensione_id' => $this->regioneA]);
        $socio(['comitato_locale_dipendente_id' => $this->l1->id, 'comitato_regionale_dipendente_id' => $this->regioneA]);
        $socio($vol($this->l1) + ['dimesso_il' => '2026-01-01']);
        $b1 = $socio($vol($lb));

        $corso = CatalogoCorso::create(['codice' => 'C1', 'nome' => 'Corso 1', 'tipo' => 'formazione', 'obiettivo' => 'x', 'livello' => 'I', 'nome_visibile' => 'Corso 1', 'attivo' => true]);
        $aggregatore = CatalogoCorso::create(['codice' => 'AGG', 'nome' => 'Aggregatore', 'tipo' => 'formazione', 'obiettivo' => 'x', 'livello' => 'I', 'nome_visibile' => 'Aggregatore', 'attivo' => true, 'aggregatore' => true]);
        $qualifica = fn (Socio $s, CatalogoCorso $c, ?string $scadenza) => DB::table('qualifiche_soci')->insert([
            'socio_id' => $s->id, 'catalogo_corso_id' => $c->id, 'data_acquisizione' => '2020-01-01', 'scadenza_calcolata' => $scadenza, 'fonte' => 'inserimento_manuale', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $qualifica($v1, $corso, today()->subDay()->toDateString());
        $qualifica($v1, $aggregatore, today()->subDay()->toDateString());
        $qualifica($v3, $corso, today()->addMonth()->toDateString());
        $qualifica($b1, $corso, today()->addYears(2)->toDateString());
    }

    private function utente(string $ruolo, array $extra = []): User
    {
        return User::create($extra + ['name' => $ruolo, 'email' => $ruolo . uniqid() . '@t.it', 'password' => 'x', 'ruolo' => $ruolo, 'attivo' => true]);
    }

    public function test_numeri_per_livello_territoriale(): void
    {
        $regionale = new StatisticheDashboard($this->utente('admin', ['comitato_regionale_id' => $this->regioneA]));
        $this->assertSame(['totale' => 5, 'volontari' => 3, 'estensione' => 1, 'dipendenti' => 1, 'senza_email' => 1, 'senza_id_gaia' => 1], $regionale->conteggiSoci());
        $this->assertSame(['comitati' => 2, 'regioni' => null], $regionale->conteggiComitati());
        $this->assertSame([['nome' => 'Loc 1', 'volontari' => 2], ['nome' => 'Loc 2', 'volontari' => 1]], $regionale->piuNumerosi());
        $this->assertSame(['totale' => 2, 'soci' => 2, 'scadute' => 1, 'in_scadenza' => 1], $regionale->conteggiQualifiche());

        $locale = new StatisticheDashboard($this->utente('admin_locale', ['comitato_regionale_id' => $this->regioneA, 'comitato_locale_id' => $this->l1->id]));
        $this->assertSame(['totale' => 4, 'volontari' => 2, 'estensione' => 1, 'dipendenti' => 1, 'senza_email' => 1, 'senza_id_gaia' => 1], $locale->conteggiSoci());
        $this->assertNull($locale->conteggiComitati());
        $this->assertSame([['nome' => 'Sotto 1', 'volontari' => 1]], $locale->piuNumerosi());
        $this->assertSame(['totale' => 1, 'soci' => 1, 'scadute' => 1, 'in_scadenza' => 0], $locale->conteggiQualifiche());

        $nazionale = new StatisticheDashboard($this->utente('superadmin'));
        $this->assertSame(['totale' => 6, 'volontari' => 5, 'estensione' => 1, 'dipendenti' => 1, 'senza_email' => 1, 'senza_id_gaia' => 1], $nazionale->conteggiSoci());
        $this->assertSame(['comitati' => 3, 'regioni' => 2], $nazionale->conteggiComitati());
        $this->assertSame(3, $nazionale->conteggiQualifiche()['totale']);
    }

    public function test_riquadro_ruolo_e_ambito(): void
    {
        $this->actingAs($this->utente('admin_locale', ['comitato_regionale_id' => $this->regioneA, 'comitato_locale_id' => $this->l1->id]));
        Livewire::test(\App\Filament\Widgets\ProfiloUtente::class)->assertSee('Admin Locale')->assertSee('Comitato regionale')->assertSee('CR A')->assertSee('Comitato locale')->assertSee('Loc 1');

        $this->actingAs($this->utente('operatore', ['comitato_regionale_id' => $this->regioneA]));
        Livewire::test(\App\Filament\Widgets\ProfiloUtente::class)->assertSee('Operatore')->assertSee('CR A')->assertDontSee('Comitato locale');

        $this->actingAs($this->utente('superadmin'));
        Livewire::test(\App\Filament\Widgets\ProfiloUtente::class)->assertSee('Nazionale: tutte le regioni');
    }

    public function test_chi_vede_i_riquadri(): void
    {
        $this->actingAs($this->utente('operatore', ['comitato_regionale_id' => $this->regioneA]));
        $this->assertFalse(StatisticheSoci::canView());
        $this->assertFalse(ComitatiPiuNumerosi::canView());
        $this->assertFalse(StatisticheQualifiche::canView());

        $operatore = $this->utente('operatore', ['comitato_regionale_id' => $this->regioneA, 'comitato_locale_id' => $this->l1->id]);
        $operatore->givePermissionTo('soci.view');
        $this->actingAs($operatore);
        $this->assertTrue(StatisticheSoci::canView());
        $this->assertTrue(ComitatiPiuNumerosi::canView()); // il comitato ha un sottocomitato
        Livewire::test(StatisticheSoci::class)->assertSee('Soci attivi')->assertSee('Senza ID GAIA')->assertDontSee('Comitati locali');

        // Comitato senza sottocomitati: niente classifica.
        $this->actingAs($this->utente('admin_locale', ['comitato_regionale_id' => $this->regioneA, 'comitato_locale_id' => ComitatoLocale::where('codice', 'L2')->value('id')]));
        $this->assertFalse(ComitatiPiuNumerosi::canView());

        $this->actingAs($this->utente('admin', ['comitato_regionale_id' => $this->regioneA]));
        Livewire::test(ComitatiPiuNumerosi::class)->assertSee('Comitati più numerosi')->assertSee('Loc 1');
        Livewire::test(StatisticheQualifiche::class)->assertSee('Qualifiche registrate');
    }
}
