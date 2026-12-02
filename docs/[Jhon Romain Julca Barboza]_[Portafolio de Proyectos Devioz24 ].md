# Manual de Usuario de Devioz 24


**Plataforma de Gestión de Proyectos**
| Control del documento | Detalle |
|---|---|
| Versión del documento | 0.1 — Borrador para revisión funcional |
| Fecha | 26 de noviembre de 2026 |
| Propósito | Guiar a las personas usuarias en las tareas cotidianas de gestión, colaboración y seguimiento de proyectos. |
| Alcance | Funciones visibles en la interfaz y rutas disponibles en el workspace revisado. El acceso efectivo depende del rol y de la configuración de la cuenta. |
| Audiencia | Administradores, desarrolladores y personas con el perfil Líder Técnico / PM. |

> Este documento explica cómo usar Devioz 24. No describe su implementación interna. Los nombres de menús, vistas, botones y estados se conservan como aparecen en la interfaz. Las capturas se indican con marcadores para completarlas durante la validación visual.

## 1. Antes de empezar

Devioz 24 reúne el seguimiento de proyectos y entregas, las revisiones de calidad, la comunicación del equipo y un espacio de recursos técnicos. Algunas acciones solo aparecen para determinados roles. Si una opción no aparece en su menú, solicite al Administrador que confirme los permisos de su cuenta.

### Perfiles y permisos

| Perfil mostrado o administrado | Uso principal | Acceso observado |
|---|---|---|
| Administrador | Crear proyectos, organizar asignaciones, revisar proyectos y entregas, administrar QA, equipo y sedes. | Acceso a `Tableros`, `Asignaciones`, `Auditorías & QA`, `Sedes` y acciones administrativas. |
| Desarrollador / Consultor | Trabajar en el proyecto asignado, registrar avances, enviar entregas y comunicarse con el equipo. | Acceso a `Mi Proyecto` cuando tiene un proyecto activo, además de colaboración, recursos y perfil. |
| Líder Técnico / PM | El perfil existe en el Directorio de Talento y puede tener un panel delimitado por sede. | El workspace muestra un panel de sede para este perfil; las rutas administrativas están restringidas a Administrador y `Mi Proyecto` al perfil Desarrollador. Confirme con el Administrador qué tareas tiene habilitadas en su instalación. |

El registro público de cuenta crea un perfil de Desarrollador. Los perfiles Administrador y Líder Técnico / PM son gestionados desde `Talento & Red` por un Administrador.

## 2. Acceso y navegación

### Iniciar sesión

**Objetivo:** acceder a los módulos habilitados para su cuenta.

1. Abra la página de acceso y escriba su `Correo Electrónico`.
2. Escriba su `Contraseña`. Use el control de mostrar u ocultar contraseña si lo necesita.
3. Deje activado `Recordar mi sesión en este equipo` solo si se trata de un dispositivo de confianza.
4. Seleccione `Iniciar sesión`.
5. Al entrar, Devioz muestra el `Feed` o panel correspondiente a su perfil.

También aparecen opciones `Google` y `GitHub`; su disponibilidad depende de que el acceso correspondiente esté habilitado en la instalación.

**Resultado esperado:** se abre el panel de Devioz 24. Si las credenciales no son válidas, revise el correo y la contraseña y vuelva a intentarlo.

> La pantalla muestra el enlace `¿Olvidó su contraseña?`, pero en la versión revisada dirige de nuevo a `Iniciar sesión`; no se encontró un flujo de restablecimiento. Solicite ayuda al Administrador si no puede acceder.

### Crear una cuenta

**Objetivo:** crear una cuenta de Desarrollador cuando el registro esté habilitado.

1. En la pantalla de acceso, seleccione el enlace para crear una cuenta.
2. Complete `Nombre Completo`, `Correo Corporativo / Académico` y `Hub Operativo Devioz`.
3. Escriba una `Contraseña` de al menos 8 caracteres y repítala en `Confirmar`.
4. Seleccione `Crear mi cuenta`.

**Resultado esperado:** la cuenta se crea como Desarrollador y se inicia la sesión. El proyecto y las demás funciones de trabajo estarán disponibles según las asignaciones posteriores.

### Moverse por la plataforma

En el menú lateral encontrará las secciones siguientes; las opciones visibles varían por rol:

