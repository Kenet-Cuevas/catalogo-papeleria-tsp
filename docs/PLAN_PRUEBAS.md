# Plan de pruebas

Este plan reúne los controles de regresión y la matriz de aceptación del catálogo. Registra el resultado de cada ejecución en el PR correspondiente. Los [avances por PR](Ecomerce/03-Desarrollo/Avances-PR-KICF.md) enlazan las evidencias de los PR #1 a #7 y la regresión posterior a la sincronización de `main`.

Antes de ejecutar pruebas, inspecciona las configuraciones PHPUnit, la clase TestCase, los proveedores de la aplicación y las variables y caché que puedan modificar la conexión. Comprueba la conexión efectiva sin imprimir valores sensibles. Para T04/P08 ejecuta la suite dirigida en PostgreSQL `kicf_development` con `tests/run-postgres-tests.php`; SQLite en memoria es una comprobación complementaria y no sustituye la evidencia PostgreSQL. El ejecutor crea y elimina un esquema temporal propio y no opera sobre `public`. No ejecutes migraciones destructivas en esquemas compartidos. Dirige cachés, compilación y registros a ubicaciones aisladas cuando la comprobación sea de solo lectura.

Ejecuta la suite y el build tras cambios relevantes y las auditorías de dependencias cuando la consulta externa esté autorizada. Para Livewire registra renderizado y build. Para autenticación comprueba registro, inicio y cierre de sesión y el acceso al pedido. Prueba también SKU duplicado, devolución ante error, confirmación repetida y conservación de historial de pedidos al retirar productos. En PostgreSQL usa conexiones independientes y verifica que ambas compitan por la última unidad.

## Controles por pull request

Usa la [plantilla de GitHub](../.github/pull_request_template.md). Desde la raíz del repositorio, identifica el SHA probado y la rama base del PR. Revisa el diff final, los cambios preparados y los archivos nuevos antes de compartir evidencia.

Cada cambio funcional debe crear o ampliar pruebas automatizadas. Incluye los casos de regresión aplicables y referencia sus archivos o métodos en el PR. Para cada control, registra el comando, los datos de prueba cuando correspondan, el resultado esperado antes de ejecutar y el resultado observado con su evidencia. En cambios exclusivamente documentales, justifica la ausencia de pruebas automatizadas y registra la validación de enlaces y comandos.

```powershell
git status --short --branch
git rev-parse HEAD
git diff --check
git diff --cached --check
```

| Cambio del PR | Controles que corresponden |
| --- | --- |
| Documentación | `git diff --check` y verificación de enlaces, comandos y referencias. |
| PHP, backend o datos | PHPUnit completo en SQLite aislado y Pint. Para T04/P08 ejecuta además la suite dirigida en PostgreSQL `kicf_development` mediante el ejecutor aislado. Añade pruebas del comportamiento modificado. Para migraciones, comprueba reversión y reaplicación en el motor correspondiente. Para seeders, usa datos de prueba y demuestra idempotencia. |
| Blade, Livewire, CSS o JavaScript | Build aislado. Verifica el flujo afectado con teclado y en móvil cuando cambie la interfaz. Si hay PHP o Livewire, ejecuta además PHPUnit y Pint. |
| Dependencias de Composer o npm | Validación de Composer y plataforma para cambios PHP. Ejecuta el build y la regresión afectados. Las auditorías externas requieren autorización. |
| Autenticación, administración o carrito | Verifica permisos con invitado, cliente y admin según el flujo. Para carrito y pedidos, prueba cantidades inválidas, límites de stock y rollback. |
| PostgreSQL, CI o sincronización | Ejecuta los escenarios de T13/P15 o T14/P16 en el entorno de pruebas definido por esas tareas. Registra los comandos de la suite, el enlace del pipeline o los SHA comparados. Si falta el destino aprobado, registra NO VERIFICADO. |

## Ejecutar pruebas de T04/P08 en PostgreSQL

Desde la raíz del proyecto y con la conexión local de `.env` dirigida a `kicf_development`, ejecuta:

