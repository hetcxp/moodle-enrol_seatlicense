<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Strings for component 'enrol_seatlicense', language 'es'.
 *
 * @package    enrol_seatlicense
 * @copyright  2026 Hector Teran
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['actionsmenu'] = 'Acciones';
$string['activatecourselink'] = 'Abrir página de activación: {$a}';
$string['activationfailed'] = 'No se pudo activar la licencia por cupos para este curso.';
$string['activationsummary'] = 'Pendientes: {$a->pending} | Activados: {$a->activated}';
$string['allocationslist'] = 'Asignaciones de cupos';
$string['allocsource_cohort'] = 'Cohorte';
$string['allocsource_user'] = 'Usuario directo';
$string['alreadyenrolled'] = 'Ya se encuentra matriculado en este curso.';
$string['assignbindings'] = 'Asignar cursos, usuarios y cohortes';
$string['backtomanage'] = 'Volver a licencias por cupos';
$string['bindingsupdated'] = 'Vínculos de la licencia sincronizados correctamente.';
$string['cannotrevokestandardinuse'] = 'Los cupos activos en una licencia estándar no pueden revocarse.';
$string['col_actions'] = 'Acciones';
$string['col_course'] = 'Curso';
$string['col_courses'] = 'Cursos vinculados y enlaces de activación';
$string['col_name'] = 'Nombre';
$string['col_pendingvsactivated'] = 'Asignaciones (pendientes / activadas)';
$string['col_reference'] = 'Referencia';
$string['col_seats'] = 'Cupos (usados / total)';
$string['col_source'] = 'Origen';
$string['col_state'] = 'Estado';
$string['col_status'] = 'Estado';
$string['col_type'] = 'Tipo';
$string['col_user'] = 'Usuario';
$string['col_validity'] = 'Vigencia';
$string['confirmdeletelicense'] = '¿Está seguro de que desea eliminar la licencia por cupos "{$a}"?';
$string['confirmrevokeseat'] = '¿Revocar este asiento activo?';
$string['confirmuse_button'] = 'Usar licencia y matricularme';
$string['confirmuse_desc'] = 'Tiene una licencia por cupos elegible asignada para este curso. Confirme para activar su acceso. Solo se consume un único cupo por licencia entre todos los cursos vinculados a la misma licencia.';
$string['confirmuse_existingseat'] = 'Ya posee un asiento activo en esta licencia; confirmar este curso no consume cupos adicionales.';
$string['confirmuse_licensename'] = 'Licencia: {$a}';
$string['confirmuse_reusableinfo'] = 'Licencia reutilizable: el cupo puede liberarse si se revoca o expira.';
$string['confirmuse_title'] = 'Activar acceso al curso con Licencia por Cupos';
$string['confirmuse_validuntil'] = 'Válida hasta: {$a}';
$string['createlicense'] = 'Crear licencia por cupos';
$string['defaultrole'] = 'Rol asignado por defecto';
$string['defaultrole_desc'] = 'Rol que se asigna a los estudiantes al confirmar y activar una licencia por cupos en un curso.';
$string['deletelicense'] = 'Eliminar licencia por cupos';
$string['directactivationlinks'] = 'Enlaces directos de activación por curso';
$string['editlicense'] = 'Editar licencia por cupos';
$string['enrolnotpermitted'] = 'No tiene permiso para matricularse mediante licencia por cupos en este curso.';
$string['error_cohortnotfound'] = 'No se encontró la cohorte.';
$string['error_coursenotfound'] = 'No se encontró el curso.';
$string['error_duplicatereference'] = 'Ya existe una licencia por cupos con esa referencia.';
$string['error_invalidaction'] = 'Acción de licencia por cupos inválida.';
$string['error_invalidallocations'] = 'El total de cupos no puede ser negativo ni menor a los cupos actualmente consumidos.';
$string['error_invaliddatewindow'] = 'Las fechas de vigencia de la licencia son inválidas.';
$string['error_invalidlicensetype'] = 'Tipo de licencia por cupos inválido.';
$string['error_invalidtarget'] = 'Destino de vínculo inválido.';
$string['error_licensenotfound'] = 'No se encontró la licencia por cupos.';
$string['error_positiveint'] = 'Debe ser un entero mayor o igual a cero.';
$string['error_required'] = 'Este campo es obligatorio.';
$string['error_seatnotfound'] = 'No se encontró la asignación del asiento.';
$string['error_seatnotrevokable'] = 'Solo los asientos activos en licencias reutilizables pueden revocarse para liberar el cupo.';
$string['error_usernotfound'] = 'No se encontró el usuario.';
$string['expirynotify'] = 'Comportamiento ante expiración';
$string['expirynotify_desc'] = 'Cuando un asiento expira, las matrículas se suspenden sin eliminar datos para preservar calificaciones y progreso.';
$string['field_allocations'] = 'Total de cupos';
$string['field_cohorts'] = 'Cohortes';
$string['field_courses'] = 'Cursos vinculados';
$string['field_licensetype'] = 'Tipo de licencia';
$string['field_name'] = 'Nombre de la licencia';
$string['field_notes'] = 'Notas';
$string['field_reference'] = 'Código de referencia';
$string['field_status'] = 'Estado';
$string['field_users'] = 'Usuarios directos';
$string['field_validfrom'] = 'Válida desde';
$string['field_validuntil'] = 'Válida hasta';
$string['filter_all'] = 'Todos';
$string['filter_apply'] = 'Filtrar';
$string['filter_reset'] = 'Restablecer';
$string['filter_search'] = 'Buscar por nombre o referencia';
$string['filter_status'] = 'Estado';
$string['filter_type'] = 'Tipo';
$string['licensecreated'] = 'Licencia por cupos creada correctamente.';
$string['licensedeleted'] = 'Licencia por cupos eliminada correctamente.';
$string['licenseexpired'] = 'Esta licencia por cupos ha expirado y ya no puede activarse.';
$string['licenseinactive'] = 'Esta licencia por cupos se encuentra inactiva.';
$string['licenseinuse'] = 'Esta licencia por cupos no puede eliminarse porque ya tiene cupos consumidos o actualmente en uso.';
$string['licensenotyetvalid'] = 'Esta licencia por cupos aún no entra en vigencia.';
$string['licensestatus_active'] = 'Activa';
$string['licensestatus_inactive'] = 'Inactiva';
$string['licensetype_reusable'] = 'Reutilizable';
$string['licensetype_standard'] = 'Estándar';
$string['licenseupdated'] = 'Licencia por cupos actualizada correctamente.';
$string['managelicenses'] = 'Gestionar licencias por cupos';
$string['managelicenses_desc'] = 'Cree, edite, vincule y supervise licencias por cupos de forma nativa en Moodle.';
$string['noallocations'] = 'No hay asignaciones de cupos registradas para esta licencia.';
$string['nocourseslinked'] = 'Sin cursos vinculados';
$string['nolicenseassigned'] = 'No tiene una licencia por cupos asignada para este curso.';
$string['nolicensesfound'] = 'No se encontraron licencias por cupos.';
$string['nopendingcourses'] = 'No tiene cursos pendientes disponibles para activar con licencia por cupos.';
$string['noseatsavailable'] = 'No quedan cupos disponibles en esta licencia.';
$string['openconsole'] = 'Abrir Consola de Gestión';
$string['openconsole_desc'] = 'La interfaz avanzada de gestión está disponible en Tool Management Console.';
$string['pendingcourses'] = 'Cursos pendientes de licencia por cupos';
$string['pluginname'] = 'Licencia por Cupos';
$string['pluginname_desc'] = 'Gestiona el acceso a cursos basado en licencias por cupos vinculadas a usuarios o cohortes, con confirmación explícita del estudiante en cada curso.';
$string['privacy:metadata:enrol_seatlicense_alloc'] = 'Almacena el estado de asignación y activación por curso de cada usuario.';
$string['privacy:metadata:enrol_seatlicense_alloc:allocsource'] = 'El origen de la asignación (usuario directo o cohorte).';
$string['privacy:metadata:enrol_seatlicense_alloc:cohortid'] = 'El ID de la cohorte mediante la cual se otorgó la asignación, si aplica.';
$string['privacy:metadata:enrol_seatlicense_alloc:courseid'] = 'El ID del curso asociado a la asignación.';
$string['privacy:metadata:enrol_seatlicense_alloc:licenseid'] = 'El ID de la licencia por cupos.';
$string['privacy:metadata:enrol_seatlicense_alloc:state'] = 'El estado actual del ciclo de vida de la asignación en el curso (allocated, in_use, expired o revoked).';
$string['privacy:metadata:enrol_seatlicense_alloc:timeallocated'] = 'La fecha y hora en que la asignación quedó disponible para el usuario.';
$string['privacy:metadata:enrol_seatlicense_alloc:timeended'] = 'La fecha y hora en que la asignación expiró o fue revocada.';
$string['privacy:metadata:enrol_seatlicense_alloc:timeexpires'] = 'La fecha y hora programada para el vencimiento del acceso.';
$string['privacy:metadata:enrol_seatlicense_alloc:timemodified'] = 'La fecha y hora de la última modificación del registro de asignación.';
$string['privacy:metadata:enrol_seatlicense_alloc:timestarted'] = 'La fecha y hora en que el usuario confirmó y comenzó a usar el cupo en el curso.';
$string['privacy:metadata:enrol_seatlicense_alloc:userenrolmentid'] = 'El ID del registro de matrícula en Moodle una vez confirmado.';
$string['privacy:metadata:enrol_seatlicense_alloc:userid'] = 'El ID del usuario titular o elegible del cupo.';
$string['privacy:metadata:enrol_seatlicense_user'] = 'Almacena asignaciones directas de usuarios a licencias por cupos.';
$string['privacy:metadata:enrol_seatlicense_user:allocatedby'] = 'El ID del administrador que asignó al usuario a la licencia.';
$string['privacy:metadata:enrol_seatlicense_user:licenseid'] = 'El ID de la licencia por cupos asignada al usuario.';
$string['privacy:metadata:enrol_seatlicense_user:timecreated'] = 'La fecha y hora en que se creó el vínculo directo con la licencia.';
$string['privacy:metadata:enrol_seatlicense_user:userid'] = 'El ID del usuario asignado a la licencia por cupos.';
$string['privacy:path:allocations'] = 'Asignaciones de licencias por cupos en cursos';
$string['privacy:path:userbindings'] = 'Vínculos directos a licencias por cupos';
$string['revokeseat'] = 'Revocar asiento';
$string['savebindings'] = 'Guardar vínculos';
$string['seatconfirmed'] = 'Su licencia por cupos ha sido activada para este curso.';
$string['seatlicense:config'] = 'Configurar instancias y definiciones de licencias por cupos';
$string['seatlicense:manage'] = 'Gestionar matrículas de licencias por cupos';
$string['seatlicense:unenrol'] = 'Desmatricular usuarios y revocar asignaciones de cupos';
$string['seatlicense:viewreports'] = 'Ver inventario y reportes de uso de licencias por cupos';
$string['seatrevoked'] = 'Asiento revocado correctamente.';
$string['state_allocated'] = 'Pendiente de confirmación';
$string['state_expired'] = 'Expirada';
$string['state_in_use'] = 'En uso';
$string['state_revoked'] = 'Revocada';
$string['status'] = 'Permitir matrículas por licencia de cupos';
$string['status_desc'] = 'Permite que los usuarios con una licencia asignada confirmen y activen su matrícula en los cursos vinculados.';
$string['summary_activatedallocations'] = 'Asignaciones activadas';
$string['summary_activelicenses'] = 'Licencias activas';
$string['summary_availableseats'] = 'Cupos disponibles';
$string['summary_pendingallocations'] = 'Confirmaciones pendientes';
$string['summary_totallicenses'] = 'Total de licencias';
$string['summary_totalseats'] = 'Total de cupos';
$string['summary_usedseats'] = 'Cupos activados';
$string['syncexpirationstask'] = 'Sincronizar expiraciones de licencias por cupos';
$string['unlimitedvalidity'] = 'Sin vencimiento';
$string['validfromlabel'] = 'Desde {$a}';
$string['validuntillabel'] = 'Hasta {$a}';
