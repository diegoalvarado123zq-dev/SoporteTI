# Metodología de trabajo y uso de IA

## Herramientas declaradas

- **ChatGPT (GPT-6)**: orientación técnica, diseño y creación de la base de
  datos, estructuración de procesos y generación de ideas de desarrollo.
- **OpenCode (modelo hy4-flash-free)**: herramienta de implementación del
  proyecto.
- **Desarrollador**: revisión de funcionalidades, decisiones funcionales,
  propuestas de diseño, selección de estilos visuales, pruebas, correcciones
  y aprobación de cambios.

## Organización del trabajo

El trabajo se planeó y ejecutó por etapas, sin desarrollar todo en un único
bloque:

1. **Inspección inicial (rama `chore/inspeccion-inicial`)**: se revisó el estado
   del repositorio y de la base de datos `tickets` en XAMPP/MariaDB en modo solo
   lectura. Se documentó que el esquema y los datos semilla ya existían y que
   no se eliminaría ni sobrescribiría información sin autorización.
2. **Base de datos (`feature/esquema-bd`)**: se generó `database/schema.sql` a
   partir del esquema real, con `CREATE TABLE IF NOT EXISTS` e `INSERT IGNORE`
   para hacerlo reproducible. Se verificó su ejecución sin alterar los datos.
3. **Núcleo backend (`feature/nucleo-backend`)**: conexión PDO, repositorios,
   servicios de reglas de negocio, cálculo de SLA y consecutivo concurrente.
   Se validó la sintaxis de cada archivo con `php -l`.
4. **API REST (`feature/api-rest`)**: router, responder JSON, middleware de
   API key y los endpoints. Se probaron los siete endpoints con peticiones
   reales contra un servidor embebido de PHP, incluidos casos 401, 404, 409 y
   422. Se corrigieron los errores detectados (warning por columnas no
   seleccionadas, transacción anidada, placeholder duplicado y desfase de zona
   horaria).
5. **Interfaz SPA (`feature/frontend-spa-v2`)**: se presentó primero la
   propuesta visual al desarrollador, quien la aprobó. Después se implementaron
   el layout (sidebar, topbar, tarjetas, tabla y modales), el CSS y la lógica
   Fetch. Se verificó `php -l`, `node --check` y disponibilidad de los CDNs.
6. **Documentación (`docs/readme-ia`)**: README, colección HTTP y esta
   declaración de IA.

Cada etapa se integró a `main` mediante merge `--no-ff`, conservando las ramas
y sin reescribir el historial. Los commits son pequeños y usan Conventional
Commits.

## Qué se delegó a la IA y qué desarrolló el desarrollador

- **OpenCode** implementó código, ejecutó inspecciones, pruebas de API y
  correcciones técnicas, bajo las indicaciones recibidas.
- **ChatGPT** aportó orientación y diseño de base de datos según la declaración
  del desarrollador.
- **El desarrollador** revisó las funcionalidades, tomó decisiones sobre el
  funcionamiento, propuso y seleccionó el diseño visual, aprobó los cambios y
  participó en pruebas y correcciones. La aprobación del diseño se registró en
  los prompts (mensaje "si").

## Revisión, pruebas y correcciones

- Sintaxis PHP verificada con `php -l` en cada archivo.
- Sintaxis JavaScript verificada con `node --check`.
- Script SQL ejecutado dos veces para comprobar idempotencia.
- API probada con `fetch`: listado paginado, filtros, detalle con historial,
  búsqueda de usuario, técnicos, categorías, resumen, registro, transiciones
  y reasignación.
- Errores corregidos durante las pruebas:
  - `Undefined array key "id"` en el detalle y en el registro (columnas `id`
    añadidas a las consultas).
  - Transacción iniciada dos veces al registrar (el servicio gestiona la
    transacción; el repositorio no la reinicia).
  - Placeholder `:estado` repetido en una sentencia preparada (se sustituyó
    por `:cerrado`).
  - Desfase de zona horaria entre PHP y MySQL (se alineó MySQL a `-05:00`).
  - Técnicos semilla al tope de carga: se cerraron dos tickets de prueba para
    dejar capacidad disponible y se actualizó el script semilla.
- Resultados descartados: la propuesta de restaurar los 30 archivos borrados
  del proyecto anterior se descartó porque el desarrollador indicó que no se
  hiciera; se conservó el historial Git sin tocar esos archivos.

## Limitaciones de la documentación

No se inventaron prompts, conversaciones, pruebas ni actividades del
desarrollador. Los prompts de ChatGPT no se transcriben porque su contenido
literal no fue proporcionado a la herramienta de implementación; únicamente se
registra la declaración del desarrollador sobre su participación.
