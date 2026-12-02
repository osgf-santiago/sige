<?php

namespace App\Filament\Resources\TicketResource\RelationManagers;

use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Filament\Actions\CreateAction;
use Filament\Actions\ViewAction;

class HistoriesRelationManager extends RelationManager
{
    protected static string $relationship = 'histories';

    protected static ?string $title = 'Historial y Seguimiento';

    protected static function canSeeInternalNotes(): bool
    {
        return Auth::user()?->hasRole(['Tecnico', 'super_admin']) ?? false;
    }

    public function form(Schema $schema): Schema
    {
        $canSeeInternal = static::canSeeInternalNotes();

        $tipos = [
            'comentario' => 'Comentario Público',
            'cambio_estatus' => 'Cambio de Estado',
        ];

        if ($canSeeInternal) {
            $tipos['nota_interna'] = 'Nota Interna (Técnicos)';
        }

        return $schema
            ->schema([
                Forms\Components\Hidden::make('user_id')
                    ->default(fn () => Auth::id()),

                Forms\Components\Select::make('tipo')
                    ->label('Tipo de Entrada')
                    ->options($tipos)
                    ->default('comentario')
                    ->required(),

                Forms\Components\Textarea::make('comentario')
                    ->label('Detalle / Observaciones')
                    ->required()
                    ->columnSpanFull(),

                Forms\Components\FileUpload::make('ruta_adjuntos')
                    ->label('Adjuntar Evidencia')
                    ->directory('ticket_historiales')
                    ->visibility('private')
                    ->maxSize(10240)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                if (! static::canSeeInternalNotes()) {
                    $query->where('tipo', '!=', 'nota_interna');
                }

                return $query;
            })
            ->recordTitleAttribute('comentario')
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Usuario')
                    ->default('Sistema')
                    ->searchable(),

                Tables\Columns\TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'comentario' => 'Comentario',
                        'nota_interna' => 'Nota Interna',
                        'cambio_estatus' => 'Cambio de Estado',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'comentario' => 'info',
                        'nota_interna' => 'warning',
                        'cambio_estatus' => 'gray',
                        default => 'secondary',
                    }),

                Tables\Columns\TextColumn::make('comentario')
                    ->label('Detalle')
                    ->limit(60)
                    ->wrap(),

                Tables\Columns\IconColumn::make('ruta_adjuntos')
                    ->label('Adjunto')
                    ->boolean()
                    ->trueIcon('heroicon-o-paper-clip')
                    ->falseIcon(''),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                CreateAction::make()
                    ->label('Agregar Entrada'),
            ])
            ->actions([
                ViewAction::make(),
            ]);
    }
}