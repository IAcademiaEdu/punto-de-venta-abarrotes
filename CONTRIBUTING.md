# Contribuir

Gracias por mejorar Punto de Venta Abarrotes.

## Antes de comenzar

- Busca si ya existe un Issue relacionado.
- Las vulnerabilidades deben reportarse de forma privada conforme a `SECURITY.md`.
- Nunca incluyas credenciales, bases de datos, respaldos, registros ni información real de tiendas o clientes.

## Flujo recomendado

1. Crea un fork y una rama descriptiva desde la rama principal.
2. Mantén el cambio limitado a un problema o función.
3. Conserva compatibilidad con PHP 8.1 o posterior.
4. Agrega o actualiza pruebas cuando cambie el comportamiento.
5. Ejecuta `php tests/run.php` y `php scripts/security_audit.php`.
6. Abre un pull request explicando qué cambia, cómo se probó y cualquier impacto en base de datos o seguridad.

Los cambios de esquema deben ser compatibles con instalaciones existentes y no deben borrar ni reemplazar datos. Las migraciones deben ser idempotentes o incluir instrucciones claras de actualización.

Al contribuir aceptas que tu aportación se distribuya bajo la licencia MIT del proyecto y cumplir el `CODE_OF_CONDUCT.md`.
