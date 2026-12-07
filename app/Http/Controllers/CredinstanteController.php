<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;

use Auth;

use App\Models\Clientes;
use App\Models\Municipios;
use App\Models\Departamentos;
use App\Models\Zonas;
use App\Models\DiasSemana;
use App\Models\Abono;
use App\Models\NotificacionVisita;
use App\Models\UsuarioZona;
use App\Models\Credito;
use App\Models\Credinstante;
use App\Models\Usuario;
use App\Models\PagosFechas;
use App\Models\Roles;
use App\Models\DateRecord;
use CodersFree\Date\Date;
use App\Traits\CheckUserLock;

class CredinstanteController extends Controller 
{
    use CheckUserLock;

    public function __construct()
    {
        $this->middleware('auth');
        // Luego verificar si el usuario está bloqueado
        $this->middleware(function ($request, $next) {
            $response = $this->checkUserLock();
            if ($response) {
                return $response; 
            }
            return $next($request);
        });
    }
    public function getDashboard()
    {         
        $IsCalc = DateRecord::Check();
        $Zonas  = Zonas::getZonas();

        // Filtro por usuario de Indicadores: usuarios activos que registran pagos
        $Usuarios = Usuario::with('RolName')->where('activo', 'S')->whereIn('id_rol', [1, 2, 3, 5, Usuario::ROL_ROTATIVO])
            ->orderBy('nombre')->get();

        $View = ($IsCalc) ? 'Dashboard.update' : 'Dashboard.home' ;

        $Titulo = "Dashboard";
        return view($View,compact('Titulo','Zonas','Usuarios'));
        
    }

    public function prtVoucher($Id){
        $Abono    = Abono::find($Id); 
    
        \Log::channel('log_vouchers')->info("Se imprimio el Voucher del pago complete de: ". $Id);
        return view('Voucher.completo', compact('Abono'));
    }

    public function prtVoucherParcial($Id){
        $Abono    = Abono::find($Id); 
        \Log::channel('log_vouchers')->info("Se imprimio el Voucher del pago Parcial de: ". $Id);
        return view('Voucher.parcial', compact('Abono'));
        
    }

    public function SaveNotificacionVisita(Request $request)
    {
        return NotificacionVisita::SaveNotificacion($request);
    }

    public function prtNotificacionVisita($Id){
        $Notificacion = NotificacionVisita::find($Id);
        \Log::channel('log_vouchers')->info("Se imprimio la Notificacion de visita: ". $Id);
        return view('Voucher.notificacion', compact('Notificacion'));
    }

    public function InfoCliente($id)
    {           
        $perfil_cliente = Clientes::find($id);      
        return response()->json($perfil_cliente);
        
    }

    public function ListaClientes(Request $request)
    {
        $Clientes = Clientes::ListaClientes($request);
        
        return response()->json($Clientes);
    }
    
    public function getClientes($Id)
    {   
        $IsCalc      = DateRecord::Check();
        $Clientes    = Clientes::getClientes($Id);  
        $Municipios  = Municipios::getMunicipios();  
        $DiasSemana  = DiasSemana::getDiasSemana();
        $Zonas       = Zonas::getZonas();  
        $Promo       = Usuario::where('activo','S')->get(); 
        $Titulo      = "Clientes Activos";
        $View        = ($IsCalc) ? 'Dashboard.update' : 'Clientes.ls_Clientes' ;    
        
        return view( $View, compact('Clientes','Municipios','DiasSemana','Zonas','Titulo','Promo'));
        
    }
    public function getInactivos(Request $request, $id)
    {
        // Rango opcional por fecha de inactivación (?desde=Y-m-d&hasta=Y-m-d); se ignoran fechas mal formadas
        $esFecha     = function ($f) { return (is_string($f) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f)) ? $f : null; };
        $Desde       = $esFecha($request->query('desde'));
        $Hasta       = $esFecha($request->query('hasta'));

        $Clientes    = Clientes::getInactivos($id, $Desde, $Hasta);
        $Municipios  = Municipios::getMunicipios();  
        $DiasSemana  = DiasSemana::getDiasSemana();  
        $Zonas       = Zonas::getZonas();  
        $Promo       = Usuario::where('id_rol',4)->get(); 
        $Titulo      = "Clientes Inactivos";
        
