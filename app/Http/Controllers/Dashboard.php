<?php

namespace App\Http\Controllers;

use App\Models\CierreCaja;
use App\Models\Gasto;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class Dashboard extends Controller
{
    public function index()
    {
        $titulo = 'Dashboard';
        $user = Auth::user();

        $ventasHoy = Venta::whereDate('created_at', today())
            ->where('estado', '!=', Venta::ESTADO_ANULADA)
            ->sum('total_venta');
        $cantidadVentasHoy = Venta::whereDate('created_at', today())
            ->where('estado', '!=', Venta::ESTADO_ANULADA)
            ->count();
        $ventasMes = Venta::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->where('estado', '!=', Venta::ESTADO_ANULADA)
            ->sum('total_venta');
        $totalProductos = Producto::where('activo', true)->count();
        $productosVendidosHoy = (int) DB::table('detalle_venta')
            ->join('ventas', 'ventas.id', '=', 'detalle_venta.venta_id')
            ->whereDate('ventas.created_at', today())
            ->where('ventas.estado', '!=', Venta::ESTADO_ANULADA)
            ->sum('detalle_venta.cantidad');

        $stockBajo = Producto::with('categoria')
            ->whereColumn('cantidad', '<=', 'stock_minimo')
            ->where('activo', true)
            ->orderBy('cantidad')
            ->limit(8)
            ->get();

        $topProductos = DB::table('detalle_venta')
            ->join('ventas', 'ventas.id', '=', 'detalle_venta.venta_id')
            ->leftJoin('productos', 'productos.id', '=', 'detalle_venta.producto_id')
            ->whereDate('ventas.created_at', today())
            ->where('ventas.estado', '!=', 'anulada')
            ->select(
                DB::raw("COALESCE(productos.nombre, detalle_venta.nombre_libre, 'Producto') as nombre"),
                DB::raw('SUM(detalle_venta.cantidad) as total_vendido'),
                DB::raw('SUM(detalle_venta.subtotal) as total_ingreso')
            )
            ->groupBy(DB::raw("COALESCE(productos.nombre, detalle_venta.nombre_libre, 'Producto')"))
            ->orderByDesc('total_vendido')
            ->get();

        $ventasLibresHoy = DB::table('detalle_venta')
            ->join('ventas', 'ventas.id', '=', 'detalle_venta.venta_id')
            ->whereDate('ventas.created_at', today())
            ->where('ventas.estado', '!=', 'anulada')
            ->whereNotNull('detalle_venta.nombre_libre')
            ->select(
                DB::raw('COUNT(DISTINCT ventas.id) as cantidad'),
                DB::raw('SUM(detalle_venta.subtotal) as total')
            )
            ->first();

        $gastosHoy = Gasto::whereDate('created_at', today())
            ->selectRaw('COUNT(*) as cantidad, COALESCE(SUM(monto), 0) as total')
            ->first();

        $descuentosHoy = Venta::whereDate('created_at', today())
            ->where('estado', '!=', 'anulada')
            ->where('descuento', '>', 0)
            ->selectRaw('COUNT(*) as cantidad, COALESCE(SUM(descuento), 0) as total')
            ->first();

        $ventasUltimos7Dias = Venta::selectRaw('date(created_at) as fecha, SUM(total_venta) as total')
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->where('estado', '!=', Venta::ESTADO_ANULADA)
            ->groupBy('fecha')
            ->orderBy('fecha')
            ->get();

        $cierreAbierto = CierreCaja::abiertoDe($user->id);

        return view('modules.dashboard.home', compact(
            'titulo',
            'ventasHoy',
            'cantidadVentasHoy',
            'ventasMes',
            'totalProductos',
            'productosVendidosHoy',
            'stockBajo',
            'topProductos',
            'ventasUltimos7Dias',
            'cierreAbierto',
            'ventasLibresHoy',
            'gastosHoy',
            'descuentosHoy'
        ));
    }
}
