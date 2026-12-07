<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Exception;
use Illuminate\Http\Request;
use Auth;
use CodersFree\Date\Date;

class ReportsModels extends Model {

    public static function getVisitar(Request $request)
    {
        $Date   = $request->input('Fecha_').' 00:00:00';

        $array_merge = [];

        //$DiaW_   = $request->input('DiaW_');
        $Zona_   = $request->input('Zona_');

        $Day    = date('N', strtotime($Date));

        $Creditos_Activos =  Credito::where('activo', 1)->where('estado_credito', 1);

        if ($Day > 0) {
            $Creditos_Activos->Where('id_diassemana',$Day);
        }
        if ($Zona_ > 0) {
            $Creditos_Activos->Where(function($query) use ($Zona_) {
                $query->whereHas('Clientes', function ($query) use ($Zona_) {
                    $query->where('id_zona', $Zona_);
                });
            });
        }
        $Creditos_ALDIA = $Creditos_Activos->get();
        $array_creditos_aldia = array();
        foreach ($Creditos_ALDIA as $key => $v) {

            if ($v->saldo > 0) {
                if ($v->Clientes->activo > 0) {
                    $array_creditos_aldia[$key] = [
                        "id_pagoabono"           => $v->id_creditos,
                        "Nombre"                 => $v->Clientes->nombre. ' ' . $v->Clientes->apellidos,
                        "direccion_domicilio"    => $v->Clientes->direccion_domicilio,
                        "zona"                   => (isset($v->Clientes->getZona->nombre_zona) && $v->Clientes->getZona->nombre_zona) ? $v->Clientes->getZona->nombre_zona : 'N/D' ,
                        "telefono"               => $v->Clientes->telefono,
                        "cuota"                  => $v->cuota,
                        "saldo"                  => $v->saldo,
                        "pendiente"              => $v->AbonoLogs->isNotEmpty() ? $v->AbonoLogs->first()->SALDO_PENDIENTE : 0,
                        "Estado"                 => strtoupper($v->Estado->nombre_estado)
                    ];
                }
                
            }
        }

        $Creditos_mora_vencidos =  Credito::where('activo', 1)->whereIn('estado_credito', [2,3]);
        if ($Zona_ > 0) {
            $Creditos_mora_vencidos->Where(function($query) use ($Zona_) {
                $query->whereHas('Clientes', function ($query) use ($Zona_) {
                    $query->where('id_zona', $Zona_);
                });
            });
        }
        $Creditos_Anexados = $Creditos_mora_vencidos->get();
        $array_anexados = array();
        foreach ($Creditos_Anexados as $key => $v) {

            if ($v->saldo > 0) {
                if ($v->Clientes->activo > 0) {
                    $array_anexados[$key] = [                    
                        "id_pagoabono"           => $v->id_creditos,
                        "Nombre"                 => $v->Clientes->nombre. ' ' . $v->Clientes->apellidos,
                        "direccion_domicilio"    => $v->Clientes->direccion_domicilio,
                        "zona"                   => (isset($v->Clientes->getZona->nombre_zona) && $v->Clientes->getZona->nombre_zona) ? $v->Clientes->getZona->nombre_zona : 'N/D' ,
                        "telefono"               => $v->Clientes->telefono,
                        "cuota"                  => $v->cuota,
                        "saldo"                  => $v->saldo,
                        "pendiente"              => $v->AbonoLogs->isNotEmpty() ? $v->AbonoLogs->first()->SALDO_PENDIENTE : 0,
                        "Estado"                 => strtoupper($v->Estado->nombre_estado)
                    ];
                }
                
            }
        }

        $array_merge = array_merge($array_creditos_aldia,$array_anexados);
        return $array_merge;
    }
    public static function getAbonos(Request $request)
    {
        $dtIni    = $request->input('dtIni').' 00:00:00';
        $dtEnd    = $request->input('dtEnd').' 23:59:59';
        $IdCln    = $request->input('IdCln');
        $IdUsr    = $request->input('IdUsr');

        $Obj =  Pagos::whereBetween('FECHA_ABONO', [$dtIni, $dtEnd])->Where('activo',1);

        if ($IdCln > 0) {
            $Obj->Where('id_clientes',$IdCln);
        }
        // Usuario que registró el abono (antes se filtraba por zona)
        if ($IdUsr > 0) {
            $Obj->Where('registrado_por',$IdUsr);
        }

        $Abonos = $Obj->get();

        $array_abonos = array();
        
        foreach ($Abonos as $key => $a) {

            $CAPITAL  = (strtotime($a->FECHA_ABONO) <= strtotime("2024-03-16")) ? $a->CAPITAL : $a->CAPITAL;

            $Ingreso_neto = $CAPITAL + $a->INTERES ;            
            
            $array_abonos[$key] = [
                "id_abonoscreditos" => $a->id_abonoscreditos,
                "fecha_cuota"       => $a->FECHA_ABONO,
                "Nombre"            => strtoupper($a->credito->Clientes->nombre),
                "apellido"          => strtoupper($a->credito->Clientes->apellidos),
                "cuota_cobrada"     => $Ingreso_neto,
                "pago_capital"      => $CAPITAL,
                "pago_intereses"    => $a->INTERES,
            ];
                
        }


        return $array_abonos;
    }

