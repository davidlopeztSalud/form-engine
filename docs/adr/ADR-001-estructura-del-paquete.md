# ADR-001. Estructura del paquete

- **Estado:** aceptada
- **Fecha:** 21/12/2026

## Contexto

El motor de formularios nace para la aplicación de solicitudes del Hospital Universitario de Getafe, pero debe ser independiente y reutilizable por otras aplicaciones. Tiene dos partes que deben comportarse igual: la de servidor (PHP) y la de pantalla (TypeScript).

## Decisión

- Un único repositorio con dos paquetes: `php/` (Composer, `hugf/form-engine`, espacio de nombres `Hugf\FormEngine`) y `ts/` (npm, `@hugf/form-engine`).
- Lo que comparten las dos partes vive en `spec/`: el esquema JSON de la definición, las definiciones de referencia y los casos de conformidad del lenguaje de expresiones. Las pruebas de las dos partes leen esos mismos ficheros.
- El motor no depende de ningún framework ni de ninguna aplicación, ni accede a la base de datos: una prueba de arquitectura lo comprueba.
- Las piezas (tipos de pregunta, reglas, adaptadores y hooks) son interfaces; las aplicaciones aportan sus implementaciones y las dan de alta en el registro de piezas.
- Ningún límite está en el código: todos son parámetros de `EngineConfig` con valor por defecto.
- La estructura de la definición (claves, tipos, operadores, códigos) va en inglés; solo los textos que ve el usuario van en español.
- El repositorio usa identificadores de commit SHA-256. La integración continua necesita `actions/checkout` v6.0.3 o posterior, que los admite.
- Las definiciones se escriben en JSON5, que admite comentarios; el esquema JSON se aplica al resultado de leerlas.

## Consecuencias

- Las dos partes evolucionan juntas en cada versión, con un único CHANGELOG.
- Las aplicaciones instalan el paquete de PHP con Composer y el de TypeScript con npm, desde este repositorio.
- Si el repositorio pasa a una organización de GitHub, solo cambian las direcciones de instalación.
