# T07 y T08 · Carrito y confirmación de pedidos

Validación local de Kenet preparada el 5 de diciembre de 2026 sobre la base `entrega/main` en `bcf673d`.

El 6 de diciembre Kenet informó que ejecutó manualmente CP09–CP15 en localhost. Los siete casos cumplieron sus resultados esperados. El conteo de PHPUnit corresponde únicamente a las pruebas automatizadas.

Desde Inicio se accede a Carrito por la ruta `cart.show`. El catálogo permite elegir la cantidad por producto. La sesión guarda identificadores y cantidades. Agregar suma a la línea existente y actualizar sustituye la cantidad. El total se calcula con los precios vigentes de la base en pesos colombianos.

La confirmación exige autenticación. Una transacción vuelve a comprobar todos los productos, registra el pedido y sus líneas con el precio unitario vigente y descuenta el inventario. Un fallo revierte el pedido completo y conserva el carrito. Se reutilizaron las tablas existentes.

| Control | Comando o recorrido | Resultado esperado | Resultado obtenido |
| --- | --- | --- | --- |
| Carrito y pedido | `php vendor/bin/phpunit tests/Feature/CartTest.php --do-not-cache-result` | Rechazar exceso acumulado, impedir compra anónima y revertir el pedido ante stock insuficiente | 2 pruebas aprobadas y 45 aserciones |
| Regresión | `php vendor/bin/phpunit --do-not-cache-result` | Suite verde con SQLite en memoria | 69 pruebas aprobadas y 1878 aserciones |
| Interfaz | `npm run build` | Generar recursos del sitio | Compilación correcta |
| Demo SQLite | Abrir `/catalogo` y `/carrito` | Catálogo completo y carrito accesible | HTTP 200 en ambas rutas y 20 SKU distintos |
| Navegación | Desde Inicio, usar Tab y Enter en Edge a 360 px | Abrir Carrito y marcar su enlace activo | Ruta y enlace activo en `/carrito`, ancho del documento de 360 px |

Para reproducir la compra en localhost, agregar dos unidades, abrir el carrito, modificar la cantidad e iniciar sesión. Volver a Carrito, confirmar y consultar las existencias del producto. Cada confirmación válida modifica el inventario de la SQLite de demostración.
