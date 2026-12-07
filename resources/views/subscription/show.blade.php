@extends('layouts.app')

@section('title', 'Plan y pagos · GanTek')
@section('heading', 'Plan y pagos')
@section('subheading', 'Consulta el estado de tu suscripción mensual.')

@section('content')
    @error('subscription')
        <p class="alert error" role="alert">{{ $message }}</p>
    @enderror

    <section class="panel" aria-labelledby="plan-actual">
        <h2 id="plan-actual">Tu plan actual · {{ $hasAccess ? 'Premium' : 'Gratis' }}</h2>
        <ul>
            @foreach ($usage as $resource)
                <li>{{ ucfirst($resource['label']) }} · {{ $resource['count'] }} / {{ $hasAccess ? 'sin límite' : $resource['limit'] }}</li>
            @endforeach
        </ul>
        @if (! $hasAccess && collect($usage)->contains(fn (array $resource) => $resource['count'] > $resource['limit']))
            <p>Conservas tus registros. Podrás agregar más cuando tengas espacio disponible o actives Premium.</p>
        @endif
    </section>

    <section class="panel" aria-labelledby="plan-mensual">
        <h2 id="plan-mensual">GanTek Premium</h2>
        @if ($publicCheckoutUrl && ! $hasAccess)
            <p>Si ya te suscribiste en Mercado Pago, usa el mismo correo en GanTek para vincular el pago.</p>
            <form method="POST" action="{{ route('subscription.send-public-link') }}">
                @csrf
                <button type="submit" class="btn">Vincular mi suscripción</button>
            </form>
        @endif
        <p>Registra ganado, lotes y fincas sin límite.</p>

        @if ($price)
            <p><strong>${{ number_format((float) $price, 2) }} MXN al mes</strong></p>
        @endif

        @switch($status)
            @case('available')
                <p>Registro de ganado, control de producción y reportes de la finca.</p>
                @if ($enabled)
                    <p>El cobro se renueva cada mes. Puedes cancelar la renovación desde Plan y pagos.</p>
                    <form method="POST" action="{{ route('subscription.start') }}">
                        @csrf
                        <button class="btn primary" type="submit">Suscribirme con Mercado Pago</button>
                    </form>
                @else
                    <p>Las suscripciones todavía no están disponibles.</p>
                @endif
                @break

            @case('cancelled')
                <h3>Renovación cancelada</h3>
                <p>Tu plan sigue vigente hasta el {{ $paidUntil->locale('es')->isoFormat('D [de] MMMM [de] YYYY [a las] HH:mm') }}.</p>
                @break

            @case('active')
                <h3>Plan activo</h3>
                @if ($nextCharge?->isFuture())
                    <p>Próximo cobro el {{ $nextCharge->locale('es')->isoFormat('D [de] MMMM [de] YYYY') }}.</p>
                @endif
                @break

            @case('failed')
                <h3>{{ $paidUntil ? 'No pudimos renovar tu plan' : 'No pudimos confirmar tu primer pago' }}</h3>
                <p>Revisa el estado del cobro en tu cuenta de Mercado Pago.</p>
                @if ($hasAccess)
                    <p>Tu plan sigue vigente hasta el {{ $paidUntil->locale('es')->isoFormat('D [de] MMMM [de] YYYY [a las] HH:mm') }}.</p>
                @endif
                @break

            @case('paused')
                <h3>Renovación pausada</h3>
                <p>Revisa tu suscripción en tu cuenta de Mercado Pago.</p>
                @break

            @case('expired')
                <h3>Periodo vencido</h3>
                <p>Estamos esperando la confirmación de tu próximo pago.</p>
                @break

            @default
                <h3>Pago en proceso</h3>
                <p>Tu plan se activará cuando se confirme el primer pago.</p>
        @endswitch

        @if ($status !== 'available' && $status !== 'cancelled')
            <p><a class="btn" href="{{ route('subscription.show') }}">Consultar estado</a></p>

            @if ($enabled && $status === 'pending' && ($subscription->status === 'pending'))
                <form method="POST" action="{{ route('subscription.start') }}">
                    @csrf
                    <button class="btn" type="submit">Continuar en Mercado Pago</button>
                </form>
            @endif

            @if ($enabled && $subscription->provider_id)
                <form method="POST" action="{{ route('subscription.cancel') }}"
                    data-confirm-title="¿Cancelar la renovación de Premium?"
                    data-confirm-name="GanTek Premium"
                    data-confirm-message="{{ $hasAccess
                        ? 'Tu acceso Premium continúa hasta el '.$paidUntil->locale('es')->isoFormat('D [de] MMMM [de] YYYY [a las] HH:mm').'. Después pasarás al plan Gratis.'
                        : 'Se detendrán los cobros futuros de esta suscripción.' }}"
                    data-confirm-cancel-label="Mantener Premium"
                    data-confirm-label="Confirmar cancelación">
                    @csrf
                    <input type="hidden" name="subscription_id" value="{{ $subscription->id }}">
                    <button class="btn danger" type="submit">Cancelar renovación</button>
                </form>
            @endif
        @endif
    </section>
@endsection
