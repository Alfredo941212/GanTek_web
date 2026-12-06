<p>Has recibido un mensaje desde el sitio de GanTek.</p>
<p><strong>Nombre:</strong> {{ $contact['nombre'] }}<br>
    <strong>Correo:</strong> {{ $contact['correo'] }}
</p>
<p><strong>Mensaje:</strong></p>
<p>{!! nl2br(e($contact['mensaje'])) !!}</p>
