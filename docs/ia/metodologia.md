# Metodologia de trabajo con IA

## 1. Contexto
- Proyecto: SPA de gestion de tickets TI
- Stack: PHP 8.2 (sin framework), MySQL/MariaDB, Bootstrap 5, JS Vanilla
- Restriccion: desarrollo incremental por pasos/ramas

## 2. Flujo aplicado
1. Definicion del alcance del paso (rama y entregable).
2. Revision de estructura/codigo existente.
3. Implementacion por capas (Repository -> Service -> Controller / Frontend).
4. Verificacion tecnica (php -l, node --check, pruebas manuales API/UI).
5. Registro de comandos git (commits atomicos + merge --no-ff a main).

## 3. Criterios de aceptacion por paso
- Paso 1 (DB): esquema completo, indices/FKs, 10 usuarios (1 inactivo), 4 tecnicos (1 inactivo), 4 categorias exactas, 25 tickets con SLA variado e historial.
- Paso 2 (API core): router, middleware X-API-Key, manejador global JSON sin stack traces, endpoints usuarios/tecnicos.
- Paso 3 (Registro): POST /api/tickets con validaciones 422, transaccion + FOR UPDATE para consecutivo, SLA 4/24/72, historial.
- Paso 4 (Consulta): listado paginado/filtros/SLA dinamico y detalle con historial.
- Paso 5 (Flujo): transiciones estrictas 409, cierre con solucion obligatoria 422, reasignacion con control de carga.
- Paso 6 (SPA): tablero, formulario con validaciones AJAX, tabla/filtros/paginacion, detalle+historial+acciones, escape XSS.
- Paso 7 (Docs): coleccion HTTP/Postman, README completo, plantillas IA.

## 4. Controles de calidad
- SQL preparado (sin concatenacion).
- Respuestas JSON estandar en errores.
- Sin stack traces/errores SQL al cliente.
- Escape HTML en frontend.
- Validaciones backend como fuente de verdad.

## 5. Uso de IA (declaracion)
- Herramienta: OpenCode
- Modelo: opencode/iceman-free
- Rol de la IA: asistente de implementacion y documentacion.
- Responsabilidad final: del desarrollador (revision, pruebas y decisiones).

## 6. Evidencias a adjuntar
- Capturas de UI (tablero, registro, detalle, historial).
- Respuestas API (200/201/401/404/409/422).
- Historial de commits por rama.