# Punto de Venta Abarrotes

Sistema web de inventario y punto de venta para tiendas de abarrotes, desarrollado en PHP y MySQL/MariaDB.

## Funciones

- Usuarios con roles y permisos: dueño, administrador, cajero, almacenista y contador.
- Productos con imágenes, SKU, códigos de barras, venta por pieza o kilogramo, lotes y caducidades.
- Punto de venta, ventas suspendidas, descuentos autorizados, devoluciones parciales y tickets.
- Caja, proveedores, compras multiproducto, conteos físicos y trazabilidad de inventario.
- Reportes PDF/Excel, utilidad con costo histórico, respaldos y bitácora de auditoría.
- Recuperación de contraseña, sesiones seguras, CSRF, CSP y consultas preparadas.
- Preparación para CFDI 4.0 mediante un adaptador de PAC todavía no implementado.

## Requisitos

- PHP 8.1 o posterior.
- MySQL 8 o MariaDB equivalente.
- Extensiones PDO MySQL, Fileinfo, ZipArchive y OpenSSL.
- Servidor Apache compatible con `.htaccess` o reglas equivalentes.

## Instalación

1. Crea una base de datos vacía y un usuario con permisos sobre ella.
2. Copia `config.example.php` como `config.php` o abre `/install/` en el navegador.
3. Completa el asistente para crear el primer dueño con una contraseña segura.
4. Elimina o bloquea la carpeta `install` al terminar.
5. Habilita HTTPS y concede escritura solamente a las carpetas operativas necesarias.

No hay credenciales predeterminadas. No uses datos reales en entornos de desarrollo.

## Desarrollo y pruebas

```bash
php tests/run.php
php scripts/security_audit.php
```

Antes de enviar cambios, consulta [CONTRIBUTING.md](CONTRIBUTING.md). Los reportes de vulnerabilidades se gestionan según [SECURITY.md](SECURITY.md).

## Estado del proyecto

El proyecto está en desarrollo. Antes de manejar ventas reales se debe probar en un entorno de ensayo, verificar respaldos y restauraciones, revisar permisos y realizar una evaluación de seguridad del servidor.

## Licencia

Copyright (c) 2026 IAcademiaEdu. Distribuido bajo la [licencia MIT](LICENSE).
