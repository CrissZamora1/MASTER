<?php

namespace App\Filament\Resources\ContratistaResource\Pages;

use App\Filament\Resources\ContratistaResource;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;

class EditContratista extends EditRecord
{
    protected static string $resource = ContratistaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('crear_acceso')
                ->label('Crear acceso')
                ->icon('heroicon-o-key')
                ->color('success')
                ->visible(fn() => ! $this->getRecord()->user_id)
                ->modalHeading('Crear usuario para este contratista')
                ->fillForm(fn(): array => ['email' => $this->getRecord()->email])
                ->form([
                    Forms\Components\TextInput::make('email')
                        ->label('Correo para iniciar sesión')
                        ->email()
                        ->required()
                        ->maxLength(255)
                        ->unique('users', 'email'),
                    ...ContratistaResource::camposAcceso(),
                ])
                ->action(function (array $data) {
                    $record = $this->getRecord();

                    DB::transaction(function () use ($record, $data) {
                        $user = ContratistaResource::crearUsuarioContratista(
                            $record->nombre,
                            $data['email'],
                            $data['password'],
                            $data['proyectos'],
                        );

                        $record->update(['user_id' => $user->id]);
                    });

                    Notification::make()->success()->title('Acceso creado')->send();

                    $this->refreshFormData(['user_id']);
                }),

            Actions\DeleteAction::make(),
        ];
    }
}
