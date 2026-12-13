# Seguridad de la API

## Modelo actual

| Consumidor | Entrada | Credencial |
|---|---|---|
| Sistemas externos (Postman, `.http`, integraciones) | `public/api/index.php` o `/api/...` | Encabezado `X-API-Key` con la clave de `config/config.php` |
| Interfaz web (SPA) | `public/api/spa.php` | Cookie de sesión PHP + token aleatorio `X-Api-Token` |

- La clave real vive **solo** en `config/config.php`, que está en `.gitignore`.
- `public/index.php` crea una sesión y un token de 32 bytes. El navegador recibe
  el token, nunca la clave.
- `public/api/spa.php` valida el token contra la sesión, exige el mismo origen
  (`Sec-Fetch-Site` / `Origin`) y atiende la petición con el router normal.
- Los documentos versionados (`README.md`, `docs/api_collection.http`,
  `docs/postman_collection.json`) usan un marcador de posición:
  `<tu-clave-privada>`.

## Rotación de la clave

1. Generar una clave nueva:

   ```powershell
   & 'C:\xampp\php\php.exe' -r "echo bin2hex(random_bytes(24));"
   ```

2. Escribirla en `config/config.php`, campo `api_key`.
3. Reiniciar PHP/Apache si hay caché de configuración (no aplica en este proyecto).
4. Comprobar que la clave anterior devuelve `401`:

   ```bash
   curl -i http://localhost/prueba_tickets/api/tickets -H "X-API-Key: clave-anterior"
   ```

5. Distribuir la clave nueva por un canal privado a quienes consuman la API.

## Clave anterior en el historial de Git

La clave anterior quedó registrada en commits anteriores dentro de
`README.md`, `docs/api_collection.http` y `docs/postman_collection.json`.
Ya fue **rotada**: el valor anterior devuelve `401`, así que no da acceso a nada.

Los commits nuevos reemplazan ese valor por `<tu-clave-privada>`. El historial
no se reescribió porque es la evidencia real del desarrollo y el repositorio no
tiene remoto.

### Copia de seguridad verificada (antes de cualquier reescritura)

En esta última ronda se creó un respaldo recuperable:

```powershell
git bundle create backups/repo-prehistoria-2026-12-12.bundle --branches --tags
git bundle verify backups/repo-prehistoria-2026-12-12.bundle
```

- `verify`: «The bundle records a complete history.»
- Contiene 23 referencias (todas las ramas del repo en ese momento).
- La verificación de que no trae la clave por texto no aplica: el bundle es
  binario y está comprimido; su contenido es el mismo historial.

**No ejecutes la reescritura sin verificar antes que el bundle abra y tenga
todas las ramas.** Si el bundle no verifica, detente: no sigas.

### Consecuencias de reescribir (filter-repo)

- Cambian **todos** los hashes de los commits que contienen la clave y de
  cualquier commit posterior. Las ramas dejan de coincidir con cualquier
  copia o remoto existente.
- Las referencias a esos hashes en informes, `README.md` y registros de
  auditoría quedan obsoletas.
- Nadie debe clonar o hacer `pull` normal después: se necesita clonar de
  nuevo o re-sincronizar por completo.
- Requiere `git push --force-with-lease` a un remoto y avisar al equipo.
- No borra la clave de copias ya distribuidas (clones, bundles, capturas,
  respaldos de terceros). Por eso la rotación previa es la medida que da
  seguridad real, no la reescritura.

### Archivos y commits afectados (comprobados)

```bash
git log -S "clave-anterior" --oneline --all   # 3 commits
# 5c5ed75 feat(api): crea el proxy de la SPA y publica las rutas /api
# 6b0ca69 docs: agrega readme declaracion de IA y colecciones de API
# 1f2f403 feat(api): ajusta semilla y documenta coleccion http

git log -S "clave-anterior" --name-only --format="" --all | sort -u
# README.md, docs/api_collection.http, docs/postman_collection.json
```

En el árbol actual el valor solo aparece en este documento, como referencia
histórica y en el ejemplo de reemplazo.

### Procedimiento seguro, si se decide ejecutarlo

Solo si el proyecto se publica en un remoto **y** se exige borrar el valor
del historial:

1. Crea y verifica el bundle (paso anterior). Guarda también una copia fuera
   del proyecto o en otro disco.
2. Trabaja en un clon nuevo, nunca sobre el repo de trabajo:

   ```powershell
   git clone backups/repo-prehistoria-2026-12-12.bundle repo-limpio
   cd repo-limpio
   ```

3. Instala la herramienta y prepara el archivo de reemplazos (fuera del repo):

   ```bash
   pip install git-filter-repo
   ```

   ```
   clave-anterior==><tu-clave-privada>
   ```

4. Ejecuta la reescritura en el clon:

   ```bash
   git filter-repo --replace-text reemplazos.txt
   ```

5. Verifica: `git log -S "clave-anterior" --oneline` sin resultados,
   `git status` limpio, la app arranca y las pruebas de API pasan.
6. Rota la clave otra vez (el valor viejo pudo copiarse antes).
7. Publica con `git push --force-with-lease` y avisa al equipo: cambian
   todos los hashes; nadie debe reutilizar su clon anterior.
8. Conserva el bundle original como respaldo hasta que el equipo confirme
   la migración. No lo borres en el mismo acto.

## Límite conocido

El proxy de la SPA no es autenticación de usuarios: cualquier persona que abra
la aplicación recibe una sesión válida y puede usar la interfaz. Para un
entorno real se necesita inicio de sesión (usuarios y contraseñas) y permisos
por rol. Ese alcance no forma parte de la prueba técnica.

## Limpieza ejecutada antes de publicar (2026-12-12)

El historial se reescribió en un clon separado (`prueba_tickets_limpio`) desde
el bundle verificado `backups/repo-prepublicacion-2026-12-12-1910.bundle`,
con `git filter-repo --replace-text`. El valor antiguo ya no aparece en
ningún commit ni rama (verificado con `git log -S` y `git grep` sobre
`--all`: 0 resultados).

- 51 commits y 23 ramas conservados. Mensajes conservados.
- Los hashes antiguos quedaron obsoletos. Los commits que contenían la
  clave ahora son `1f2f403`, `6b0ca69` y `5c5ed75`.
- El repo original y los bundles no se modificaron ni se borraron.
- Aún falta rotar la clave otra vez y publicar con
  `git push --force-with-lease`. Sin esa orden no se publica.