```powershell
php tests/run-postgres-tests.php
```

El ejecutor carga `.env`, confirma PDO PostgreSQL y el nombre exacto de la base sin imprimir credenciales, crea un esquema aleatorio `ecomerce_test_<12 hex>`, y ejecuta `CustomUserTest`, `StoreAuthenticationTest` y `StoreNavigationTest` con `phpunit.pgsql.xml`. El `search_path` de PHPUnit se limita al esquema temporal; el `TestCase` rechaza la ejecución si no coincide con la base y el esquema esperados. Al terminar —también ante fallos de PHPUnit— elimina únicamente el esquema creado por esa ejecución. No copia `.env`, no modifica `public` y no ejecuta `migrate:fresh` sobre un esquema compartido.

Resultado esperado: las pruebas terminan con código 0 y la salida incluye la eliminación del esquema temporal. Para aislar la prueba de persistencia del usuario, ejecuta `php tests/run-postgres-tests.php --filter CustomUserTest`. La configuración de PHPUnit estándar y el bloque SQLite de abajo permanecen disponibles para la regresión complementaria; sus resultados no se contabilizan como PostgreSQL.

## Ejecutar PHPUnit en SQLite aislado

Usa una terminal PowerShell separada desde la raíz del proyecto. El bloque configura variables solo para esa sesión, dirige vistas y cachés a una carpeta temporal y verifica con PDO que SQLite esté en memoria, sin archivo y con claves foráneas activas. La suite corre únicamente si pasa esa comprobación. Cierra esa terminal al terminar.

Para acreditar una ejecución limpia, usa una copia temporal de los archivos versionados del SHA del PR e instala las dependencias con `composer install --no-interaction --prefer-dist --no-progress`. La copia debe empezar sin `.env`, `.env.testing`, base SQLite persistente ni cachés de la copia de trabajo. Comprueba que la terminal de prueba tampoco tenga una `APP_KEY` heredada. PHPUnit obtiene la clave pública de prueba desde `phpunit.xml`; su configuración la limita al proceso de PHPUnit.

```powershell
$ErrorActionPreference = 'Stop'
$proof = Join-Path ([IO.Path]::GetTempPath()) ('ecomerce-pr-tests-' + [guid]::NewGuid())
if ((Split-Path -Qualifier $proof) -ne (Split-Path -Qualifier (Get-Location).Path)) { throw 'Temporary directory must be on the current drive' }
$null = New-Item -ItemType Directory -Path $proof
$absolute = ($proof.Substring(2)).Replace('\','/')
$storage = $proof.Replace('\','/')
$env:APP_ENV = 'testing'
$env:APP_MAINTENANCE_DRIVER = 'file'
$env:APP_CONFIG_CACHE = "$absolute/config.php"
$env:APP_ROUTES_CACHE = "$absolute/routes.php"
$env:APP_EVENTS_CACHE = "$absolute/events.php"
$env:APP_PACKAGES_CACHE = "$absolute/packages.php"
$env:APP_SERVICES_CACHE = "$absolute/services.php"
$env:LARAVEL_STORAGE_PATH = "$storage/storage"
$env:VIEW_COMPILED_PATH = "$storage/storage/framework/views"
$env:LOG_CHANNEL = 'stderr'
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = ':memory:'
$env:DB_URL = 'null'
$env:DB_FOREIGN_KEYS = 'true'
$env:CACHE_STORE = 'array'
$env:SESSION_DRIVER = 'array'
$env:QUEUE_CONNECTION = 'sync'
$env:MAIL_MAILER = 'array'
$env:BROADCAST_CONNECTION = 'null'
foreach ($path in @('storage/framework/views','storage/framework/cache/data','storage/framework/sessions','storage/logs','storage/app/private','storage/app/public')) {
    $null = New-Item -ItemType Directory -Path (Join-Path $proof $path) -Force
}
$result = @'
<?php
try {
    require 'vendor/autoload.php';
    $app = require 'bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $db = $app->make('db')->connection();
    if (!$app->environment('testing') || $app->configurationIsCached()
        || $db->getDriverName() !== 'sqlite' || $db->getDatabaseName() !== ':memory:' || $db->getConfig('url')
        || !realpath(getenv('VIEW_COMPILED_PATH')) || !realpath(getenv('LARAVEL_STORAGE_PATH'))
        || realpath($app['config']['view.compiled']) !== realpath(getenv('VIEW_COMPILED_PATH'))
        || realpath($app->storagePath()) !== realpath(getenv('LARAVEL_STORAGE_PATH'))) {
        exit(1);
    }
    if ($db->getPdo()->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite'
        || $db->selectOne('PRAGMA database_list')->file !== ''
        || (int) $db->selectOne('PRAGMA foreign_keys')->foreign_keys !== 1) {
        exit(2);
    }
    echo "ISOLATION_OK\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Isolation bootstrap failed: ".get_class($e)."\n");
    exit(3);
}
'@ | php
if ($LASTEXITCODE -ne 0 -or $result -notcontains 'ISOLATION_OK') { throw 'Testing isolation was not confirmed' }
'APROBADO: PDO SQLite :memory:, PRAGMA database_list sin archivo y foreign_keys=1; cache de Laravel y vistas aisladas.'
$evidence = Join-Path $proof 'phpunit.txt'
php vendor/bin/phpunit --do-not-cache-result | Tee-Object -FilePath $evidence
$suiteExit = $LASTEXITCODE
"PHPUnit exit=$suiteExit"
"Evidencia local: $evidence"
if ($suiteExit -ne 0) { throw "PHPUnit failed (exit=$suiteExit)" }
```

