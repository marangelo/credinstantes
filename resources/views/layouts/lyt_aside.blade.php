
  <!-- Navbar -->
  <nav class="main-header navbar navbar-expand navbar-dark">
    <!-- Left navbar links -->
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
      </li>
    </ul>

    <!-- Right navbar links -->
    <ul class="navbar-nav ml-auto">
      {{-- Cambio de tema claro / oscuro (public/js/ui.js) --}}
      <li class="nav-item d-flex align-items-center mr-1">
        <button type="button" class="theme-toggle" id="themeToggle" aria-label="Cambiar tema" title="Cambiar tema claro / oscuro">
          <i class="fas fa-moon ti-moon" aria-hidden="true"></i><i class="fas fa-sun ti-sun" aria-hidden="true"></i>
        </button>
      </li>


      <!-- Messages Dropdown Menu -->
      <li class="nav-item dropdown"></li>

      <!-- <li class="nav-item dropdown" >
        <a class="nav-link" data-toggle="dropdown" href="#">
          <i class="far fa-bell"></i>
          <span class="badge badge-danger navbar-badge">7</span>
        </a>
        <div class="dropdown-menu dropdown-menu-xl dropdown-menu-right">
            @for ($i = 0; $i < 7; $i++)
              <a href="#" class="dropdown-item">
                <div class="media">
                  <img src="{{ asset('img/user.png')}}" alt="User Avatar" class="img-size-50 mr-3 img-circle">
                    <div class="media-body">
                      <h3 class="dropdown-item-title">
                        ALBA LUZ SANDOVAL CUBILLO
                        <span class="float-right text-sm text-primary"><i class="fas fa-edit"></i></span>
                      </h3>
                      <p class="text-sm">Solicitud de edicion de info...</p>
                      <span class="text-sm text-muted"><i class="far fa-clock mr-1"></i> IVIS VARGAS (PN) - 7:30 PM today</span>
                  </div>
                </div>
              </a>
            @endfor
          <div class="dropdown-divider"></div>
          <a href="#" class="dropdown-item dropdown-footer">Todas las Notificaciones</a>
        </div>
      </li> -->

      <li class="nav-item">
        <a class="nav-link" href="{{route('logout')}}">
          <i class="nav-icon fas fa-sign-out-alt"></i>
        </a>
      </li>
      
      
    </ul>
  </nav>
  <!-- /.navbar -->
  <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    <a href="#!" class="brand-link">
      <img src="{{ asset('img/Logo.png') }}" alt="Logo" class="brand-image img-circle elevation-3" style="opacity: .8">
      <span class="brand-text font-weight-light">CREDIN$TANTE</span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
      <div class="card-header">
        <div class="user-block">
          <img class="img-circle" src="{{ asset('img/user.png')}}" alt="User Image">
          <span class="username"><a href="#">{{Session::get('name_session')}}</a></span>
          <span class="description mt-1" id="chance_password">Cambiar Contraseña</span>
        </div>
      </div>

      <!-- Sidebar Menu -->
      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
        @if (in_array(Session::get('rol'), [1, 2, 3, 5, 6]))
        
          <li class="nav-item">
            <a href="{{ route('Dashboard')}}" class="nav-link">
              <i class="nav-icon fas fa-tachometer-alt"></i>
              <p>
                INDICADORES
              </p>
            </a>
          </li>        
          @endif
          <li class="nav-item menu-open">
              <a href="#" class="nav-link {{ (request()->is('Activos/*')) ? 'active' : '' }}">
                <i class="nav-icon fas fa-table"></i>
                  <p>Clientes<i class="fas fa-angle-left right"></i></p>
              </a>
              <ul class="nav nav-treeview">
                @if (in_array(Session::get('rol'), [2, 6]))
                <li class="nav-item">
                  <a href="{{route('ViewDesembolsados')}}" class="nav-link {{ (request()->is('ViewDesembolsados')) ? 'active' : '' }}" >
                    <i class="fas fa-user nav-icon"></i><p>Des. Gestor</p>
                  </a>
                </li>
                @endif
                <li class="nav-item">
                    <a href="../Activos/0" class="nav-link {{ (request()->is('Activos/*')) ? 'active' : '' }} ">
                        <i class="fas fa-user nav-icon"></i>
                        <p>Activos</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="../Inactivos/0" class="nav-link {{ (request()->is('Inactivos/*')) ? 'active' : '' }} ">
                        <i class="fas fa-user nav-icon"></i>
                        <p>Inactivos</p>
                    </a>
                </li>
                @if (in_array(Session::get('rol'), [1, 5]))
                <li class="nav-item">
                  <a href="../ClientesNA/-1" class="nav-link {{ (request()->is('ClientesNA/*')) ? 'active' : '' }}" >
                    <i class="nav-icon fas fa-user nav-icon"></i>
                    <p>Clientes. N/A</p>
                  </a>
                </li>
                @endif
                @if (in_array(Session::get('rol'), [2, 6]))
                <li class="nav-item">
                    <a href="{{ route('RecuperacionCobro')}}" class="nav-link {{ (request()->is('RecuperacionCobro')) ? 'active' : '' }} ">
                        <i class="fas fa-user nav-icon"></i>
                        <p>Recuperacion</p>
                    </a>
                </li>

                <li class="nav-header">MOVIMIENTOS</li>
                
                <li class="nav-item menu-open">
                  <a href="#" class="nav-link {{ (request()->is('Solicitudes')) ? 'active' : '' }}">
                    <i class="nav-icon fas fa-table"></i>
                      <p>Solicitudes<i class="fas fa-angle-left right"></i></p>
                  </a>
                  <ul class="nav nav-treeview">
                    <li class="nav-item">
                        <a href="{{ route('Solicitudes/Lista/Nuevos')}}" class="nav-link {{ (request()->is('Nuevos')) ? 'active' : '' }} ">
                            <i class="fas fa-user nav-icon"></i>
                            <p>Nuevos</p>
                        </a>
                    </li>
                    <li class="nav-item ">
                        <a href="{{ route('Solicitudes/Lista/Renovaciones')}}" class="nav-link {{ (request()->is('Renovaciones')) ? 'active' : '' }}">
                            <i class="fas fa-user nav-icon"></i>
                            <p>Renovaciones</p>
                        </a>
                    </li>
                    <li class="nav-item">
                      <a href="{{route('Prospectos')}}"  class="nav-link {{ (request()->is('Prospectos') || request()->is('FormPospecto/*') ) ? 'active' : '' }}"  >
                        <i class="fas fa-user nav-icon"></i>
                        <p>Clientes Prospectos</p>
                      </a>
                    </li>
                  </ul>
                </li>
               

                @endif
              </ul>
          </li>
          @if (in_array(Session::get('rol'), [1]))
          <li class="nav-item {{ (request()->is('Ruleta*')) ? 'menu-open' : '' }}">
            <a href="#" class="nav-link {{ (request()->is('Ruleta*')) ? 'active' : '' }}">
              <i class="nav-icon fas fa-dharmachakra"></i>
              <p>Ruleta<i class="fas fa-angle-left right"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
                <a href="{{ route('Ruleta') }}" class="nav-link {{ (request()->is('Ruleta')) ? 'active' : '' }}">
                  <i class="fas fa-chart-pie nav-icon"></i>
                  <p>Dashboard</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('RuletaPromociones') }}" class="nav-link {{ (request()->is('RuletaPromociones')) ? 'active' : '' }}">
                  <i class="fas fa-tags nav-icon"></i>
                  <p>Promociones</p>
                </a>
              </li>
            </ul>
          </li>
          @endif
          <li class="nav-item">
            <a href="{{ route('Notificaciones') }}" class="nav-link {{ (request()->is('Notificaciones')) ? 'active' : '' }}">
              <i class="nav-icon fas fa-bell"></i>
              <p>Notificaciones</p>
            </a>
          </li>
          @if (in_array(Session::get('rol'), [1, 5]))
          <li class="nav-item">
              <a href="#" class="nav-link {{ (request()->is('Reporte')) ? 'active' : '' }}">
                <i class="nav-icon fas fa-file-invoice-dollar"></i>
            
                <p>
                  Reportes
                  <i class="fas fa-angle-left right"></i>
                </p>
              </a>
            
              <ul class="nav nav-treeview">
                <li class="nav-item">
                  <a href="{{route('MetricasPromotor')}}" class="nav-link {{ (request()->is('MetricasPromotor')) ? 'active' : '' }}" >
                    <i class="fas fa-chart-bar nav-icon"></i>
                    <p>Promotores</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="{{route('SolicDenegadas')}}" class="nav-link {{ (request()->is('SolicDenegadas')) ? 'active' : '' }}" >
                    <i class="fas fa-ban nav-icon"></i>
                    <p>Solic. Denegadas</p>
                  </a>
                </li>

                @if (in_array(Session::get('rol'), [1]))
                <li class="nav-item">
                  <a href="{{route('LoginLog')}}" class="nav-link {{ (request()->is('LoginLog')) ? 'active' : '' }}" >
                    <i class="fas fa-history nav-icon"></i>
                    <p>Reporte Accesos</p>
                  </a>
                </li>
                @endif

                @if (in_array(Auth::id(), [7, 32]))
                <li class="nav-item">
                  <a href="{{route('MonitoreoActividad')}}" class="nav-link {{ (request()->is('MonitoreoActividad')) ? 'active' : '' }}" >
                    <i class="fas fa-desktop nav-icon"></i>
                    <p>Monitoreo de Actividad</p>
                  </a>
                </li>
                @endif

                <li class="nav-item">
                    <a href="{{route('Visitar')}}" class="nav-link {{ (request()->is('Visitar')) ? 'active' : '' }}" >
                        <i class="fas fa-clipboard-list nav-icon"></i>
                        <p>Visitar</p>
                    </a>
                </li>

                @if (in_array(Session::get('rol'), [1]))
                <li class="nav-item">
                  <a href="{{route('Abonos')}}" class="nav-link {{ (request()->is('Abonos')) ? 'active' : '' }}" >
                    <i class="fas fa-money-bill-wave nav-icon"></i>
                    <p>Ingresos</p>
                  </a>
                </li>
                @endif
                <li class="nav-item">
                  <a href="{{route('Morosidad')}}" class="nav-link {{ (request()->is('Morosidad')) ? 'active' : '' }}" >
                    <i class="fas fa-exclamation-triangle nav-icon"></i>
                    <p>Morosidad</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="{{route('Arqueos')}}" class="nav-link {{ (request()->is('Arqueos')) ? 'active' : '' }}" >
                    <i class="fas fa-cash-register nav-icon"></i>
                    <p>Arqueos</p>
                  </a>
                </li>
                @if (in_array(Session::get('rol'), [1, 3]))
                <li class="nav-item">
                  <a href="{{route('Bitacora')}}" class="nav-link {{ (request()->is('Bitacora')) ? 'active' : '' }}" >
                    <i class="fas fa-book nav-icon"></i>
                    <p>Bitacora Desembolsos</p>
                  </a>
                </li>
                @endif
                <li class="nav-item">
                  <a href="{{route('ArqueosPromotor')}}" class="nav-link {{ (request()->is('ArqueosPromotor')) ? 'active' : '' }}" >
                    <i class="fas fa-cash-register nav-icon"></i>
                    <p>Arqueos Prom.</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="{{route('ProxVencer')}}" class="nav-link {{ (request()->is('ProxVencer')) ? 'active' : '' }}" >
                    <i class="fas fa-clock nav-icon"></i>
                    <p>Prox. Vencer</p>
                  </a>
                </li>
                @if (in_array(Session::get('rol'), [1, 3, 5]))
                <li class="nav-item">
                  <a href="{{route('Historial')}}" class="nav-link {{ (request()->is('Historial') || request()->is('CreditoPrint/*') ) ? 'active' : '' }}" >
                    <i class="fas fa-dollar-sign nav-icon"></i>
                    <p>Historial. Pagos</p>
                  </a>
                </li>
                @endif
                <!--
                <li class="nav-item">
                  <a href="{{route('Dispensa')}}" class="nav-link {{ (request()->is('Dispensa')) ? 'active' : '' }}" >
                    <i class="fas fa-dollar-sign nav-icon"></i>
                    <p>Dispensa</p>
                  </a>
                </li>
                 -->
              </ul>
          </li>
          
          <li class="nav-header">MOVIMIENTOS</li>
            <li class="nav-item menu-open">
              <a href="#" class="nav-link {{ (request()->is('Solicitudes')) ? 'active' : '' }}">
                <i class="nav-icon fas fa-table"></i>
                  <p>Solicitudes<i class="fas fa-angle-left right"></i></p>
              </a>
              <ul class="nav nav-treeview">
                <li class="nav-item">
                    <a href="{{ route('Solicitudes/Lista/Nuevos')}}" class="nav-link  {{ (request()->is('Nuevos')) ? 'active' : '' }}">
                        <i class="fas fa-user nav-icon"></i>
                        <p>Nuevos</p>
                    </a>
                </li>
                <li class="nav-item ">
                    <a href="{{ route('Solicitudes/Lista/Renovaciones')}}" class="nav-link {{ (request()->is('Renovaciones')) ? 'active' : '' }}">
                        <i class="fas fa-user nav-icon"></i>
                        <p>Renovaciones</p>
                    </a>
                </li>
                <li class="nav-item">
                  <a href="{{route('Prospectos')}}"  class="nav-link {{ (request()->is('Prospectos') || request()->is('FormPospecto/*') ) ? 'active' : '' }}"  >
                    <i class="fas fa-user nav-icon"></i>
                    <p>Clientes Prospectos</p>
                  </a>
                </li>
                
              </ul>
            </li>

         
          @if (in_array(Session::get('rol'), [1, 3]))
          <li class="nav-header">FINANZAS</li>
          
          <li class="nav-item" >
            <a href="{{route('Payrolls', ['month' => date('n'), 'year' => date('Y')])}}" class="nav-link {{ (request()->is('Payrolls') || request()->is('EditPayrolls/*') ) ? 'active' : '' }}" >
              <i class="nav-icon fas fa-money-check-alt"></i>
              <p>Nóminas</p>
            </a>
          </li>
          <li class="nav-item" >
            <a href="{{route('Employee')}}" class="nav-link {{ (request()->is('Employee') || request()->is('AddEmployee') || request()->is('EditEmployee/*') ) ? 'active' : '' }}" >
              <i class="nav-icon fas fa-users"></i>
              <p>Colaboradores</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{route('Gastos')}}" class="nav-link {{ (request()->is('Gastos')) ? 'active' : '' }}" >
              <i class="nav-icon fas fa-dollar-sign"></i>
              <p>Gst. Operativos</p>
            </a>
          </li>
          @endif
          @if (in_array(Session::get('rol'), [1]))
          <li class="nav-item" >
            <a  href="{{route('Consolidado', ['year' => date('Y')])}}"  class="nav-link {{ (request()->is('Consolidado')) ? 'active' : '' }}" >
              <i class="nav-icon fas fa-file-invoice-dollar"></i>
              <p>Conso. Indicadores</p>
            </a>
          </li>
          @endif
          @endif
          <li class="nav-header">OPCIONES</li>
          <li class="nav-item">
              <a href="{{ route('CatalogoClientes')}}" class="nav-link {{ (request()->is('CatalogoClientes') || request()->is('FormClientes/*') ) ? 'active' : '' }}">
                  <i class="fas fa-users nav-icon"></i>
                  <p>Cat. Clientes</p>
              </a>
          </li>
          @if (in_array(Session::get('rol'), [1]))
          <li class="nav-item">
            <a href="#" class="nav-link">
              <i class="nav-icon fas fa-table"></i>
              <p>
                Catalogos
                <i class="fas fa-angle-left right"></i>
              </p>
            </a>
            
            <ul class="nav nav-treeview">
              <li class="nav-item">
                <a href="{{ route('Municipios')}}" class="nav-link {{ (request()->is('Municipios')) ? 'active' : '' }}">
                  <i class="far fa-map nav-icon"></i>
                  <p>Departamento</p>
                </a>
              </li>
              <li class="nav-item" style="display:none">
                <a href="{{ route('Departamento')}}" class="nav-link {{ (request()->is('Departamento')) ? 'active' : '' }} ">
                  <i class="far fa-map nav-icon"></i>
                  <p>Departamentos</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('DiasSemna')}}" class="nav-link {{ (request()->is('DiasSemna')) ? 'active' : '' }}">
                  <i class="far fa-calendar-plus nav-icon"></i>
                  <p>Dias de Semana</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('Zonas')}}" class="nav-link {{ (request()->is('Zonas')) ? 'active' : '' }}">
                  <i class="far fa-map nav-icon"></i>
                  <p>Zonas</p>
                </a>
              </li>

              <li>
                <a href="{{ route('Feriados')}}" class="nav-link {{ (request()->is('Feriados')) ? 'active' : '' }}">
                  <i class="far fa-calendar-plus nav-icon"></i>
                  <p>Feriados</p>
                </a>
              </li>
            </ul>
          </li>

          @endif
          @if( Session::get('rol') == '3')
          <li class="nav-item ">
              <a href="#" class="nav-link {{ (request()->is('Reporte')) ? 'active' : '' }}">
                <i class="nav-icon fas fa-file-invoice-dollar"></i>
            
                <p>
                  Reportes
                  <i class="fas fa-angle-left right"></i>
                </p>
              </a>
            
              <ul class="nav nav-treeview">
                <li class="nav-item">
                    <a href="{{route('Visitar')}}" class="nav-link {{ (request()->is('Visitar')) ? 'active' : '' }}" >
                        <i class="fas fa-clipboard-list nav-icon"></i>
                        <p>Visitar</p>
                    </a>
                </li>

                <li class="nav-item">
                  <a href="{{route('Abonos')}}" class="nav-link {{ (request()->is('Abonos')) ? 'active' : '' }}" >
                    <i class="fas fa-money-bill-wave nav-icon"></i>
                    <p>Ingresos</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="{{route('Morosidad')}}" class="nav-link {{ (request()->is('Morosidad')) ? 'active' : '' }}" >
                    <i class="fas fa-exclamation-triangle nav-icon"></i>
                    <p>Morosidad</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="{{route('Arqueos')}}" class="nav-link {{ (request()->is('Arqueos')) ? 'active' : '' }}" >
                    <i class="fas fa-cash-register nav-icon"></i>
                    <p>Arqueos</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="{{route('ArqueosPromotor')}}" class="nav-link {{ (request()->is('ArqueosPromotor')) ? 'active' : '' }}" >
                    <i class="fas fa-cash-register nav-icon"></i>
                    <p>Arqueos Prom.</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="{{route('Bitacora')}}" class="nav-link {{ (request()->is('Bitacora')) ? 'active' : '' }}" >
                    <i class="fas fa-book nav-icon"></i>
                    <p>Bitacora Desembolsos</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="{{route('Historial')}}" class="nav-link {{ (request()->is('Historial') || request()->is('CreditoPrint/*') ) ? 'active' : '' }}" >
                    <i class="fas fa-dollar-sign nav-icon"></i>
                    <p>Historial. Pagos</p>
                  </a>
                </li>
                <li class="nav-item">
                  <a href="{{route('SolicDenegadas')}}" class="nav-link {{ (request()->is('SolicDenegadas')) ? 'active' : '' }}" >
                    <i class="fas fa-ban nav-icon"></i>
                    <p>Solic. Denegadas</p>
                  </a>
                </li>                
              </ul>
              <li class="nav-header">MOVIMIENTOS</li>
              <li class="nav-item menu-open">
                  <a href="#" class="nav-link {{ (request()->is('Solicitudes')) ? 'active' : '' }}">
                    <i class="nav-icon fas fa-table"></i>
                      <p>Solicitudes<i class="fas fa-angle-left right"></i></p>
                  </a>
                  <ul class="nav nav-treeview">
                    <li class="nav-item">
                        <a href="{{ route('Solicitudes/Lista/Nuevos')}}" class="nav-link {{ (request()->is('Nuevos')) ? 'active' : '' }} ">
                            <i class="fas fa-user nav-icon"></i>
                            <p>Nuevos</p>
                        </a>
                    </li>
                    <li class="nav-item ">
                        <a href="{{ route('Solicitudes/Lista/Renovaciones')}}" class="nav-link {{ (request()->is('Renovaciones')) ? 'active' : '' }}">
                            <i class="fas fa-user nav-icon"></i>
                            <p>Renovaciones</p>
                        </a>
                    </li>
                    <li class="nav-item">
                      <a href="{{route('Prospectos')}}"  class="nav-link {{ (request()->is('Prospectos') || request()->is('FormPospecto/*') ) ? 'active' : '' }}"  >
                        <i class="fas fa-user nav-icon"></i>
                        <p>Clientes Prospectos</p>
                      </a>
                    </li>
                  </ul>
                </li>
              <li class="nav-header">FINANZAS</li>
          
          <li class="nav-item" >
            <a href="{{route('Payrolls', ['month' => date('n'), 'year' => date('Y')])}}" class="nav-link {{ (request()->is('Payrolls') || request()->is('EditPayrolls/*') ) ? 'active' : '' }}" >
              <i class="nav-icon fas fa-money-check-alt"></i>
              <p>Nóminas</p>
            </a>
          </li>
          <li class="nav-item" >
            <a href="{{route('Employee')}}" class="nav-link {{ (request()->is('Employee') || request()->is('AddEmployee') || request()->is('EditEmployee/*') ) ? 'active' : '' }}" >
              <i class="nav-icon fas fa-users"></i>
              <p>Colaboradores</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="{{route('Gastos')}}" class="nav-link {{ (request()->is('Gastos')) ? 'active' : '' }}" >
              <i class="nav-icon fas fa-dollar-sign"></i>
              <p>Gst. Operativos</p>
            </a>
          </li>
          </li>
          @endif
          
          @if (in_array(Session::get('rol'), [1, 3]))
          <li class="nav-item">
              <a href="{{ route('Usuarios')}}" class="nav-link {{ (request()->is('Usuarios')) ? 'active' : '' }}">
                  <i class="fas fa-users nav-icon"></i>
                  <p>Usuarios</p>
              </a>
          </li>
          @endif

         

          <li class="nav-item">
            <a href="{{route('logout')}}" class="nav-link">
              <i class="nav-icon fas fa-sign-out-alt"></i>
              <p>
                Salir
              </p>
            </a>
          </li>
          
        </ul>
      </nav>
      <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
  </aside>
