<?php

namespace Tests\Feature;

use App\Filament\Resources\UserResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Admin regionale: gestisce gli operatori della propria regione; vede gli amministratori della
 * regione e può solo disattivarli (creazione e modifica degli amministratori: solo superadmin).
 */
class UtentiAdminRegionaleTest extends TestCase
{
    use RefreshDatabase;

    private function regione(string $codice): int
    {
        return DB::table('comitati_regionali')->insertGetId([
            'nome' => "CR {$codice}", 'codice' => $codice, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function utente(string $ruolo, ?int $regione): User
    {
        return User::create([
            'name' => $ruolo, 'email' => $ruolo . uniqid() . '@example.invalid', 'password' => 'x',
            'ruolo' => $ruolo, 'attivo' => true, 'comitato_regionale_id' => $regione,
        ]);
    }

    public function test_admin_regionale_gestisce_gli_operatori_e_disattiva_soltanto_gli_amministratori(): void
    {
        $a = $this->regione('RA');
        $b = $this->regione('RB');

        $io        = $this->utente('admin', $a);
        $collega   = $this->utente('admin', $a);
        $locale    = $this->utente('admin_locale', $a);
        $operatore = $this->utente('operatore', $a);
        $altro     = $this->utente('admin', $b);
        $super     = $this->utente('superadmin', null);

        $this->actingAs($io);

        $visibili = UserResource::getEloquentQuery()->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$io->id, $collega->id, $locale->id, $operatore->id], $visibili);

        $this->assertTrue(UserResource::canEdit($operatore));
        $this->assertTrue(UserResource::canDelete($operatore));
        $this->assertTrue(UserResource::canResetSessioni($operatore));
        $this->assertFalse(UserResource::canDisattivare($operatore));

        foreach ([$collega, $locale] as $u) {
            $this->assertFalse(UserResource::canEdit($u));
            $this->assertFalse(UserResource::canDelete($u));
            $this->assertTrue(UserResource::canDisattivare($u));
        }

        foreach ([$io, $altro, $super] as $u) {
            $this->assertFalse(UserResource::canEdit($u));
            $this->assertFalse(UserResource::canDelete($u));
            $this->assertFalse(UserResource::canResetSessioni($u));
            $this->assertFalse(UserResource::canDisattivare($u));
        }

        // Nuove utenze: solo operatori.
        $this->get('/admin/utenti/create')->assertOk()->assertDontSee('Admin Regionale')->assertDontSee('Admin Locale');
        $this->get("/admin/utenti/{$collega->id}/edit")->assertForbidden();

        // Disattivazione dalla riga: l'accesso si chiude, la riattivazione resta al superadmin.
        \Livewire\Livewire::test(\App\Filament\Resources\UserResource\Pages\ListUsers::class)
            ->callTableAction('disattiva', $locale);
        $this->assertFalse($locale->fresh()->attivo);
        $this->assertFalse(UserResource::canDisattivare($locale->fresh()));
    }

    public function test_admin_locale_resta_limitato_agli_operatori_senza_eliminazione(): void
    {
        $a = $this->regione('RA');
        $locale = DB::table('comitati_locali')->insertGetId([
            'nome' => 'CL', 'comitato_regionale_id' => $a, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $io = $this->utente('admin_locale', $a);
        $io->update(['comitato_locale_id' => $locale]);
        $operatore = $this->utente('operatore', $a);
        $operatore->update(['comitato_locale_id' => $locale]);
        $admin = $this->utente('admin', $a);

        $this->actingAs($io);

        $this->assertTrue(UserResource::canResetSessioni($operatore));
        $this->assertFalse(UserResource::canDelete($operatore));
        $this->assertFalse(UserResource::canResetSessioni($admin));
    }
}
