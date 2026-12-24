<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ContratistaResource\Pages;
use App\Models\Contratista;
use App\Models\Proyecto;
use App\Models\Rol;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ContratistaResource extends Resource
{
    protected static ?string $model = Contratista::class;

    protected static ?string $navigationGroup = 'Personas';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?string $navigationLabel = 'Contratistas';

    protected static ?string $modelLabel = 'contratista';

    protected static ?string $pluralModelLabel = 'contratistas';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->label('Usuario para iniciar sesión')
                    ->options(fn() => User::whereHas('rol', fn($q) => $q->where('codigo', 'CONT'))->pluck('name', 'id'))
                    ->searchable()
                    ->visibleOn('edit'),

                Forms\Components\TextInput::make('nombre')
                    ->required()
                    ->maxLength(255),

                Forms\Components\TextInput::make('especialidad')
                    ->maxLength(255),

                Forms\Components\TextInput::make('telefono')
                    ->tel()
                    ->maxLength(255),

                Forms\Components\TextInput::make('email')
                    ->email()
                    ->maxLength(255)
                    ->required(fn(Get $get, string $operation): bool => $operation === 'create' && (bool) $get('crear_acceso'))
                    ->rules(fn(Get $get, string $operation): array => ($operation === 'create' && $get('crear_acceso')) ? ['unique:users,email'] : [])
                    ->helperText(fn(string $operation): ?string => $operation === 'create'
                        ? 'Si creas el acceso, este será el correo para iniciar sesión.'
                        : null),

                Forms\Components\Toggle::make('activo')
                    ->default(true),

                Forms\Components\Section::make('Acceso al sistema')
                    ->description('Crea el usuario con el que el contratista iniciará sesión.')
                    ->visibleOn('create')
                    ->schema([
                        Forms\Components\Toggle::make('crear_acceso')
                            ->label('Crear usuario para iniciar sesión')
                            ->default(true)
                            ->live(),

                        Forms\Components\Group::make(static::camposAcceso())
                            ->visible(fn(Get $get): bool => (bool) $get('crear_acceso')),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nombre')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('especialidad')
                    ->searchable(),

                Tables\Columns\TextColumn::make('telefono'),

                Tables\Columns\TextColumn::make('email')
                    ->searchable(),

                Tables\Columns\IconColumn::make('user_id')
                    ->label('Acceso')
                    ->boolean()
                    ->getStateUsing(fn($record) => filled($record->user_id)),

                Tables\Columns\IconColumn::make('activo')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('activo'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    /** Campos comunes para crear el acceso (contraseña inicial y proyectos). */
    public static function camposAcceso(): array
    {
        return [
            Forms\Components\TextInput::make('password')
                ->label('Contraseña inicial')
                ->password()
                ->revealable()
                ->required()
                ->minLength(8),

            Forms\Components\Select::make('proyectos')
                ->label('Proyectos asignados')
                ->multiple()
                ->preload()
                ->required()
                ->options(fn() => static::opcionesProyectos()),
        ];
    }

    /** Proyectos que el usuario actual puede asignar (todos si es MASTER/SUPER). */
    public static function opcionesProyectos(): array
    {
        $ids = auth()->user()?->proyectoIdsAccesibles();

        return Proyecto::query()
            ->when($ids !== null, fn($q) => $q->whereIn('id', $ids))
            ->orderBy('nombre')
            ->pluck('nombre', 'id')
            ->all();
    }

    /** Crea el usuario CONT y lo asigna a los proyectos permitidos. */
    public static function crearUsuarioContratista(string $nombre, string $email, string $password, array $proyectos): User
    {
        $permitidos = auth()->user()?->proyectoIdsAccesibles();

        if ($permitidos !== null) {
            $proyectos = array_values(array_intersect($proyectos, collect($permitidos)->all()));
        }

        $user = User::create([
            'name' => $nombre,
            'email' => $email,
            'password' => $password,
            'rol_id' => Rol::where('codigo', 'CONT')->firstOrFail()->id,
            'activo' => true,
        ]);

        $user->proyectosAsignados()->sync($proyectos);

        return $user;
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
            'index' => Pages\ListContratistas::route('/'),
            'create' => Pages\CreateContratista::route('/create'),
            'edit' => Pages\EditContratista::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('create', Contratista::class) ?? false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->can('update', $record) ?? false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->can('delete', $record) ?? false;
    }
}
