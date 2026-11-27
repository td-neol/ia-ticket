/***
 * BASE DE DATOS DE PROPOSITO GENERAL
 * 
 * 0000   0   0  0  0     0    0   00  000    0000  0   0000 
 * 0      0   0  0  0     0 0  0  0  0 0  0  0      0  0 
 * 000    0   0  0  0     0 0  0  0  0 0  0   0000  0   0000  
 * 0       0 0   0  0     0  0 0  0000 000       0  0      0
 * 0000     0    0  0000  0    0  0  0 0     0000   0  0000
 * https://psicofarma.tech.com/
 ***/
# COREUI LB ADMIN
Plantilla de Administracion con Core UI 4, Bootstrap 5, Legobox 4
### Base de datos
- Usuarios
- Contactos
- Ajustes

### Acceso de equipos en Asiste
- Los equipos se registran con nombre y contraseña compartida desde la pantalla de acceso.
- Cada equipo puede cambiar su nombre de acceso y contraseña compartida, subir su avatar y administrar su directorio de integrantes desde «Configuración de equipo».
- Los integrantes son perfiles internos del equipo, sin credenciales propias; se almacenan separados de los usuarios globales.
- Los perfiles pueden tener foto y recibir asignaciones de tickets, limitadas al equipo propietario.
- Las cuentas de equipo solo consultan y actualizan los tickets asociados a su propio `team_id`.
- Los tickets existentes quedan con `team_id = 0`; conservan acceso las cuentas internas actuales y no se asignan a los equipos nuevos.
- Para una base existente, ejecuta una sola vez `migrations/20261120_team_ticket_isolation.sql` antes de desplegar esta versión; agrega `team_id` y su índice, sin modificar ni borrar registros existentes. No la vuelvas a ejecutar si la columna ya existe.
- Para una base existente, ejecuta una sola vez `migrations/20261120_team_settings.sql` para crear el directorio aislado de integrantes.
- Para una base existente, ejecuta una sola vez `migrations/20261120_team_member_assignment.sql` para habilitar las fotos y asignaciones por integrante.
- Para una instalación nueva, `schema.sql` incluye el campo de equipo y la estructura completa de solicitudes e integrantes. **Ese archivo elimina y recrea tablas; úsalo solo sobre una base vacía.**