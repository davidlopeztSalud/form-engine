# ADR-002. Validación del esquema en PHP con opis/json-schema

- **Estado:** aceptada
- **Fecha:** 22/12/2026

## Contexto

El servidor tiene que comprobar que una definición cumple el esquema del formato antes de publicarla (M-12). Escribir esas comprobaciones a mano daría dos fuentes de verdad, el esquema y el código, que podrían discrepar.

## Decisión

- Se usa la librería `opis/json-schema` (^2.6), que admite la versión 2020-12 del estándar, la que usa el esquema.
- El paquete de PHP lleva una copia del esquema en `php/resources`, porque se instala sin la carpeta `spec/`. Una prueba comprueba que es igual que `spec/schema`.
- El esquema decide con `if/then/else` (por el `type` del elemento y por la clave de la expresión) en lugar de con `oneOf`, para que los errores apunten a lo que falla y no a todas las alternativas.
- Los errores de la librería se traducen a mensajes del catálogo común en español, con la ruta en el mismo formato que los de validación (`sections[0].elements[1].key`).

## Consecuencias

- Dependencia nueva en PHP: `opis/json-schema` (y sus dependencias `opis/string` y `opis/uri`, que necesitan la extensión `iconv`).
- Cambiar el esquema obliga a copiarlo también en `php/resources`; si se olvida, falla la prueba.
- En TypeScript el esquema se sigue validando con `ajv` en las pruebas.
