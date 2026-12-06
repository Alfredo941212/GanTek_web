<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GanTek - Confirmar registro</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex items-center justify-center px-4 py-8">
        <div class="bg-white p-8 rounded-lg shadow-lg w-full max-w-md">
            <h1 class="text-2xl font-bold text-center mb-4">Completa tu registro</h1>
            <p class="text-gray-600 mb-6">Antes de crear tu cuenta con Google, consulta y acepta los siguientes documentos.</p>
            @if ($errors->any())
                <div role="alert" class="bg-red-100 border border-red-300 text-red-700 px-4 py-3 rounded-lg mb-5">
                    <ul class="list-disc list-inside text-sm">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif
            <form action="{{ route('auth.google.confirm.process') }}" method="POST">
                @csrf
                <label class="flex items-start gap-2 text-sm text-gray-700 mb-4">
                    <input type="checkbox" name="privacy_accepted" value="1" required>
                    <span>He leído y acepto el <a class="text-blue-600 underline" href="{{ route('privacidad') }}" target="_blank" rel="noopener">aviso de privacidad</a> (en revisión).</span>
                </label>
                <label class="flex items-start gap-2 text-sm text-gray-700 mb-6">
                    <input type="checkbox" name="terms_accepted" value="1" required>
                    <span>He leído y acepto los <a class="text-blue-600 underline" href="{{ route('terminos') }}" target="_blank" rel="noopener">términos y condiciones</a>.</span>
                </label>
                <button type="submit" class="w-full bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700">Crear cuenta</button>
            </form>
            <p class="mt-6 text-center"><a class="text-blue-600 underline" href="{{ route('login') }}">Volver al inicio de sesión</a></p>
        </div>
    </div>
</body>
</html>
