@extends('layouts.app')

@section('title', 'Confirmar Pedido - JC URBAN')

@section('content')
<div class="container py-5">
    <div class="mb-4">
        <h2 class="fw-bold text-dark mb-1">Pasarela de Pago & Confirmación de Pedido</h2>
        <p class="text-muted">Completa tu pago seguro con las principales entidades financieras de Colombia</p>
    </div>

    @if(session('error'))
        <div class="alert alert-danger bg-opacity-10 border-danger text-danger d-flex align-items-center gap-2 mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger mb-4">
            <div class="fw-bold mb-1"><i class="bi bi-exclamation-circle me-1"></i>Por favor revisa los datos del pago:</div>
            <ul class="mb-0 ps-3 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('checkout.confirmar') }}" method="POST" id="formConfirmarPedido">
        @csrf
        <div class="row g-4">
            <!-- Columna Izquierda: Artículos + Pasarela de Pago -->
            <div class="col-lg-7">
                <!-- 1. Artículos Seleccionados -->
                <div class="jc-card p-4 mb-4">
                    <h5 class="fw-bold mb-3 border-bottom border-light-subtle pb-3 d-flex align-items-center text-dark">
                        <i class="bi bi-bag-check-fill text-warning me-2 fs-5"></i>Artículos Seleccionados
                        <span class="badge badge-jc-gold ms-2" style="font-size: 0.78rem;">{{ count($items) }}</span>
                    </h5>

                    <div class="table-responsive">
                        <table class="table align-middle mb-0" style="--bs-table-bg: transparent;">
                            <thead>
                                <tr class="text-secondary small border-bottom border-light-subtle text-uppercase" style="letter-spacing: 0.5px; font-size: 0.78rem;">
                                    <th class="pb-2">Producto</th>
                                    <th class="text-center pb-2">Cant.</th>
                                    <th class="text-end pb-2">Precio</th>
                                    <th class="text-end pb-2">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($items as $item)
                                    @php
                                        $img = $item['producto']->imagen_url;
                                    @endphp
                                    <tr class="border-bottom border-light-subtle">
                                        <td class="py-3">
                                            <div class="d-flex align-items-center gap-3">
                                                <div style="width: 58px; height: 58px; min-width: 58px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; display: flex; align-items: center; justify-content: center; overflow: hidden; padding: 4px;">
                                                    <img src="{{ $img }}"
                                                         alt="{{ $item['producto']->nombre }}"
                                                         style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                                </div>
                                                <div>
                                                    <div class="text-dark fw-bold small mb-1">{{ $item['producto']->nombre }}</div>
                                                    @if($item['producto']->marca)
                                                        <span class="badge bg-light text-secondary border small">{{ $item['producto']->marca->nombre }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center py-3">
                                            <span class="badge bg-secondary-subtle text-dark fw-bold px-2 py-1" style="font-size: 0.85rem;">
                                                {{ $item['cantidad'] }}
                                            </span>
                                        </td>
                                        <td class="text-end text-secondary fw-semibold small py-3">
                                            ${{ number_format($item['producto']->precio, 0, ',', '.') }}
                                        </td>
                                        <td class="text-end fw-bold py-3 fs-6" style="color: #b58e22;">
                                            ${{ number_format($item['subtotal'], 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 2. Pasarela de Pago Segura -->
                <div class="jc-card p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom border-light-subtle pb-3">
                        <h5 class="text-dark fw-bold mb-0 d-flex align-items-center">
                            <i class="bi bi-credit-card-2-front-fill text-warning me-2 fs-5"></i>Pasarela de Pago Segura
                        </h5>
                        <span class="badge bg-success-subtle text-success border border-success-subtle small px-2 py-1">
                            <i class="bi bi-shield-lock-fill me-1"></i>SSL 256-Bit Encrypted
                        </span>
                    </div>

                    <!-- Métodos de Pago (Tabs) -->
                    <label class="form-label text-secondary small fw-bold mb-2">Selecciona tu forma de pago:</label>
                    <div class="row g-2 mb-4">
                        <div class="col-6 col-sm-3">
                            <input type="radio" class="btn-check" name="metodo_pago" id="metodo_tarjeta" value="tarjeta" {{ old('metodo_pago', 'tarjeta') === 'tarjeta' ? 'checked' : '' }} onchange="cambiarMetodoPago('tarjeta')">
                            <label class="btn payment-tab-btn w-100 h-100" for="metodo_tarjeta">
                                <i class="bi bi-credit-card-2-front fs-4 d-block mb-1 text-warning"></i>
                                <span class="d-block fw-bold small">Tarjeta</span>
                                <small class="text-muted" style="font-size: 0.68rem;">Crédito / Débito</small>
                            </label>
                        </div>
                        <div class="col-6 col-sm-3">
                            <input type="radio" class="btn-check" name="metodo_pago" id="metodo_pse" value="pse" {{ old('metodo_pago') === 'pse' ? 'checked' : '' }} onchange="cambiarMetodoPago('pse')">
                            <label class="btn payment-tab-btn w-100 h-100" for="metodo_pse">
                                <i class="bi bi-bank fs-4 d-block mb-1 text-primary"></i>
                                <span class="d-block fw-bold small">PSE</span>
                                <small class="text-muted" style="font-size: 0.68rem;">Débito Cuentas</small>
                            </label>
                        </div>
                        <div class="col-6 col-sm-3">
                            <input type="radio" class="btn-check" name="metodo_pago" id="metodo_nequi" value="nequi" {{ old('metodo_pago') === 'nequi' ? 'checked' : '' }} onchange="cambiarMetodoPago('nequi')">
                            <label class="btn payment-tab-btn w-100 h-100" for="metodo_nequi">
                                <i class="bi bi-phone fs-4 d-block mb-1 text-danger"></i>
                                <span class="d-block fw-bold small">Nequi</span>
                                <small class="text-muted" style="font-size: 0.68rem;">Daviplata / App</small>
                            </label>
                        </div>
                        <div class="col-6 col-sm-3">
                            <input type="radio" class="btn-check" name="metodo_pago" id="metodo_contraentrega" value="contraentrega" {{ old('metodo_pago') === 'contraentrega' ? 'checked' : '' }} onchange="cambiarMetodoPago('contraentrega')">
                            <label class="btn payment-tab-btn w-100 h-100" for="metodo_contraentrega">
                                <i class="bi bi-cash-coin fs-4 d-block mb-1 text-success"></i>
                                <span class="d-block fw-bold small">Contraentrega</span>
                                <small class="text-muted" style="font-size: 0.68rem;">Paga al recibir</small>
                            </label>
                        </div>
                    </div>

                    <!-- Panel 1: Tarjeta de Crédito / Débito -->
                    <div id="panel_tarjeta" class="payment-panel">
                        <!-- Tarjeta Interactiva Luxury JC URBAN -->
                        <div class="luxury-card-preview mb-4 p-3 rounded-4 shadow-sm" style="background: linear-gradient(135deg, #11141a 0%, #1e2430 50%, #0d1015 100%); border: 1px solid rgba(204,160,40,0.45); color: #fff; max-width: 360px; margin: 0 auto; min-height: 195px; position: relative;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="text-warning fw-bold small letter-spacing-1">JC URBAN LUXURY PAY</span>
                                <span id="cardBrandIcon"><i class="bi bi-credit-card fs-4 text-warning"></i></span>
                            </div>
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <div style="width: 38px; height: 28px; background: linear-gradient(135deg, #ffd700, #b8860b); border-radius: 5px; box-shadow: inset 0 0 4px rgba(0,0,0,0.3);"></div>
                                <i class="bi bi-wifi fs-5 text-secondary"></i>
                            </div>
                            <div class="fs-5 fw-bold letter-spacing-2 mb-3 font-monospace" id="cardPreviewNumber">•••• •••• •••• ••••</div>
                            <div class="d-flex justify-content-between text-uppercase small" style="font-size: 0.72rem; color: #94a3b8;">
                                <div>
                                    <span class="d-block" style="font-size: 0.62rem;">TITULAR</span>
                                    <strong class="text-white" id="cardPreviewName">{{ strtoupper($usuario->name . ' ' . $usuario->apellido) }}</strong>
                                </div>
                                <div>
                                    <span class="d-block" style="font-size: 0.62rem;">EXPIRA</span>
                                    <strong class="text-white" id="cardPreviewExpiry">MM/AA</strong>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-bold text-dark">Número de Tarjeta <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-light-subtle"><i class="bi bi-credit-card"></i></span>
                                    <input type="text"
                                           class="form-control @error('numero_tarjeta') is-invalid @enderror"
                                           name="numero_tarjeta"
                                           id="numero_tarjeta"
                                           value="{{ old('numero_tarjeta') }}"
                                           placeholder="4532 0000 0000 0000"
                                           maxlength="19"
                                           autocomplete="cc-number">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Nombre en la Tarjeta <span class="text-danger">*</span></label>
                                <input type="text"
                                       class="form-control @error('titular_tarjeta') is-invalid @enderror"
                                       name="titular_tarjeta"
                                       id="titular_tarjeta"
                                       value="{{ old('titular_tarjeta', $usuario->name . ' ' . $usuario->apellido) }}"
                                       placeholder="Como aparece en el plástico">
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-bold text-dark">Vencimiento <span class="text-danger">*</span></label>
                                <input type="text"
                                       class="form-control text-center @error('expiracion_tarjeta') is-invalid @enderror"
                                       name="expiracion_tarjeta"
                                       id="expiracion_tarjeta"
                                       value="{{ old('expiracion_tarjeta') }}"
                                       placeholder="MM/AA"
                                       maxlength="5">
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-bold text-dark">CVV / CVC <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password"
                                           class="form-control text-center @error('cvv_tarjeta') is-invalid @enderror"
                                           name="cvv_tarjeta"
                                           id="cvv_tarjeta"
                                           placeholder="123"
                                           maxlength="4">
                                    <span class="input-group-text bg-light border-light-subtle" title="Código de 3 o 4 dígitos"><i class="bi bi-question-circle"></i></span>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold text-dark">Diferir en Cuotas</label>
                                <select class="form-select" name="cuotas" id="cuotas">
                                    <option value="1" {{ old('cuotas') == '1' ? 'selected' : '' }}>1 cuota (Sin intereses)</option>
                                    <option value="2" {{ old('cuotas') == '2' ? 'selected' : '' }}>2 cuotas</option>
                                    <option value="3" {{ old('cuotas') == '3' ? 'selected' : '' }}>3 cuotas</option>
                                    <option value="6" {{ old('cuotas') == '6' ? 'selected' : '' }}>6 cuotas</option>
                                    <option value="12" {{ old('cuotas') == '12' ? 'selected' : '' }}>12 cuotas</option>
                                    <option value="24" {{ old('cuotas') == '24' ? 'selected' : '' }}>24 cuotas</option>
                                    <option value="36" {{ old('cuotas') == '36' ? 'selected' : '' }}>36 cuotas</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Panel 2: PSE -->
                    <div id="panel_pse" class="payment-panel d-none">
                        <div class="alert alert-light border border-light-subtle d-flex align-items-center gap-3 mb-3 p-3">
                            <i class="bi bi-bank fs-2 text-primary"></i>
                            <small class="text-secondary">
                                Paga de forma segura directamente desde tu cuenta corriente o de ahorros con cualquier banco en Colombia a través de <strong>PSE</strong>.
                            </small>
                        </div>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-bold text-dark">Selecciona tu Banco <span class="text-danger">*</span></label>
                                <select class="form-select @error('banco_pse') is-invalid @enderror" name="banco_pse" id="banco_pse">
                                    <option value="">-- Selecciona tu entidad financiera --</option>
                                    <option value="Bancolombia" {{ old('banco_pse') == 'Bancolombia' ? 'selected' : '' }}>Bancolombia</option>
                                    <option value="Banco de Bogotá" {{ old('banco_pse') == 'Banco de Bogotá' ? 'selected' : '' }}>Banco de Bogotá</option>
                                    <option value="Davivienda" {{ old('banco_pse') == 'Davivienda' ? 'selected' : '' }}>Davivienda</option>
                                    <option value="BBVA Colombia" {{ old('banco_pse') == 'BBVA Colombia' ? 'selected' : '' }}>BBVA Colombia</option>
                                    <option value="Banco de Occidente" {{ old('banco_pse') == 'Banco de Occidente' ? 'selected' : '' }}>Banco de Occidente</option>
                                    <option value="Scotiabank Colpatria" {{ old('banco_pse') == 'Scotiabank Colpatria' ? 'selected' : '' }}>Scotiabank Colpatria</option>
                                    <option value="Banco Popular" {{ old('banco_pse') == 'Banco Popular' ? 'selected' : '' }}>Banco Popular</option>
                                    <option value="Banco AV Villas" {{ old('banco_pse') == 'Banco AV Villas' ? 'selected' : '' }}>Banco AV Villas</option>
                                    <option value="Nequi" {{ old('banco_pse') == 'Nequi' ? 'selected' : '' }}>Nequi</option>
                                    <option value="Daviplata" {{ old('banco_pse') == 'Daviplata' ? 'selected' : '' }}>Daviplata</option>
                                    <option value="Nu Colombia" {{ old('banco_pse') == 'Nu Colombia' ? 'selected' : '' }}>Nu Colombia</option>
                                    <option value="Lulo Bank" {{ old('banco_pse') == 'Lulo Bank' ? 'selected' : '' }}>Lulo Bank</option>
                                    <option value="RappiPay" {{ old('banco_pse') == 'RappiPay' ? 'selected' : '' }}>RappiPay</option>
                                    <option value="Dale" {{ old('banco_pse') == 'Dale' ? 'selected' : '' }}>Dale</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Tipo de Persona <span class="text-danger">*</span></label>
                                <select class="form-select" name="tipo_persona" id="tipo_persona">
                                    <option value="natural" {{ old('tipo_persona') == 'natural' ? 'selected' : '' }}>Persona Natural</option>
                                    <option value="juridica" {{ old('tipo_persona') == 'juridica' ? 'selected' : '' }}>Persona Jurídica (Empresa)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Tipo y Número de Documento <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <select class="form-select" name="tipo_documento" id="tipo_documento" style="max-width: 90px;">
                                        <option value="CC" selected>C.C.</option>
                                        <option value="CE">C.E.</option>
                                        <option value="NIT">NIT</option>
                                        <option value="PP">Pas.</option>
                                    </select>
                                    <input type="text"
                                           class="form-control @error('numero_documento') is-invalid @enderror"
                                           name="numero_documento"
                                           id="numero_documento"
                                           value="{{ old('numero_documento', $usuario->cedula) }}"
                                           placeholder="Número de documento">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Panel 3: Nequi / Daviplata -->
                    <div id="panel_nequi" class="payment-panel d-none">
                        <div class="alert alert-light border border-light-subtle d-flex align-items-center gap-3 mb-3 p-3">
                            <i class="bi bi-phone fs-2 text-danger"></i>
                            <div>
                                <strong class="d-block text-dark small">Pago Rápido con Nequi o Daviplata</strong>
                                <small class="text-secondary">
                                    Ingresa tu número celular registrado. Recibirás una notificación push en tu celular para autorizar el pago al instante.
                                </small>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-dark">Número de Celular <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-light-subtle"><i class="bi bi-phone"></i></span>
                                <input type="tel"
                                       class="form-control @error('celular_nequi') is-invalid @enderror"
                                       name="celular_nequi"
                                       id="celular_nequi"
                                       value="{{ old('celular_nequi', $usuario->telefono) }}"
                                       placeholder="300 000 0000"
                                       maxlength="12">
                            </div>
                            <small class="text-muted mt-1 d-block">Recibirás un mensaje en tu aplicación para aprobar la transacción.</small>
                        </div>
                    </div>

                    <!-- Panel 4: Contraentrega -->
                    <div id="panel_contraentrega" class="payment-panel d-none">
                        <div class="alert alert-light border border-light-subtle d-flex align-items-center gap-3 mb-3 p-3">
                            <i class="bi bi-cash-stack fs-2 text-success"></i>
                            <div>
                                <strong class="d-block text-dark small">Pago Contraentrega en Destino</strong>
                                <small class="text-secondary">
                                    Pagas en efectivo o con datáfono al mensajero cuando recibas tu paquete de <strong>JC URBAN</strong> en tu domicilio.
                                </small>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold text-dark">Notas o Indicaciones de Entrega (Opcional)</label>
                            <textarea class="form-control" name="notas" rows="2" placeholder="Ej: Dejar en portería, llevar cambio para billete de $100.000..."></textarea>
                        </div>
                    </div>

                    <!-- Logos de Seguridad y Métodos Aceptados -->
                    <div class="border-top border-light-subtle pt-3 mt-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="small fw-semibold text-muted" style="font-size: 0.72rem;">Aceptamos:</span>
                            <span class="badge bg-light text-dark border py-1 px-2" style="font-size: 0.7rem;"><i class="bi bi-credit-card-2-front me-1 text-primary"></i>Visa</span>
                            <span class="badge bg-light text-dark border py-1 px-2" style="font-size: 0.7rem;"><i class="bi bi-credit-card-2-front me-1 text-danger"></i>Mastercard</span>
                            <span class="badge bg-light text-dark border py-1 px-2" style="font-size: 0.7rem;"><i class="bi bi-credit-card-2-front me-1 text-info"></i>Amex</span>
                            <span class="badge bg-light text-dark border py-1 px-2" style="font-size: 0.7rem;"><i class="bi bi-bank me-1 text-primary"></i>PSE</span>
                            <span class="badge bg-light text-dark border py-1 px-2" style="font-size: 0.7rem;"><i class="bi bi-phone me-1 text-danger"></i>Nequi</span>
                        </div>
                    </div>
                </div>

                <!-- 3. Políticas y Garantías -->
                <div class="jc-card p-4">
                    <h6 class="text-dark fw-bold mb-2">
                        <i class="bi bi-shield-lock-fill text-warning me-2 fs-5"></i>Compra 100% Protegida con JC URBAN
                    </h6>
                    <p class="text-muted small mb-0" style="line-height: 1.6;">
                        Tu pedido incluye empaque de seguridad, certificado de garantía y seguimiento en tiempo real. Si tienes alguna inquietud con tu envío, nuestro equipo de soporte VIP está listo para ayudarte.
                    </p>
                </div>
            </div>

            <!-- Columna Derecha: Datos de Envío y Resumen -->
            <div class="col-lg-5">
                <!-- Datos de Envío (HU-15) -->
                <div class="jc-card p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom border-light-subtle pb-3">
                        <h5 class="text-dark fw-bold mb-0">
                            <i class="bi bi-geo-alt-fill text-warning me-2"></i>Datos de Entrega
                        </h5>
                        <a href="{{ route('perfil.index') }}" class="btn btn-outline-warning btn-sm py-1 px-2 fw-semibold" style="font-size: 0.78rem;">
                            <i class="bi bi-pencil-square me-1"></i>Cambiar
                        </a>
                    </div>

                    <div class="text-dark small" style="line-height: 1.8;">
                        <p class="mb-1"><span class="text-secondary fw-medium">Destinatario:</span> <strong class="text-dark">{{ $usuario->name }} {{ $usuario->apellido }}</strong></p>
                        <p class="mb-1"><span class="text-secondary fw-medium">Cédula:</span> <strong class="text-dark">{{ $usuario->cedula }}</strong></p>
                        <p class="mb-1"><span class="text-secondary fw-medium">Teléfono:</span> <strong class="text-dark">{{ $usuario->telefono }}</strong></p>
                        <p class="mb-1"><span class="text-secondary fw-medium">Ciudad:</span> <strong class="text-dark">{{ $usuario->ciudad }}</strong></p>
                        <p class="mb-1"><span class="text-secondary fw-medium">Barrio:</span> <strong class="text-dark">{{ $usuario->barrio }}</strong></p>
                        <p class="mb-0"><span class="text-secondary fw-medium">Dirección:</span> <strong class="text-dark">{{ $usuario->direccion }}</strong></p>
                    </div>
                </div>

                <!-- Resumen Total y Botón de Pago -->
                <div class="jc-card p-4 sticky-top" style="top: 90px; z-index: 10;">
                    <h5 class="text-dark fw-bold mb-3 border-bottom border-light-subtle pb-3">Resumen Financiero</h5>

                    <div class="d-flex justify-content-between text-secondary small mb-2">
                        <span>Subtotal de productos:</span>
                        <strong class="text-dark">${{ number_format($total, 0, ',', '.') }} COP</strong>
                    </div>
                    <div class="d-flex justify-content-between text-secondary small mb-2">
                        <span>Costo de envío asegurado:</span>
                        <span class="text-success fw-bold">GRATIS</span>
                    </div>
                    <div class="d-flex justify-content-between text-secondary small mb-3">
                        <span>Garantía de autenticidad:</span>
                        <span class="text-warning fw-bold">Incluida</span>
                    </div>

                    <hr class="border-light-subtle my-3">

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="fs-5 fw-bold text-dark">Total a Pagar:</span>
                        <span class="fs-3 fw-bolder" style="color: #b58e22;">
                            ${{ number_format($total, 0, ',', '.') }} <small class="fs-6 text-muted">COP</small>
                        </span>
                    </div>

                    <!-- Botón de Pago -->
                    <button type="submit" class="btn-jc-gold w-100 py-3 fw-bold fs-6 shadow" id="btnConfirmarPedido">
                        <i class="bi bi-lock-fill me-2"></i><span id="btnPayText">Pagar con Tarjeta</span>
                    </button>

                    <div class="text-center mt-3">
                        <small class="text-muted"><i class="bi bi-shield-check me-1 text-warning"></i>Transacción 100% Segura & Encriptada</small>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@section('scripts')
<script>
    // Cambio dinámico entre métodos de pago
    function cambiarMetodoPago(metodo) {
        document.querySelectorAll('.payment-panel').forEach(panel => panel.classList.add('d-none'));

        const targetPanel = document.getElementById('panel_' + metodo);
        if (targetPanel) {
            targetPanel.classList.remove('d-none');
        }

        const btnText = document.getElementById('btnPayText');
        if (metodo === 'tarjeta') {
            btnText.textContent = 'Pagar con Tarjeta';
        } else if (metodo === 'pse') {
            btnText.textContent = 'Continuar a PSE (Débito)';
        } else if (metodo === 'nequi') {
            btnText.textContent = 'Pagar con Nequi';
        } else if (metodo === 'contraentrega') {
            btnText.textContent = 'Confirmar Pedido Contraentrega';
        }
    }

    // Inicializar método seleccionado
    document.addEventListener('DOMContentLoaded', () => {
        const checkedRadio = document.querySelector('input[name="metodo_pago"]:checked');
        if (checkedRadio) {
            cambiarMetodoPago(checkedRadio.value);
        }

        // Formateo y Preview en Vivo de Tarjeta
        const numInput = document.getElementById('numero_tarjeta');
        const nameInput = document.getElementById('titular_tarjeta');
        const expInput = document.getElementById('expiracion_tarjeta');
        const brandIcon = document.getElementById('cardBrandIcon');

        const prevNumber = document.getElementById('cardPreviewNumber');
        const prevName = document.getElementById('cardPreviewName');
        const prevExpiry = document.getElementById('cardPreviewExpiry');

        if (numInput) {
            numInput.addEventListener('input', function(e) {
                let val = e.target.value.replace(/\D/g, '').substring(0, 16);
                let formatted = val.match(/.{1,4}/g)?.join(' ') || '';
                e.target.value = formatted;
                prevNumber.textContent = formatted || '•••• •••• •••• ••••';

                // Detección de marca
                if (val.startsWith('4')) {
                    brandIcon.innerHTML = '<span class="badge bg-primary fs-6 px-2">VISA</span>';
                } else if (/^5[1-5]/.test(val) || /^2[2-7]/.test(val)) {
                    brandIcon.innerHTML = '<span class="badge bg-danger fs-6 px-2">MASTERCARD</span>';
                } else if (/^3[47]/.test(val)) {
                    brandIcon.innerHTML = '<span class="badge bg-info text-dark fs-6 px-2">AMEX</span>';
                } else {
                    brandIcon.innerHTML = '<i class="bi bi-credit-card fs-4 text-warning"></i>';
                }
            });
        }

        if (nameInput) {
            nameInput.addEventListener('input', function(e) {
                prevName.textContent = e.target.value.toUpperCase() || 'TITULAR DE LA TARJETA';
            });
        }

        if (expInput) {
            expInput.addEventListener('input', function(e) {
                let val = e.target.value.replace(/\D/g, '').substring(0, 4);
                if (val.length >= 2) {
                    val = val.substring(0, 2) + '/' + val.substring(2);
                }
                e.target.value = val;
                prevExpiry.textContent = val || 'MM/AA';
            });
        }

        // Al enviar el formulario, limpiar carrito local
        const form = document.getElementById('formConfirmarPedido');
        form.addEventListener('submit', function() {
            localStorage.removeItem('jc_carrito');
        });
    });
</script>
@endsection