    public static function CalcRecuperacion(Request $request)
    {
        $dtIni    = $request->input('dtIni').' 00:00:00';
        $dtEnd    = $request->input('dtEnd').' 23:59:59';
        
        $Cobra    = Auth::id();
        $id_zona  = Auth::User()->id_zona;
        
        $pago_capital = 0 ;

        // Cobrador y Rotativo: solo los pagos activos que el propio usuario registró
        // (no los del admin ni caja; los revertidos no cuentan)
        $Obj =  Pagos::whereBetween('FECHA_ABONO', [$dtIni, $dtEnd])->where('activo', 1)->where('registrado_por', $Cobra)->whereIn('id_zona', Usuario::ZonasCobro() ?? [$id_zona]);

        
        $pago_intereses = $Obj->sum( 'INTERES' );       
        
        foreach ($Obj->get() as $k => $p) {
            $pago_capital  += (strtotime($p->FECHA_ABONO) <= strtotime("2024-03-16")) ? $p->CAPITAL : $p->CAPITAL;
        }
        
        $Total_Recuperado = $pago_capital + $pago_intereses;

        return $Total_Recuperado;
    }
    public static function getMorosidad(Request $request)
    {
        $IdZna    = $request->input('IdZna');
        
        $Clientes = Clientes::getClientes(0);

        $Clientes = ($IdZna > 0) ? $Clientes->Where('id_zona',$IdZna) : $Clientes ;


        $span = '';
        $Color = '';
        $isAdded =  false;
        $IdCreditoVencido = 0 ;
        
        $array_clientes = [];
        foreach ($Clientes as $key => $c) {


            if ($c->getCreditos->isNotEmpty()) {

                switch ($c->getCreditos->first()->estado_credito) {
                    case 1:
                        $Color = 'bg-success';
                        $isAdded =  false;
                        break;
                    case 2:
                        $Color = 'bg-danger';
                        $isAdded =  true;
                        break;
                    case 3:
                        $Color = 'bg-warning';
                        $isAdded =  true;
                        break;
                    case 4:
                        $Color = '';
                        $isAdded =  false;
                        break;
                    
                    default:
                        $Color = '';
                        break;
                }
                
                $span = '<span class="badge '.$Color.'"> '.$c->getCreditos->first()->Estado->nombre_estado.'</span>';
            } else {
                $span = '-';
            }

            if ($isAdded) {

                $cuota = $c->getCreditos->isNotEmpty() ? $c->getCreditos->first()->cuota : 0;
                $saldo = $c->getCreditos->isNotEmpty() ? $c->getCreditos->first()->saldo : 0;
                //$pendi = $c->getCreditos->isNotEmpty() ? $c->getCreditos->first()->AbonoLogs->first()->SALDO_PENDIENTE : 0;

                if ($c->getCreditos->isNotEmpty()) {
                    $pendi =  $saldo;
                    if(isset($c->getCreditos->first()->AbonoLogs->first()->SALDO_PENDIENTE)) {
                        $pendi =$c->getCreditos->first()->AbonoLogs->first()->SALDO_PENDIENTE;
                   }
                } else {
                    $pendi = 0;
                }
                

           
                
                $array_clientes[] = [
                    "IdCliente"     => $c->id_clientes,
                    "nombre"        => $c->nombre,
                    "apellidos"     => $c->apellidos,
                    "Direccion"     => $c->direccion_domicilio,
                    "telefono"      => $c->telefono,
                    "cuota"         => number_format($cuota,2),
                    "saldo"         => number_format($saldo,2),
                    "pendiente"     => number_format($pendi,2),
                    "Estado"        => $span,
                    "IdCredito"     => $IdCreditoVencido,
                    "Zona"          => (isset($c->getZona->nombre_zona) && $c->getZona->nombre_zona) ? $c->getZona->nombre_zona : 'N/D'  ,

                ];
            }
            
        
        }

        return $array_clientes;
    }

