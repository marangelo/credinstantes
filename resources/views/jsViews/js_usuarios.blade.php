<script type="text/javascript">
    $('[data-mask]').inputmask()
    
    // En celular cada usuario es una tarjeta (usuarios.css); en PC, tabla.
    var tblUsuarios = $("#tbl_usrs").DataTable({
        "responsive": false,
        "lengthChange": false,
        "autoWidth": false,
        "info": true,
        "pageLength": 25,
        "order": [[1, 'asc']],
        "dom": "rt<'us-pager'ip>",
        "columnDefs": [{ "targets": [6], "orderable": false }],
        "language": {
            "zeroRecords": "No hay usuarios que coincidan con la búsqueda",
            "info": "_START_–_END_ de _TOTAL_",
            "infoEmpty": "0 usuarios",
            "infoFiltered": "(de _MAX_)",
            "paginate": {
                "first": "Primera",
                "last": "Última",
                "next": "Siguiente",
                "previous": "Anterior"
            },
            "emptyTable": "No hay usuarios",
            "search": "Buscar"
        }
    });

    var tBuscarUs = null;
    $('#usSearch').on('input', function () {
        var q = this.value;
        clearTimeout(tBuscarUs);
        tBuscarUs = setTimeout(function () { tblUsuarios.search(q).draw(); }, 150);
    });

    $('#sclZonasPromotor').select2({ theme: 'bootstrap4', dropdownParent: $('#modal_xl_add_user') });

    // Rol 4 = Promotor (zonas aparte de su Zona) y rol 6 = Rotativo (una o varias rutas;
    // su zona principal es la primera ruta, por eso se oculta el selector de Zona)
    function ToggleZonas() {
        var Rol = $("#sclPrivi").val();
        $("#div_zonas_promotor").toggle(Rol == 4 || Rol == 6);
        $("#lbl_zonas_multi").text(Rol == 6 ? 'Rutas que cubre el Rotativo' : 'Zonas del Promotor');
        $("#sclZona").closest('.us-field').toggle(Rol != 6);
    }

    $("#sclPrivi").on('change', ToggleZonas);

    $("#btn_form_add_user").click(function(){
        // Limpiar los campos de entrada
        $("#txtFullName").val("");
        $("#txtUserName").val("");
        $("#txtPhone").val("");
        $("#txtPassWord_one").val("");
        $("#txtPassWord_two").val("");
        $("#txtComentario").val("");

        // Restablecer el select a su valor predeterminado (1 en este caso)
        $("#sclPrivi").val(1);
        $("#sclZonasPromotor").val(null).trigger('change');
        ToggleZonas();

        $("#usModalTitle").text("Nuevo usuario");
        $('#modal_xl_add_user').modal('show');
        $("#id_estado").html(0);
    });
    function Remove_form(IdElem){

        var vTable  = "users" ; 
        var nmCamp  = "id" ; 

        Swal.fire({
            title: '¿Estas Seguro de remover el registro  ?',
            text: "¡Se removera la informacion permanentemente!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Si!',
            target: document.getElementById('mdlMatPrima'),
            showLoaderOnConfirm: true,
            preConfirm: () => {
                $.ajax({
                    url: "rmElem",
                    data: {
                        IdElem  : IdElem,
                        vTable  : vTable,
                        nmCamp  : nmCamp,
                        _token  : "{{ csrf_token() }}" 
                    },
                    type: 'post',
                    async: true,
                    success: function(response) {
                        if(response){
                            Swal.fire({
                                title: 'Registro Removido Correctamente ' ,
                                icon: 'success',
                                showCancelButton: false,
                                confirmButtonColor: '#3085d6',
                                cancelButtonColor: '#d33',
                                confirmButtonText: 'OK'
                                }).then((result) => {
                                if (result.isConfirmed) {
                                    location.reload();
                                    }
                                })
                            }
                        },
                    error: function(response) {
                        //Swal.fire("Oops", "No se ha podido guardar!", "error");
                    }
                    }).done(function(data) {
                        //CargarDatos(nMes,annio);
                    });
                },
            allowOutsideClick: () => !Swal.isLoading()
        });

    }

    function Edit_form(usr) {

        $("#usModalTitle").text("Editar usuario");
        $('#modal_xl_add_user').modal('show');
        $("#txtFullName").val(usr.nombre);
        $("#txtUserName").val(usr.email);
        $("#txtPhone").val(usr.Phone);
        $("#id_estado").html(usr.id);
        $("#txtPassWord_one").val("pwd-hide");
        $("#txtPassWord_two").val("pwd-hide");
        $("#txtComentario").val(usr.Comment);
        $("#sclPrivi").val(usr.id_rol).change();
        $("#sclZona").val(usr.id_zona).change();

        var ZonasPromotor = (usr.zonas_promotor || []).map(function (z) { return String(z.id_zona); });
        $("#sclZonasPromotor").val(ZonasPromotor).trigger('change');
        ToggleZonas();
    }

    function Save_Form() {

        var Permiso     = $("#sclPrivi option:selected").val();  
        var Zona        = $("#sclZona option:selected").val();  
        var FullName    = $("#txtFullName").val();   
        var UserName    = $("#txtUserName").val();  
        var Phone       = $("#txtPhone").val();   
        var Pass01      = $("#txtPassWord_one").val();
        var Pass02      = $("#txtPassWord_two").val();
        var Commit      = $("#txtComentario").val();
        var Estado      = $("#id_estado").text();
        var Zonas       = $("#sclZonasPromotor").val() || [];

        const Formulario = {
            Permiso     : isValue(Permiso, 'N/D', true),
            Phone       : isValue(Phone, 'N/D', true),
            Zona        : isValue(Zona, 0, true),
            Nombre      : isValue(FullName, 'N/D', true),
            Usuario     : isValue(UserName, 'N/D', true),
            Contrasena  : isValue(Pass01, 'N/D', true),
            Estado      : isValue(Estado, 'N/D', true),
            Commit      : isValue(Commit, 'N/D', true),
            Zonas       : (Permiso == 4 || Permiso == 6) ? Zonas : [],
            _token      : "{{ csrf_token() }}"
        };

        if (Permiso == 6 && Zonas.length === 0) {
            Swal.fire("Oops", "Asigne al menos una ruta al usuario Rotativo.", "error");
            return;
        }

        const claveEncontrada = Object.keys(Formulario).find((clave) => Formulario[clave] === 'N/D');



        if (claveEncontrada) {
            Swal.fire({
                title: '<strong>REQUERIDO: <u>' + claveEncontrada + '</u></strong>',
                icon: 'error',
                showCloseButton: true,
                showCancelButton: false,
                focusConfirm: false,
            })
        } else {
            if (Pass01 !== Pass02) {
                Swal.fire("Oops", "Contraseña no Coincide!", "error");
            } else if ( Pass01 && Pass02) {
                $.ajax({
                    url: "AddNewUser",
                    type: 'post',
                    data: Formulario,
                    async: true,
                    success: function(response) {
                        if (response && response.success === false) {
                            Swal.fire("Oops", response.message, "error");
                        } else if (response) {
                            Swal.fire({
                                title: 'Registro procesado Correctamente ',
                                icon: 'success',
                                showCancelButton: false,
                                confirmButtonColor: '#3085d6',
                                cancelButtonColor: '#d33',
                                confirmButtonText: 'OK'
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    location.reload();
                                }
                            })
                        }
                    },
                    error: function(response) {
                    }
                }).done(function(data) {
                });

            
            
            } 
            
        }
        
    }

    // El servidor alterna el estado (LockUser); el texto ahora depende de si está activo
    function Lock(IdUser, EstaActivo){

        var bloquear = (EstaActivo !== false);

        Swal.fire({
            title: bloquear ? '¿Bloquear a este usuario?' : '¿Desbloquear a este usuario?',
            text: bloquear ? 'No podrá iniciar sesión hasta que se desbloquee.' : 'Podrá volver a iniciar sesión.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: bloquear ? 'Sí, bloquear' : 'Sí, desbloquear',
            cancelButtonText: 'Cancelar',
            target: document.getElementById('mdlMatPrima'),
            showLoaderOnConfirm: true,
            preConfirm: () => {
                $.ajax({
                    url: "LockUser",
                    data: {
                        IdUser  : IdUser,
                        _token  : "{{ csrf_token() }}" 
                    },
                    type: 'post',
                    async: true,
                    success: function(response) {
                        if(response){
                            Swal.fire({
                                title: bloquear ? 'Usuario bloqueado' : 'Usuario desbloqueado',
                                icon: 'success',
                                showCancelButton: false,
                                confirmButtonColor: '#3085d6',
                                cancelButtonColor: '#d33',
                                confirmButtonText: 'OK'
                                }).then((result) => {
                                if (result.isConfirmed) {
                                    location.reload();
                                    }
                                })
                            }
                        },
                    error: function(response) {
                        //Swal.fire("Oops", "No se ha podido guardar!", "error");
                    }
                    }).done(function(data) {
                        //CargarDatos(nMes,annio);
                    });
                },
            allowOutsideClick: () => !Swal.isLoading()
        });

    }

    $("#btn_save_user").click(function(){
        Save_Form();        
    });

</script>