| Sección del menú | Para qué sirve |
|---|---|
| `Feed` | Panel principal, indicadores y actividad reciente. |
| `Messenger` | Chats, canales, mensajes directos y herramientas de comunicación. |
| `CoPilot` | Consultas técnicas al asistente. |
| `Dev Lounge` | Comunidad, publicaciones y recursos técnicos compartidos. |
| `Mi Proyecto` | Espacio de trabajo del Desarrollador para hitos, entregas, check-ins y comentarios. |
| `Proyectos` | Catálogo, búsqueda, filtros y fichas de proyecto. |
| `Tableros` | Tablero de Revisión & Auditoría QA, para Administradores. |
| `Asignaciones` | Matriz de asignación y disponibilidad, para Administradores. |
| `Auditorías & QA` | Entregas por revisar e historial de auditorías, para Administradores. |
| `Sedes` | Catálogo de sedes, para Administradores. |
| `Reels` | Videos y demostraciones de proyectos. |
| `Galería` | Portafolio público de proyectos. |
| `Talento & Red` | Directorio del equipo. |
| `Configuración` | Datos personales, seguridad, foto y tema visual. |

En pantallas estrechas, el menú lateral se abre con el botón de navegación. En escritorio puede contraerse con `Ctrl+B`. La barra superior reorganiza enlaces bajo `Más` cuando no caben en pantalla.

### Búsqueda, notificaciones y cuenta

- Seleccione `Buscar en Devioz 24...` o use `Ctrl+K` para abrir la búsqueda rápida. Escriba el proyecto, desarrollador, sede o hito que desea localizar. Use las flechas para recorrer resultados, `Enter` para abrir y `Esc` para cerrar.
- El icono de campana abre `Notificaciones`. Use `Marcar leídas` para actualizar su estado.
- El icono de chat abre el acceso de comunicación.
- Abra el menú de su perfil para entrar a `Configuración de Cuenta y Perfil`, cambiar el tema visual o seleccionar `Cerrar sesión`.

[CAPTURA: Feed — menú lateral, barra superior, búsqueda rápida y centro de Notificaciones]

## 3. Tareas de administración de proyectos

### Consultar y encontrar un proyecto

**Objetivo:** localizar una ficha y revisar su estado.

1. Abra `Proyectos`.
2. Use las pestañas `Todos`, `En Desarrollo`, `Auditoría QA` o `Certificados` para acotar por grupo de estado.
3. Elija la presentación `Cuadrícula`, `Kanban` o `Lista`.
4. En `Buscar por código, nombre, cliente o desarrollador en tiempo real...`, escriba uno o más términos. Puede filtrar además con `Todas las Sedes Operativas`.
5. Seleccione el proyecto para abrir su ficha. En la tarjeta también puede aparecer una inspección rápida.

**Resultado esperado:** se muestra la ficha con información general, equipo, hitos, entregas y, si existe, la auditoría QA más reciente.

> `Certificados` es el nombre de una pestaña de agrupación de proyectos aprobados o concluidos. No significa que exista una certificación ISO externa. Los dictámenes QA de Devioz son internos.

[CAPTURA: Proyectos — pestañas de estado, selector Cuadrícula/Kanban/Lista y filtros]

### Crear y asignar un proyecto

**Objetivo:** registrar un proyecto y asignarlo a un Desarrollador disponible. Esta tarea está disponible para Administradores.

1. Abra `Proyectos` y seleccione `Asignar Proyecto`, o vaya a `Asignaciones` y seleccione `Nueva Asignación Directa`.
2. En `Asignar Nuevo Proyecto`, elija `Desarrollador Asignado`. La lista presenta desarrolladores disponibles; cada desarrollador puede tener un solo proyecto activo.
3. Revise el `Código del Proyecto`, que se genera automáticamente, y elija `Sede Operativa`.
4. Complete `Nombre del Proyecto` y, si corresponde, `Empresa / Cliente Solicitante` y `Descripción y Alcance`.
5. Revise los `Hitos Iniciales del Proyecto (1 a 12)`. Use `+ Agregar Hito` para añadir hitos y establezca sus fechas.
6. Seleccione `Asignar Proyecto al Desarrollador`.

**Resultado esperado:** se crea la ficha con estado `Asignado`, el Desarrollador queda asociado y el proyecto aparece en el catálogo y en su espacio de trabajo.

**Si no encuentra una persona en la lista:** puede tener un proyecto activo, estar inactiva o no tener el rol Desarrollador. Revise `Asignaciones` y `Talento & Red`.

[CAPTURA: Asignar Nuevo Proyecto — Desarrollador Asignado, Código del Proyecto, Sede Operativa e hitos]

