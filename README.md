# Inventario Full Motos

Proyecto PHP (sistema de inventario) — instrucciones básicas para configurar y subir a GitHub.

## Resumen

Este repo contiene una aplicación PHP con archivos en `includes/`, `productos/`, `usuario/`, `caja/` y más.

## Evitar subir credenciales

No subas tus credenciales reales a GitHub. Este repo ahora usa `includes/config.php` (no comiteado) para las credenciales.

- Copia `includes/config.example.php` a `includes/config.php` y completa con tus datos.
- `includes/config.php` está listado en `.gitignore` para evitar que se suba.

## Pasos para subir (desde tu máquina Windows)

1. Asegúrate de tener Git instalado: https://git-scm.com/downloads
2. Abre PowerShell y sitúate en la carpeta del proyecto:

```powershell
cd C:\xampp\htdocs\Inventario-Full-Motos
```

3. Comprueba el estado y la rama actual:

```powershell
git status
```

4. Si no has inicializado el repo, puedes inicializar y hacer el primer commit:

```powershell
git init
git add .
git commit -m "Inicial: Añadir proyecto Inventario Full Motos"
```

5. Crear un repo en GitHub (desde la web o usando GitHub CLI). En la web, copia la URL HTTPS del repo vacío.

6. Conecta tu remoto (reemplaza <URL> por la URL de GitHub):

```powershell
# Si ya hay un origin y quieres cambiarlo:
git remote remove origin
git remote add origin https://github.com/tu-usuario/tu-repo.git

# Si no hay origin:
# git remote add origin https://github.com/tu-usuario/tu-repo.git
```

7. Empuja la rama principal (ejemplo `main` o `master`):

```powershell
# Si tu rama es main
git branch -M main
git push -u origin main
```

## Habe cuidado con datos ya comiteados

Si las credenciales privadas ya fueron comprometidas en el historial, deberías eliminarlas de la historia con herramientas como `git filter-repo` o `bfg` y luego forzar el push. Ejemplo (respalda antes):

```powershell
# Ejemplo usando BFG (instalar BFG primero)
# borrar cualquier archivo 'includes/config.php' en el historial
bfg --delete-files includes/config.php
# O usar filter-repo para eliminar valores sensibles
```

Lee la documentación oficial sobre cómo eliminar secretos del historial de Git.

## Ayuda

Si quieres, puedo:
- Generar y revisar los archivos necesarios (ya creé el `.gitignore`, `includes/config.example.php` y actualicé `includes/conexion.php`).
- Mostrarte los comandos precisos para tu situación concreta (por ejemplo si ya tienes commits, si quieres cambiar el remoto o limpiar historial).

Dime si quieres que te guíe paso a paso según el estado exacto de tu repo local (por ejemplo: "no tengo git", "ya tengo commits y quiero subirlos a GitHub", o "el repo tiene credenciales ya en commits").