    public static function getDashboard($Opt, $dt_end)
    {

        $array_dashboard    = [];
        $vLabel             = [];
        $vData              = [];
        $ttPagoCapital      = 0;
        $ttPagoIntereses    = 0;

        // CLIENTES ARCHIVADOS
        //$ClientesArchivados = ClientesNA::all()->pluck('id_cliente')->toArray();


        $D1     = date('Y-m-01', strtotime($dt_end)). ' 00:00:00';
        $D2     = $dt_end . ' 23:59:59';

        $role   = Auth::User()->id_rol;

        // Cobrador / Rotativo: todos los indicadores salen de una zona que cubra
        if (Usuario::EsCobro($role)) {
            $Opt = Usuario::ZonaCobro($Opt);
        }

        $MoraAtrasada = PagosFechas::getMora($Opt,'atrasada',$D1, $D2);
        $MoraVencida  = PagosFechas::getMora($Opt,'vencida',$D1, $D2);

        $Dispensa     = Abono::Dispensa($D1, $D2, $Opt);


    
        $Dias = Pagos::selectRaw('DAY(FECHA_ABONO) as dy, SUM((CASE WHEN FECHA_ABONO <= "2024-03-16" THEN CAPITAL ELSE CAPITAL END) + INTERES) as total, 
                                    SUM((CASE WHEN FECHA_ABONO <= "2024-03-16" THEN CAPITAL ELSE CAPITAL END)) CAPITAL, SUM(INTERES) INTERES')
                ->whereBetween('FECHA_ABONO', [$D1, $D2])
                ->where('activo', 1)
                //->whereNotIn('id_clientes', $ClientesArchivados)
                ->when($Opt > -1, function ($query) use ($Opt) {
                    $query->where('id_zona', $Opt);
                })
                ->groupByRaw('DAY(FECHA_ABONO)')
                ->get();

        
        $Saldos_Cartera = Credito::Saldos_Cartera($Opt,$D1, $D2);
        $Saldos_Capital = Credito::Saldo_Capital($Opt,$D1, $D2);
        $Clientes       = Credito::Creditos($Opt,$D1, $D2);



        $GastosOperativos = GastosOperaciones::whereBetween('fecha_gasto', [$D1, $D2])->where('activo', 1)->sum('monto');


        foreach ($Dias as $dia) {
            $vLabel[]   = 'D' . $dia->dy; 
            $vData[]    = $dia->total; 
            $ttPagoCapital      += $dia->CAPITAL; 
            $ttPagoIntereses    += $dia->INTERES;
        }
        $ttCuotaCobrada     = $ttPagoCapital + $ttPagoIntereses;

        //$ttPagoIntereses =  $ttPagoIntereses - $GastosOperativos;
        $ttUtilidadNeta = $ttPagoIntereses - $GastosOperativos ;

        // Cobrador: su Recuperación es solo el capital que él mismo registró (no lo que otro cobró en su zona)
        // Clientes activos / vencidos por separado (US10)
        $Conteo  = self::ConteoClientes(($Opt > -1) ? [(int) $Opt] : null, $D2);

        $Capital = Usuario::EsCobro($role) ? self::CapitalRecuperadoUsuario(Auth::id(), $Opt, $D1, $D2) : $ttPagoCapital;

        $array_dashboard = [
            "INGRESO"           => $ttCuotaCobrada,
            "CAPITAL"           => $Capital,
            "INTERESES"         => $ttPagoIntereses,
            "UTIL_NETA"         => $ttUtilidadNeta,
            "SALDOS_CARTERA"    => $Saldos_Cartera,
            "SALDOS_CAPITAL"    => $Saldos_Capital,
            "MORA_ATRASADA"     => $MoraAtrasada,
            "MORA_VENCIDA"      => $MoraVencida,
            "clientes_activos"  => $Clientes->count(),
            "DISPENSA"          => $Dispensa,
            "CLIENTES_ACTIVOS"  => $Conteo['CLIENTES_ACTIVOS'],
            "CLIENTES_VENCIDOS" => $Conteo['CLIENTES_VENCIDOS'],
            "label"             => $vLabel,            
            "Data"              => $vData
        ];



        return $array_dashboard;
    }
    
    

    public static function getDashboardPromotor($Zona)
    {
        $array_dashboard    = [];
        $vLabel             = [];
        $vData              = [];
        $ttPagoCapital      = 0;
        $ttPagoIntereses    = 0;
        $position_array          = 0 ;
        $NotInReactivacion       = [] ;

        $dtNow  = date('Y-m-d');
        $D1     = date('Y-m-01', strtotime($dtNow)). ' 00:00:00';
        $D2     = date('Y-m-t', strtotime($dtNow)). ' 23:59:59';    

        $role   = Auth::User()->id_rol;
        $Prom   = Auth::id();

        $Clientes_Reactivacion = ClientesReactivacion::whereBetween('fecha_reactivacion', [$D1, $D2])->where('user_created',$Prom)->get();
        $Count_Reactivacion    = $Clientes_Reactivacion->count();
        $Monto_Reactivacion    = $Clientes_Reactivacion->sum('monto_reactivacion');

        foreach ($Clientes_Reactivacion as $rc) {
            $ArrayReactivaciones[$position_array] = [
                'id_clientes'       => $rc->id_clientes,
                'Nombre'            => $rc->Clientes->nombre . " " . $rc->Clientes->apellidos,
                'Fecha'             => \Date::parse($rc->fecha_reactivacion)->format('D, M d, Y') ,
                'Monto'             => "C$ ".number_format($rc->monto_reactivacion,2),
                'Origen'            => 'Reactivacion',
            ];
            $NotInReactivacion[$position_array] = $rc->Id_credito;
            $position_array++;
        }

        $Creditos   = Credito::where('asignado',$Prom)->whereBetween('fecha_apertura', [$D1, $D2])->whereNotIn('id_creditos', $NotInReactivacion);
        $Represtamo = Reloan::where('user_created',$Prom)->whereBetween('date_reloan', [$D1, $D2])->whereNotIn('loan_id', $NotInReactivacion);
        
        if ($Zona > 0) {            
            $Creditos->Where(function($query) use ($Zona) {
                $query->whereHas('Clientes', function ($query) use ($Zona) {
                    $query->where('id_zona', $Zona);
                });
            });

            $Represtamo->Where(function($query) use ($Zona) {
                $query->whereHas('Clientes', function ($query) use ($Zona) {
                    $query->where('id_zona', $Zona);
                });
            });
        }
        
        
        $Clientes_Nuevo     = $Creditos->count();
        $Reloan_count       = $Represtamo->count();

        $Clientes_Nuevo     = $Clientes_Nuevo - $Reloan_count;
        $Clientes_Nuevo     = ($Clientes_Nuevo < 0 ) ? 0 : $Clientes_Nuevo ;

        
        $RePrestamo         = $Represtamo->sum('amount_reloan');

        $SALDOS_COLOCADOS   = $Creditos->sum('monto_credito') + $Monto_Reactivacion;


        $array_dashboard = [
            "CLIENTES_NUEVO"        => $Clientes_Nuevo,
            "RE_PRESTAMOS"          => $Reloan_count,
            "SALDOS_COLOCADOS"      => $SALDOS_COLOCADOS,
            "LISTA_CLIENTES"        => Clientes::Clientes_promotor($Zona),
            // Clientes activos / vencidos de la zona elegida o de las zonas del promotor (US11)
            "CONTEO_CLIENTES"       => self::ConteoClientes(($Zona > 0) ? [(int) $Zona] : UsuarioZona::ZonasPromotor(Auth::User()), $D2),
            'COUNT_REACT'           => number_format($Count_Reactivacion,0),
        ];

        return $array_dashboard;
    }
    public static function getMetricasPromotor($Prom, $D1, $D2)
    {
        
        $array_dashboard         = [];
        $ArrayClientesNuevos     = [] ;
        $ArrayReprestamo         = [] ;
        $ArrayReactivaciones     = [] ;
        $Loadarray               = [] ;
        $NotInReactivacion       = [] ;
        $position_array          = 0 ;

        
        if ($Prom > 0) {
            $Represtamo = Reloan::whereBetween('date_reloan', [$D1, $D2])->where('user_created',$Prom)->get();
        }else{
            $Represtamo = Reloan::whereBetween('date_reloan', [$D1, $D2])->get();
        }
        
        foreach ($Represtamo as $rc) {            
            $ArrayReprestamo[$position_array] = [
                'id_clientes'       => $rc->id_clientes,
                'Nombre'            => $rc->Clientes->nombre . " " . $rc->Clientes->apellidos,
                'Fecha'             => \Date::parse($rc->date_reloan)->format('D, M d, Y') ,
                'Monto'             => "C$ ".number_format($rc->amount_reloan,2),
                'Origen'            => 'RePrestamo',
            ];
            $Loadarray[$position_array] = $rc->loan_id;
            $position_array++;
        }




        if ($Prom > 0) {
            $Clientes_Reactivacion = ClientesReactivacion::whereBetween('fecha_reactivacion', [$D1, $D2])->where('user_created',$Prom)->get();
        }else{
            $Clientes_Reactivacion = ClientesReactivacion::whereBetween('fecha_reactivacion', [$D1, $D2])->get();
        }


        $Count_Reactivacion    = $Clientes_Reactivacion->count();
        $Monto_Reactivacion    = $Clientes_Reactivacion->sum('monto_reactivacion');


        foreach ($Clientes_Reactivacion as $rc) {
            $ArrayReactivaciones[$position_array] = [
                'id_clientes'       => $rc->id_clientes,
                'Nombre'            => $rc->Clientes->nombre . " " . $rc->Clientes->apellidos . " (".$rc->Clientes->id_clientes.")",
                'Fecha'             => \Date::parse($rc->fecha_reactivacion)->format('D, M d, Y') ,
                'Monto'             => "C$ ".number_format($rc->monto_reactivacion,2),
                'Origen'            => 'Reactivacion',
            ];
            $NotInReactivacion[$position_array] = $rc->Id_credito;
            $position_array++;
        }


        if ($Prom > 0) {
            $Creditos   = Credito::whereBetween('fecha_apertura', [$D1, $D2])->where('activo',1)->whereNotIn('id_creditos', array_merge($NotInReactivacion,$Loadarray))->where('asignado',$Prom)->get();
        }else{
            $Creditos   = Credito::whereBetween('fecha_apertura', [$D1, $D2])->where('activo',1)->whereNotIn('id_creditos', array_merge($NotInReactivacion,$Loadarray))->get();
        }

        
        
        foreach ($Creditos as $c) {
            $ArrayClientesNuevos[$position_array] = [
                'id_clientes'       => $c->id_clientes,
                'Nombre'            => $c->Clientes->nombre . " " . $c->Clientes->apellidos,
                'Fecha'             => \Date::parse($c->fecha_apertura)->format('D, M d, Y') ,
                'Monto'             => "C$ ".number_format($c->monto_credito,2),
                'Origen'            => 'Nuevo',
            ];
            $position_array++;
        }

        $SALDOS_COLOCADOS = $Represtamo->sum('amount_reloan') + $Creditos->sum('monto_credito'); 

        $SALDOS_COLOCADOS = $SALDOS_COLOCADOS + $Monto_Reactivacion;

        $array_merge = array_merge($ArrayClientesNuevos ,$ArrayReprestamo, $ArrayReactivaciones);

        $array_dashboard = [
            "CLIENTES_NUEVO"        => $Creditos->count(),
            "RE_PRESTAMOS"          => $Represtamo->count(),
            "SALDOS_COLOCADOS"      => $SALDOS_COLOCADOS,
            "LISTA_CLIENTES"        => $array_merge,
            'COUNT_REACT'           => number_format($Count_Reactivacion,0),
            
        ];

        

        return $array_dashboard;
    }
    /**
     * Desembolsos del mes en curso (tarea nocturna metricas:calcular -> Consolidado "desembolso_mes").
     * Usa exactamente el mismo cálculo que las Métricas del Promotor, para que ambos cuadren.
     */
    public static function getCalcPromotor($Prom)
    {
        $dtNow  = date('Y-m-d');
        $D1     = date('Y-m-01', strtotime($dtNow)). ' 00:00:00';
        $D2     = date('Y-m-t', strtotime($dtNow)). ' 23:59:59';

        return self::getMetricasPromotor($Prom, $D1, $D2);
    }

    public static function getClientesDesembolsados()
    {
        $dtNow  = date('Y-m-d');
        $D1     = date('Y-m-01', strtotime($dtNow)). ' 00:00:00';
        $D2     = date('Y-m-t', strtotime($dtNow)). ' 23:59:59';    
        $role   = Auth::User()->id_rol;
        $Prom   = Auth::id();

        $ArrayClientesNuevos     = [] ;
        $ArrayReprestamo         = [] ;
        $Loadarray               = [] ;
        $position_array          = 0 ;

        $Represtamo = Reloan::where('user_created',$Prom)->whereBetween('date_reloan', [$D1, $D2])->get();
        foreach ($Represtamo as $rc) {
            
            $ArrayReprestamo[$position_array] = [
                'id_clientes'       => $rc->id_clientes,
                'Nombre'            => $rc->Clientes->nombre . " " . $rc->Clientes->apellidos,
                'Fecha'             => \Date::parse($rc->date_reloan)->format('D, M d, Y') ,
                'Monto'             => "C$ ".number_format($rc->amount_reloan,2),
                'Origen'            => 'RePrestamo',
            ];
            $Loadarray[$position_array] = $rc->loan_id;
            $position_array++;
        }

        $Creditos   = Credito::where('asignado',$Prom)->whereBetween('fecha_apertura', [$D1, $D2])->whereNotIn('id_creditos', $Loadarray)->get();
        foreach ($Creditos as $c) {
            $ArrayClientesNuevos[$position_array] = [
                'id_clientes'       => $c->id_clientes,
                'Nombre'            => $c->Clientes->nombre . " " . $c->Clientes->apellidos,
                'Fecha'             => \Date::parse($c->fecha_apertura)->format('D, M d, Y') ,
                'Monto'             => "C$ ".number_format($c->monto_credito,2),
                'Origen'            => 'Nuevo',
            ];
            $position_array++;
        }

        $array_merge = array_merge($ArrayClientesNuevos , $ArrayReprestamo);

        return $array_merge;
    }

    /**
     * Capital recuperado por un usuario: abonos activos que él registró (registrado_por)
     * en la zona y rango indicados. Se usa para la "Recuperación" del cobrador.
     */
    /**
     * Número de clientes activos y vencidos al corte $D2 (clientes distintos).
     * $Zonas: null = todas; array = solo esas zonas.
     * Activos: crédito al día o en mora (estado 1 o 2). Vencidos: crédito vencido (estado 3).
     */
    public static function ConteoClientes($Zonas, $D2)
    {
        $ClientesArchivados = ClientesNA::all()->pluck('id_cliente')->toArray();

        $Contar = function (array $Estados) use ($Zonas, $D2, $ClientesArchivados) {
            return CreditosHistory::where('CREDITO_ACTIVO', 1)
                ->whereDate('FECHA', '<=', $D2)
                ->whereIn('ESTADO_CREDITO', $Estados)
                ->whereNotIn('ID_CLIENTE', $ClientesArchivados)
                ->when(!is_null($Zonas), function ($q) use ($Zonas) {
                    $q->whereIn('ID_ZONA', $Zonas);
                })
                ->distinct()
                ->count('ID_CLIENTE');
        };

        return [
            'CLIENTES_ACTIVOS'  => $Contar([1, 2]),
            'CLIENTES_VENCIDOS' => $Contar([3]),
        ];
    }

    public static function CapitalRecuperadoUsuario($IdUsuario, $Zona, $D1, $D2)
    {
        return (float) Pagos::whereBetween('FECHA_ABONO', [$D1, $D2])
            ->where('activo', 1)
            ->where('registrado_por', $IdUsuario)
            ->when($Zona > -1, function ($query) use ($Zona) {
                $query->where('id_zona', $Zona);
            })
            ->sum('CAPITAL');
    }

    /**
     * Indicadores de un usuario (filtro "Usuario" del admin, caja y supervisor).
     * - Pagos (Ingreso, Capital, Utilidad bruta, gráfica): abonos activos que él registró, en cualquier zona.
     * - Cartera y riesgo (créditos, saldos, mora, dispensa): los de sus zonas (cobrador: su zona,
     *   rotativo: sus rutas sumadas); admin, caja y supervisor no tienen zona propia y ven toda la cartera.
     * - Utilidad neta: su utilidad bruta menos los gastos operativos del período.
     */
    public static function getDashboardUsuario($IdUsuario, $Fecha)
    {
        $Usuario = Usuario::findOrFail($IdUsuario);
        $Zonas   = Usuario::ZonasCobro($Usuario) ?? [-1];
        $EsHoy   = $Fecha >= date('Y-m-d');

        $D1 = date('Y-m-01', strtotime($Fecha)) . ' 00:00:00';
        $D2 = $Fecha . ' 23:59:59';

        // Cartera y riesgo: misma fuente que el filtro por zona (en vivo hoy, foto nocturna en fechas pasadas)
        $Cartera = ['SALDOS_CARTERA', 'SALDOS_CAPITAL', 'MORA_ATRASADA', 'MORA_VENCIDA', 'DISPENSA',
                    'clientes_activos', 'CLIENTES_ACTIVOS', 'CLIENTES_VENCIDOS'];
        $array_dashboard = array_fill_keys($Cartera, 0);

        foreach ($Zonas as $Zona) {
            $PorZona = $EsHoy ? self::getDashboard($Zona, $Fecha) : self::getMetricasHistory($Zona, $Fecha);
            foreach ($Cartera as $k) {
                $array_dashboard[$k] += (float) ($PorZona[$k] ?? 0);
            }
        }

        $GastosOperativos = GastosOperaciones::whereBetween('fecha_gasto', [$D1, $D2])->where('activo', 1)->sum('monto');

        // Fecha pasada con foto por usuario (Zona_id NULL): los pagos se toman congelados de esa noche
        $Foto = $EsHoy ? null : MetricasHistory::whereDate('Fecha', $Fecha)->whereNull('Zona_id')
                    ->where('id_usuario', $Usuario->id)->first();

        if (!$EsHoy && MetricasHistory::whereDate('Fecha', $Fecha)->whereNotNull('id_usuario')->exists()) {
            // Esa noche ya guardaba usuarios: si este no tiene fila, no registró pagos en el mes
            $Capital   = (float) ($Foto->CAPITAL ?? 0);
            $Intereses = (float) ($Foto->INTERESES ?? 0);
        } else {
            $Capital = null;
        }

        // Pagos: lo que registró el usuario (la gráfica por día siempre sale de los abonos)
        $Dias = Pagos::selectRaw('DAY(FECHA_ABONO) as dy, SUM(CAPITAL + INTERES) as total, SUM(CAPITAL) CAPITAL, SUM(INTERES) INTERES')
                ->whereBetween('FECHA_ABONO', [$D1, $D2])
                ->where('activo', 1)
                ->where('registrado_por', $Usuario->id)
                ->groupByRaw('DAY(FECHA_ABONO)')
                ->get();

        $vLabel = []; $vData = []; $CapitalVivo = 0; $InteresesVivo = 0;
        foreach ($Dias as $dia) {
            $vLabel[]       = 'D' . $dia->dy;
            $vData[]        = $dia->total;
            $CapitalVivo   += $dia->CAPITAL;
            $InteresesVivo += $dia->INTERES;
        }

        // Sin foto por usuario (hoy, o fechas anteriores al cambio): cálculo en vivo
        if (is_null($Capital)) {
            $Capital   = $CapitalVivo;
            $Intereses = $InteresesVivo;
        }

        return array_merge($array_dashboard, [
            "INGRESO"   => $Capital + $Intereses,
            "CAPITAL"   => $Capital,
            "INTERESES" => $Intereses,
            "UTIL_NETA" => $Intereses - $GastosOperativos,
            "label"     => $vLabel,
            "Data"      => $vData,
        ]);
    }

    public static function getMetricasHistory($Zona, $Fecha)
    {
        $D1     = date('Y-m-01', strtotime($Fecha)). ' 00:00:00';
        $D2     = $Fecha . ' 23:59:59';

        $vLabel             = [];
        $vData              = [];
        $array_dashboard    = [];


        if (Usuario::EsCobro(Auth::User()->id_rol)) {
            $Zona = Usuario::ZonaCobro($Zona);
        }

        $array_dashboard = [
            "INGRESO"           => 0,
            "CAPITAL"           => 0,
            "INTERESES"         => 0,
            "UTIL_NETA"         => 0,
            "SALDOS_CARTERA"    => 0,
            "MORA_ATRASADA"     => 0,
            "MORA_VENCIDA"      => 0,
            "clientes_activos"  => 0,
        ];

        $Dias = Pagos::selectRaw('DAY(FECHA_ABONO) as dy, SUM((CASE WHEN FECHA_ABONO <= "2024-03-16" THEN CAPITAL ELSE CAPITAL END) + INTERES) as total')
                ->whereBetween('FECHA_ABONO', [$D1, $D2])
                ->where('activo', 1)
                ->when($Zona > -1, function ($query) use ($Zona) {
                    $query->where('id_zona', $Zona);
                })
                ->groupByRaw('DAY(FECHA_ABONO)')
                ->get();

        foreach ($Dias as $dia) {
            $vLabel[]   = 'D' . $dia->dy; 
            $vData[]    = $dia->total; 
        }


        $Metricas = MetricasHistory::where('fecha', $Fecha)->where('Zona_id',$Zona)->get()->toArray()[0] ?? [];

        if ($Metricas) {
            $array_dashboard = array_merge($array_dashboard, $Metricas);
        }

        // Cobrador: la foto histórica guarda el capital de toda la zona; se reemplaza por lo que él registró
        if (Usuario::EsCobro(Auth::User()->id_rol)) {
            $array_dashboard["CAPITAL"] = self::CapitalRecuperadoUsuario(Auth::id(), $Zona, $D1, $D2);
        }

        // Clientes activos / vencidos por separado (US10)
        $array_dashboard = array_merge($array_dashboard, self::ConteoClientes(($Zona > -1) ? [(int) $Zona] : null, $D2));

        $array_dashboard["label"]       = $vLabel;
        $array_dashboard["Data"]        = $vData;
        
        
        return $array_dashboard;
    }


    public static function getHistorialPagos(Request $request)
    {
    
        $IdZna          = $request->input('IdZna');

        $array_clientes   = array();

        $Clientes = Clientes::where('activo', 1)->when($IdZna > 0, function ($q) use ($IdZna) {
            $q->where('id_zona', $IdZna);
        })->get();
        
        
        foreach ($Clientes as $key => $c) {
            $array_clientes[$key] = [
                "id_clientes"       => $c->id_clientes,
                "Nombre"            => strtoupper($c->nombre),
                "apellido"          => strtoupper($c->apellidos),
                "Accion"            => '<button type="button" class="btn btn-primary btn-block btn-sm" onclick="ModalHistorico('.$c->id_clientes.')"><i class="fas fa-history"></i> </button>',
            ];
                
        }


        return $array_clientes;
    }
    
}