### Editar la ficha de un proyecto

**Objetivo:** actualizar datos, equipo y recursos de un proyecto existente.

1. Abra `Proyectos` y entre en la ficha correspondiente.
2. Seleccione `Editar proyecto`.
3. Actualice las secciones `Información general`, `Equipo y sede`, `Enlaces y demostración` y `Documentación técnica` según sea necesario.
4. Para cambiar el responsable, seleccione `Desarrollador asignado`. La pantalla indica que cambiar la asignación libera al responsable anterior.
5. Seleccione `Guardar cambios`.

**Resultado esperado:** la ficha muestra los datos actualizados. La opción `Archivar` retira el proyecto de la gestión ordinaria; confirme que seleccionó el registro correcto antes de usarla.

[CAPTURA: Editar proyecto — secciones de información, equipo y recursos]

### Gestionar asignaciones

**Objetivo:** asignar, reasignar o liberar a una persona o proyecto.

1. Abra `Asignaciones`.
2. Consulte `Desarrolladores Disponibles`, `Proyectos en Espera (Pool)` y `Desarrolladores con Proyecto en Curso`.
3. Para un proyecto del pool, seleccione `Asignar` y elija un desarrollador disponible.
4. Para un proyecto activo, abra `Opciones de Proyecto` y seleccione `Reasignar Desarrollador` o `Desasignar / Liberar`.
5. Confirme la operación cuando la pantalla lo solicite.

**Resultado esperado:** el proyecto queda asociado a la persona elegida o regresa al pool; la disponibilidad del equipo se actualiza.

`Eliminar del Catálogo` es una acción distinta a liberar o reasignar. Úsela solo si corresponde retirar el proyecto y después de verificar su código y nombre.

[CAPTURA: Asignaciones — Proyectos en Espera (Pool) y menú Opciones de Proyecto]

### Revisar proyectos en `Tableros`

**Objetivo:** ordenar la cola de revisión y cambiar la etapa visible del proyecto.

1. Abra `Tableros`.
2. Use `Todas las Sedes` para elegir el ámbito y el campo `Buscar proyectos por código o nombre...` para filtrar.
3. Revise las columnas `Backlog / Pendientes`, `En Revisión Activa`, `Aprobados / Concluidos` y `Observados / Rechazados`.
4. Arrastre una tarjeta a la columna de destino para solicitar el cambio de estado.
5. Si el cambio no es válido, Devioz informa que no pudo mover el proyecto y vuelve a cargar el tablero. Revise el estado actual y la ficha antes de intentar otra acción.
6. Para el dictamen detallado de una entrega, abra `Auditorías & QA`; mover una tarjeta no reemplaza la auditoría de evidencias.

**Resultado esperado:** la tarjeta y los contadores reflejan el nuevo estado permitido. El flujo de estados no permite todas las combinaciones.

[CAPTURA: Tablero de Revisión & Auditoría QA — cuatro columnas y filtro por sede]

## 4. Tareas del Desarrollador

### Revisar el espacio `Mi Proyecto`

**Objetivo:** consultar el alcance, cronograma y entregas del proyecto asignado.

1. Abra `Mi Proyecto` desde el menú lateral o el panel.
2. Revise el estado, la sede, el avance ponderado y el `Responsable • Lead Asignado`.
3. En `Hitos de Entrega`, use `Lista`, `Gantt` o `Calendario` para revisar fechas y avance.
4. Abra las pestañas `Entregas Realizadas`, `Standup / Check-in Diario` y `Comentarios y Feedback` para consultar el historial correspondiente.

**Resultado esperado:** puede identificar el siguiente hito, su fecha límite y las entregas o consultas pendientes.

[CAPTURA: Mi Proyecto — avance ponderado, pestañas y selector Lista/Gantt/Calendario]

### Registrar un avance de entrega

**Objetivo:** enviar evidencia para que el equipo la revise.

1. En `Hitos de Entrega`, seleccione `Subir Entrega` en el hito relacionado.
2. Complete `Título de la Entrega` y elija `Tipo de Entrega`: `Avance Parcial` o `Entrega Final del Hito`.
3. Agregue `Descripción del Avance` y, si corresponde, una `URL de Video Demostrativo`.
4. Adjunte los `Archivos de Evidencia` aceptados por la pantalla.
5. Seleccione `Confirmar y Enviar Entrega`.

