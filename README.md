# Sistema de Gestion de Tickets de Soporte TI

SPA (Single Page Application) para registrar, asignar y dar seguimiento a los
tickets de soporte interno. Backend en PHP 8.x sin framework, MariaDB con PDO,
frontend en JavaScript con Fetch API y Bootstrap 5.

> Estado: proyecto en construccion. Esta seccion se ampliara con la instalacion,
> endpoints, estrategia de ramas y la seccion "Uso de IA" al finalizar.

## Estructura prevista

```
config/            Configuracion (config.example.php versionado; config.php ignorado)
database/          Script SQL reproducible con esquema y datos semilla
docs/              Analisis, coleccion HTTP y documentacion de IA
public/            Punto de entrada web, API, vistas, CSS y JS
src/               Database, Repositories, Services, Controllers, Middleware
```

## Convenciones de trabajo

- No se desarrolla directamente en `main`; cada cambio vive en su propia rama:
  `feature/...`, `fix/...`, `docs/...`, `chore/...`.
- Se usan Conventional Commits: `feat:`, `fix:`, `docs:`, `refactor:`,
  `chore:`, `test:`.
- Las ramas se integran mediante merge y no se eliminan ni se reescribe el
  historial.
