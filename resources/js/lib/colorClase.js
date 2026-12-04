/** Colores que el docente puede elegir para su clase (también los ven sus alumnos). */
export const COLORES_CLASE = [
    '#1d7fc9', '#0f5a99', '#14a39a', '#2e9b43', '#7cb342', '#f39200',
    '#e8533b', '#e3262b', '#e0457b', '#7c4ddb', '#3f51b5', '#5f6368',
];

/** Color de la clase: el que eligió el docente o uno de la lista según su posición. */
export const colorDeClase = (clase, i = 0) => clase?.color || COLORES_CLASE[Math.abs(i) % COLORES_CLASE.length];

/** Versión más oscura del color (para degradados). */
export const oscuro = (hex, f = 0.62) => {
    const n = parseInt(String(hex).slice(1), 16);
    const c = [(n >> 16) & 255, (n >> 8) & 255, n & 255].map((v) => Math.round(v * f));
    return `#${c.map((v) => v.toString(16).padStart(2, '0')).join('')}`;
};
