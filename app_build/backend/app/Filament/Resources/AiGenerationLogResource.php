<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AiGenerationLogResource\Pages;
use App\Models\AiGenerationLog;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AiGenerationLogResource extends Resource
{
    protected static ?string $model = AiGenerationLog::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cpu-chip';
    
    protected static string|\UnitEnum|null $navigationGroup = 'System Monitoring';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Execution Context')
                    ->schema([
                        Select::make('trip_id')
                            ->relationship('trip', 'name')
                            ->disabled(),
                        Select::make('created_by_user_id')
                            ->relationship('creator', 'name')
                            ->label('Triggered By')
                            ->disabled(),
                        TextInput::make('feature')
                            ->disabled(),
                        TextInput::make('model')
                            ->disabled(),
                        TextInput::make('status')
                            ->disabled(),
                        TextInput::make('token_count')
                            ->numeric()
                            ->disabled(),
                    ])->columns(2),

                Section::make('AI Response')
                    ->schema([
                        Textarea::make('response_payload')
                            ->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT) : $state)
                            ->disabled()
                            ->rows(10)
                            ->columnSpanFull(),
                        Textarea::make('error_message')
                            ->label('Error (if any)')
                            ->disabled()
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('creator.name')
                    ->label('User')
                    ->searchable(),
                Tables\Columns\TextColumn::make('trip.name')
                    ->label('Trip')
                    ->searchable(),
                Tables\Columns\TextColumn::make('feature')
                    ->badge()
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'success' => 'success',
                        'fail' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('token_count')
                    ->numeric()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'success' => 'Success',
                        'fail' => 'Fail',
                    ]),
            ])
            ->actions([
                ViewAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAiGenerationLogs::route('/'),
        ];
    }
}
