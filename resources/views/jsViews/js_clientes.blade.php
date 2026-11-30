<script type="text/javascript">
    $(document).ready(function () {
        var currentPath = window.location.pathname;
        // La zona seleccionada ya viene marcada desde el servidor

        $('[data-mask]').inputmask()
    
        $('#reservationdate').datetimepicker({
            format: 'DD/MM/YYYY'
        });

        var userRole = $("#id_rol_user").text();

        // Supervisor (rol 5): puede exportar a Excel solo la lista de Clientes Inactivos
        var ExportInactivos = {{ (($Titulo ?? '') === 'Clientes Inactivos' && in_array(Session::get('rol'), [5])) ? 'true' : 'false' }};

        // En Clientes Activos no se ofrece "Copiar" (solo Excel y PDF)
        var EsActivos = {{ ($Titulo ?? '') === 'Clientes Activos' ? 'true' : 'false' }};

        $('#id_select_zona').change(function() {
            // Reemplaza el último segmento (/Activos/3 -> /Activos/12); funciona con ids de 2+ dígitos
            // y conserva el filtro de fechas (?desde=&hasta=) si lo hay
            window.location.href = currentPath.replace(/\/[^\/]*$/, '/' + this.value) + window.location.search;
        });

        // Inactivos: filtro por fecha en que el cliente quedó inactivo (se aplica en el servidor)
        function aplicarFechas(desde, hasta) {
            var params = [];
            if (desde) params.push('desde=' + desde);
            if (hasta) params.push('hasta=' + hasta);
            window.location.href = currentPath + (params.length ? '?' + params.join('&') : '');
        }
        // Mismo datepicker del sistema (tempusdominus), en DD/MM/YYYY; a la URL va en YYYY-MM-DD
        $('#dt-flt-desde, #dt-flt-hasta').datetimepicker({
            format: 'DD/MM/YYYY',
            useCurrent: false,      // no autollenar con hoy al abrir (recargaría la página)
            maxDate: moment().endOf('day')
        });
        function fechaIso(sel) {
            var m = moment($(sel).val(), 'DD/MM/YYYY', true);
            return m.isValid() ? m.format('YYYY-MM-DD') : '';
        }
        // Primero se elige el rango y luego se aplica con el botón Filtrar
        $('#fltAplicar').on('click', function () {
            var desde = fechaIso('#fltDesde');
            var hasta = fechaIso('#fltHasta');
            if (!desde || !hasta) {
                Swal.fire('Rango incompleto', 'Selecciona la fecha "desde" y la fecha "hasta".', 'warning');
                return;
            }
            if (desde > hasta) {
                Swal.fire('Rango inválido', 'La fecha "desde" no puede ser mayor que "hasta".', 'warning');
                return;
            }
            aplicarFechas(desde, hasta);
        });
        $('#fltLimpiar').on('click', function () { aplicarFechas('', ''); });

        var tblClientes = $("#tbl_clientes").DataTable({
            "responsive": false,          // en celular cada fila se muestra como tarjeta (clientes.css)
            "lengthChange": false,
            "autoWidth": false,
            "info": true,
            "pageLength": 25,
            "dom": "rt<'cli-pager'ip>",
            "language": {
                "zeroRecords": "No hay clientes que coincidan con la búsqueda",
                "info": "_START_–_END_ de _TOTAL_",
                "infoEmpty": "0 clientes",
                "infoFiltered": "(de _MAX_)",
                "paginate": {
                    "first": "Primera",
                    "last": "Última",
                    "next": "Siguiente",
                    "previous": "Anterior"
                },
                "emptyTable": "No hay clientes en esta lista",
                "search": "Buscar"
            },
            // Un solo botón "Exportar" con menú (en celular ocupa poco espacio)
            "buttons": (userRole == 1) ? [{
                extend: 'collection',
                text: '<i class="fas fa-download" aria-hidden="true"></i><span class="cli-export-label">Exportar</span>',
                titleAttr: 'Exportar lista',
                className: 'cli-export-btn',
                buttons: (EsActivos ? [] : [
                    { extend: 'copy',  text: '<i class="far fa-copy" aria-hidden="true"></i> Copiar' }
                ]).concat([
                    { extend: 'excel', text: '<i class="far fa-file-excel" aria-hidden="true"></i> Excel' },
                    { extend: 'pdf',   text: '<i class="far fa-file-pdf" aria-hidden="true"></i> PDF' }
                ])
            }] : (ExportInactivos ? [{
                extend: 'excel',
                text: '<i class="far fa-file-excel" aria-hidden="true"></i><span class="cli-export-label">Excel</span>',
                titleAttr: 'Exportar a Excel',
                className: 'cli-export-btn',
                title: 'Clientes Inactivos',
                exportOptions: { columns: [1, 2, 3, 4, 5, 6, 7] } // incluye "Inactivo desde"; sin la columna de acciones
            }] : [ ]),
            columnDefs: [
                { visible: false, targets: 0 },
            ],
            "drawCallback": function(settings) {
                var api = this.api();
                var rows = api.rows({ page: 'current' }).nodes();
                var last = null;

                var alDiaCount = 0;
                var moraCount = 0;
                var vencidoCount = 0;

                $.each(api.column(0, { page: 'all' }).data(), function (_, group) {
                    switch (group) {
                        case 'AL DIA':  alDiaCount++; break;
                        case 'EN MORA': moraCount++; break;
                        case 'VENCIDO': vencidoCount++; break;
                    }
                });
                $("#id_al_dia_count").text(alDiaCount);
                $("#id_al_mora_count").text(moraCount);
                $("#id_al_vencido_count").text(vencidoCount);
                

                var etiquetas = { 'AL DIA': 'Al día', 'EN MORA': 'En mora', 'VENCIDO': 'Vencido', 'INACTIVO': 'Inactivo' };
                api.column(0, { page: 'current' }).data().each(function(group, i) {
                    if (last !== group) {
                        var tono = 'neutral';
                        if (group === 'AL DIA')  tono = 'success';
                        if (group === 'EN MORA') tono = 'danger';
                        if (group === 'VENCIDO') tono = 'warning';

                        $(rows).eq(i).before(
                            '<tr class="group cli-group cli-group--' + tono + '"><td colspan="13">' +
                            '<span class="cli-dot" aria-hidden="true"></span>' + (etiquetas[group] || group) +
                            '</td></tr>'
                        );
                        last = group;
                    }
                });

            },


        });
        tblClientes.buttons().container().appendTo('#cliExport');

        // Búsqueda propia (campo grande, pensado para el celular)
        var tBusqueda = null;
        $('#cliSearch').on('input', function () {
            var q = this.value;
            clearTimeout(tBusqueda);
            tBusqueda = setTimeout(function () { tblClientes.search(q).draw(); }, 150);
        });

        // Filtro por estado (Todos / Al día / En mora / Vencido)
        $('.cli-filter').on('click', function () {
            var estado = $(this).data('estado');
            $('.cli-filter').attr('aria-pressed', 'false');
            $(this).attr('aria-pressed', 'true');
            tblClientes.column(0).search(estado ? '^' + estado + '$' : '', true, false).draw();
        });

        $("#btn_update_credito").click(function(){
            
                var Municipio_  = $("#edtMunicipio option:selected").val();  
                var Zona_       = $("#edtZonas option:selected").val();  

                var Nombre_      = $("#edtNombre").val();   
                var Apellido_    = $("#edtApellido").val();   
                var Cedula_      = $("#edtCedula").val();
                var Tele_        = $("#edtTelefono").val();
                var Dire_        = $("#edtDireccion").val();
                var IdCl_        = $("#edtIdClient").text();

                Municipio_      = isValue(Municipio_,'N/D',true)            
                Nombre_         = isValue(Nombre_,'N/D',true)
                Apellido_       = isValue(Apellido_,'N/D',true)
                Cedula_         = isValue(Cedula_,'000-000000-00000',true)
                Tele_           = isValue(Tele_,'00-0000-0000',true)
                Dire_           = isValue(Dire_,'N/D',true)

                if(Municipio_ ==='N/D'||Nombre_ === 'N/D' || Apellido_ ==='N/D'){
                    Swal.fire("Oops", "Datos no Completos", "error");
                }else{
                    $.ajax({
                        url: "../editClient",
                        type: 'post',
                        data: {
                            IdCl_:IdCl_,
                            Municipio_   : Municipio_,
                            Zona_        : Zona_,
                            Nombre_      : Nombre_,
                            Apellido_    : Apellido_ , 
                            Cedula_      : Cedula_,
                            Tele_        : Tele_,
                            Dire_        : Dire_,
                            _token  : "{{ csrf_token() }}" 
                        },
                        async: true,
                        success: function(response) {
                            if(response){
                                Swal.fire({
                                title: 'Correcto',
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
                            Swal.fire("Oops", "No se ha podido guardar!", "error");
                        }
                    }).done(function(data) {
                        //location.reload();
                    });

                
            }

        })


        $("#btn_save_credito").click(function(){

            var DateOPen      = $("#dtApertura").val(); 
            const fechaAnalizada = moment(DateOPen, 'DD/MM/YYYY');

            var DiaSemana_  = $("#slDiaVisita option:selected").val();  
            var Municipio_  = $("#selMunicipio option:selected").val();  
            var Zona_       = $("#selZona option:selected").val();
            var Promotor    = $("#slPromotor option:selected").val();

            var Nombre_      = $("#txtNombre").val();   
            var Apellido_    = $("#txtApellido").val();   
            var Cedula_      = $("#txtCedula").val();
            var Tele_        = $("#txtTelefono").val();
            var Dire_        = $("#txtDireccion").val();
           

            var Monto_     = $("#txtMonto").val();   
            var Plato_     = $("#txtPlazo").val();   
            var Interes_   = $("#txtInteres").val();
            var Cuotas_    = $("#txtCuotas").val();

            var Total_     = $("#txtTotal").val();
            var vlCuota    = $("#txtVlCuota").val();
            var vlInteres  = $("#txtIntereses").val();
            var InteresesPorCuota  = $("#txtInteresesPorCuota").val();
            var Saldos_    = $("#txtSaldos").val();

            Promotor        = isValue(Promotor,0,true)
        
            DiaSemana_      = isValue(DiaSemana_,'N/D',true)
            Municipio_      = isValue(Municipio_,'N/D',true)            
            Nombre_         = isValue(Nombre_,'N/D',true)
            Apellido_       = isValue(Apellido_,'N/D',true)
            Cedula_         = isValue(Cedula_,'000-000000-00000',true)
            Tele_           = isValue(Tele_,'00-0000-0000',true)
            Dire_           = isValue(Dire_,'N/D',true)


            if(DiaSemana_ === 'N/D' || Municipio_ ==='N/D'||Nombre_ === 'N/D' || Apellido_ ==='N/D'){
                Swal.fire("Oops", "Datos no Completos", "error");
            }else{
                $.ajax({
                url: "../SaveNewCredito",
                type: 'post',
                data: {
                    DiaSemana_   : DiaSemana_,
                    Municipio_   : Municipio_,
                    Zona_        : Zona_,
                    Promotor_    : Promotor,
                    Nombre_      : Nombre_,
                    Apellido_    : Apellido_ , 
                    Cedula_      : Cedula_,
                    Tele_        : Tele_,
                    Dire_        : Dire_,
                    Monto_       : Monto_,  
                    Plato_       : Plato_,  
                    Interes_     : Interes_,
                    Cuotas_      : Cuotas_,
                    Total_       : Total_,
                    vlCuota      : vlCuota,
                    vlInteres    : vlInteres,
                    InteresesPorCuota:InteresesPorCuota,
                    Saldos_      : Saldos_,
                    FechaOpen    : fechaAnalizada.format('YYYY-MM-DD'),
                    _token  : "{{ csrf_token() }}" 
                },
                async: true,
                success: function(response) {
                    if(response){
                        Swal.fire({
                        title: 'Correcto',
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
                    Swal.fire("Oops", "No se ha podido guardar!", "error");
                }
            }).done(function(data) {
                //location.reload();
            });

                
            }

            
        });


        var btns = $('#txtMonto,#txtPlazo,#txtInteres,#txtCuotas');
        btns.on('keyup touchend', function(){
            var Monto_              = $("#txtMonto").val();   
            var Plato_              = $("#txtPlazo").val();   
            var Interes_            = $("#txtInteres").val();
            var Cuotas_             = $("#txtCuotas").val();
            var DiaSemana_  = $("#slDiaVisita option:selected").val();  
            

            Monto_         = numeral(isValue(Monto_,0,true)).format('0.00')
            Cuotas_        = numeral(isValue(Cuotas_,0,true)).format('0.00')
            Interes_       = numeral(isValue(Interes_,0,true)).format('0.00')
            Plato_        = numeral(isValue(Plato_,0,true)).format('0.00')

            Total_         = ((Monto_ * (Interes_ / 100) * parseFloat(Plato_) ) + parseFloat(Monto_))

            vlCuota        = Total_ / parseFloat(Cuotas_);
            vlCuota        = numeral(isValue(vlCuota,0,true)).format('00.00')

            vlInteres      = parseFloat(Total_) - parseFloat(Monto_)
            vlInterePorCuota  = parseFloat(vlInteres) / parseFloat(Cuotas_)
            vlInterePorCuota        = numeral(isValue(vlInterePorCuota,0,true)).format('0.00')

            $("#txtTotal").val(Total_);
            $("#txtVlCuota").val(vlCuota);
            $("#txtIntereses").val(vlInteres);
            $("#txtSaldos").val(Total_);
            $("#txtInteresesPorCuota").val(vlInterePorCuota);
        });

        btns.on('keyup', function(e){
            if(isNumberKey(e)){
                var Monto_              = $("#txtMonto").val();   
                var Plato_              = $("#txtPlazo").val();   
                var Interes_            = $("#txtInteres").val();
                var Cuotas_             = $("#txtCuotas").val();
                

                Monto_         = numeral(isValue(Monto_,0,true)).format('0.00')
                Cuotas_        = numeral(isValue(Cuotas_,0,true)).format('0.00')
                Interes_       = numeral(isValue(Interes_,0,true)).format('0.00')
                Plato_        = numeral(isValue(Plato_,0,true)).format('0.00')

                Total_         = ((Monto_ * (Interes_ / 100) * parseFloat(Plato_) ) + parseFloat(Monto_))

                vlCuota        = Total_ / parseFloat(Cuotas_);
                vlCuota        = numeral(isValue(vlCuota,0,true)).format('00.00')

                vlInteres      = parseFloat(Total_) - parseFloat(Monto_)
                vlInterePorCuota  = parseFloat(vlInteres) / parseFloat(Cuotas_)
                vlInterePorCuota        = numeral(isValue(vlInterePorCuota,0,true)).format('0.00')

                $("#txtTotal").val(Total_);
                $("#txtVlCuota").val(vlCuota);
                $("#txtIntereses").val(vlInteres);
                $("#txtSaldos").val(Total_);
                $("#txtInteresesPorCuota").val(vlInterePorCuota);

            }

        });
    })

    function rmItem(IdElem){

        var vTable  = "Tbl_Clientes" ; 
        var nmCamp  = "id_clientes" ; 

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
                    url: "../rmElem",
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

    function isNumberKey(evt){
        var charCode = (evt.which) ? evt.which : event.keyCode
        if (charCode != 46 && charCode > 31 && (charCode < 48 || charCode > 57))
            return false;

        return true;
    }

    function eCliente(c) {
        dta_table = [];
        const Estados ={
            "1" : "ACTIVO",
            "2" : "MORA", 
            "3" : "VENCIDO",
            "4" : "INACTIVO"
        }
        const Colors ={
            "1" : "bg-success",
            "2" : "bg-danger", 
            "3" : "bg-warning",
            "4" : ""
        }

        $("#edtNombre").val(c.nombre);
        $("#edtApellido").val(c.apellidos);
        $("#edtTelefono").val(c.telefono);
        $("#edtCedula").val(c.cedula);
        $("#edtMunicipio").val(c.id_municipio).change();
        $("#edtZonas").val(c.id_zona).change();    
        $("#edtDireccion").text(c.direccion_domicilio);

        $('#mdl_edit_cliente').modal('show');
        Cliente_         = isValue(c.id_clientes,0,true);
        $("#edtIdClient").text(Cliente_);

        $.ajax({
            url: "../getAllCredit",
            type: 'post',
            data: {
                Cliente_   : Cliente_,
                _token  : "{{ csrf_token() }}" 
            },
            async: true,
            success: function(response) {
                response.forEach((response) => {
                    var span = `<span class="badge `+ Colors[response.estado_credito]+`  ">`+  (Estados[response.estado_credito])?? 'N/A' +`</span>`
                    dta_table.push({ 
                        id_creditos         : response.id_creditos,
                        fecha_apertura      : moment(response.fecha_apertura).format('DD/MM/YYYY'),
                        fecha_ultimo_abono  : moment(response.fecha_ultimo_abono).format('DD/MM/YYYY'),
                        saldo               : numeral(isValue(response.saldo,0,true)).format('0,00.00'),
                        total               : numeral(isValue(response.total,0,true)).format('0,00.00'),
                        estado_credito      : span,
                        disabled            : response.disabled
                    })
                });
                
                dta_header = [
                    {"title": "#","data": "id_creditos"},                         
                    {"title": "Fecha Apertura","data": "fecha_apertura"}, 
                    {"title": "Ultm Abono","data": "fecha_ultimo_abono"},                                     
                    {"title": "SALDO","data": "saldo"},
                    {"title": "TOTAL","data": "total"},
                    {"title": "ESTADO","data": "estado_credito"},                    
                    {"title": "","data": "estado_credito", "render": function(data, type, row, meta) {    
                    return`
                    <div class="card-tools">
                        `+ row.disabled +`
                        <button type="button" class="btn btn-block bg-gradient-primary" onClick="ChanceStatus(`+ row.id_creditos +`)">CAMBIAR</button>
                    </div>
                        `;
                    }}
                ]

                dta_columnDefs = [
                    {"visible": false,"searchable": false,"targets": []},
                    {"className": "align-middle dt-right", "targets": []},
                    {"width": "40%","targets": [1]},
                    {"className": "align-middle dt-center", "targets": []},
                ]
                
                table_render('#tblCreditosCliente',dta_table,dta_header,dta_columnDefs,false)
                
            },
            error: function(response) {
                Swal.fire("Oops", "No se ha podido guardar!", "error");
            }
        }).done(function(data) {
            //location.reload();
        });
    }

    function ArchivarCliente(c,p) {
        Cliente_         = isValue(c,0,true);

        var Path_Url = (p == 1) ? "../ArchivarClient" : "../UnArchivarClient" ;


        Swal.fire({
            title: '¿Estas Seguro ?',
            text: "¡Se removera la informacion permanentemente!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Si!',
            showLoaderOnConfirm: true,
            preConfirm: () => {
                $.ajax({
                    url: Path_Url,
                    data: {
                        Cliente_   : Cliente_,
                        _token  : "{{ csrf_token() }}" 
                    },
                    type: 'post',
                    async: true,
                    success: function(response) {
                        if(response){
                            Swal.fire({
                                title: response.message ,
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
                        location.reload();
                    });
                },
            allowOutsideClick: () => !Swal.isLoading()
        });

        

    }
    
    

    function ChanceStatus(Credito) {
        Swal.fire({
            title: 'Que estado desea Aplicar',
            input: 'select',
            inputOptions: {
                'Estados': {
                    1: 'Activo',
                    2: 'Mora',
                    3: 'Vencido',
                    4: 'Inactivo'
                },
            },
            inputPlaceholder: 'Seleccin un Estado',
            showCancelButton: true,
            inputValidator: (value) => {

                Value_         = isValue(value,0,true)
                Credi_         = isValue(Credito,0,true)

                $.ajax({
                    url: "../ChanceStatus",
                    type: 'post',
                    data: {
                        Credi_      : Credi_,
                        Value_      : Value_,
                        _token  : "{{ csrf_token() }}" 
                    },
                    async: true,
                    success: function(response) {

                        if(response){
                            Swal.fire({
                                title: 'Registro Actualizado Correctamente ' ,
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
        })
    }
    function EditarCredito(Credito) {

        window.location.href = "../EditarCredito/"+Credito;
        
    }

    function table_render(Table,datos,Header,columnDefs,Filter){
        var userRole = $("#id_rol_user").text();
        TableExcel = $(Table).DataTable({
            "data": datos,
            "destroy": true,
            "info": false,
            responsive: true,
            "bPaginate": true,
            "order": [
                [0, "desc"]
            ],
            "lengthMenu": [
                [7, -1],
                [7, "Todo"]
            ],
            "language": {
                "zeroRecords": "NO HAY COINCIDENCIAS",
                "paginate": {
                    "first": "Primera",
                    "last": "Última ",
                    "next": "Siguiente",
                    "previous": "Anterior"
                },
                "lengthMenu": "MOSTRAR _MENU_",
                "emptyTable": "-",
                "search": "BUSCAR"
            },
            'columns': Header,
            "columnDefs": columnDefs,
            "buttons": (userRole == 1) ? ["copy", "excel", "pdf"] : [ ],
            rowCallback: function( row, data, index ) {
                if ( data.Index == 'N/D' ) {
                    $(row).addClass('table-danger');
                } 
            }
        }).buttons().container().appendTo(Table+'_wrapper .col-md-6:eq(0)');
        if(!Filter){
            $(Table+"_length").hide();
            $(Table+"_filter").hide();
        }

    }


</script>