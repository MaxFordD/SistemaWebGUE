# Manual de uso — Sistema Web I.E. José Faustino Sánchez Carrión

Sitio: **https://guejfsctrujillo.edu.pe** · Panel: **https://guejfsctrujillo.edu.pe/login**

Este manual explica cómo usar el sistema según el cargo de cada persona. Cada persona debe tener
**su propia cuenta**: así la Bitácora registra quién hizo cada cambio.

---

## 1. Ingresar al sistema

1. Entre a `https://guejfsctrujillo.edu.pe/login`.
2. Escriba su **nombre de usuario** y **contraseña**, y pulse **Ingresar**.
3. Arriba a la derecha aparece su nombre: al pulsarlo se abre el **menú** con todas las opciones que su cargo puede usar.
4. **Panel de Control** muestra el resumen del día (asistencia, Mesa de Partes, noticias) y accesos rápidos.

**¿Olvidó su contraseña?** En la pantalla de ingreso pulse *¿Olvidaste tu contraseña?*, escriba su usuario
o correo y recibirá un enlace (vence en 60 minutos). Si no tiene correo registrado, pida al Administrador que la restablezca.

**Cambiar su contraseña:** menú → *Cambiar contraseña*.

> Al terminar, use siempre **Cerrar sesión** (menú → abajo), sobre todo en computadoras compartidas.

---

## 2. ¿Qué puede hacer cada cargo?

| Cargo | Puede |
|---|---|
| **Director / Administrador** | Todo el sistema. Además son los únicos que pueden **reabrir** un trámite de Mesa de Partes ya decidido. |
| **Auxiliar** | Alumnos, registrar asistencia (lista o QR), historial y reportes de asistencia. |
| **Mesa de Partes** | Revisar y responder documentos de Mesa de Partes; ver su propia bitácora. |
| **Secretaria / Editor** | Publicar noticias. |

Los permisos de cada cargo se ajustan en menú → *Permisos por Rol* (solo Director/Administrador).

---

## 3. Asistencia de alumnos (Auxiliar)

### Preparación al inicio del año (Director/Administrador)
1. **Grados** y **Secciones**: cree las secciones del año lectivo.
2. **Alumnos**: regístrelos uno por uno o con **Importar Excel** (descargue primero la *plantilla*).
3. **Configuración** de asistencia: hora de apertura y cierre, **hora límite de tardanza**, umbral de alertas y días permitidos para corregir registros pasados.
4. **Días no hábiles**: registre feriados y vacaciones (sábados y domingos se bloquean solos).

### Registrar asistencia del día
- **Por lista:** menú → *Registrar* → elija la sección → marque *Asistió / Tardanza / Falta / Justificada* → **Guardar**.
- **Por QR:** en la misma pantalla, active el escáner y acerque el carné del alumno a la cámara. Antes de la hora límite queda *Asistió*; después, *Tardanza*.
- Los carnés con QR se imprimen desde *Alumnos* → *QR* (uno o todos).

El **Panel de Control** muestra cuántos alumnos ya se registraron hoy y **qué secciones faltan** (con enlace directo a cada una).

### Historial y reportes
Menú → *Historial*: resumen mensual por sección, con **PDF** y **Excel**. Los alumnos que superan el umbral
de faltas + tardanzas del mes aparecen resaltados y también en el Panel de Control (*Alumnos en alerta*).

---

## 4. Mesa de Partes

### Lo que hace el ciudadano
1. Envía su documento en *Mesa de Partes* (puede adjuntar hasta 5 archivos de 5 MB).
2. Recibe un **número de trámite** (ej. `MP-2026-000123`) en pantalla y, si dejó correo, también por email.
3. Consulta el avance cuando quiera en **Consulta tu trámite** (`/mesa-partes/consulta`) con su número y su DNI.

### Lo que hace el colegio
1. Menú → *Ver Documentos*. Puede buscar por número de trámite, DNI, remitente o asunto, y filtrar por estado.
2. Abra el documento (botón 👁) y, a la derecha, elija el **estado** y escriba la **respuesta al ciudadano**:

| Estado | Cuándo usarlo |
|---|---|
| **En revisión** | Lo están evaluando. |
| **Observado** | Falta algo y el ciudadano debe corregirlo. **Escriba qué falta** (obligatorio). |
| **Aceptado** | Decisión final positiva. |
| **Rechazado** | Decisión final negativa. **Escriba el motivo** (obligatorio). |

3. Deje marcada la casilla **Avisar por correo** para que el ciudadano reciba la respuesta.

**Importante:** *Aceptado* y *Rechazado* son **definitivos**: después ya no se pueden cambiar.
Si se decidió por error, el **Director o Administrador** abre el trámite y usa **Reabrir trámite**,
escribiendo el motivo; el trámite vuelve a *En revisión* y queda registrado en la Bitácora.

---

## 5. Contenido del sitio público

- **Publicar Noticia**: título, contenido e imágenes. Al compartir el enlace de una noticia en Facebook o WhatsApp se ve su foto y resumen.
- **Imágenes del Inicio**: fotos del carrusel de la portada.
- **Comité Directivo**, **Historia y Legado**, **Nosotros**: textos y fotos de esas páginas.

---

## 6. Usuarios y seguridad (Director / Administrador)

1. **Personas**: registre a la persona (nombres, DNI, **correo** — necesario para recuperar la contraseña).
2. **Usuarios**: cree su cuenta de acceso vinculada a esa persona.
3. **Asignar Roles**: dele su cargo (Auxiliar, Mesa de Partes, etc.).
4. Cuando alguien deja el colegio, **elimine su usuario**: ya no podrá ingresar.
5. **Bitácora**: registro de quién hizo qué y cuándo.

**Recomendaciones**
- No comparta cuentas. No use la cuenta `admin` para el trabajo diario.
- Use contraseñas de al menos 8 caracteres, distintas a las de su correo personal.

---

## 7. Problemas frecuentes

| Mensaje | Qué hacer |
|---|---|
| **"La página expiró"** | El formulario estuvo abierto mucho tiempo. Vuelva atrás, recargue (F5) y envíelo de nuevo. |
| **"Demasiados intentos"** | Espere un minuto y vuelva a intentar. |
| **"Acceso no permitido"** | Su cargo no tiene ese permiso. Pídalo al Director/Administrador. |
| No puede registrar asistencia | Revise que esté dentro del horario configurado y que no sea día no hábil. |
| El QR no lee | Permita el uso de la cámara en el navegador y mejore la luz sobre el carné. |
| Un documento muestra ⚠ en *Notificación* | El correo al ciudadano no se pudo enviar; contáctelo por otro medio. |
