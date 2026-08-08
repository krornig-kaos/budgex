# <Nombre de la funcionalidad>

- **ID:** `AAAA-MM-DD-nombre-corto`
- **Estado:** Borrador | Aprobada | Implementada
- **Fecha:** AAAA-MM-DD

## Contexto

Por qué existe esta funcionalidad. Qué problema real resuelve el usuario hoy y
qué hace que la solución actual no alcance.

## Objetivo

Una o dos frases con el resultado observable cuando esto esté terminado.

## Fuera de alcance

Lo que explícitamente NO se construye en esta spec. Evita que la implementación
se expanda sin una spec nueva.

## Requisitos funcionales

Cada requisito lleva un ID estable. Las pruebas citan estos IDs.
Escríbelos como comportamiento observable, no como implementación.

- **RF-1:** ...
- **RF-2:** ...

## Reglas de negocio

Invariantes, validaciones, redondeos, monedas, límites, y qué pasa en los
bordes (cero, negativo, vacío, duplicado, sin conexión).

- **RN-1:** ...

## Modelo de datos

Tablas/columnas nuevas o modificadas, tipos, nullability, índices y relaciones.
Recuerda: en dispositivo no existe `db:seed`, los datos semilla van en una
migración.

## Pantallas

Pantallas nativas afectadas (`app/NativeComponents/...` +
`resources/views/native/...`), sus estados (vacío, cargando, error) y los `ref`
que las pruebas usarán para localizar elementos.

## Criterios de aceptación

Lista verificable. Cada línea debe poder convertirse en una prueba Pest.
Marca el archivo de prueba que la cubre cuando exista.

- [ ] **CA-1** (cubre RF-1) — Dado ... cuando ... entonces ...
      → `tests/Feature/...Test.php`
- [ ] **CA-2** (cubre RN-1) — ...

## Decisiones abiertas

Preguntas sin resolver que bloquean la implementación. Vacío = spec lista para
aprobar.
