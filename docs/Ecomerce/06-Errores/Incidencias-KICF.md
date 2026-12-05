# Incidencias del catálogo KICF

## Registro de usuario sin tabla `users` en SQLite en memoria

**Diagnóstico, 29/11/2026.** La petición `POST /registro` devolvió `no such table: users` durante la regla `unique` del correo. La traza confirma que ese proceso usaba SQLite `:memory:`; la conexión PostgreSQL configurada localmente apunta a `kicf_development` y contiene la tabla `users`. Una base SQLite en memoria de otro proceso no conserva las migraciones, por lo que ejecutar `migrate` en una terminal separada no corrige esa instancia. El checkout inspeccionado tampoco contenía la ruta de autenticación, así que la traza procedía de otro proceso o checkout y no permitía atribuir el fallo a una migración ausente de PostgreSQL.

Para validar T04/P08, el PR #9 incorpora `tests/run-postgres-tests.php` y `phpunit.pgsql.xml`. El ejecutor toma la conexión de `.env`, exige PostgreSQL `kicf_development`, crea un esquema temporal aislado, ejecuta las pruebas de persistencia, autenticación y navegación, y elimina el esquema al finalizar. Las pruebas no migran ni modifican `public`. Para el servidor manual, detener y reiniciar el proceso desde el checkout de autenticación y comprobar antes de abrir el registro que la conexión efectiva es `pgsql/kicf_development`.

La suite PostgreSQL enfocada pasó con 16 pruebas y 653 aserciones; el procedimiento y sus límites están en el [plan de pruebas](../../PLAN_PRUEBAS.md#ejecutar-pruebas-de-t04p08-en-postgresql). No se publicaron credenciales. Responsable: JLCA.

## PHPUnit en un clon sin clave de aplicación

En el primer SHA del PR #2, la prueba HTTP de Inicio fallaba en una copia limpia sin `.env` ni `APP_KEY` heredada. El commit `1dc5883` añadió a `phpunit.xml` una clave pública exclusiva de pruebas compatible con AES-256. Al repetir en SQLite en memoria, pasaron 26 pruebas y 271 aserciones con salida 0. [Reproducción y corrección](https://github.com/JavierCruz0922/Ecomerce/pull/2).

## Compilación de vistas Blade en PowerShell

Las rutas temporales usadas en el procedimiento aislado impedían compilar vistas en Windows. El PR #3 corrigió la configuración del entorno. El PR #4 la revalidó mediante el procedimiento del plan y registró 38 pruebas y 525 aserciones. [PR #3](https://github.com/JavierCruz0922/Ecomerce/pull/3#issuecomment-7073060462) · [PR #4](https://github.com/JavierCruz0922/Ecomerce/pull/4#issuecomment-7073313506) · [Procedimiento de SQLite aislado](../../PLAN_PRUEBAS.md#ejecutar-phpunit-en-sqlite-aislado).

## Imágenes ausentes en el servidor de desarrollo

**Resuelta el 22/11/2026 en desarrollo local.** El puerto 8000 seguía sirviendo una previsualización temporal cuya raíz pública carecía de los originales versionados. PAP001 devolvía HTTP 404. En el checkout de `main` estaban los 20 archivos. Al usar esa raíz se detectaron además una SQLite sin productos y un manifiesto de paquetes obsoleto que impedía registrar Livewire.

Se verificó un respaldo de SQLite, se cargaron 20 productos y cuatro categorías con `KicfCatalogSeeder` y se inició el servidor desde `main`. Se regeneró el manifiesto con `php artisan package:discover`, se limpiaron las vistas con `php artisan view:clear` y se compiló el frontend. Las demás tablas coincidieron con el respaldo. Los precios y las existencias cargados coincidieron con la fuente.

Edge verificó 20 imágenes y cero marcadores a 1440, 768 y 390 px. Las 20 URL estáticas y las 20 actualizaciones Livewire devolvieron HTTP 200. Se verificaron además el detalle, los créditos y los filtros. La regresión pasó con 57 pruebas y 1.238 aserciones. La recuperación se hizo en el entorno local sobre `00af441`. [Seguimiento del PR #6](https://github.com/JavierCruz0922/Ecomerce/pull/6#issuecomment-7081342321) · [Avances por PR](../03-Desarrollo/Avances-PR-KICF.md).
