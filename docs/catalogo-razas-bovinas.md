# Catálogo regional de razas bovinas

El texto libre permitía variaciones ortográficas y dificultaba los reportes. El catálogo propone opciones útiles para productores de Chiapas y el sur-sureste, sin afirmar que todas estén documentadas en Ocosingo. Incluye razas, variedades, cruzas y categorías de identificación.

## Catálogo y arquitectura

`config/razas.php` contiene la versión y las 44 opciones: 15 prioritarias para Ocosingo y Chiapas, 19 para el sur-sureste, 6 cruzas y 4 opciones adicionales. Es la fuente tanto del selector web como de la API. Para actualizarlo, edita esa configuración y cambia la versión cuando corresponda; si se usa caché de configuración, actualízala con el procedimiento habitual del despliegue.

El formulario compartido `resources/views/cattle/_form.blade.php` incluye `_raza.blade.php`. `public/js/razas.js` filtra las opciones por texto parcial, sin distinguir mayúsculas ni acentos, y controla el campo personalizado. El selector nativo permite navegación por teclado y conserva el cierre del menú propio del navegador. Se usan `DOMContentLoaded`, `input`, `change`, `querySelector`, `querySelectorAll` y `textContent`; no se inserta HTML proporcionado por usuarios.

`GanadoRequest` mantiene la raza opcional, de tipo texto y de hasta 100 caracteres. Para la opción Otra raza del formulario web valida y guarda el texto especificado. La API de ganado continúa aceptando valores de texto existentes. Una raza histórica que no coincida con el catálogo se presenta como opción adicional, sin modificarla automáticamente. No hay cambios de esquema ni conversión de registros.

## API y Flutter

`GET /api/razas` es público y tiene límite de 60 solicitudes por minuto. Responde con `success`, `version`, `total` y `data`, una lista de objetos con `categoria` y `razas`:

```json
{
  "success": true,
  "version": "1.0.0",
  "total": 44,
  "data": [
    {"categoria": "Ocosingo y Chiapas", "razas": ["Suizo Americano", "Suizo Europeo", "Suizo × Cebú"]}
  ]
}
```

El ejemplo es parcial; la respuesta real contiene las cuatro categorías completas. En desarrollo se puede consultar `http://127.0.0.1:8000/api/razas`; en producción, `https://sistemagantek.com/api/razas`. En un emulador o dispositivo físico se debe usar una dirección alcanzable del servidor, no necesariamente `127.0.0.1`.

Flutter puede mostrar las categorías en un selector con búsqueda, enviar el nombre elegido en el campo `raza` existente y solicitar texto cuando se elija Otra raza. Puede almacenar localmente la respuesta y su versión para consultar el catálogo sin conexión, conservando los valores históricos fuera del catálogo. La aplicación móvil no se modifica en este repositorio.

## Comprobaciones

La configuración de PHPUnit fuerza SQLite en memoria y `tests/TestCase.php` impide ejecutar pruebas con otra base. En el entorno usado para esta implementación no fue posible ejecutar Artisan, PHPUnit ni Pint: PHP de consola es 8.2.12 y las dependencias instaladas requieren PHP 8.4.1 o posterior. Se comprobó la sintaxis de los archivos PHP modificados con `php -l` y la del JavaScript con `node --check`. Quedan pendientes las pruebas funcionales, de navegador y de dispositivos con una instalación compatible de PHP.

Archivos de la funcionalidad: `config/razas.php`, `app/Http/Controllers/Api/RazaController.php`, `routes/api.php`, `app/Http/Requests/GanadoRequest.php`, `resources/views/cattle/_form.blade.php`, `resources/views/cattle/_raza.blade.php` y `public/js/razas.js`.