**Resultado esperado:** la entrega aparece en `Entregas Realizadas` con estado `Pendiente` hasta que se revise. Si el envío corresponde al primer avance, el proyecto puede pasar a `En Desarrollo`.

No seleccione `Entrega Final del Hito` si solo está compartiendo un avance parcial. Si el archivo no se carga, compruebe el formato, el tamaño indicado por la pantalla y vuelva a intentar.

[CAPTURA: Modal Subir Evidencia de Entrega — título, tipo, descripción y archivos]

### Registrar el `Check-In` diario

**Objetivo:** informar las actividades, horas y bloqueos de una ventana del día.

1. En `Mi Proyecto`, abra `Standup / Check-in Diario`.
2. En `Ventana del Standup`, seleccione `Mañana (08:00 - 12:00)`, `Mediodía (12:00 - 15:00)` o `Tarde (15:00 - 19:00)`.
3. Complete `Horas Invertidas en la Sesión` y `¿Qué actividades realizaste?`.
4. Si aplica, describa un bloqueo en `Consultas Técnicas & Escalabilidad (Opcional)` y anote `Patrones Aplicados (Separados por coma)`.
5. Seleccione `Guardar Reporte Diario`. Puede usar `Copiar de Jornada Devioz` para trasladar el tiempo del contador cuando esté disponible.

**Resultado esperado:** el registro aparece en `Historial de Reportes Standup`. En una misma fecha, una ventana ya reportada se actualiza si se vuelve a enviar.

[CAPTURA: Registrar Check-In Diario — ventana, horas, actividades y botón Guardar Reporte Diario]

### Enviar el proyecto a revisión

**Objetivo:** solicitar la revisión formal del proyecto.

1. Complete los hitos y envíe las entregas correspondientes desde `Mi Proyecto`.
2. Informe al Administrador que la entrega está lista para revisión. En la vista revisada de `Mi Proyecto` no aparece un botón para enviar el proyecto completo a revisión.
3. El Administrador puede abrir `Tableros` y mover la tarjeta del proyecto a `Backlog / Pendientes` para cambiarlo a `Pendiente de QA`, si esa es la etapa acordada.
4. Revise el estado del proyecto y las notificaciones.

**Resultado esperado:** una entrega enviada aparece en el historial como `Pendiente` y queda disponible en `Auditorías & QA`. Al mover la tarjeta, el estado del proyecto pasa a `Pendiente de QA`. Una entrega individual y el envío del proyecto a revisión son acciones distintas.

[CAPTURA: Tableros — mover una tarjeta a Backlog / Pendientes y verificar Pendiente de QA]

### Consultar observaciones y comunicarse

**Objetivo:** entender el feedback de una revisión y aclarar dudas.

1. Revise `Entregas Realizadas` y la columna `FEEDBACK DE AUDITORÍA LEAD`.
2. Consulte la pestaña `Comentarios y Feedback` y el estado de la entrega.
3. Para dejar una consulta en la ficha, escriba en `Escribe un comentario o consulta para la administración:` y seleccione `Enviar Comentario`.
4. Para una conversación directa, use `Chat Directo`. Para pedir contacto, seleccione `Pedir Contacto` y detalle el motivo.

**Resultado esperado:** el comentario o mensaje queda disponible para el equipo correspondiente. Si recibe `Observada` o `Revisión Solicitada`, atienda las observaciones y vuelva a enviar la evidencia solicitada.

## 5. Revisiones y auditorías QA

### Iniciar una auditoría de una entrega

**Objetivo:** registrar un dictamen interno trazable sobre una entrega pendiente.

1. Como Administrador, abra `Auditorías & QA`.
2. En `Entregas por revisar`, localice el proyecto, Desarrollador y entrega; seleccione `Iniciar auditoría`.
3. En `Identificación de la versión`, indique `Versión / release` y `Commit SHA revisado` cuando estén disponibles.
4. En `Calidad del producto · ISO/IEC 25010:2023`, valore cada atributo de 0 a 4 y añada `Evidencia verificable` para cada puntuación.
5. En `Revisión de seguridad · OWASP Top 10:2025`, elija un resultado para cada categoría y escriba su evidencia o justificación. Use `No aplica` solo con una justificación.
6. En `Herramientas y ejecuciones`, registre el resultado y la evidencia de `Pruebas automatizadas` y `Análisis de seguridad (SAST / DAST / dependencias)`. Para `Análisis estático (SonarQube)`, indique el project key si la integración está configurada; el resultado se consulta al guardar.
7. En `Hallazgos`, registre severidad, título y descripción/evidencia. Añada la conclusión en `Conclusión y acciones requeridas`.
8. Seleccione `Guardar dictamen QA`.

