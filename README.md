# Reservas de Laboratorios · Caso 02
IESTP Benjamín Franklin · Taller de Programación Web · Guía 23 (trabajo individual)

Sistema web en **PHP 8 nativo + MySQL (PDO)** con Bootstrap 5, para que los docentes soliciten laboratorios y coordinación confirme o cancele las reservas sin cruces de horario.

## Tecnologías
PHP 8+, MySQL/MariaDB (InnoDB), PDO con consultas preparadas, HTML5, CSS3, JavaScript, Bootstrap 5.3 y Bootstrap Icons (CDN), Chart.js (CDN, dashboard de coordinación).
> Bootstrap, iconos y Chart.js se cargan desde CDN: se necesita internet al abrir el sistema.

## Requisitos
XAMPP con PHP 8.0 o superior y MySQL 8 / MariaDB 10.4+ (se usan restricciones CHECK y transacciones InnoDB).

## Instalación (XAMPP)
1. Instala XAMPP y arranca **Apache** y **MySQL** desde el panel de control.
2. Copia la carpeta del proyecto a `C:\xampp\htdocs\reservas_laboratorios` (el nombre de la carpeta debe ser ese, o ajusta `BASE_URL`).
3. Abre `http://localhost/phpmyadmin` → **Importar** → selecciona `database/reservas_laboratorios.sql` → **Continuar**. (O por consola: `mysql -u root < database/reservas_laboratorios.sql`.) El script crea la base `reservas_laboratorios`, tablas, índices, relaciones y datos ficticios; puede reimportarse en una instalación limpia.
4. Revisa `config/database.php` (host, puerto, usuario `root`, contraseña vacía por defecto, `BASE_URL`).
5. Entra a **http://localhost/reservas_laboratorios/**

## Credenciales de prueba
| Rol | Usuario | Contraseña |
|---|---|---|
| Coordinación | `coordinacion` | `Coord2026!` |
| Docente | `docente1` | `Docente2026!` |
| Docente | `docente2` | `Docente2026!` |

Las contraseñas se guardan con `password_hash()` y se verifican con `password_verify()`.

## Módulos
**Docente:** panel con estadísticas · buscar laboratorio (RF1, fecha/hora/capacidad, por AJAX) · solicitar reserva (RF2) · mis reservas (filtros, cancelar sus pendientes con motivo) · agenda de laboratorios.
**Coordinación:** dashboard (5 tarjetas, gráfico, solicitudes recientes, accesos rápidos) · reservas (RF3: confirmar/cancelar en modales, filtros y búsqueda) · agenda diaria (RF4, línea de tiempo con ocupado/disponible) · laboratorios (crear, editar, activar/desactivar) · historial de cambios de estado.

## Estructura
```
config/database.php        conexión PDO y constantes
includes/                  auth (sesión, CSRF), permisos, reservas_service (reglas de negocio), layout
docente/  coordinacion/    páginas por rol
auth/  ajax/               login/logout y endpoints JSON
assets/                    css, js
database/                  reservas_laboratorios.sql
tests/                     pruebas por línea de comandos (reglas y concurrencia)
```

## Reglas de negocio y validaciones (todas en servidor)
- Fin posterior al inicio (también `CHECK` en MySQL). Horario permitido 07:00–22:00 (constantes `HORA_MIN/HORA_MAX`) y fecha no pasada.
- Intervalos `[inicio, fin)`: dos reservas se cruzan si `inicio_a < fin_b AND inicio_b < fin_a`; 09:00–10:00 y 10:00–11:00 son compatibles.
- Solo las reservas **CONFIRMADAS** del **mismo laboratorio** bloquean; laboratorios distintos pueden coincidir. Una solicitud PENDIENTE no bloquea el horario.
- Asistentes ≤ capacidad del laboratorio (se valida al solicitar y otra vez al confirmar).
- Cancelar exige motivo (5–255 caracteres); se guarda en la reserva y en `cambios_estado`. Cada cambio de estado queda en el historial.
- Permisos: cada página y endpoint verifica el rol en PHP; el docente se toma de la sesión (nunca del formulario) y `listar_reservas()` fuerza el filtro por docente; un docente solo puede cancelar sus propias solicitudes pendientes.
- Seguridad: consultas preparadas PDO, `htmlspecialchars` en toda salida, token CSRF en formularios y AJAX, `session_regenerate_id` al iniciar sesión, cookies `HttpOnly`/`SameSite`.

## Concurrencia (RNF1)
`confirmar_reserva()` (en `includes/reservas_service.php`) trabaja dentro de una transacción `READ COMMITTED`:
1. `SELECT ... FROM laboratorios WHERE id = ? FOR UPDATE` bloquea la fila del laboratorio, lo que **serializa** todas las confirmaciones de ese laboratorio (también evita lecturas "fantasma").
2. `SELECT ... FROM reservas WHERE id = ? FOR UPDATE` relee y bloquea la solicitud (debe seguir PENDIENTE).
3. Se vuelve a comprobar capacidad y cruce con lectura bloqueante (`FOR UPDATE`).
4. `UPDATE` a CONFIRMADA + registro en historial + `COMMIT`. El segundo usuario espera el bloqueo, ve la reserva ya confirmada y es rechazado.

## Pruebas (datos del enunciado)
Reserva sembrada: **L-02**, capacidad 24, **CONFIRMADA 09:00–10:00 de mañana** (`DS-2A`).

**Por la interfaz** (inicia sesión como `docente1`, fecha = mañana):
| Prueba | Pasos | Resultado esperado |
|---|---|---|
| 1 | Solicitar L-02, 09:30–10:30, grupo `PRUEBA-1`, 10 asistentes. Luego, como `coordinacion`, en *Reservas* pulsar **Confirmar**. | La solicitud se registra PENDIENTE y al confirmar se **RECHAZA** por cruce con 09:00–10:00 (aviso rojo). |
| 2 | Solicitar L-02, 10:00–11:00, 24 asistentes y confirmarla como coordinación. | **ACEPTADA** (CONFIRMADA); aparece en la agenda. |
| 3 | Solicitar L-02, 10:00–11:00, 25 asistentes. | **RECHAZADA** al solicitar: supera la capacidad (24). |
| 4 | Crear dos solicitudes PENDIENTES cruzadas en L-02 (p. ej. 14:00–15:00 y 14:30–15:30). Abrir *Reservas* de coordinación en dos pestañas/navegadores y confirmar ambas a la vez. | Solo una pasa a CONFIRMADA; la otra se rechaza. |

**Por línea de comandos** (con `C:\xampp\php\php.exe` o `php` en el PATH, desde la carpeta del proyecto):
```
php tests/pruebas_reglas.php        # pruebas 1, 2 y 3 (imprime [OK]/[FALLO])
php tests/prueba_concurrencia.php   # prueba 4: dos procesos simultáneos, debe quedar 1 confirmada
```
Ambos scripts crean reservas temporales y las eliminan al terminar.

## Evidencias (entrega)
Guarda capturas en `evidencias/`: `exito.png` (p. ej. prueba 2 confirmada y visible en la agenda) y `rechazo.png` (p. ej. prueba 1 rechazada por cruce o prueba 3 por capacidad). Complétalas con la salida de los scripts de `tests/`.

## Entrega
Comprimir la carpeta como `Apellido_Nombre_Caso02.zip` (sustituye por tu apellido y nombre) y compartir el enlace del repositorio Git:
```
git init && git add . && git commit -m "Caso 02: reservas de laboratorios"
git remote add origin <url-del-repositorio> && git push -u origin main
```
