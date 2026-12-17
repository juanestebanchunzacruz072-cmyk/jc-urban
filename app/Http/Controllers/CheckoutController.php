<?php

namespace App\Http\Controllers;

use App\Models\DetallePedido;
use App\Models\Pedido;
use App\Models\Producto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    /**
     * Muestra el resumen del pedido antes de confirmar (HU-15).
     * Requiere autenticación.
     */
    public function detalle(Request $request): View|RedirectResponse
    {
        $carritoItems = session('carrito_temporal', []);

        if (empty($carritoItems)) {
            return redirect()->route('catalogo.index')
                ->with('error', 'Tu carrito está vacío. Agrega productos antes de proceder al pago.');
        }

        $productosIds = array_keys($carritoItems);
        $productos = Producto::with(['imagenes', 'marca'])
            ->whereIn('id', $productosIds)
            ->get()
            ->keyBy('id');

        $total = 0;
        $items = [];

        foreach ($carritoItems as $idProducto => $item) {
            if (isset($productos[$idProducto])) {
                $producto = $productos[$idProducto];
                $subtotal = $producto->precio * $item['cantidad'];
                $total += $subtotal;
                $items[] = [
                    'producto' => $producto,
                    'cantidad' => $item['cantidad'],
                    'subtotal' => $subtotal,
                ];
            }
        }

        $usuario = Auth::user();

        return view('checkout.detalle', compact('items', 'total', 'usuario'));
    }

    /**
     * Confirma y registra el pedido en la base de datos a través de la pasarela de pago (HU-15, HU-16).
     */
    public function confirmar(Request $request): RedirectResponse
    {
        $carritoItems = session('carrito_temporal', []);

        if (empty($carritoItems)) {
            return redirect()->route('catalogo.index')
                ->with('error', 'Tu carrito está vacío.');
        }

        $request->validate([
            'metodo_pago' => 'required|in:tarjeta,pse,nequi,contraentrega',
            'numero_tarjeta' => 'required_if:metodo_pago,tarjeta|nullable|string',
            'titular_tarjeta' => 'required_if:metodo_pago,tarjeta|nullable|string|max:150',
            'expiracion_tarjeta' => 'required_if:metodo_pago,tarjeta|nullable|string',
            'cvv_tarjeta' => 'required_if:metodo_pago,tarjeta|nullable|string|max:4',
            'cuotas' => 'nullable|integer|min:1|max:36',
            'banco_pse' => 'required_if:metodo_pago,pse|nullable|string|max:100',
            'tipo_persona' => 'required_if:metodo_pago,pse|nullable|string|in:natural,juridica',
            'tipo_documento' => 'required_if:metodo_pago,pse|nullable|string',
            'numero_documento' => 'required_if:metodo_pago,pse|nullable|string|max:30',
            'celular_nequi' => 'required_if:metodo_pago,nequi|nullable|string|max:15',
            'notas' => 'nullable|string|max:500',
        ], [
            'numero_tarjeta.required_if' => 'El número de tarjeta es obligatorio.',
            'titular_tarjeta.required_if' => 'El titular de la tarjeta es obligatorio.',
            'expiracion_tarjeta.required_if' => 'La fecha de expiración es obligatoria.',
            'cvv_tarjeta.required_if' => 'El código de seguridad CVV es obligatorio.',
            'banco_pse.required_if' => 'Debes seleccionar tu banco para pagar por PSE.',
            'numero_documento.required_if' => 'El número de documento es obligatorio para PSE.',
            'celular_nequi.required_if' => 'El número de celular registrado en Nequi es obligatorio.',
        ]);

        $usuario = Auth::user();

        try {
            DB::beginTransaction();

            // Calcular total y validar stock
            $total = 0;
            $detalles = [];

            foreach ($carritoItems as $idProducto => $item) {
                $producto = Producto::lockForUpdate()->find($idProducto);

                if (! $producto || ! $producto->activo) {
                    throw new \Exception("El producto '{$producto?->nombre}' ya no está disponible.");
                }

                if ($producto->stock < $item['cantidad']) {
                    throw new \Exception("Stock insuficiente para '{$producto->nombre}'. Solo quedan {$producto->stock} unidades disponibles.");
                }

                $subtotal = $producto->precio * $item['cantidad'];
                $total += $subtotal;
                $detalles[] = [
                    'producto' => $producto,
                    'cantidad' => $item['cantidad'],
                    'precio' => $producto->precio,
                ];
            }

            // Determinar estado, referencia y datos según el método de pago
            $metodo = $request->metodo_pago;
            $randomCode = strtoupper(Str::random(8));

            if ($metodo === 'tarjeta') {
                $idEstado = 2; // Pagado
                $referencia = 'TXN-CARD-'.$randomCode;
                $cleanNumber = preg_replace('/\D/', '', (string) $request->numero_tarjeta);
                $ultimosDigitos = substr($cleanNumber, -4) ?: '1234';
                $cuotas = (int) $request->input('cuotas', 1);
                $banco = null;
                $detallesPago = json_encode([
                    'metodo' => 'Tarjeta Crédito/Débito',
                    'titular' => $request->titular_tarjeta,
                    'ultimos_4' => $ultimosDigitos,
                    'cuotas' => $cuotas,
                    'fecha_transaccion' => now()->toDateTimeString(),
                    'estado_transaccion' => 'APROBADA',
                ]);
            } elseif ($metodo === 'pse') {
                $idEstado = 2; // Pagado
                $referencia = 'PSE-'.$randomCode;
                $ultimosDigitos = null;
                $cuotas = 1;
                $banco = $request->banco_pse;
                $detallesPago = json_encode([
                    'metodo' => 'PSE - Débito en Cuenta',
                    'banco' => $banco,
                    'tipo_persona' => $request->tipo_persona,
                    'documento' => $request->tipo_documento.' '.$request->numero_documento,
                    'fecha_transaccion' => now()->toDateTimeString(),
                    'estado_transaccion' => 'APROBADA',
                ]);
            } elseif ($metodo === 'nequi') {
                $idEstado = 2; // Pagado
                $referencia = 'NEQ-'.$randomCode;
                $ultimosDigitos = substr((string) $request->celular_nequi, -4);
                $cuotas = 1;
                $banco = 'Nequi / Bancolombia';
                $detallesPago = json_encode([
                    'metodo' => 'Nequi / Daviplata',
                    'celular' => $request->celular_nequi,
                    'fecha_transaccion' => now()->toDateTimeString(),
                    'estado_transaccion' => 'APROBADA',
                ]);
            } else {
                // Contraentrega
                $idEstado = 1; // Pendiente
                $referencia = 'REC-'.$randomCode;
                $ultimosDigitos = null;
                $cuotas = 1;
                $banco = null;
                $detallesPago = json_encode([
                    'metodo' => 'Pago Contraentrega (Al recibir)',
                    'fecha_transaccion' => now()->toDateTimeString(),
                    'estado_transaccion' => 'PENDIENTE_COBRO_EN_DESTINO',
                ]);
            }

            // Crear el pedido con información completa de la pasarela de pago
            $pedido = Pedido::create([
                'id_usuario' => $usuario->id,
                'total' => $total,
                'id_estado' => $idEstado,
                'metodo_pago' => $metodo,
                'referencia_pago' => $referencia,
                'banco' => $banco,
                'ultimos_digitos' => $ultimosDigitos,
                'cuotas' => $cuotas,
                'detalles_pago' => $detallesPago,
                'notas' => $request->notas,
            ]);

            // Crear detalles y reducir stock
            foreach ($detalles as $detalle) {
                DetallePedido::create([
                    'id_pedido' => $pedido->id,
                    'id_producto' => $detalle['producto']->id,
                    'cantidad' => $detalle['cantidad'],
                    'precio_unitario' => $detalle['precio'],
                ]);

                $detalle['producto']->decrement('stock', $detalle['cantidad']);
            }

            DB::commit();

            // Limpiar carrito temporal
            session()->forget('carrito_temporal');

            $mensajeExito = $metodo === 'contraentrega'
                ? '¡Tu pedido ha sido registrado con éxito para pago contraentrega!'
                : "¡Pago aprobado con éxito! Referencia de transacción: {$referencia}";

            return redirect()->route('checkout.factura', $pedido->id)
                ->with('success', $mensajeExito);

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Muestra la factura del pedido (HU-16).
     */
    public function factura(int $idPedido): View|RedirectResponse
    {
        $pedido = Pedido::with(['detalles.producto.imagenes', 'detalles.producto.marca', 'usuario', 'estado'])
            ->findOrFail($idPedido);

        // Solo el dueño del pedido puede ver la factura
        if ($pedido->id_usuario !== Auth::id()) {
            return redirect()->route('catalogo.index')
                ->with('error', 'No tienes permiso para ver esa factura.');
        }

        return view('checkout.factura', compact('pedido'));
    }

    /**
     * Guarda el carrito temporal desde AJAX (HU-11).
     */
    public function guardarCarritoAjax(Request $request): JsonResponse
    {
        $items = $request->input('items', []);
        session(['carrito_temporal' => $items]);

        return response()->json(['success' => true, 'message' => 'Carrito guardado.']);
    }
}