**Resultado esperado:** se guarda el dictamen y se abre el informe. La compuerta puede quedar `Aprobada`, `No supera la compuerta`, `Bloqueada`, `Pendiente` o `Sin ejecutar`.

No registre `Aprobado` ni `Sin hallazgos` sin sustento verificable. La revisión es interna y no equivale a una certificación ISO ni garantiza que no existan defectos.

[CAPTURA: Auditoría QA basada en evidencias — criterios ISO, OWASP, herramientas y hallazgos]

### Interpretar el resultado QA

| Estado de la compuerta | Qué indica en la interfaz | Qué hacer |
|---|---|---|
| `Aprobada` | Los nueve criterios ISO tienen valoración y evidencia, los diez controles OWASP tienen resultado y evidencia, las herramientas requeridas figuran aprobadas con evidencia y el score es al menos 80/100. | Consulte el informe y confirme versión, commit y evidencia antes de usarlo para una decisión de entrega. |
| `No supera la compuerta` | Se registró una condición que requiere cambios, como una herramienta fallida, un resultado OWASP con hallazgo o un score inferior a 80/100. | Revise los hallazgos y el feedback; solicite una nueva revisión con evidencia actualizada. |
| `Bloqueada` | Hay hallazgos críticos o altos que impiden aprobar. | Atienda los bloqueadores y vuelva a presentar evidencia para validación. |
| `Pendiente` | Faltan criterios, evidencia o controles para completar el dictamen. | Complete la información pendiente y guarde una auditoría cuando corresponda. |
| `Sin ejecutar` | No existe un resultado de ejecución verificable para ese control. | Ejecute la herramienta en el flujo de trabajo correspondiente y registre el resultado real. |

El `Score` es un resumen interno de criterios registrados; no sustituye la lectura de la cobertura, los hallazgos y las evidencias. En el informe, use `Ver informe` desde `Historial de auditorías`. Las auditorías anteriores permanecen disponibles.

[CAPTURA: Informe de auditoría QA — score observado, compuerta, herramientas y hallazgos]

## 6. Comunicación y colaboración

### Usar `Messenger`

**Objetivo:** encontrar una conversación o escribir a una persona del equipo.

1. Abra `Messenger`.
2. Use `Buscar un empleado o chat` para localizar una conversación.
3. Seleccione el filtro `Todos` o `No leídos`.
4. Use la barra de canales para cambiar entre `CoPilot`, `Canales`, `Equipo técnico` y `Mis notas`, según la opción que necesite.
5. Para iniciar una conversación, use `Nuevo Chat` o abra un contacto del directorio.
6. Escriba en el campo `Escriba un mensaje, nota o mención...`; use los controles de adjuntar archivo, plantillas, emojis o nota de voz si están disponibles; luego seleccione enviar.
7. Para buscar dentro del hilo, use `Buscar en esta conversación`. El panel de información se abre con `Alternar panel de información`.

**Resultado esperado:** el mensaje aparece en el hilo seleccionado. Para una reunión, use `Reunión Meet` o `Devioz Meet`; el acceso a cámara y micrófono puede depender del navegador y de la disponibilidad de la sala.

[CAPTURA: Messenger — filtros Todos/No leídos, búsqueda, conversación y compositor]

### Usar `CoPilot`

**Objetivo:** pedir orientación técnica o analizar registros de un proyecto.

1. Abra `CoPilot` desde el menú lateral o desde `Messenger`.
2. En la ficha del proyecto, revise el resumen de Quality Gate, criterios ISO con evidencia, controles OWASP revisados y hallazgos abiertos.
3. Elija una consulta sugerida —por ejemplo, `Brechas de evidencia ISO 25010`, `Revisar evidencias OWASP`, `Estado del Quality Gate registrado` o `Borrador de notas de release`— o escriba una pregunta.
4. Revise la respuesta, que puede distinguir datos registrados, riesgos, recomendaciones y datos pendientes.

**Resultado esperado:** recibe una recomendación basada en el contexto disponible. El Copilot no ejecuta pruebas ni escáneres, no cambia estados ni aprueba un Quality Gate. En el chat general, comparta los datos pertinentes para que pueda analizarlos.

[CAPTURA: CoPilot Devioz — resumen de evidencias y consultas sugeridas]

