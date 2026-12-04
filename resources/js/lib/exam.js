/** Estado de un examen para el alumno o tutor (texto, color y botón). */
export function examState(item, canSubmit) {
    const e = item?.exam ?? {};
    if (e.released) return { t: 'Calificado', c: '#2e9b43', btn: canSubmit ? 'Ver mis resultados' : 'Ver resultados' };
    if (e.submitted) return { t: e.review ? 'Enviado · por revisar' : 'Enviado', c: '#1d7fc9', btn: canSubmit ? 'Ver mis respuestas' : 'Ver respuestas' };
    if (!canSubmit) return { t: item?.overdue ? 'Sin contestar' : 'Pendiente', c: item?.overdue ? '#e3262b' : '#64748b', btn: 'Ver examen' };
    if (e.started) return { t: 'En curso', c: '#f39200', btn: 'Continuar examen' };
    return item?.overdue ? { t: 'Falta contestar', c: '#e3262b', btn: 'Contestar examen' } : { t: 'Asignado', c: '#7c4ddb', btn: 'Comenzar examen' };
}
