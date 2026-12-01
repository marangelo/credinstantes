@include('HistorialPagos.partials.print_styles')
<div class="page-container">
    Fecha de Imprecion: {{ \Carbon\Carbon::now()->format('d/m/Y') }}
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
        <td class="large">Estado de Cuenta</td>
        <td class="large total">C$  {{ number_format($Credito->monto_credito,2) }}</td>
        </tr>
    </tbody>
    </table>

</div>

<table class="invoice-info-container">
    <tr>
        <td  class="client-name">{{$Credito->Clientes->nombre}} {{$Credito->Clientes->apellidos}}</td>
        <td>MONTO APROBADO: <strong>C$  {{ number_format($Credito->monto_credito,2) }}</strong></td>
    </tr>
    <tr>
      <td >DESEMBOLSO : <strong>{{ \Date::parse($Credito->fecha_apertura)->format('D, M d, Y')}}</strong></td>
      <td>CUOTA: <strong>C$  {{ number_format($Credito->cuota,2) }}</strong></td>
    </tr>
    
    
    
    <tr>
        <td>ZONA : <strong>{{$Credito->Clientes->getZona->nombre_zona}}</strong></td>
        <td>FRECUENCIA DE PAGO: <strong>Semanal</strong></td>
    </tr>
    <tr>
        <td>PLAZO : <strong>{{$Credito->plazo}}</strong></td>
        <td>FECHA DE VENCIMIENTO : <strong>{{ \Date::parse($Credito->fecha_ultimo_abono)->format('D, M d, Y')}}</strong></td>
    </tr>
    <tr>
        <td>INTERES A PAGAR: <strong>C$  {{ number_format(( $Credito->numero_cuotas * $Credito->intereses_por_cuota ),2) }}</strong></td>
        <td>FRECUENCIA DE IMPRECION: <strong>Fecha: {{ \Carbon\Carbon::now()->format('d/m/Y') }}</strong></td>
    </tr>
</table>


<table class="line-items-container">
    <thead>
        <tr>
            <!-- <th class="heading-quantity">Qty</th>
            <th class="heading-description">Description</th>
            <th class="heading-price">Price</th>
            <th class="heading-subtotal">Subtotal</th> -->
            <th class="heading-quantity">No. RECIBO</th>
            <th class="heading-quantity">No. CUOTA</th>
            <th class="heading-Description">FECHA</th>
            <th class="heading-price">CAPITAL</th>
            <th class="heading-price">INTERES</th>
            <th class="heading-price">DISPENSA</th>
            <th class="heading-price">SALDO ANTERIOR</th>
            <th class="heading-price">SALDO</th>
        </tr>
    </thead>
    <tbody>
        @foreach($Pagos as $a)
        <tr>
            <td class="bold">{{$a['id_abonoscreditos']}}</td>
            <td class="bold">{{$a['NumPago']}}</td>
            <td>{{$a['fecha_cuota']}}</td>
            <td class="right">C$ {{ number_format($a['pago_capital'],2) }} </td>    
            <td class="right">C$ {{ number_format($a['pago_intereses'],2) }} </td>    
            <td class="right">C$ {{ number_format($a['Descuento'],2) }} </td>                     
            <td class="right">C$ {{ number_format($a['saldo_anterior'],2) }}</td>
            <td class="right">{{ number_format($a['saldo_actual'],2) }}</td>
        </tr>
        @endforeach        
    </tbody>

 
</table>

