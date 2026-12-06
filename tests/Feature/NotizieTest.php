<?php

namespace Tests\Feature;

use App\Filament\Resources\NotiziaResource;
use App\Filament\Resources\NotiziaResource\Pages\CreateNotizia;
use App\Filament\Resources\NotiziaResource\Pages\EditNotizia;
use App\Models\ComitatoLocale;
use App\Models\ComitatoRegionale;
use App\Models\Notizia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Notizie interne: chi le scrive, chi le legge (ruolo e regione), bozze e archivio, testo ripulito.
 * DB di test: lurch_test.
 */
class NotizieTest extends TestCase
{
    use RefreshDatabase;

    private ComitatoRegionale $crA;
    private ComitatoRegionale $crB;
    private User $superadmin;
    private User $adminA;
    private User $adminB;
    private User $localeA;
    private User $operatoreA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->crA = ComitatoRegionale::create(['nome' => 'CR A', 'codice' => 'RA']);
        $this->crB = ComitatoRegionale::create(['nome' => 'CR B', 'codice' => 'RB']);
        $locale    = ComitatoLocale::create(['comitato_regionale_id' => $this->crA->id, 'nome' => 'Loc A', 'codice' => 'LA', 'attivo' => true]);

        $this->superadmin = $this->utente('superadmin');
        $this->adminA     = $this->utente('admin', ['comitato_regionale_id' => $this->crA->id]);
        $this->adminB     = $this->utente('admin', ['comitato_regionale_id' => $this->crB->id]);
        $this->localeA    = $this->utente('admin_locale', ['comitato_regionale_id' => $this->crA->id, 'comitato_locale_id' => $locale->id]);
        $this->operatoreA = $this->utente('operatore', ['comitato_regionale_id' => $this->crA->id]);
    }

    private function utente(string $ruolo, array $extra = []): User
    {
        return User::create($extra + ['name' => $ruolo, 'email' => $ruolo . uniqid() . '@t.it', 'password' => 'x', 'ruolo' => $ruolo, 'attivo' => true]);
    }

    /** Cambio utente nella stessa prova: AuthenticateSession del pannello scollega se la sessione resta quella di prima. */
    private function come(User $u): static
    {
        return $this->flushSession()->actingAs($u);
    }

    private function notizia(array $dati, array $regioni = []): Notizia
    {
        $n = Notizia::create($dati + ['titolo' => 'T', 'corpo' => '<p>x</p>', 'ruoli_destinatari' => ['admin', 'admin_locale'], 'pubblicata_at' => now()]);
        $n->regioni()->attach($regioni);

        return $n;
    }

    /** @return list<string> titoli letti dall'utente */
    private function letteDa(User $u): array
    {
        return Notizia::perLettore($u)->orderBy('titolo')->pluck('titolo')->all();
    }

    public function test_destinatari_per_ruolo_e_regione(): void
    {
        $this->notizia(['titolo' => 'Nazionale', 'tutte_le_regioni' => true]);
        $this->notizia(['titolo' => 'Solo B'], [$this->crB->id]);
        $this->notizia(['titolo' => 'A solo regionali', 'comitato_regionale_id' => $this->crA->id, 'ruoli_destinatari' => ['admin']], [$this->crA->id]);
        $this->notizia(['titolo' => 'A bozza', 'comitato_regionale_id' => $this->crA->id, 'pubblicata_at' => null], [$this->crA->id]);
        $this->notizia(['titolo' => 'A archiviata', 'comitato_regionale_id' => $this->crA->id, 'archiviata_at' => now()], [$this->crA->id]);

        $this->assertSame(['A solo regionali', 'Nazionale'], $this->letteDa($this->adminA));
        $this->assertSame(['Nazionale'], $this->letteDa($this->localeA));
        $this->assertSame(['Nazionale', 'Solo B'], $this->letteDa($this->adminB));
        $this->assertSame([], Notizia::visibiliA($this->operatoreA)->pluck('titolo')->all());

        // Nell'elenco: l'admin A vede anche bozza e archiviata della sua regione; l'admin locale non vede la bozza.
        $this->assertSame(['A archiviata', 'A bozza', 'A solo regionali', 'Nazionale'], Notizia::visibiliA($this->adminA)->orderBy('titolo')->pluck('titolo')->all());
        // L'admin locale vede anche l'archiviata destinata a lui, non la bozza.
        $this->assertSame(['A archiviata', 'Nazionale'], Notizia::visibiliA($this->localeA)->orderBy('titolo')->pluck('titolo')->all());
    }

    public function test_chi_scrive_e_chi_modifica(): void
    {
        $nazionale = $this->notizia(['tutte_le_regioni' => true]);
        $diA       = $this->notizia(['comitato_regionale_id' => $this->crA->id], [$this->crA->id]);

        $this->assertTrue(Notizia::puoScrivere($this->adminA));
        $this->assertFalse(Notizia::puoScrivere($this->localeA));
        $this->assertFalse(Notizia::puoScrivere($this->operatoreA));
        $this->assertTrue($diA->puoModificare($this->adminA));
        $this->assertFalse($diA->puoModificare($this->adminB));
        $this->assertFalse($nazionale->puoModificare($this->adminA));
        $this->assertTrue($nazionale->puoModificare($this->superadmin));

        $this->come($this->localeA)->get(NotiziaResource::getUrl('create'))->assertForbidden();
        $this->come($this->localeA)->get(NotiziaResource::getUrl('edit', ['record' => $nazionale]))->assertForbidden();
        $this->come($this->localeA)->get(NotiziaResource::getUrl('view', ['record' => $nazionale]))->assertOk();
        $this->come($this->operatoreA)->get(NotiziaResource::getUrl())->assertForbidden();
    }

    public function test_admin_regionale_crea_una_notizia_solo_per_la_sua_regione(): void
    {
        $this->come($this->adminA);

        Livewire::test(CreateNotizia::class)
            ->fillForm([
                'titolo'            => 'Manutenzione',
                'corpo'             => '<p>Testo <a href="https://example.org">link</a></p>',
                'ruoli_destinatari' => ['admin_locale'],
                'pubblica'          => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $n = Notizia::firstOrFail();
        $this->assertSame($this->crA->id, $n->comitato_regionale_id);
        $this->assertFalse($n->tutte_le_regioni);
        $this->assertSame([$this->crA->id], $n->regioni->pluck('id')->all());
        $this->assertSame($this->adminA->id, $n->autore_id);
        $this->assertNotNull($n->pubblicata_at);
        $this->assertSame(['Manutenzione'], $this->letteDa($this->localeA));
        $this->assertSame([], $this->letteDa($this->adminA));
    }

    public function test_superadmin_sceglie_le_regioni_e_la_bozza_resta_nascosta(): void
    {
        $this->come($this->superadmin);

        Livewire::test(CreateNotizia::class)
            ->fillForm([
                'titolo'            => 'Per B',
                'corpo'             => '<p>x</p>',
                'ruoli_destinatari' => ['admin', 'admin_locale'],
                'tutte_le_regioni'  => false,
                'regioni'           => [$this->crB->id],
                'pubblica'          => false,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $n = Notizia::firstOrFail();
        $this->assertNull($n->comitato_regionale_id);
        $this->assertNull($n->pubblicata_at);
        $this->assertSame([], $this->letteDa($this->adminB));

        // Pubblicata dalla modifica: la data resta quella della prima pubblicazione.
        Livewire::test(EditNotizia::class, ['record' => $n->getRouteKey()])
            ->fillForm(['pubblica' => true])
            ->call('save')
            ->assertHasNoFormErrors();
        $prima = $n->fresh()->pubblicata_at;
        $this->assertSame(['Per B'], $this->letteDa($this->adminB));
        $this->assertSame([], $this->letteDa($this->adminA));

        $this->travel(1)->days();
        Livewire::test(EditNotizia::class, ['record' => $n->getRouteKey()])
            ->fillForm(['titolo' => 'Per B, corretta'])
            ->call('save');
        $this->assertTrue($prima->equalTo($n->fresh()->pubblicata_at));
    }

    public function test_fissate_in_fondo_limite_per_ruolo_e_solo_superadmin(): void
    {
        $this->notizia(['titolo' => 'Fissata vecchia', 'tutte_le_regioni' => true, 'fissata' => true, 'ruoli_destinatari' => ['admin_locale'], 'pubblicata_at' => now()->subYear()]);
        foreach (range(1, 6) as $i) {
            $this->notizia(['titolo' => "Nuova {$i}", 'tutte_le_regioni' => true, 'pubblicata_at' => now()->subMinutes(10 - $i)]);
        }

        // Le 5 ultime non fissate in alto, la fissata in fondo anche se più vecchia di tutte.
        $this->come($this->localeA);
        $widget = Livewire::test(\App\Filament\Widgets\UltimeNotizie::class)->instance();
        $this->assertSame(['Nuova 6', 'Nuova 5', 'Nuova 4', 'Nuova 3', 'Nuova 2'], $widget->notizie()->pluck('titolo')->all());
        $this->assertSame(['Fissata vecchia'], $widget->fissate()->pluck('titolo')->all());

        // Seconda fissata per gli admin locali: ammessa; terza: bloccata con il messaggio sul campo.
        $this->come($this->superadmin);
        $crea = fn (string $titolo) => Livewire::test(CreateNotizia::class)
            ->fillForm(['titolo' => $titolo, 'corpo' => '<p>x</p>', 'ruoli_destinatari' => ['admin_locale'], 'pubblica' => true, 'fissata' => true])
            ->call('create');
        $crea('Seconda')->assertHasNoFormErrors();
        $crea('Terza')->assertHasFormErrors(['fissata']);
        $this->assertFalse(Notizia::where('titolo', 'Terza')->exists());
        $this->assertSame(['amministratori locali'], Notizia::ruoliSenzaPostiFissi(['admin', 'admin_locale']));

        // Archiviare libera il posto.
        Livewire::test(\App\Filament\Resources\NotiziaResource\Pages\ViewNotizia::class, ['record' => Notizia::where('titolo', 'Seconda')->value('id')])
            ->callAction('archivia');
        $this->assertFalse(Notizia::where('titolo', 'Seconda')->value('fissata'));
        $this->assertSame([], Notizia::ruoliSenzaPostiFissi(['admin_locale']));

        // L'amministratore regionale non vede l'opzione e non può fissare.
        $this->come($this->adminA);
        Livewire::test(CreateNotizia::class)->assertFormFieldHidden('fissata');
        $this->assertFalse(Notizia::puoFissare($this->adminA));
    }

    public function test_seeder_dei_post_guida_crea_solo_la_prima_volta(): void
    {
        $this->seed(\Database\Seeders\NotizieGuidaSeeder::class);
        Notizia::where('titolo', "Guida rapida per l'amministratore regionale")->update(['corpo' => '<p>Rivista dal pannello</p>']);
        $this->artisan('db:seed', ['--class' => \Database\Seeders\NotizieGuidaSeeder::class])
            ->expectsConfirmation("La notizia «Guida rapida per l'amministratore regionale» esiste già: sovrascrivo il testo con quello del seeder?", 'no')
            ->expectsConfirmation("La notizia «Guida rapida per l'amministratore locale» esiste già: sovrascrivo il testo con quello del seeder?", 'no')
            ->assertSuccessful();

        $this->assertSame(2, Notizia::count());
        $this->assertSame('<p>Rivista dal pannello</p>', Notizia::where('titolo', "Guida rapida per l'amministratore regionale")->value('corpo'));
        $this->assertSame(2, Notizia::where('fissata', true)->count());
        $this->assertSame(["Guida rapida per l'amministratore regionale"], Notizia::perLettore($this->adminB)->pluck('titolo')->all());
        $this->assertSame(["Guida rapida per l'amministratore locale"], Notizia::perLettore($this->localeA)->pluck('titolo')->all());
        $this->assertStringContainsString('href="/admin/guida/pannello?p=01-primi-passi/05-da-dove-cominciare-admin-locale"',
            Notizia::where('titolo', "Guida rapida per l'amministratore locale")->value('corpo'));
        $this->assertSame($this->superadmin->id, Notizia::value('autore_id'));
    }

    public function test_seeder_dei_post_guida_sovrascrive_il_testo_solo_su_conferma(): void
    {
        $regionale = "Guida rapida per l'amministratore regionale";
        $locale    = "Guida rapida per l'amministratore locale";
        $this->seed(\Database\Seeders\NotizieGuidaSeeder::class);
        Notizia::query()->update(['corpo' => '<p>Rivista dal pannello</p>', 'fissata' => false]);

        $this->artisan('db:seed', ['--class' => \Database\Seeders\NotizieGuidaSeeder::class])
            ->expectsConfirmation("La notizia «{$regionale}» esiste già: sovrascrivo il testo con quello del seeder?", 'yes')
            ->expectsConfirmation("La notizia «{$locale}» esiste già: sovrascrivo il testo con quello del seeder?", 'no')
            ->assertSuccessful();

        $this->assertSame(2, Notizia::count());
        $this->assertStringContainsString('Nuovi amministratori', Notizia::where('titolo', $regionale)->value('corpo'));
        $this->assertSame('<p>Rivista dal pannello</p>', Notizia::where('titolo', $locale)->value('corpo'));
        $this->assertSame(0, Notizia::where('fissata', true)->count());
    }

    public function test_estratto_separa_paragrafi_e_voci_di_elenco(): void
    {
        $this->assertSame(
            'Prima di tutto: volontari; poi estensioni. Fine & saluti.',
            \App\Filament\Widgets\UltimeNotizie::estratto('<p>Prima di tutto:</p><ul><li>volontari;</li><li>poi estensioni.</li></ul><p>Fine &amp; saluti.</p>')
        );
    }

    public function test_il_testo_viene_ripulito_e_la_dashboard_mostra_le_ultime_5(): void
    {
        $n = $this->notizia(['tutte_le_regioni' => true, 'titolo' => 'Con script', 'corpo' => '<p>Ciao</p><script>alert(1)</script><a href="javascript:alert(2)">x</a>']);

        $pagina = $this->come($this->adminA)->get(NotiziaResource::getUrl('view', ['record' => $n]));
        $pagina->assertOk()->assertSee('Ciao')->assertDontSee('alert(1)', false)->assertDontSee('javascript:', false);

        foreach (range(1, 6) as $i) {
            $this->notizia(['tutte_le_regioni' => true, 'titolo' => "Notizia {$i}", 'pubblicata_at' => now()->addMinutes($i)]);
        }
        $dashboard = $this->come($this->adminA)->get('/admin');
        $dashboard->assertOk()->assertSee('Ultime notizie')->assertSee('Notizia 6')->assertSee('Notizia 2')->assertDontSee('Notizia 1<', false)->assertDontSee('Con script');

        $this->come($this->operatoreA)->get('/admin')->assertOk()->assertDontSee('Ultime notizie');
    }
}