### Publicar en `Dev Lounge`

**Objetivo:** compartir un recurso o una consulta con la comunidad técnica.

1. Abra `Dev Lounge` o `Comunidad Devioz`.
2. Seleccione `Nueva Publicación`.
3. Pegue un enlace en `Enlace del artículo, herramienta o recurso`; revise los metadatos de vista previa cuando aparezcan.
4. Complete `Título`, elija un `Tema` y agregue contexto en `¿Por qué lo compartes?` si lo desea.
5. En `Agregar etiquetas o código (opcional)`, añada etiquetas o contenido técnico cuando ayude a la publicación.
6. Seleccione `Publicar`.
7. Use los filtros por tema, `Periodo`, reacciones o comentarios para explorar el feed.

**Resultado esperado:** la publicación aparece en la comunidad bajo el tema seleccionado. Los enlaces y titulares de noticias externas pertenecen a sus fuentes originales.

[CAPTURA: Comunidad Devioz — formulario Nueva Publicación, temas y filtros]

## 7. Equipo, red y recursos

### Consultar `Talento & Red`

**Objetivo:** encontrar integrantes del equipo por nombre, correo, sede o perfil.

1. Abra `Talento & Red`.
2. Escriba en el buscador `Buscar por nombre, correo o especialidad...`.
3. Filtre por sede y rol. Un Administrador puede usar además `Solo Activos`, `Solo Inactivos (Bajas)` o `Todos los Estados`.
4. Abra el perfil o la acción correspondiente.

**Resultado esperado:** se muestran los miembros que coinciden con los filtros. El Directorio de Talento presenta disponibilidad, sede y rol según los datos registrados.

### Administrar miembros del equipo

**Objetivo:** crear, actualizar, cambiar el rol o desactivar un perfil. Disponible para Administradores.

1. En `Talento & Red`, seleccione `Nuevo Programador` para abrir el formulario.
2. Complete nombre, correo, rol, sede y contraseña; agregue foto o perfil profesional si corresponde.
3. Seleccione guardar para crear el perfil.
4. Para un miembro existente, use `Modificar perfil de programador`, `Cambiar Rol`, `Dar de baja / Desactivar` o `Reactivar usuario`, según la acción requerida.

**Resultado esperado:** el Directorio refleja el perfil actualizado. Antes de cambiar el rol o desactivar una cuenta, revise las asignaciones activas.

[CAPTURA: Talento & Red — filtros, disponibilidad y acciones de perfil]

### Explorar `Galería` y `Reels`

- En `Galería`, filtre el portafolio por tecnología, código, nombre o sede y abra una tarjeta para ver el detalle del proyecto.
- En `Reels`, explore videos y demostraciones. Un video puede ser una referencia externa y no una grabación del proyecto; revise la nota junto al contenido.

[CAPTURA: Galería Enterprise de Proyectos — búsqueda, sede y tarjeta de proyecto]

## 8. Administrar `Sedes`

**Objetivo:** mantener el catálogo de sedes disponible en los formularios de usuarios y proyectos. Disponible para Administradores.

1. Abra `Sedes`.
2. Para crear una sede, escriba `Nombre de la sede` en `Agregar sede` y seleccione `Agregar sede`.
3. Para corregir un nombre, actualice `Editar nombre` y seleccione `Guardar`.
4. Para eliminar una sede, seleccione `Eliminar` si está habilitado.

**Resultado esperado:** la sede activa aparece en los selectores de usuarios y proyectos. Al cambiar el nombre, las asignaciones existentes conservan el nuevo nombre. No se puede eliminar una sede mientras tenga usuarios o proyectos asociados; reasígnelos primero.

[CAPTURA: Sedes — Agregar sede y Sedes configuradas con estado y uso]

## 9. Configuración de cuenta

1. Abra el menú de perfil y seleccione `Configuración`.
2. En `Datos Personales`, revise o actualice la información disponible y guarde los cambios.
3. En `Seguridad y Contraseña`, cambie la contraseña actual cuando la opción esté habilitada.
4. En `Foto de Perfil`, suba o cambie la imagen; use `Restablecer avatar inicial` si desea quitar una imagen propia.
5. Use `Cambiar tema visual` para seleccionar otro tema.

**Resultado esperado:** el perfil y las preferencias actualizados se reflejan en la plataforma. Para salir, abra el menú de perfil y seleccione `Cerrar sesión`.

