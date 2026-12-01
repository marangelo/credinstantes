<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;

use Auth;
use Session; 
use App\Models\Clientes;
use App\Models\Zonas;
use App\Models\Municipios;
use App\Models\ClientesNegocio;
use App\Models\ClientesConyugue;
use App\Models\ClientesGarantia;
use App\Models\ClientesReferencias;
use App\Models\Departamentos;
use App\Models\ClientesFiador;
use App\Models\UsuarioZona;
use App\Models\Usuario;

class ControllerCatalogoClientes extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }
    
    public function ViewCatalogoClientes()
    {         
        $User       = Auth::user();
        $ZonaUser   = $User->id_zona;
        $Rol        = $User->id_rol;

        // ADMINISTRADO Y OPERACIONS
        if (in_array($Rol, [1, 3]))  {
            $Clientes = Clientes::whereIn('activo', [1])->get();

        // PROMOTORIA
        }else if (in_array($Rol, [4])) {
                $Clientes = Clientes::getInactivos(0);  
        // OTROS ROLES
            }else{
                // Rotativo: clientes de todas sus rutas
                $Clientes = Clientes::whereIn('activo', [1])->whereIn('id_zona', Usuario::ZonasCobro($User) ?? [$ZonaUser])->get();
            
        }


        $Titulo     = "Catalogo de Clientes";

        $Zonas      = Zonas::getZonas();

        // Promotor: solo sus zonas asignadas, en la lista y en el filtro (sin zonas = ninguno)
        $ZonasPromotor = UsuarioZona::ZonasPromotor($User);
        if (!is_null($ZonasPromotor)) {
            $Clientes = $Clientes->filter(function ($c) use ($ZonasPromotor) {
                return in_array((int) $c->id_zona, $ZonasPromotor, true);
            })->values();
            $Zonas = $Zonas->whereIn('id_zona', $ZonasPromotor)->values();
        }

        return view('ClientesCatalogo.Table', compact('Titulo', 'Clientes','Zonas'));
    }

    public function FiltrarClientes(Request $request)
    {
        $id_zona = $request->input('id_zona');
        $User    = Auth::user();
        $Rol     = $User->id_rol;
        $Show    = in_array(Session::get('rol'), [1, 3]);

        // Promotor: aunque pida otra zona, solo recibe clientes de sus zonas asignadas
        $ZonasPromotor = UsuarioZona::ZonasPromotor($User);

        $Clientes = Clientes::with('getCreditos.Estado')
            ->when(!is_null($ZonasPromotor), fn($q) => $q->whereIn('id_zona', $ZonasPromotor))
            ->when($Rol == 4, fn($q) => $q
                ->whereDoesntHave('getCreditos', fn($q2) => $q2->whereIn('estado_credito', [1, 2, 3]))
                ->whereHas('getCreditos', fn($q2) => $q2->where('estado_credito', 4))
            )
            ->when($Rol != 4, fn($q) => $q->whereIn('activo', [1]))
            ->when($id_zona > 0, fn($q) => $q->where('id_zona', $id_zona))
            ->get();

        return response()->json($Clientes->map(function ($c) use ($Show) {
            $credito = $c->getCreditos->first();

            $estado = $credito
                ? sprintf(
                    '<span class="badge bg-%s">%s</span>',
                    ['success', 'danger', 'warning', 'secondary'][$credito->estado_credito - 1] ?? 'secondary',
                    strtoupper($credito->Estado->nombre_estado ?? '-')
                )
                : '<span class="badge bg-secondary">-</span>';

            return [
                'id_clientes'          => $c->id_clientes,
                'nombre'               => $c->nombre,
                'apellidos'            => $c->apellidos,
                'direccion_domicilio'  => $c->direccion_domicilio,
                'estado'               => $estado,
                'ciclo'                => $c->getCreditos->count(),
                'telefono'             => $c->telefono,
                'cedula'               => $c->cedula,
                'acciones'             => $Show ? sprintf(
                    '<button class="btn p-0 text-info" onClick="Editar(%d)"><span class="text-500 fas fa-edit"></span></button>
                     <button class="btn p-0 text-red ms-2" onClick="Remover(%d)"><span class="text-500 fas fa-trash-alt"></span></button>',
                    $c->id_clientes, $c->id_clientes
                ) : '',
            ];
        }));
    }

    public function FormClientes($id)
    {
        $Titulo = "Editar Cliente";
        $Cliente = Clientes::find($id);  
        $Municipios  = Municipios::getMunicipios();
        $Departamentos = Departamentos::getDepartamentos();
        return view('ClientesCatalogo.FormClientes', compact('Cliente','Titulo','Departamentos','Municipios'));
    }
    public function AddCliente()
    {   
        $Titulo = "Nuevo Cliente";
        return view('ClientesCatalogo.FormClientes', compact('Titulo'));
    }
    public function rmGarantia(Request $request)
    {        
        $response = ClientesGarantia::rmGarantia($request);
        return response()->json($response);
    }
    public function rmReferencia(Request $request)
    {        
        $response = ClientesReferencias::rmReferencia($request);
        return response()->json($response);
    }

    public function UpdateCliente(Request $request)
    {
        $id_cli     = $request->input('id_clientes');

        $iGeneral   = $request->input('iGeneral');
        $iNegocio   = $request->input('iNegocio');
        $iConyugue  = $request->input('iConyugue');
        $iGarantias = $request->input('iGarantias');
        $iReferencias = $request->input('iReferencias');
        $iFiador     = $request->input('iFiador');

        $cliente = Clientes::find($id_cli);
        $lastCredito = $cliente && isset($cliente->getCreditos[0]) ? $cliente->getCreditos[0]->saldo : 0;

    
        $lastCredito = number_format($lastCredito, 2, '.', '');
        
        $Rol = Auth::user()->id_rol;

        if (($lastCredito > 0 && $lastCredito != null) && ($Rol != 1 && $Rol != 3)) {
            return response()->json([
                'icon' => 'error',
                'message' => 'Cliente tiene C$. '.$lastCredito.' saldo pendiente'], 
                200);
        } else {

            Clientes::updateOrCreate(
                ['id_clientes' => $id_cli],
                [
                    'nombre'                => $iGeneral['nombres'],
                    'apellidos'             => $iGeneral['apellidos'],
                    'cedula'                => $iGeneral['cedula'],
                    'telefono'              => $iGeneral['telefono'],
                    'id_municipio'          => $iGeneral['selectMunicipio'],
                    'id_departamento'       => $iGeneral['selectDepartamento'],
                    'estado_civil'          => $iGeneral['selectEstadoCivil'],
                    'direccion_domicilio'   => $iGeneral['direccion'],
                    
                ] 
            );
    
            ClientesNegocio::updateOrCreate(
                ['id_cliente' => $id_cli],
                [
                    'nombre_negocio'    => $iNegocio['nombre_negocio'],
                    'antiguedad'        => $iNegocio['Antiguedad_negocio'],
                    'direccion'         => $iNegocio['direccion_negocio']              
                ] 
            );
            
            ClientesConyugue::updateOrCreate(
                ['id_cliente' => $id_cli],
                [
                    'nombres'            => $iConyugue['nombres_conyugue'],
                    'apellidos'          => $iConyugue['apellidos_conyugue'],
                    'no_cedula'          => $iConyugue['cedula_conyugue'],
                    'telefono'           => $iConyugue['telefono_conyugue'],    
                    'direccion_trabajo'  => $iConyugue['direccion_conyugue']     
                ] 
            );
            ClientesFiador::updateOrCreate(
                ['id_cliente' => $id_cli],
                [
                    'nombre_fiador'         => $iFiador['nombres_fiador'],
                    'apellidos_fiador'      => $iFiador['apellidos_fiador'],
                    'Cedula_fiador'         => $iFiador['cedula_fiador'],
                    'estado_civil_fiador'   => $iFiador['selectEstadoCivil'],    
                    'Telefono_fiador'       => $iFiador['telefono_fiador'],
                    'dir_domicilio_fiador'  => $iFiador['dir_domicilio_fiador'],
                    'dir_trabajo_fiador'    => $iFiador['dir_trabajo_fiador']
                ] 
            );
    
            if(isset($iGarantias) && $iGarantias != null){
                foreach ($iGarantias as $articulo) {                 
                    ClientesGarantia::create(
                        [
                            'id_cliente' => $id_cli,
                            'detalle_articulo' => $articulo['detalle_articulo'],
                            'marca' => $articulo['marca'],
                            'color' => $articulo['color'],
                            'valor_recomendado' => $articulo['valor_recomendado']
                        ]
                    );
                }
            }
    
            if(isset($iReferencias) && $iReferencias != null){
                foreach ($iReferencias as $ref) {
                    ClientesReferencias::updateOrCreate(
                        [
                            'nombre_ref' => $ref['nombre_ref']
    
                        ],
                        [
                            'id_cliente' => $id_cli,
                            'direccion_ref' => $ref['direccion_ref'],
                            'telefono_ref' => $ref['telefono_ref']
                        ]
                    );
                }
            }
    
            return response()->json([
                'icon' => 'success',
                'message' => 'Informacion Actualizada Correctamente'], 
                200);
        }
        


        
    }
    public function UploadImg(Request $request)
    {
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $id_clientes = $request->input('id_clientes');
            $Nombres = $request->input('Nombres');
            $Apellidos = $request->input('Apellidos');

            // Nombre del archivo
            $name = $id_clientes . '_' . strtoupper(str_replace(' ', '_', $Nombres)) . '_' . strtoupper(str_replace(' ', '_', $Apellidos)) . '.' . $file->getClientOriginalExtension();            

            //$name = $id_clientes . '_' . $file->getClientOriginalName(); // Evita nombres duplicados
            $destinationPath = public_path('Fotos/Clientes'); // Ruta dentro de public

            // Eliminar archivo anterior
            if (file_exists($destinationPath . '/' . $name)) {
                unlink($destinationPath . '/' . $name);
            }            

            // Asegurar que la carpeta existe
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0777, true);
            }

            // Mover el archivo a la carpeta deseada
            $file->move($destinationPath, $name);

            // Actualizar la base de datos
            Clientes::updateOrCreate(
                ['id_clientes' => $id_clientes],
                ['foto' => $name]
            );

            return response()->json([
                'message' => 'Foto actualizada',
                'file_path' => asset('Fotos/Clientes/' . $name) 
            ], 200);
        }

        return response()->json(['message' => 'No se recibió un archivo'], 400);
    }


    public function UpdateReferencia(Request $request)
    {
        $id_referencia  = $request->input('id_referencia');
        $nombre_ref     = $request->input('nombre_ref');
        $telefono_ref   = $request->input('telefono_ref');
        $direccion_ref  = $request->input('direccion_ref');

        ClientesReferencias::updateOrCreate(
            [
                'id_referencia' => $id_referencia
            ],
            [
                'nombre_ref'    => $nombre_ref,
                'telefono_ref'  => $telefono_ref,
                'direccion_ref' => $direccion_ref
            ]
        );
        return response()->json(['message' => 'Informacion Actualizada Correctamente'], 200);
    }

    
}