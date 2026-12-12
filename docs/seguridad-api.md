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

La clave `<tu-clave-privada>` quedó registrada en commits anteriores
dentro de `README.md`, `docs/api_collection.http` y
`docs/postman_collection.json`. Ya fue **rotada**: el valor anterior devuelve
`401`, así que no da acceso a nada.

Los commits nuevos reemplazan ese valor por `<tu-clave-privada>`. El historial
no se reescribió porque es la evidencia real del desarrollo y el repositorio no
tiene remoto. Si el proyecto se publica en un remoto y se exige borrar el valor
del historial:

```bash
pip install git-filter-repo
git filter-repo --replace-text reemplazos.txt
```

Con `reemplazos.txt`:

```
<tu-clave-privada>==><tu-clave-privada>
```

Después:

1. Rotar la clave otra vez (el valor viejo pudo copiarse antes).
2. Verificar con `git log -S "<tu-clave-privada>" --oneline` que no
   queden coincidencias.
3. Publicar con `git push --force-with-lease` y avisar al equipo: cambian todos
   los hashes.

## Límite conocido

El proxy de la SPA no es autenticación de usuarios: cualquier persona que abra
la aplicación recibe una sesión válida y puede usar la interfaz. Para un
entorno real se necesita inicio de sesión (usuarios y contraseñas) y permisos
por rol. Ese alcance no forma parte de la prueba técnica.