Para diagnosticar T02/P06 en particular, después de la misma verificación puedes ejecutar `php vendor/bin/phpunit --do-not-cache-result --filter CatalogSchemaTest`. El PR conserva también el resultado de la suite completa. Consulta los casos aplicables de la [matriz](#3-matriz-de-casos-de-aceptación).

## Prueba parametrizada de usuario nuevo

La [prueba CustomUserTest](../tests/Feature/CustomUserTest.php) admite un nombre y un correo sintéticos por variables de la terminal. Si los omites, usa un nombre de prueba y genera un correo único. La contraseña se genera al ejecutar y se descarta con la conexión en memoria.

Para la comprobación complementaria en SQLite, usa la terminal preparada con el bloque de [SQLite aislado](#ejecutar-phpunit-en-sqlite-aislado). Para evidencia PostgreSQL de T04/P08, el ejecutor crea su esquema temporal y la prueba genera un correo sintético único por defecto. Cambia el nombre o el correo para repetir la prueba con un caso nuevo.

```powershell
$env:ECOMERCE_TEST_USER_NAME = 'Cliente QA 2026'
$env:ECOMERCE_TEST_USER_EMAIL = 'cliente.qa.2026@example.test'
$pruebaUsuario = Join-Path ([IO.Path]::GetTempPath()) ('ecomerce-custom-user-' + [guid]::NewGuid() + '.txt')
php tests/run-postgres-tests.php --filter CustomUserTest |
    Tee-Object -FilePath $pruebaUsuario
$codigoUsuario = $LASTEXITCODE
"PHPUnit exit=$codigoUsuario"
if ($codigoUsuario -ne 0) { throw "CustomUserTest failed (exit=$codigoUsuario)" }
```

**Resultado esperado.** El correo aún no existe al iniciar. Se crea exactamente un usuario con el nombre y correo indicados. La contraseña queda almacenada como hash y fuera de la serialización del usuario. El proveedor de Laravel acepta la credencial correcta y rechaza una incorrecta. El caso pasa con código de salida 0. La prueba cubre persistencia y validación de credenciales; las rutas de registro, inicio y cierre de sesión se verifican en T04/P08.

## Carga inicial del catálogo KICF

T03/P07 usa [KicfCatalogSeeder](../database/seeders/KicfCatalogSeeder.php) y un [manifiesto de datos](../database/data/kicf-catalog.json) generado desde la hoja Productos. El Excel se conserva en la fuente local. Desde el PR #6, las imágenes originales se versionan en `public/images/catalogo/` con [atribuciones y licencias](catalogo/FUENTES_IMAGENES.md). El manifiesto almacena el nombre de cada archivo relativo a esa carpeta.

Desde la raíz, con acceso a la fuente local, comprueba que el manifiesto versionado sigue siendo reproducible:

```powershell
$excel = 'docs/Catalogo_Papeleria_KICF/Catalogo_20_Productos_Papeleria_KICF.xlsx'
python scripts/export_kicf_catalog.py --check $excel database/data/kicf-catalog.json
```

El resultado esperado es código 0 y 20 SKU, de `PAP001` a `PAP020`. Para regenerar el JSON a partir del Excel verificado, ejecuta el mismo comando sin `--check` y revisa el diff. La regeneración escribe solo el JSON.

Para la regresión SQLite complementaria, después de verificar SQLite en memoria, ejecuta:

```powershell
php vendor/bin/phpunit --do-not-cache-result --filter KicfCatalogSeederTest
```

La [prueba](../tests/Feature/KicfCatalogSeederTest.php) prepara el esquema y ejecuta `db:seed --class=KicfCatalogSeeder` en el mismo proceso. Espera 20 productos nuevos y cuatro categorías en la primera carga. En la segunda, espera cero inserciones y 20 existentes, incluidas las filas retiradas. Los precios, existencias y demás datos editados se conservan. Un lote con filas inválidas se rechaza completo y mantiene la base sin cambios.

El manifiesto permite probar la carga en un clon sin el Excel. La comparación del Excel con el manifiesto requiere acceso a la fuente local. La prueba de imágenes y créditos verifica que los archivos publicados corresponden a las referencias de los 20 SKU.

## Ejecutar estilo, Composer y build

Para PHP utiliza Pint en modo comprobación. Para dependencias, ejecuta las comprobaciones de Composer. Anota el resultado de cada comando por separado.

```powershell
$cachePint = Join-Path ([IO.Path]::GetTempPath()) ('ecomerce-pint-' + [guid]::NewGuid() + '.cache')
php vendor/bin/pint --test "--cache-file=$cachePint"
composer validate --no-check-publish
composer check-platform-reqs
```

Para el frontend, ejecuta el build sobre una copia temporal del código y las dependencias ya instaladas cuando el entorno deba quedar intacto. Excluye `.env`, bases de datos locales y `.git` de esa copia. Desde la raíz de la copia, escribe en un directorio temporal y comprueba que el manifiesto referencia recursos generados.

```powershell
$salida = Join-Path ([IO.Path]::GetTempPath()) ('ecomerce-vite-' + [guid]::NewGuid())
npm.cmd run build -- --outDir "$salida" --configLoader runner
```

Para CI, enlaza la ejecución del mismo SHA probado. Para T04/P08 registra el comando y la conexión efectiva de PostgreSQL antes de las pruebas; el ejecutor registra la base y el esquema efímero, sin credenciales. Una ejecución en SQLite acredita únicamente la regresión de ese motor.

### T12/P03 · Livewire, Blade y Tailwind

En una copia temporal sin `.env`, ejecuta primero el bloque exacto de [SQLite aislado](#ejecutar-phpunit-en-sqlite-aislado). Ese bloque ya configura las rutas temporales para Windows. Mantén la misma terminal para repetir PHPUnit directamente y ejecutar la prueba específica. La clave de prueba se carga desde `phpunit.xml`.

```powershell
php vendor/bin/phpunit --do-not-cache-result --filter LivewireDemoTest
php vendor/bin/phpunit --do-not-cache-result
```

La prueba específica verifica HTTP 200 en `local` y `testing`, HTTP 404 en `production` y el renderizado inicial en `0`. Dos incrementos cambian el valor a `1` y `2`. La acción de reinicio lo devuelve a `0`. Ambos comandos deben salir con código `0`.

Para la revisión en navegador, genera los recursos con `npm.cmd run build` en la copia temporal y sirve esa copia en `127.0.0.1`. Usa sesiones de archivo dentro de la carpeta temporal, SQLite `:memory:` y la clave de `phpunit.xml` para el proceso del servidor. Abre `/demo/livewire`, confirma que se aplica Tailwind y que los botones se alcanzan con Tab. Incrementa y reinicia el contador con el teclado. La página debe conservarse cargada y cada interacción debe devolver HTTP 200 en el endpoint de actualización de Livewire. Repite a 390 px de ancho y comprueba que los controles sigan visibles.

### T05/P09 · Catálogo y navegación

Ejecuta el bloque exacto de [SQLite aislado](#ejecutar-phpunit-en-sqlite-aislado) en una copia temporal sin `.env`. La suite debe terminar con salida 0. Repite PHPUnit directamente en la misma terminal y comprueba los casos de T05 y el total de la suite:

```powershell
php vendor/bin/phpunit --do-not-cache-result --filter 'StoreNavigationTest|ProductCatalogTest'
php vendor/bin/phpunit --do-not-cache-result
```

Los casos de T05 comprueban enlaces y estado activo, detalle por SKU, demo oculta en producción, 20 fichas de prueba con precios COP, búsquedas por nombre y SKU, precio inclusivo, categoría, combinación y limpieza de filtros, datos inválidos, agotados, stock conservado y paginación al superar 20 registros. Las pruebas preparan su propio catálogo mediante `KicfCatalogSeeder`.

Para comprobar la interfaz, usa una copia temporal y una base SQLite nueva dentro de esa copia. Antes de ejecutar `php artisan migrate --force` y `php artisan db:seed --class=KicfCatalogSeeder --force`, verifica que la conexión efectiva apunta al archivo temporal. Para simular un agotado, asigna stock 0 a `PAP020` únicamente en esa base de prueba. Sirve la copia en `127.0.0.1` con sesiones locales, ejecuta `npm.cmd ci` y el build desde la copia, y revisa en Edge:

| Acción | Resultado esperado |
| --- | --- |
| Abrir `/`, navegar a `/catalogo` y regresar a Inicio con Tab y Enter | Las rutas devuelven 200, el foco es visible y la opción activa cambia |
| Abrir el catálogo sin filtros | 20 productos. `PAP020` aparece como agotado en la copia de prueba |
| Buscar `Cuaderno`, buscar `PAP020` y usar un texto inexistente | Dos, un producto agotado y un estado vacío, respectivamente |
| Aplicar categoría Papel y rango de 3.500 a 8.000 COP | Cuatro productos. Añadir `Cuaderno` devuelve dos. Limpiar devuelve 20 |
| Abrir `/catalogo/PAP006` y volver | Detalle con categoría, precio y existencias. El menú conserva el contexto de Catálogo |
| Hacer clic en la imagen provisional de PAP001 y repetir con Tab y Enter | Ambos accesos abren `/catalogo/PAP001` y muestran Bolígrafo azul. El título conserva su enlace. Volver y filtrar no cambia el stock. |
| Repetir en escritorio, tableta y móvil de 390 px | Controles accesibles, sin desbordamiento horizontal, sin errores HTTP 5xx o JavaScript |

Los cambios de búsqueda y filtro deben responder por Livewire sin recargar la página. Conserva capturas de Inicio y Catálogo y adjunta los resultados al PR con el SHA probado.

La prueba de navegación sigue los enlaces visuales de los 20 SKU y comprueba el 404 para SKU inexistentes y retirados. El enlace se define en la tarjeta y envuelve el componente de imagen.

#### Imágenes originales y créditos de T05/P09

Ejecuta el bloque PowerShell exacto de SQLite aislado y `php vendor/bin/phpunit --do-not-cache-result --filter 'CatalogImageCreditsTest|StoreNavigationTest|ProductCatalogTest'`. Los casos verifican el inventario de 20 archivos JPEG/PNG, el emparejamiento entre SKU y `image_path`, los textos alternativos, el respaldo cuando falta un archivo o la referencia difiere del inventario, y los créditos individuales. Usa la [documentación de fuentes](catalogo/FUENTES_IMAGENES.md) para contrastar títulos, autores y licencias.

Sirve la aplicación con los recursos de Vite y SQLite temporal previamente comprobada, en modo de producción para reproducir el despliegue. En Edge revisa Inicio, Catálogo, detalle PAP001 y `/creditos-imagenes` con HTTP 200. Comprueba que las 20 URL estáticas carguen con HTTP 200 y su tipo JPEG o PNG. Verifica clic y teclado, el pie de página y los enlaces a la atribución de cada detalle. Repite a 1440, 768 y 390 px, incluidos PAP007, PAP016 y PAP019. Comprueba que se mantengan el stock y los filtros.

### T06/P10 · Búsqueda avanzada y filtros

Consulta la [bitácora de implementación de T06/P10](catalogo/T06-P10.md) para el alcance, resultados y seguimiento.

Ejecuta primero el bloque PowerShell exacto de [SQLite aislado](#ejecutar-phpunit-en-sqlite-aislado) y después `php vendor/bin/phpunit --do-not-cache-result --filter ProductCatalogTest`. Ambas ejecuciones deben salir con código 0. Los escenarios de T06 se agregan a la regresión de 53 pruebas y 1.184 aserciones.

| Caso | Resultado esperado |
| --- | --- |
| Buscar `Cuaderno` en modo parcial, luego en modo exacto | Dos resultados en parcial y ninguno en exacto |
| Buscar `Cuaderno rayado` o `pap007` en modo exacto | Un resultado, PAP007 |
| Elegir Color Rojo, Material Papel y cartón, Categoría Papel y precio de 8.000 a 8.000 COP | Solo PAP007 |
| Buscar `%`, `_` o una barra invertida en modo parcial con datos sintéticos | Solo coincidencias que contienen el carácter literal |
| Enviar un modo, color o material inválido | Error de validación. Persisten los resultados del último filtro válido. |
| Limpiar filtros | Los 20 SKU vuelven a mostrarse y el modo se restablece a Parcial. Precios y existencias se conservan. |

En Edge, repite el flujo a 1440, 768 y 390 px. En móvil, verifica que al entrar se vean la búsqueda, la coincidencia y las acciones, con los filtros avanzados plegados. Abre y pliega el panel con Tab y Enter. Comprueba el estado anunciado, el foco y que los filtros aplicados sigan vigentes al plegar. En tableta y escritorio, categoría, color, material y precio deben estar visibles. Aplica la búsqueda con Enter, abre el detalle y regresa. Las actualizaciones de Livewire deben responder HTTP 200 y conservar la carga de página. Los buscadores usan `LOWER` de cada motor. SQLite estándar pliega mayúsculas ASCII y PostgreSQL depende de su configuración regional. Las búsquedas conservan los acentos.

A 390 × 844 px, comprueba que la foto y el nombre del primer producto estén visibles al entrar a Catálogo con la página en posición inicial.

## 3. Matriz de casos de aceptación

| ID | Función | Caso de prueba | Resultado esperado |
|---|---|---|---|
| QA-01 | Inicio | Acceder a `/` o ruta inicial acordada | Catálogo, no bienvenida Laravel |
| QA-02 | Productos | Contar registros luego del primer seeder | 20 registros de PAP001 a PAP020 |
| QA-03 | Idempotencia | Ejecutar seeder dos veces en DB efímera | Siguen los 20 SKU únicos y se conservan existencias ya modificadas |
| QA-04 | Imagen | Abrir detalle de cada SKU | Imagen correcta, no enlaces rotos; descripción visible |
| QA-05 | Búsqueda | Nombre exacto | Producto esperado |
| QA-06 | Búsqueda | Subcadena de nombre | Lista correcta, sin inyección SQL |
| QA-07 | Filtros | Categoría, color, material y combinaciones presentes | Solo productos coincidentes; estado vacío útil |
| QA-08 | Selección | Cantidad 1 | Producto añadido con total correcto |
| QA-09 | Carrito | Cantidad 0, -1, decimal o texto | Rechazo con error de validación |
| QA-10 | Carrito | Cantidad mayor que stock | Rechazo, sin alterar stock |
| QA-11 | Carrito | Repetir añadir hasta exceder stock acumulado | Rechazo al superar stock total en carrito |
| QA-12 | Precio | Manipular precio en request | Servidor toma precio desde BD |
| QA-13 | Total | Varios artículos y cantidades | Suma exacta de `cantidad × precio` en COP |
| QA-14 | Auth | Invitado intenta confirmar pedido | Redirección a login o rechazo autorizado |
| QA-15 | Admin | Usuario normal entra por URL o POST de admin | 403 / denegado |
| QA-16 | Admin | Admin crea/elimina producto válido | Cambios permitidos y validados |
| QA-17 | Pedido | Stock cambia entre carrito y confirmación | Revalidación y rechazo o ajuste informado |
| QA-18 | Pedido | Falla transacción a mitad | Rollback; no pedido parcial ni descuento incompleto |
| QA-19 | Concurrencia | Dos pedidos simultáneos de última unidad en PostgreSQL | A lo sumo uno confirma; stock nunca negativo |
| QA-20 | UI | Teléfono y escritorio | Diseño usable, controles accesibles y fotos con texto alternativo |
| QA-21 | Seguridad | Revisar secretos, autorización y archivos a publicar | Sin secretos ni archivos sin derechos en los cambios; autorización verificada |
| QA-22 | Dual remote | `main` local, GitHub, GitLab | SHA idéntico tras integración aprobada |
| QA-23 | Usuario de prueba | Ejecutar `CustomUserTest` con nombre y correo sintéticos nuevos | Usuario persistido, contraseña protegida y validación correcta e incorrecta comprobadas |

## Evidencias

### R08 · Administración de productos · 8 de diciembre de 2026

**Pruebas manuales en localhost.** Kenet creó y retiró `TEST-CP16` como administrador (CP16). Al abrir `/admin/productos` con su cuenta de cliente recibió HTTP 403 (CP17). Ambos casos cumplieron.

Rama local `feat/R08-administracion-productos` desde `entrega/main` en `5da18db`. La migración añade `users.is_admin` con valor inicial falso. El registro público conserva el rol de cliente. La ruta `admin.products.index` y las operaciones de alta y retirada exigen autenticación y el permiso `manage-products`. La retirada usa la eliminación lógica de productos y conserva las líneas de pedido existentes.

| Control | Ejecución | Resultado esperado y obtenido |
| --- | --- | --- |
| CP16 y CP17 | `php vendor/bin/phpunit tests/Feature/ProductAdminTest.php --do-not-cache-result` con SQLite en memoria | APROBADO. Dos pruebas y 39 aserciones. El administrador creó, visualizó, compró y retiró el temporal. Su ficha devolvió 404 y la línea conservó SKU, nombre, precio y cantidad. Los 20 SKU iniciales siguieron activos. Un cliente recibió 403 en GET, POST y DELETE. |
| Suite completa | `php vendor/bin/phpunit --do-not-cache-result` con SQLite en memoria | APROBADO. 71 pruebas y 1917 aserciones, salida 0. La primera ejecución reveló que la prueba de reversión del catálogo suponía que su migración era la última. Ahora selecciona el lote y la ruta de esa migración. |
| Navegación y demo | Inicio → Administración con Tab y Enter en Edge a 360 px | APROBADO. Panel activo, documento de 360 px y acceso autenticado HTTP 200 en la copia SQLite local. |

Registra para cada control el comando o script, resultado esperado, resultado obtenido, código de salida, entorno, fecha, SHA probado y enlace de evidencia. Verifica que los logs y capturas que compartas estén libres de credenciales, datos locales y rutas personales. Usa APROBADO, FALLIDO o NO VERIFICADO. Si un control no aplica, registra el motivo. Vincula cada fallo a su tarea y entrega el relevo a A0. Una ejecución SQLite no acredita concurrencia PostgreSQL y los resultados de la validación inicial corresponden a su propia fecha.
