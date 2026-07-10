@extends('layouts.main')

@section('titulo', $titulo)

@section('contenido')
<main id="main" class="main">
  <div class="pagetitle d-flex justify-content-between align-items-center">
    <div><h1>{{ $titulo }}</h1></div>
    <div>
      <a href="{{ route('ventas.ticket', $venta->id) }}?ancho=80" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Imprimir</a>
      <a href="{{ route('ventas.ticket.pdf', $venta->id) }}?ancho=80" target="_blank" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
    </div>
  </div>

  <section class="section">
    <div class="row">
      <div class="col-md-4">
        <div class="card">
          <div class="card-body">
            <h5 class="card-title">Información</h5>
            <ul class="list-unstyled small">
              <li><strong>Ticket:</strong> {{ $venta->numero_ticket }}</li>
              <li><strong>Fecha:</strong> {{ $venta->created_at->format('d/m/Y H:i') }}</li>
              <li><strong>Cajero:</strong> {{ $venta->user?->name }}</li>
              <li><strong>Cliente:</strong> {{ $venta->cliente ? $venta->cliente->nombre . ' ' . $venta->cliente->apellido : 'Consumidor final' }}</li>
              <li>
                <strong>Método de pago:</strong>
                @if($venta->metodo_pago === 'mixto' && $venta->pagos->count() > 0)
                  <span class="badge bg-info text-dark" style="cursor:pointer;" data-bs-toggle="collapse" data-bs-target="#detalle-pagos">
                    Mixto <i class="bi bi-chevron-down" id="icono-pagos"></i>
                  </span>
                  <div class="collapse mt-2" id="detalle-pagos">
                    <ul class="list-group list-group-flush small">
                      @foreach($venta->pagos as $pago)
                        <li class="list-group-item d-flex justify-content-between px-0 py-1">
                          <span>{{ ucfirst($pago->metodo_pago) }}</span>
                          <strong>{{ $negocio['moneda'] }} {{ number_format($pago->monto, 2) }}</strong>
                        </li>
                      @endforeach
                    </ul>
                  </div>
                @else
                  {{ ucfirst($venta->metodo_pago) }}
                @endif
              </li>
              @if($venta->metodo_pago === 'efectivo')
                <li><strong>Recibido:</strong> {{ $negocio['moneda'] }} {{ number_format($venta->efectivo_recibido, 2) }}</li>
                <li><strong>Cambio:</strong> {{ $negocio['moneda'] }} {{ number_format($venta->cambio, 2) }}</li>
              @endif
            </ul>
          </div>
        </div>
      </div>

      <div class="col-md-8">
        <div class="card">
          <div class="card-body">
            <h5 class="card-title">Detalle de productos</h5>
            <table class="table table-sm">
              <thead><tr><th>Producto</th><th class="text-center">Cant.</th><th class="text-end">P. Unit.</th><th class="text-end">Desc.</th><th class="text-end">Subtotal</th></tr></thead>
              <tbody>
                @foreach($venta->detalles as $d)
                  <tr>
                    <td>{{ $d->combo_id ? '[Combo] '.($d->combo?->nombre ?? '—') : ($d->producto?->nombre ?? ($d->nombre_libre ? '[Libre] '.$d->nombre_libre : '—')) }}</td>
                    <td class="text-center">{{ $d->cantidad }}</td>
                    <td class="text-end">{{ number_format($d->precio_unitario, 2) }}</td>
                    <td class="text-end">@if($d->descuento > 0)<span class="text-danger">-{{ number_format($d->descuento, 2) }}</span>@else — @endif</td>
                    <td class="text-end">{{ number_format($d->subtotal - $d->descuento, 2) }}</td>
                  </tr>
                @endforeach
              </tbody>
              <tfoot>
                @if($venta->descuento > 0)
                  <tr><td colspan="4" class="text-end text-danger">Descuento total</td><td class="text-end text-danger">- {{ $negocio['moneda'] }} {{ number_format($venta->descuento, 2) }}</td></tr>
                @endif
                <tr><th colspan="4" class="text-end">TOTAL</th><th class="text-end">{{ $negocio['moneda'] }} {{ number_format($venta->total_venta, 2) }}</th></tr>
              </tfoot>
            </table>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('detalle-pagos');
    const icon = document.getElementById('icono-pagos');
    if (el && icon) {
        el.addEventListener('show.bs.collapse', () => { icon.className = 'bi bi-chevron-up'; });
        el.addEventListener('hide.bs.collapse', () => { icon.className = 'bi bi-chevron-down'; });
    }
});
</script>
@endpush