[CAPTURA: Configuración de Cuenta y Perfil — pestañas Datos Personales, Seguridad y Contraseña, Foto de Perfil]

## 10. Estados y validaciones

### Estados del proyecto

| Estado visible | Significado práctico |
|---|---|
| `Borrador` | El registro aún no está asignado al flujo activo. |
| `Asignado` | El proyecto fue asignado a un Desarrollador. |
| `En Desarrollo` | El trabajo está en curso. |
| `Pendiente de QA` | El proyecto se envió a revisión formal. |
| `En Auditoría` | La revisión está en curso. |
| `Aprobado QA` | El proyecto superó el dictamen interno registrado. |
| `Revisión Solicitada` | Se requieren ajustes o nueva evidencia. |
| `En Producción` | El proyecto está marcado como concluido o aprobado para producción en la ficha. |
| `Soporte` | El proyecto se encuentra archivado o en una etapa de soporte según su registro. |

### Estados de hitos y entregas

- Los hitos pueden aparecer como `Pendiente`, `En Desarrollo`/`En Curso`, `En Revisión QA` o `Completado`. Si la fecha límite ya pasó, puede mostrarse `Atrasado`.
- Las entregas muestran `Pendiente`, `Aprobada` u `Observada`; consulta `FEEDBACK DE AUDITORÍA LEAD` para conocer el resultado.
- `Avance Parcial` identifica un avance enviado. `Entrega Final del Hito` indica que se presenta el cierre del hito.

### Validaciones frecuentes

- Los campos marcados con `*` son obligatorios.
- El código del proyecto se genera automáticamente.
- El nombre y correo de una cuenta deben ser válidos y el correo debe ser único.
- La contraseña de registro requiere al menos 8 caracteres y debe coincidir con `Confirmar`.
- El SHA del commit debe contener entre 7 y 64 caracteres hexadecimales cuando se informa.
- Cada valoración ISO necesita evidencia para contribuir al score.
- Un control OWASP debe tener resultado y evidencia para considerarse revisado.
- No se puede eliminar una sede mientras tenga usuarios o proyectos asociados.

## 11. Solución de problemas frecuentes

| Situación | Qué revisar |
|---|---|
| No puedo iniciar sesión. | Compruebe `Correo Electrónico` y `Contraseña`. Si olvidó la contraseña, contacte al Administrador; el enlace visible no inicia un restablecimiento. |
| No aparece `Mi Proyecto`. | El menú se presenta a Desarrolladores. Si su perfil es Desarrollador, confirme con Administración que tenga un proyecto activo asignado. |
| No veo `Tableros`, `Asignaciones`, `Auditorías & QA` o `Sedes`. | Estas opciones requieren permisos de Administrador. Confirme el rol de su cuenta con el Administrador. |
| No encuentro un Desarrollador al asignar. | Puede tener otro proyecto activo, estar inactivo o tener un rol distinto. Revise `Asignaciones` y `Talento & Red`. |
| No puedo eliminar una sede. | Reasigne primero los usuarios y proyectos que todavía usan esa sede. |
| El proyecto no se mueve en el tablero. | El flujo solo acepta transiciones permitidas. Después de la recarga, revise la ficha y el estado actual; no intente forzar la transición. |
| Mi auditoría queda `Pendiente`. | Revise si faltan valoraciones o evidencias ISO, resultados/evidencias OWASP o registros requeridos de herramientas. |
| SonarQube aparece como no ejecutado. | Compruebe el project key y solicite al Administrador verificar que la integración esté configurada y que exista un análisis en SonarQube. |
| La entrega no se aprueba. | Lea el estado y el feedback. Corrija las observaciones y envíe evidencia actualizada para una nueva revisión. |
| No se carga un archivo. | Use uno de los formatos aceptados indicados en el formulario y respete el límite de tamaño que muestra la pantalla. Si persiste, contacte al Administrador. |
| No recibo una respuesta del Copilot. | Intente nuevamente y comparta el código del proyecto o los registros pertinentes. El Copilot no puede consultar herramientas que no estén conectadas. |
| El enlace de Google o GitHub no funciona. | El acceso depende de la configuración de la instalación. Use `Correo Electrónico` y `Contraseña` o consulte al Administrador. |

Si el problema continúa, incluya el módulo, el nombre del proyecto, la acción realizada y el texto del mensaje de error al solicitar ayuda.

## 12. Glosario

