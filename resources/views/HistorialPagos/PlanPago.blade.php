@include('HistorialPagos.partials.print_styles')
<style>
  .plan-table { font-size: 0.72em; table-layout: fixed; width: 100%; }
  .plan-table th { width: auto !important; padding: 8px 4px 10px 0; }
  .plan-table th, .plan-table td { text-align: right; }
  .plan-table th.izq, .plan-table td.izq { text-align: left; }
  .plan-table td { padding: 7px 4px 7px 0; white-space: nowrap; }
  .plan-table tbody tr:first-child td { padding-top: 12px; }
  .estado { font-size: 0.8em; font-weight: bold; }
  .estado-pagada    { color: #2e7d32; }
  .estado-parcial   { color: #ef6c00; }
  .estado-vencida   { color: #c62828; }
  .estado-pendiente { color: #777; }
  .totales td { padding: 6px 0; font-size: 0.9em; }
</style>

<div class="page-container">
    Fecha de Impresión: {{ \Carbon\Carbon::now()->format('d/m/Y') }}
    <p>Impreso por: {{ Auth::user()->nombre }}</p>
</div>

<div class="logo-container">
    <table class="line-items-container has-bottom-border">
    <thead>
        <tr>
        <th>Info. Credito</th>
        <th>CREDINSTANTE.</th>
        <th>Monto Aprobado</th>
        </tr>
    </thead>
    <tbody>
        <tr>
        <td class="payment-info">
            <div>
            Cliente No: <strong>{{$Credito->Clientes->id_clientes}}</strong>
            </div>
            <div>
            Credito No: <strong>{{$Credito->id_creditos}}</strong>
            </div>
        </td>
        <td class="large">Plan de Pago</td>
        <td class="large total">C$  {{ number_format($Credito->monto_credito,2) }}</td>
        </tr>
    </tbody>
    </table>
</div>

<table class="invoice-info-container">
    <tr>
        <td class="client-name">{{$Credito->Clientes->nombre}} {{$Credito->Clientes->apellidos}}</td>
        <td>MONTO APROBADO: <strong>C$  {{ number_format($Credito->monto_credito,2) }}</strong></td>
    </tr>
    <tr>
        <td>DESEMBOLSO : <strong>{{ \Date::parse($Credito->fecha_apertura)->format('D, M d, Y')}}</strong></td>
        <td>CUOTA: <strong>C$  {{ number_format($Credito->cuota,2) }}</strong></td>
    </tr>
    <tr>
        <td>ZONA : <strong>{{ optional($Credito->Clientes->getZona)->nombre_zona }}</strong></td>
        <td>FRECUENCIA DE PAGO: <strong>Semanal</strong></td>
    </tr>
    <tr>
        <td>PLAZO : <strong>{{$Credito->plazo}}</strong></td>
        <td>FECHA DE VENCIMIENTO : <strong>{{ \Date::parse($Credito->fecha_ultimo_abono)->format('D, M d, Y')}}</strong></td>
    </tr>
    <tr>
        <td>INTERES A PAGAR: <strong>C$  {{ number_format(( $Credito->numero_cuotas * $Credito->intereses_por_cuota ),2) }}</strong></td>
        <td>TOTAL A PAGAR: <strong>C$  {{ number_format($Credito->total,2) }}</strong></td>
    </tr>
</table>

<table class="line-items-container plan-table">
    <colgroup>
        <col style="width:6%"><col style="width:12%"><col style="width:12%">
        <col style="width:11%"><col style="width:11%"><col style="width:10%">
        <col style="width:12%"><col style="width:11%"><col style="width:15%">
    </colgroup>
    <thead>
        <tr>
            <th class="izq">CUOTA</th>
            <th class="izq">FECHA CUOTA</th>
            <th class="izq">FECHA PAGO</th>
            <th>CUOTA C$</th>
            <th>CAPITAL C$</th>
            <th>INTERES C$</th>
            <th>SALDO C$</th>
            <th>ABONADO C$</th>
            <th>ESTADO</th>
        </tr>
    </thead>
    <tbody>
        @foreach($Plan['Filas'] as $f)
        <tr>
            <td class="bold izq">{{ $f['NUM_PAGO'] }}</td>
            <td class="izq">{{ $f['FECHA'] }}</td>
            <td class="izq">{{ $f['PAGADO_EL'] }}</td>
            <td>{{ number_format($f['CUOTA'],2) }}</td>
            <td>{{ number_format($f['CAPITAL'],2) }}</td>
            <td>{{ number_format($f['INTERES'],2) }}</td>
            <td>{{ number_format($f['SALDO'],2) }}</td>
            <td>{{ number_format($f['ABONADO'],2) }}</td>
            <td><span class="estado estado-{{ strtolower($f['ESTADO']) }}">{{ $f['ESTADO'] }}</span></td>
        </tr>
        @endforeach
    </tbody>
</table>

<table class="totales">
    <tr>
        <td></td>
        <td>TOTAL PAGADO: <strong>C$ {{ number_format($Plan['Pagado'],2) }}</strong></td>
    </tr>
    <tr>
        <td></td>
        <td>TOTAL PENDIENTE: <strong class="total">C$ {{ number_format($Plan['Pendiente'],2) }}</strong></td>
    </tr>
</table>
