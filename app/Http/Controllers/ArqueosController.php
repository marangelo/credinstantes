<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\Arqueo;
use App\Models\ArqueoDesembolso;
use App\Models\ArqueoTransferencia;
use App\Models\ArqueoDeposito;
use App\Models\Zonas;
use App\Models\Clientes;
use App\Models\BancoCuentas;
use App\Exports\ExportArqueo;
use App\Traits\CheckUserLock;

class ArqueosController extends Controller 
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

    /**
     * Los arqueos anteriores al cambio a "por usuario" (sin id_usuario) son solo de consulta.
     * Devuelve la respuesta de rechazo si el arqueo no se puede modificar; null si se puede.
     */
    private function soloConsulta($IdArqueo)
    {
        $Arqueo = Arqueo::find($IdArqueo);
        if ($Arqueo && $Arqueo->EsConsulta()) {
            return response()->json([
                'success' => false,
                'message' => 'Este arqueo es histórico y solo se puede consultar.'
            ], 403);
        }
        return null;
    }

    public function ShowHome()
    {         
        $Titulo      = "Arqueos";
        $Usuarios    = Arqueo::UsuariosArqueo();
        return view('Arqueos.Home', compact('Titulo','Usuarios'));
    }
    public function ShowDetalles($ID)
    {         
        $Titulo     = "Arqueo Nuevo";
        $Arqueo     = Arqueo::find($ID); 
        $Cobrado    = Arqueo::Cobrado($ID);
        $Clientes   = Clientes::getAllClientes();
        $Cuentas    = BancoCuentas::getBancoCuentas();
    
        return view('Arqueos.Nuevo', compact('Titulo','Arqueo','Cobrado','Clientes','Cuentas'));
    }

    public function UpdateRecuperado(Request $request)
    {
        $Cobrado    = Arqueo::AjaxCobrado($request);
        return response()->json($Cobrado);
    }
    public function Init($IdUsuario)
    {
        $InitArqueo         = Arqueo::InitArqueo($IdUsuario);
        return response()->json($InitArqueo);
    }
    public function getDataArqueos(Request $request)
    {
        $response = Arqueo::getDataArqueos($request);
        
        return response()->json($response);
    }
    public function DataTableMoneda(Request $request)
    {
        $response = Arqueo::DataTableMoneda($request);
        
        return response()->json($response);
    }
    public function UpdateRowArqueo(Request $request)
    {
        if ($r = $this->soloConsulta($request->input('Arqueo'))) return $r;

        $response = Arqueo::UpdateRowArqueo($request);
        
        return response()->json($response);
    }
    public function UpdateArqueo(Request $request)
    {
        if ($r = $this->soloConsulta($request->input('Arqueo'))) return $r;

        $response = Arqueo::UpdateArqueo($request);
        
        return response()->json($response);
    }
    public function ExportArqueo($ID)
    {
        $response = Arqueo::Export($ID);
    }
    public function RemoveArqueo(Request $request)
    {
        if ($r = $this->soloConsulta($request->input('Arqueo'))) return $r;

        $response = Arqueo::RemoveArqueo($request);
        return response()->json($response);
    }

    public function getDesembolso(Request $request)
    {
        $response = Arqueo::getDesembolso($request);
        return response()->json($response);
    }
    public function SaveDesembolso(Request $request)
    {
        if ($r = $this->soloConsulta($request->input('Arqueo'))) return $r;

        $response = Arqueo::SaveDesembolso($request);
        return response()->json($response);
    }
    public function DownDesembolso(Request $request)
    {
        if ($r = $this->soloConsulta(ArqueoDesembolso::where('id_desembolsos', $request->input('IdTransaccion'))->value('id_arqueo'))) return $r;

        $response = Arqueo::DownDesembolso($request);
        return response()->json($response);
    }
    public function getTransferencias(Request $request)
    {
        $response = Arqueo::getTransferencias($request);
        return response()->json($response);
    }
    public function SaveTransferencia(Request $request)
    {
        if ($r = $this->soloConsulta($request->input('Arqueo'))) return $r;

        $response = Arqueo::SaveTransferencia($request);
        return response()->json($response);
    }
    public function DownTransferencia(Request $request)
    {
        if ($r = $this->soloConsulta(ArqueoTransferencia::where('id_tranferencia', $request->input('IdTransaccion'))->value('id_arqueo'))) return $r;

        $response = Arqueo::DownTransferencia($request);
        return response()->json($response);
    }
    public function getDepositos(Request $request)
    {
        $response = Arqueo::getDepositos($request);
        return response()->json($response);
    }
    public function SaveDeposito(Request $request)
    {
        if ($r = $this->soloConsulta($request->input('Arqueo'))) return $r;

        $response = Arqueo::SaveDeposito($request);
        return response()->json($response);
    }
    public function DownDeposito(Request $request)
    {
        if ($r = $this->soloConsulta(ArqueoDeposito::where('id_deposito', $request->input('IdTransaccion'))->value('id_arqueo'))) return $r;

        $response = Arqueo::DownDeposito($request);
        return response()->json($response);
    }

}