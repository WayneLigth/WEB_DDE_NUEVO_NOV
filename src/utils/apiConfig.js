/*
 * Configuración de API para Frontend
 * Cambiar entre Node.js y PHP backend
 */

// Configuración de URLs de API
const API_CONFIG = {
  // Backend PHP (nuevo)
  PHP: {
    BASE_URL: '/web_dde/backend-php',
    ENDPOINTS: {
      auth: '/api/auth',
      usuarios: '/api/usuarios',
      noticias: '/api/noticias',
      contenidos: '/contenido-usuario.php',
      uploads: '/api/upload',
    },
  },

  // Backend Node.js (legacy - para referencia)
  NODE: {
    BASE_URL: 'https://www.ddecochabamba.gob.bo/web_dde/backend/api',
    ENDPOINTS: {
      auth: '/auth',
      usuarios: '/usuarios',
      noticias: '/noticias',
      uploads: '/upload',
    },
  },
};

// Seleccionar backend activo (cambiar a 'NODE' si necesitas revertir)
const ACTIVE_BACKEND = 'PHP';

// URLs finales de la API
const API_BASE_URL = API_CONFIG[ACTIVE_BACKEND].BASE_URL;
const API_ENDPOINTS = API_CONFIG[ACTIVE_BACKEND].ENDPOINTS;

// Helper para construir URLs completas
function buildApiUrl(endpoint, path = '') {
  return `${API_BASE_URL}${API_ENDPOINTS[endpoint]}${path}`;
}

// Funciones helper para las llamadas más comunes
const ApiUrls = {
  // Autenticación
  login: () => buildApiUrl('auth', '/login'),
  me: () => buildApiUrl('auth', '/me'),
  logout: () => buildApiUrl('auth', '/logout'),

  // Usuarios
  usuarios: () => buildApiUrl('usuarios'),
  usuario: (id) => buildApiUrl('usuarios', `/${id}`),

  // Noticias
  noticias: () => buildApiUrl('noticias'),
  noticia: (id) => buildApiUrl('noticias', `/${id}`),

  // Contenidos
  contenidos: (role = null) => {
    const url = buildApiUrl('contenidos');
    return role ? `${url}?role=${role}` : url;
  },

  // Uploads
  uploadImage: () => buildApiUrl('uploads', '/image'),
  uploadPdf: () => buildApiUrl('uploads', '/pdf'),
};

console.log(`🔧 API configurada para backend: ${ACTIVE_BACKEND}`);
console.log(`📡 Base URL: ${API_BASE_URL}`);
