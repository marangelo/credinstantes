<?php

namespace App\Models;
use Auth;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class Usuario extends Model {
    protected $table = "users";

    // Roles de cobro: el Rotativo (6) tiene los mismos privilegios que el Cobrador (2),
    // pero cubre una o varias rutas asignadas en tbl_usuario_zonas.
    const ROL_COBRADOR = 2;
    const ROL_ROTATIVO = 6;
    const ROLES_COBRO  = [self::ROL_COBRADOR, self::ROL_ROTATIVO];

    public static function EsCobro($Rol)
    {
        return in_array((int) $Rol, self::ROLES_COBRO, true);
    }

    /**
     * Zonas que cubre un usuario de cobro.
     * null = no es de cobro (sin restricción); [] = rotativo sin rutas (no ve clientes).
     */
    public static function ZonasCobro($User = null)
    {
        $User = $User ?: Auth::User();

        if (!$User || !self::EsCobro($User->id_rol)) {
            return null;
        }

        if ((int) $User->id_rol === self::ROL_ROTATIVO) {
            return UsuarioZona::where('id_usuario', $User->id)->pluck('id_zona')
                ->map(function ($z) { return (int) $z; })->toArray();
        }

        return [(int) $User->id_zona];
    }

    /**
     * Una sola zona para las vistas que trabajan por zona (Dashboard).
     * Respeta la zona pedida si el usuario la cubre; si no, usa la primera de sus rutas.
     */
    public static function ZonaCobro($Solicitada, $User = null)
    {
        $Zonas = self::ZonasCobro($User);

        if (is_null($Zonas)) {
            return $Solicitada;
        }

        return in_array((int) $Solicitada, $Zonas, true) ? (int) $Solicitada : ($Zonas[0] ?? 0);
    }

    public function RolName(){
        return $this->hasOne(Roles::class,'id','id_rol');
    }
    public function Zona(){
        return $this->hasOne(Zonas::class,'id_zona','id_zona');
    }
    public function ZonasPromotor(){
        return $this->hasMany(UsuarioZona::class,'id_usuario','id');
    }


    public static function getUsuarios()
    {
        return Usuario::with('ZonasPromotor')->where('activo','S')->get();
    }

    

    public static function SaveUsuario(Request $request) {
        if ($request->ajax()) {
            try {
                
                $txtPassword = $request->input('Contrasena');
                $txtPassword = ($txtPassword != 'pwd-hide') ? $txtPassword : null ;


                $usuario        = $request->input('Usuario');
                $nombre         = $request->input('Nombre');
                $Phone          = $request->input('Phone');
                $passwprd       = Hash::make($txtPassword);
                $Estado         = $request->input('Estado');
                $id_rol         = $request->input('Permiso');
                $id_zona        = $request->input('Zona');
                $Comment        = $request->input('Commit');

                // Zonas del Promotor (rol 4) y rutas del Rotativo (rol 6): se guardan en tbl_usuario_zonas
                $EsPromotor     = ($id_rol == 4);
                $EsRotativo     = ($id_rol == self::ROL_ROTATIVO);
                $Zonas          = array_values(array_filter((array) $request->input('Zonas', [])));

                if ($EsRotativo) {
                    if (empty($Zonas)) {
                        return response()->json(['success' => false, 'message' => 'Asigne al menos una ruta al usuario Rotativo.']);
                    }
                    // Su zona principal es la primera ruta asignada (la usan arqueos y la sesión)
                    $id_zona = (int) $Zonas[0];
                }

                DB::beginTransaction();


                if ($Estado=="0") {
                    $obj = new Usuario();   
                    $obj->email      = $usuario;                
                    $obj->nombre        = $nombre;
                    $obj->Phone         = $Phone;
                    $obj->password      = $passwprd;
                    $obj->id_rol        = $id_rol;
                    $obj->id_zona       = $id_zona;
                    $obj->Comment       = $Comment;
                    $obj->activo        = 'S';                 
                    $response = $obj->save();
                    $IdUsuario = $obj->id;
                } else {

                    $updateData = [
                        "email" => $usuario,
                        "Phone" => $Phone,
                        "nombre" => $nombre,
                        "Comment" => $Comment,
                        "id_rol" => $id_rol,
                        "id_zona" => $id_zona,
                    ];

                    if ($txtPassword !== null) {
                        $updateData["password"] = $passwprd;
                    }

                    $response = Usuario::where('id', $Estado)->update($updateData);
                    $IdUsuario = $Estado;

                }

                // Solo el admin ve y edita las zonas del Promotor / rutas del Rotativo
                if (Auth::User()->id_rol == 1) {
                    UsuarioZona::Sincronizar($IdUsuario, ($EsPromotor || $EsRotativo) ? $Zonas : []);
                }

                DB::commit();

                return response()->json($response);
                
            } catch (\Exception $e) {
                DB::rollBack();
                $mensaje =  'Excepción capturada: ' . $e->getMessage() . "\n";
                return response()->json($mensaje);
            }
        }
    }
    public static function DeleteUsuario(Request $request)
    {
        if ($request->ajax()) {
            try {

                $id     = $request->input('id');
                
                $response =   Usuario::where('id',  $id)->update([
                    "activo" => 'N',
                ]);

                return response()->json($response);


            } catch (Exception $e) {
                $mensaje =  'Excepción capturada: ' . $e->getMessage() . "\n";
                return response()->json($mensaje);
            }
        }

    }

    public static function updatePassword(Request $request)
    {
        try {
            $user = Auth::user();
            if (!$user) {
                return ['success' => false, 'message' => 'Usuario no autenticado'];
            }

            $currentPassword = $request->input('currentPassword');
            $newPassword = $request->input('newPassword');

            if (!Hash::check($currentPassword, $user->password)) {
                return ['success' => false, 'message' => 'Contraseña actual incorrecta'];
            }

            $user->password = Hash::make($newPassword);
            $saved = $user->save();

            return ['success' => $saved, 'message' => $saved ? 'Contraseña actualizada' : 'Error al guardar'];

        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}