| Término | Significado en Devioz 24 |
|---|---|
| Auditoría QA | Revisión interna de la calidad de una entrega con criterios y evidencias registradas. No es una certificación ISO. |
| Check-In / Standup | Reporte de actividades, horas y consultas técnicas para una ventana diaria. |
| Compuerta / Quality Gate | Resultado del flujo de revisión QA: `Aprobada`, `No supera la compuerta`, `Bloqueada`, `Pendiente` o `Sin ejecutar`. |
| Entrega | Evidencia parcial o final asociada a un hito, enviada para revisión. |
| Evidencia | Archivo, enlace, métrica, caso de prueba o descripción verificable que sustenta un resultado. |
| Hito | Etapa del cronograma del proyecto con fecha límite y estado. |
| OWASP Top 10 | Referencia usada en el formulario QA para registrar controles y riesgos de seguridad. |
| Sede | Ubicación operativa seleccionada para usuarios y proyectos. |
| SDLC | Ciclo de vida del desarrollo de software representado por estados, hitos y entregas. |
| Score QA | Puntuación interna calculada a partir de criterios evaluados; debe leerse junto con alcance y evidencias. |

## 13. Capturas pendientes y confirmación editorial

Las siguientes capturas darían contexto visual al manual. Deben tomarse en una instalación representativa, ocultando datos personales o de clientes:

1. `[CAPTURA: Inicio de sesión — campos Correo Electrónico y Contraseña, Recordar mi sesión en este equipo]`
2. `[CAPTURA: Feed de Administrador — KPIs, Periodo, Actividad de Desarrollo y Últimos Proyectos Actualizados]`
3. `[CAPTURA: Feed de Desarrollador — proyecto activo y Tablero de Hitos]`
4. `[CAPTURA: Proyectos — filtros, vistas Cuadrícula/Kanban/Lista y una tarjeta]`
5. `[CAPTURA: Asignar Nuevo Proyecto — campos y cronograma inicial]`
6. `[CAPTURA: Asignaciones — pool, desarrolladores disponibles y menú de gestión]`
7. `[CAPTURA: Tablero de Revisión & Auditoría QA — columnas y filtros]`
8. `[CAPTURA: Auditorías & QA — Entregas por revisar e Historial de auditorías]`
9. `[CAPTURA: Auditoría QA basada en evidencias — ISO/IEC 25010, OWASP, herramientas y hallazgos]`
10. `[CAPTURA: Informe de auditoría — score, compuerta, resultados y evidencia]`
11. `[CAPTURA: Mi Proyecto — cronograma de hitos, selector Lista/Gantt/Calendario y entrega]`
12. `[CAPTURA: Registrar Check-In Diario — ventana y reporte]`
13. `[CAPTURA: Messenger — nuevo chat, conversación, adjuntos y canales]`
14. `[CAPTURA: Comunidad Devioz — publicación, temas y reacciones]`
15. `[CAPTURA: Talento & Red — filtros y Directorio de Talento]`
16. `[CAPTURA: Sedes — alta, edición y restricción de eliminación]`
17. `[CAPTURA: Configuración de Cuenta y Perfil — Datos Personales y Seguridad y Contraseña]`

### Flujos o pantallas que faltan por confirmar

- El alcance exacto del perfil `Líder Técnico / PM`: el perfil existe y el panel puede limitarse por sede, pero los módulos administrativos están protegidos como funciones de Administrador.
- Si el registro público está habilitado para todas las personas usuarias o solo para un entorno controlado, y si se espera una aprobación antes de asignar proyectos.
- Si el flujo de la organización requiere que el Administrador mueva la tarjeta a `Backlog / Pendientes` para iniciar QA o si se espera que el Desarrollador pueda enviar el proyecto directamente desde `Mi Proyecto`.
- Si `Google` y `GitHub` están configurados y disponibles en el entorno de producción.
- El comportamiento esperado de recuperación de contraseña; actualmente el enlace visible no conduce a un formulario de restablecimiento.
- Qué controles de jornada aparecen habilitados en producción y cómo se concilian con `Check-In`.
- Qué funciones de `Devioz Meet`, llamada y permisos de cámara/micrófono están activas en el entorno real.
- Los formatos y límites de carga vigentes por tipo de archivo en producción; la pantalla de entregas muestra su propio límite y debe confirmarse con la configuración activa.
- La vigencia de `ISO/IEC 25010:2023` y `OWASP Top 10:2025` como referencias aprobadas para los procesos internos de la organización.
- Capturas reales aprobadas para publicación y los nombres internos que deban ocultarse antes de presentar el manual.
