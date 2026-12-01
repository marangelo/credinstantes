<?php

namespace App\Models;
use Auth;
use Illuminate\Database\Eloquent\Model;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PagosFechas extends Model {
    public $timestamps = false;
    protected $table = "view_fecha_pagos";    
    public static function getFechasPagos($IdCredito)
    {  
        $Abonos = PagosFechas::where('ID_CREDITO',$IdCredito)->get();
        
        $Array = [];

        foreach ($Abonos as $Key => $abono) {
            //
            $Array[$Key] = [
                'NUM_PAGO' => $abono->NUM_PAGO,
                'FECHA_PAGO' => \Date::parse($abono->FECHA_PAGO)->format('D, M d, Y'),
                'FECHA_ABONO' => (is_null($abono->FECHA_ABONO)) ? 'N/D': \Date::parse($abono->FECHA_ABONO)->format('D, M d, Y'),
                'SALDO_PENDIENTE' => $abono->SALDO_PENDIENTE,
            ];

        }

        return $Array;
    }

    /**
     * Plan de pagos para el PDF: cuotas programadas con su capital, interés,
     * saldo programado y estado (según view_fecha_pagos).
     */
    public static function PlanPago(Credito $Credito)
    {
        $Cuotas   = PagosFechas::where('ID_CREDITO', $Credito->id_creditos)->orderBy('NUM_PAGO')->get();
        $Cuota    = (float) $Credito->cuota;
        $Interes  = (float) $Credito->intereses_por_cuota;
        $Saldo    = (float) $Credito->total;
        $Hoy      = now()->startOfDay();

        $Filas    = [];
        $Pagado   = 0;
        $Pendiente = 0;

        foreach ($Cuotas as $c) {
            $Saldo      = max(0, $Saldo - $Cuota);
            $Falta      = max(0, (float) $c->SALDO_PENDIENTE);
            $Abonado    = max(0, $Cuota - $Falta);
            $Fecha      = \Date::parse($c->FECHA_PAGO);

            if ($Falta <= 0) {
                $Estado = 'PAGADA';
            } elseif ($Fecha->lt($Hoy)) {
                $Estado = 'VENCIDA';
            } elseif ($Abonado > 0) {
                $Estado = 'PARCIAL';
            } else {
                $Estado = 'PENDIENTE';
            }

            $Pagado    += $Abonado;
            $Pendiente += $Falta;

            $Filas[] = [
                'NUM_PAGO' => $c->NUM_PAGO,
                'FECHA'    => $Fecha->format('d/m/Y'),
                'PAGADO_EL'=> is_null($c->FECHA_ABONO) ? '—' : \Date::parse($c->FECHA_ABONO)->format('d/m/Y'),
                'CUOTA'    => $Cuota,
                'CAPITAL'  => $Cuota - $Interes,
                'INTERES'  => $Interes,
                'SALDO'    => $Saldo,
                'ABONADO'  => $Abonado,
                'ESTADO'   => $Estado,
            ];
        }

        return [
            'Filas'     => $Filas,
            'Pagado'    => $Pagado,
            'Pendiente' => $Pendiente,
        ];
    }

    public static function Pagos($IdCredito)
    {  
        $Abonos = PagosFechas::where('ID_CREDITO',$IdCredito)->get();
        
        $Array = [];

        foreach ($Abonos as $Key => $abono) {
            //
            $Array[$Key] = [
                'NUM_PAGO' => $abono->NUM_PAGO,
                'FECHA_PAGO' => \Date::parse($abono->FECHA_PAGO)->format('Y-m-d'),
                'PENDIENTE' => ($abono->SALDO_PENDIENTE > 0) ? 1 : 0 ,
            ];

        }

        return $Array;
    }

    public static function getSaldoPendiente($IdCredito)
    {
        $fechaActual = now(); // Obtener la fecha y hora actual

        $sumaSaldoPendiente = PagosFechas::where('ID_CREDITO', $IdCredito)
            ->whereDate('FECHA_PAGO', '<=', $fechaActual)
            ->sum('SALDO_PENDIENTE');


        return $sumaSaldoPendiente;
    }

    public static function getAbonosPendientes($IdCredito)
    {
        $fechaActual = now(); // Obtener la fecha y hora actual

        $AbonosPendientes = PagosFechas::where('ID_CREDITO', $IdCredito)
            ->where('SALDO_PENDIENTE', '>', 0)->get();


        return $AbonosPendientes;
    }
    public static function getMora($Zona, $tipoMora,$D1, $D2)
    {
        // CLIENTES ARCHIVADOS
        $ClientesArchivados = ClientesNA::all()->pluck('id_cliente')->toArray();
        
        $Creditos = Credito::where('activo',1)->where('saldo','>',0)->whereNotIn('id_clientes',$ClientesArchivados);
        $fechaActual = now(); 

        $role   = Auth::User()->id_rol;

        if ($tipoMora == 'atrasada') {
            $Creditos->where('estado_credito', 2);
        } elseif ($tipoMora == 'vencida') {
            $Creditos->where('estado_credito',3);
        }

        $Creditos = $Creditos->get()->pluck('id_creditos');

        $Mora = PagosFechas::whereIn('ID_CREDITO', $Creditos)->whereDate('FECHA_PAGO', '<=', $fechaActual);
        //$Mora = PagosFechas::whereIn('ID_CREDITO', $Creditos)->whereBetween('FECHA_PAGO', [$D1, $D2]);

        // Cobrador / Rotativo: solo una zona que cubra
        if (Usuario::EsCobro($role)) {
            $Zona = Usuario::ZonaCobro($Zona);
        }

        if ($Zona > -1) {
            $Mora->where('ID_ZONA', $Zona);
        }

        return $Mora->sum('SALDO_PENDIENTE');
    }
    public static function getMoraCalcHistory($Zona, $tipoMora,$D1, $D2)
    {
        $Creditos = Credito::where('activo',1)->where('saldo','>',0);
        $fechaActual = now(); 
        
        if ($tipoMora == 'atrasada') {
            $Creditos->where('estado_credito', 2);
        } elseif ($tipoMora == 'vencida') {
            $Creditos->where('estado_credito',3);
        }

        $Creditos = $Creditos->get()->pluck('id_creditos');

        //$Mora = PagosFechas::whereIn('ID_CREDITO', $Creditos)->whereBetween('FECHA_PAGO', [$D1, $D2]);
        $Mora = PagosFechas::whereIn('ID_CREDITO', $Creditos)->whereDate('FECHA_PAGO', '<=', $fechaActual);
        if ($Zona > -1) {
            $Mora->where('ID_ZONA', $Zona);
        }

        return $Mora->sum('SALDO_PENDIENTE');
    }



}
