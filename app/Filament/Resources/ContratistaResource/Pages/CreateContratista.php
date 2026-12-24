<?php

namespace App\Filament\Resources\ContratistaResource\Pages;

use App\Filament\Resources\ContratistaResource;
use App\Models\Contratista;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateContratista extends CreateRecord
{
    protected static string $resource = ContratistaResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $crearAcceso = (bool) ($data['crear_acceso'] ?? false);
        $password = $data['password'] ?? null;
        $proyectos = $data['proyectos'] ?? [];

        unset($data['crear_acceso'], $data['password'], $data['proyectos']);

        return DB::transaction(function () use ($data, $crearAcceso, $password, $proyectos) {
            if ($crearAcceso) {
                $user = ContratistaResource::crearUsuarioContratista(
                    $data['nombre'],
                    $data['email'],
                    $password,
                    $proyectos,
                );

                $data['user_id'] = $user->id;
            }

            return Contratista::create($data);
        });
    }
}