        return view('Clientes.ls_Clientes', compact('Clientes','Municipios','DiasSemana','Zonas','Titulo','Promo','Desde','Hasta'));
    }


    public function getPerfil($id)
    {   
        $perfil_cliente = Clientes::find($id);  
        $DiasSemana     = DiasSemana::getDiasSemana();
        $Promo          = Usuario::where('id_rol',4)->get(); 
        $Titulo         = "Perfil del Clientes";

        
    
        return view('Clientes.Perfil', compact('perfil_cliente','DiasSemana','Titulo','Promo'));
        
    }
    public function getMunicipios()
    {   
        $Municipios = Municipios::getMunicipios(); 
        $Departamentos = Departamentos::getDepartamentos();  
        $Titulo         = "DEPARTAMENTOS";
        
        
        return view('Clientes.ls_Municipios', compact('Municipios','Departamentos','Titulo'));
        
    }
    public function getDepartamento()
    {   
        $Departamentos = Departamentos::getDepartamentos();  
        $Titulo         = "Departamento";
        
        return view('Clientes.ls_Departamentos', compact('Departamentos','Titulo'));
        
    }
    public function getZona()
    {   
        $Zonas = Zonas::getZonas();  
        $Titulo         = "Zonas";
        
        return view('Clientes.ls_zonas', compact('Zonas','Titulo'));
        
    }
    public function addZona(Request $request)
    {
        $response = Zonas::addZona($request);
        
        return response()->json($response);
    }

    public function rmZona($id)
    {
        $response = Zonas::rmZona($id);
        
        return response()->json($response);
    }
    public function getDiasSemna()
    {   
        $DiasSemana = DiasSemana::getDiasSemana();  
        $Titulo         = "Dia de Semana";
        
        return view('Clientes.ls_DiasSemana', compact('DiasSemana','Titulo'));
        
    }
    public function getUsuarios ()
    {          
        $Titulo         = "USUARIOS";
        $Usuarios       = Usuario::getUsuarios();
        $Roles          = Roles::getRoles();
        $Zonas          = Zonas::getZonas();
        return view('Usuario.lista',compact('Titulo','Usuarios','Roles','Zonas'));
        
    }

    public function SaveNewCredito(Request $request)
    {
        $response = Credito::SaveNewCredito($request);
        
        return response()->json($response);
    }

    public function editClient(Request $request)
    {
        $response = Clientes::editClient($request);
        
        return response()->json($response);
    }

    public function SaveNewMunicipio(Request $request)
    {
        $response = Municipios::SaveNewMunicipio($request);
        
        return response()->json($response);
    }

    public function rmMunicipio($id)
    {
        $response = Municipios::rmMunicipio($id);
        
        return response()->json($response);
    }

    public function SaveNewDepartamento(Request $request)
    {
        $response = Departamentos::SaveNewDepartamento($request);
        
        return response()->json($response);
    }

    public function rmDepartamento($id)
    {
        $response = Departamentos::rmDepartamento($id);
        
        return response()->json($response);
    }

    public function AddDiaSemana(Request $request)
    {
        $response = DiasSemana::AddDiaSemana($request);
        
        return response()->json($response);
    }

    public function AddCredito(Request $request)
    {
        $response = Credito::AddCredito($request);
        
        return response()->json($response);
    }

    public function rmDiaSemana($id)
    {
        $response = DiasSemana::rmDiaSemana($id);
        
        return response()->json($response);
    }
    public function MultiAbonos(Request $request)
    {

        $response =Abono::MultiAbonos($request) ;
        return response()->json($response);
    }
    public function Bluid(Request $request)
    {

        $response =Abono::Bluid($request) ;
        return response()->json($response);
    }

    public function SaveNewAbono(Request $request)
    {

        $Tipo   = $request->input('Tipo');

        switch ($Tipo) {
            case '0':
                // $response = Abono::SaveNewAbono($request);
                // Clientes::CheckStatus($request->input('IdCred'));
                $response = Abono::NewPagos($request);
                Clientes::CheckStatus($request->input('IdCred'));

                break;
            case '1':
                $response = Abono::Cancelacion($request);
                break;
            case '2':
                $response = Abono::MultiAbonos($request);
                Clientes::CheckStatus($request->input('IdCred'));
                break;
            
            default:
                # code...
                break;
        }
        
        

        return response()->json($response);
    }
    public function getHistoricoAbono($IdCredito)
    {
        //$Abonos =  

        $dta[] = array(
            'Abonos' => Abono::getHistorico($IdCredito),
            'Pagos' => PagosFechas::getFechasPagos($IdCredito)
        );

        return response()->json($dta);
    }

    public function Remover(Request $request)
    {
        $response = Credinstante::Remover($request);
        
        return response()->json($response);
    }
    public function LockUser(Request $request)
    {
        $response = Credinstante::LockUser($request);
        
        return response()->json($response);
    }
    public function rmAbono(Request $request)
    {
        $response = Abono::rmAbono($request);
        
        return response()->json($response);
    }

    public function creditCheck(Request $request)
    {
        $response = Clientes::creditCheck($request);
        
        return response()->json($response);
    }

    public function ChanceStatus(Request $request)
    {
        $response = Credito::ChanceStatus($request);
        
        return response()->json($response);
    }

    public function getAllCredit(Request $request)
    {
        $IdCl_           = $request->input('Cliente_');
        $Credito_Cliente = Clientes::find($IdCl_);
        $ArrayCreditos   = [];

        $Role = Auth::User()->id_rol;

        foreach ($Credito_Cliente->getCreditos as $key => $value) {

            $disabled = $value->abonosCount() > 0 ? '<button type="button" class="btn btn-block bg-gradient-success " disabled> EDITAR</button>  ' : '<button type="button" class="btn btn-block bg-gradient-success " onClick="EditarCredito('.$value->id_creditos.')">EDITAR</button>  ';

            $disabled = ($Role == '1') ? $disabled : '';
            
            $ArrayCreditos[$key] = [
                'id_creditos'           => $value->id_creditos,
                'fecha_apertura'        => $value->fecha_apertura,
                'fecha_ultimo_abono'    => $value->fecha_ultimo_abono,
                'saldo'                 => $value->saldo,
                'total'                 => $value->total,
                'estado_credito'        => $value->estado_credito,
                'id_clientes'           => $value->fecha_apertura,
                'disabled'              => $disabled
            ];
        }

        return response()->json($ArrayCreditos);
    }
    public function updatePassword(Request $request)
    {
        $response = Usuario::updatePassword($request);

        return response()->json([
            'success' => $response['success'],
            'message' => $response['message'] ?? ''
        ]);
    }
    public function getSaldoAbono($IdCredito,$opt)
    {
        $Abonos =  Abono::getSaldoAbono($IdCredito,$opt);

        return response()->json($Abonos);
    }

    public function AddNewUser(Request $request)
    {
        $response = Usuario::SaveUsuario($request);
        
        return response()->json($response);
    }

    public function Promotor()
    {         
        $Titulo = "Promotor";

        $Zonas  = Zonas::getZonas();

        // Promotor: el filtro solo muestra sus zonas asignadas
        $ZonasPromotor = UsuarioZona::ZonasPromotor(Auth::User());
        if (!is_null($ZonasPromotor)) {
            $Zonas = $Zonas->whereIn('id_zona', $ZonasPromotor)->values();
        }
        
        return view('Promotor.Home',compact('Titulo','Zonas'));

    }
    public function Supervisor()
    {         
        $Titulo = "Supervisor";
        
        $Zonas  = Zonas::getZonas();  
        
        return view('Promotor.Home',compact('Titulo','Zonas'));

    }
    public function Desembolsados()
    {         
        $Titulo = "DESEMBOLSADO";
        return view('Promotor.Desembolsado',compact('Titulo'));

    }

    public function MetricasPromotor()
    {         
        $Titulo = "Promotor";
        $Promo  = Usuario::WhereIn('id_rol',[1,2,4,6])->where('activo','S')->whereNotIn('id',[32])->get();  
        
        return view('Promotor.Metricas',compact('Titulo','Promo'));

    }

    public function EditarCredito($IdCredito)
    {
        
        $Titulo = "ACTUALIZAR CREDITO";

        $Municipios  = Municipios::getMunicipios();  
        $DiasSemana  = DiasSemana::getDiasSemana();
        $Zonas       = Zonas::getZonas();  
        $Promo       = Usuario::where('activo','S')->get(); 

        $Credito     = Credito::find($IdCredito);

        return view('Clientes.Editar',compact('Titulo','Municipios','DiasSemana','Zonas','Promo','IdCredito','Credito'));
    }
    public function UpdateCredito(Request $request)
    {
        
        $response = Credito::UpdateCredito($request);
        
        return response()->json($response);
    }

    


}  