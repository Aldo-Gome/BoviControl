<?php

namespace App\Enums;

use App\Models\Bitacora;
use Illuminate\Database\Eloquent\Builder;

enum TipoBitacora: string
{
    case Alimentacion = 'alimentacion';
    case Sanidad = 'sanidad';

    public function cabecera(): string
    {
        return 'bitacoras_'.$this->value;
    }

    public function detalles(): string
    {
        return 'detalles_'.$this->value;
    }

    public function referencia(): string
    {
        return 'bitacora_'.$this->value.'_id';
    }

    public function consulta(): Builder
    {
        return (new Bitacora)->setTable($this->cabecera())->newQuery();
    }

    public function titulo(): string
    {
        return $this === self::Alimentacion ? 'Alimentación' : 'Sanidad';
    }
}
