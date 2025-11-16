# 🏛️ Sistema de Gestión Educativa - Dirección Departamental de Educación Cochabamba

Sistema web moderno para la gestión de contenidos educativos construido con frontend HTML/CSS/JS y backend PHP.

## 📋 Características

- **Frontend Responsivo**: Interfaz moderna adaptable a todos los dispositivos
- **Backend PHP**: API REST robusta para gestión de datos
- **Sistema de Autenticación**: JWT para seguridad de usuarios
- **Gestión de Contenidos**: CRUD completo para noticias y usuarios
- **Sistema de Uploads**: Subida de imágenes y documentos PDF
- **Arquitectura de Componentes**: Sistema modular y reutilizable

## 🚀 Tecnologías Utilizadas

### Frontend

- **HTML5**: Estructura semántica moderna
- **CSS3**: Diseño responsivo con CSS Grid y Flexbox
- **JavaScript ES6+**: Funcionalidad dinámica y sistema de componentes
- **Font Awesome**: Iconografía moderna
- **Google Fonts**: Tipografía profesional (Inter)

### Backend

- **PHP 7.4+**: Servidor backend
- **MySQL**: Base de datos relacional
- **Apache**: Servidor web con mod_rewrite
- **PDO**: Conexión segura a base de datos
- **JWT**: Autenticación basada en tokens

## 📁 Estructura del Proyecto

```
web_dde/
├── index.html                          # Página principal
├── login_usuarios.html                 # Sistema de login
├── dashboard.html                      # Panel administrativo
├── backend-php/                       # Backend API en PHP
│   ├── index.php                     # Router principal
│   ├── .htaccess                     # Configuración Apache
│   ├── .env                          # Variables de entorno
│   ├── src/                          # Código fuente
│   │   ├── Database.php             # Conexión MySQL
│   │   ├── JWT.php                  # Sistema JWT
│   │   ├── models/                  # Modelos de datos
│   │   ├── routes/                  # Endpoints API
│   │   └── middleware/              # Autenticación
│   └── uploads/                      # Archivos subidos
├── src/
│   ├── app.js                       # Aplicación principal
│   ├── components/                  # Componentes HTML
│   ├── utils/                       # Utilidades
│   │   ├── componentLoader.js      # Cargador de componentes
│   │   ├── dataManager.js          # Gestor de datos
│   │   └── apiConfig.js            # Configuración API
│   ├── assets/                     # Recursos estáticos
│   │   ├── css/                    # Estilos
│   │   └── images/                 # Imágenes
│   └── data/                       # Datos de configuración
└── config/                         # Configuraciones del sistema
```

## 🔧 Configuración

### 1. Configuración de la Institución

Edita el archivo `src/data/config.json` para personalizar la información de tu institución:

```json
{
  "institution": {
    "name": "Tu Institución",
    "shortName": "TI",
    "tagline": "Tu eslogan aquí",
    "email": "info@tuinstitucion.edu",
    "phone": "+57 1 234 567 8900"
  }
}
```

### 2. Personalización de Colores

Modifica las variables CSS en `src/assets/css/main.css`:

```css
:root {
  --primary-color: #2563eb; /* Color principal */
  --secondary-color: #7c3aed; /* Color secundario */
  --accent-color: #059669; /* Color de acento */
}
```

### 3. Imágenes

Coloca tus imágenes en `src/assets/images/`:

- `logo.png` - Logo de la institución
- Otras imágenes según necesites

## 🎯 Sistema de Componentes

### Cómo Funciona

1. **ComponentLoader**: Carga dinámicamente archivos HTML desde `src/components/`
2. **DataManager**: Gestiona datos y configuración de la aplicación
3. **InstitutionApp**: Orquesta la carga y funcionamiento de todos los componentes

### Crear un Nuevo Componente

1. Crea un archivo HTML en `src/components/nombrecomponente.html`
2. Agrega el componente al array de `loadAllComponents()` en `app.js`
3. Añade un contenedor en `index.html`: `<div id="nombrecomponente-component"></div>`

Ejemplo de componente:

```html
<div class="mi-componente">
  <h2>{{titulo}}</h2>
  <p>{{descripcion}}</p>
</div>

<script>
  document.addEventListener('componentLoaded', function (e) {
    if (e.detail.element.id === 'mi-componente-component') {
      initMiComponente();
    }
  });

  function initMiComponente() {
    // Tu código aquí
    console.log('Mi componente inicializado');
  }
</script>
```

## 🎨 Personalización de Estilos

### Clases de Utilidad

La aplicación incluye clases de utilidad similares a Tailwind CSS:

```css
/* Espaciado */
.mt-4, .mb-4, .pt-8, .pb-8

/* Texto */
.text-center, .text-primary, .font-bold

/* Layout */
.flex, .grid, .container;
```

### Componentes CSS

Los estilos están organizados en:

- `main.css`: Estilos base y utilidades
- `components.css`: Estilos específicos de componentes

## 📱 Responsividad

El diseño es completamente responsivo con breakpoints:

- **Desktop**: > 1024px
- **Tablet**: 768px - 1024px
- **Móvil**: < 768px

## 🔄 Carga de Datos

### Datos Dinámicos

Puedes agregar archivos JSON en `src/data/` para contenido dinámico:

- `programs.json` - Programas académicos
- `faculty.json` - Cuerpo docente
- `news.json` - Noticias
- `events.json` - Eventos

### Interpolación de Templates

Los componentes soportan interpolación de datos usando `{{variable}}`:

```html
<h1>{{institutionName}}</h1>
<p>{{description}}</p>
```

## 🚀 Despliegue

### Servidor Local

Para desarrollo local, usa cualquier servidor HTTP:

```bash
# Con Python 3
python -m http.server 8000

# Con PHP (recomendado)
php -S localhost:8000

# Con Apache/XAMPP
# Acceder vía http://localhost/web_dde/
```

### Producción

1. Configura Apache con PHP 7.4+
2. Configura MySQL y crea la base de datos
3. Edita las variables de entorno en `backend-php/.env`
4. Asegúrate de que mod_rewrite esté habilitado
5. Configura permisos para la carpeta uploads

## 🛠️ Funcionalidades Avanzadas

### Animaciones

- Animaciones de entrada con `data-animate`
- Efectos de paralaje en el hero
- Transiciones suaves en hover
- Scroll suave entre secciones

### Optimización

- Cache de componentes para mejor rendimiento
- Carga asíncrona de componentes
- Lazy loading de imágenes (puede implementarse)

## 🤝 Contribución

Para agregar nuevas funcionalidades:

1. Crea tu componente siguiendo la estructura existente
2. Añade estilos en `components.css`
3. Actualiza la documentación

## 📞 Soporte

Para dudas o problemas:

- Revisa la consola del navegador para errores
- Verifica que todos los archivos estén en las rutas correctas
- Asegúrate de usar un servidor HTTP (no abrir directamente el HTML)

## 📄 Licencia

Este proyecto es de código abierto y puede ser modificado según las necesidades de tu institución.

---

**¡Feliz desarrollo! 🎓✨**
