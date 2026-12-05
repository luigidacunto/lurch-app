<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NotiziaResource\Pages;
use App\Models\ComitatoRegionale;
use App\Models\Notizia;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class NotiziaResource extends Resource
{
    use \App\Filament\Concerns\RispettaPermessiDellaRisorsa;

    protected static ?string $model = Notizia::class;

    protected static ?string $slug = 'notizie';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-newspaper';

    protected static ?string $navigationLabel = 'Notizie';

    // Subito sotto la Dashboard (-2), fuori dai gruppi.
    protected static ?int $navigationSort = -1;

    protected static ?string $modelLabel = 'notizia';

    protected static ?string $pluralModelLabel = 'notizie';

    protected static ?string $recordTitleAttribute = 'titolo';

    public static function canViewAny(): bool
    {
        return Notizia::puoLeggere(auth()->user());
    }

    public static function canView(Model $record): bool
    {
        $user = auth()->user();

        return $user !== null && Notizia::visibiliA($user)->whereKey($record->getKey())->exists();
    }

    public static function canCreate(): bool
    {
        return Notizia::puoScrivere(auth()->user());
    }

    public static function canEdit(Model $record): bool
    {
        return $record->puoModificare(auth()->user());
    }

    // Le notizie non si cancellano: si archiviano.
    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        return parent::getEloquentQuery()
            ->with(['autore', 'comitatoRegionale', 'regioni'])
            ->when($user, fn (Builder $q) => $q->visibiliA($user), fn (Builder $q) => $q->whereRaw('1 = 0'));
    }

    public static function form(Schema $form): Schema
    {
        $user = auth()->user();

        return $form->columns(1)->schema([
            Section::make()->schema([
                Forms\Components\TextInput::make('titolo')
                    ->label('Titolo')
                    ->required()
                    ->maxLength(255),

                Forms\Components\RichEditor::make('corpo')
                    ->label('Testo')
                    ->required()
                    ->columnSpanFull()
                    ->toolbarButtons([
                        'bold', 'italic',
                        'bulletList', 'orderedList',
                        'link',
                        'undo', 'redo',
                    ]),

                Forms\Components\CheckboxList::make('ruoli_destinatari')
                    ->label('Destinatari')
                    ->options(Notizia::RUOLI_DESTINATARI)
                    ->default(array_keys(Notizia::RUOLI_DESTINATARI))
                    ->required()
                    ->columnSpanFull(),

                // Regioni a scelta solo per le notizie nazionali del superadmin; quelle di un
                // amministratore regionale restano legate alla sua regione.
                Forms\Components\Toggle::make('tutte_le_regioni')
                    ->label('Tutte le regioni')
                    ->default(true)
                    ->live()
                    ->visible(fn (?Notizia $record) => $user?->isSuperadmin() && $record?->comitato_regionale_id === null)
                    ->columnSpanFull(),

                Forms\Components\Select::make('regioni')
                    ->label('Regioni')
                    ->relationship('regioni', 'nome')
                    ->multiple()
                    ->preload()
                    ->required(fn (Get $get) => ! $get('tutte_le_regioni'))
                    ->visible(fn (Get $get, ?Notizia $record) => $user?->isSuperadmin()
                        && $record?->comitato_regionale_id === null
                        && ! $get('tutte_le_regioni'))
                    ->columnSpanFull(),

                Forms\Components\Placeholder::make('regione_propria')
                    ->label('Regione')
                    ->content(fn (?Notizia $record) => ComitatoRegionale::find(
                        $record?->comitato_regionale_id ?? $user?->comitato_regionale_id
                    )?->nome ?? '—')
                    ->helperText('Le notizie di un amministratore regionale vanno solo alla sua regione.')
                    ->visible(fn (?Notizia $record) => $user?->isAdmin() || $record?->comitato_regionale_id !== null)
                    ->columnSpanFull(),

                Forms\Components\Toggle::make('pubblica')
                    ->label('Pubblicata')
                    ->helperText('Spenta, la notizia resta in bozza: la vede solo chi può modificarla.')
                    ->default(false)
                    ->columnSpanFull(),

                Forms\Components\Toggle::make('fissata')
                    ->label('Fissata')
                    ->helperText('Resta in fondo alla Dashboard, sotto «In evidenza», anche quando arrivano notizie nuove. Al massimo '
                        . Notizia::MAX_FISSATE_PER_RUOLO . ' per ciascun ruolo destinatario.')
                    ->default(false)
                    ->visible(fn () => Notizia::puoFissare($user))
                    ->rules([
                        fn (Get $get, ?Notizia $record): \Closure => function (string $attribute, $value, \Closure $fail) use ($get, $record) {
                            if (! $value || ! $get('pubblica')) {
                                return;
                            }
                            $pieni = Notizia::ruoliSenzaPostiFissi((array) $get('ruoli_destinatari'), $record?->getKey());
                            if ($pieni !== []) {
                                $fail('Ci sono già ' . Notizia::MAX_FISSATE_PER_RUOLO . ' notizie fissate per gli '
                                    . implode(' e gli ', $pieni) . ': togli la spunta a una di quelle prima di fissarne un\'altra.');
                            }
                        },
                    ])
                    ->columnSpanFull(),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->schema([
                TextEntry::make('meta')
                    ->hiddenLabel()
                    ->state(fn (Notizia $record) => static::riga($record))
                    ->color('gray'),
                TextEntry::make('corpo')
                    ->hiddenLabel()
                    ->html()
                    ->prose(),
            ]),
        ]);
    }

    /** «04/12/2026 · Nome autore · destinatari», sotto il titolo della notizia. */
    public static function riga(Notizia $record): string
    {
        $parti = [
            $record->pubblicata_at?->format('d/m/Y') ?? 'Bozza',
            $record->autore?->name ?? 'Autore non più presente',
            static::destinatari($record),
        ];
        if ($record->fissata) {
            $parti[] = 'fissata in evidenza';
        }
        if ($record->archiviata_at) {
            $parti[] = 'archiviata il ' . $record->archiviata_at->format('d/m/Y');
        }

        return implode(' · ', $parti);
    }

    public static function destinatari(Notizia $record): string
    {
        $ruoli = collect($record->ruoli_destinatari ?? [])
            ->map(fn ($r) => mb_strtolower(Notizia::RUOLI_DESTINATARI[$r] ?? $r))
            ->implode(' e ');
        $regioni = $record->tutte_le_regioni
            ? 'tutte le regioni'
            : ($record->regioni->pluck('codice')->implode(', ') ?: '—');

        return $ruoli . ' — ' . $regioni;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->headerActions([
                \Filament\Actions\CreateAction::make()
                    ->label('Nuova notizia')
                    ->color('success'),
            ])
            ->recordUrl(fn (Notizia $record) => static::getUrl('view', ['record' => $record]))
            ->columns([
                Tables\Columns\TextColumn::make('titolo')
                    ->label('Titolo')
                    ->weight('bold')
                    ->icon(fn (Notizia $record) => $record->fissata ? 'heroicon-s-bookmark' : null)
                    ->iconColor('info')
                    ->searchable()
                    ->wrap(),

                Tables\Columns\TextColumn::make('pubblicata_at')
                    ->label('Pubblicata il')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->sortable(),

                Tables\Columns\TextColumn::make('autore.name')
                    ->label('Autore')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('destinatari')
                    ->label('Destinatari')
                    ->state(fn (Notizia $record) => static::destinatari($record))
                    ->wrap(),

                Tables\Columns\TextColumn::make('stato')
                    ->label('Stato')
                    ->state(fn (Notizia $record) => $record->stato())
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'Pubblicata' => 'success',
                        'Bozza'      => 'warning',
                        default      => 'gray',
                    }),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('archiviata')
                    ->label('Archiviate')
                    ->placeholder('Tutte')
                    ->trueLabel('Solo archiviate')
                    ->falseLabel('Solo non archiviate')
                    ->default(false)
                    ->queries(
                        true: fn (Builder $q) => $q->whereNotNull('archiviata_at'),
                        false: fn (Builder $q) => $q->whereNull('archiviata_at'),
                    ),
                Tables\Filters\TernaryFilter::make('fissata')
                    ->label('Fissate')
                    ->placeholder('Tutte')
                    ->trueLabel('Solo fissate')
                    ->falseLabel('Solo non fissate'),
            ])
            ->actions([
                EditAction::make()
                    ->iconButton()
                    ->tooltip('Modifica')
                    ->visible(fn (Notizia $record) => static::canEdit($record)),
                ActionGroup::make([
                    static::archiviaAction(),
                    static::ripristinaAction(),
                ])
                    ->label('Altre azioni')
                    ->icon('heroicon-o-ellipsis-vertical')
                    ->color('danger')
                    ->iconButton()
                    ->visible(fn (Notizia $record) => static::canEdit($record)),
            ], position: Tables\Enums\RecordActionsPosition::BeforeColumns)
            ->defaultSort('pubblicata_at', 'desc')
            ->emptyStateHeading('Nessuna notizia')
            ->emptyStateDescription('Crea una notizia per iniziare.');
    }

    public static function archiviaAction(): Action
    {
        return Action::make('archivia')
            ->label('Archivia')
            ->icon('heroicon-o-archive-box')
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription('La notizia esce dalla dashboard e resta consultabile tra le archiviate. Si può ripristinare. Se era fissata, il suo posto in evidenza si libera.')
            ->visible(fn (Notizia $record) => $record->archiviata_at === null && static::canEdit($record))
            ->action(function (Notizia $record) {
                // Archiviata = fuori dalla dashboard: libera anche il posto fisso, così il
                // ripristino non supera mai il limite delle fissate.
                $record->update(['archiviata_at' => now(), 'fissata' => false]);
                Notification::make()->title('Notizia archiviata')->success()->send();
            });
    }

    public static function ripristinaAction(): Action
    {
        return Action::make('ripristina')
            ->label('Ripristina')
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('success')
            ->visible(fn (Notizia $record) => $record->archiviata_at !== null && static::canEdit($record))
            ->action(function (Notizia $record) {
                $record->update(['archiviata_at' => null]);
                Notification::make()->title('Notizia ripristinata')->success()->send();
            });
    }

    /**
     * Destinatari e stato prima del salvataggio: l'amministratore regionale scrive solo alla propria
     * regione; `pubblica` (campo del modulo) diventa `pubblicata_at`, che resta la data della prima
     * pubblicazione.
     */
    public static function preparaDati(array $data, ?Notizia $record = null): array
    {
        $user = auth()->user();

        if ($user->isAdmin()) {
            $data['comitato_regionale_id'] = $user->comitato_regionale_id;
            $data['tutte_le_regioni']      = false;
        }

        $data['pubblicata_at'] = ! empty($data['pubblica'])
            ? ($record?->pubblicata_at ?? now())
            : null;
        unset($data['pubblica']);

        if (! Notizia::puoFissare($user)) {
            unset($data['fissata']);
        }

        return $data;
    }

    /** Dopo il salvataggio: regioni destinatarie coerenti con chi scrive. */
    public static function allineaRegioni(Notizia $record): void
    {
        if ($record->comitato_regionale_id !== null) {
            $record->regioni()->sync([$record->comitato_regionale_id]);
        } elseif ($record->tutte_le_regioni) {
            $record->regioni()->detach();
        }
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListNotizie::route('/'),
            'create' => Pages\CreateNotizia::route('/create'),
            'view'   => Pages\ViewNotizia::route('/{record}'),
            'edit'   => Pages\EditNotizia::route('/{record}/edit'),
        ];
    }
}
