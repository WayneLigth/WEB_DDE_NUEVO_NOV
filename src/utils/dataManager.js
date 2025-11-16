/**
 * Data Manager - Gestor de Datos de la Aplicación
 * Maneja la configuración y datos de la institución
 */

class DataManager {
  static config = {};
  static institutionData = {};
  static cache = new Map();

  /**
   * Carga la configuración inicial de la aplicación
   */
  static async loadConfig() {
    try {
      // Cargar configuración por defecto
      this.config = this.getDefaultConfig();

      // Intentar cargar configuración personalizada
      try {
        const customConfig = await this.fetchJSON('src/data/config.json');
        this.config = { ...this.config, ...customConfig };
      } catch (error) {
        console.log('ℹ️ Usando configuración por defecto');
      }

      // Cargar datos de la institución
      await this.loadInstitutionData();

      console.log('✅ Configuración cargada correctamente');
    } catch (error) {
      console.error('❌ Error cargando configuración:', error);
      throw error;
    }
  }

  /**
   * Configuración por defecto de la aplicación
   */
  static getDefaultConfig() {
    return {
      institution: {
        name: 'Instituto de Educación Superior',
        shortName: 'IES',
        logo: 'src/assets/images/logo.png',
        tagline: 'Excelencia en Educación',
        established: '1985',
        website: 'https://www.instituto.edu',
        email: 'info@instituto.edu',
        phone: '+1 234 567 8900',
      },
      theme: {
        primaryColor: '#2563eb',
        secondaryColor: '#7c3aed',
        accentColor: '#059669',
        textColor: '#1f2937',
        backgroundColor: '#ffffff',
      },
      features: {
        animations: true,
        darkMode: false,
        multiLanguage: false,
        newsletter: true,
        socialMedia: true,
      },
      social: {
        facebook: 'https://facebook.com/instituto',
        twitter: 'https://twitter.com/instituto',
        instagram: 'https://instagram.com/instituto',
        linkedin: 'https://linkedin.com/company/instituto',
        youtube: 'https://youtube.com/c/instituto',
      },
      contact: {
        address: '123 Education Street, Learning City, LC 12345',
        coordinates: {
          lat: 40.7128,
          lng: -74.006,
        },
      },
    };
  }

  /**
   * Carga los datos específicos de la institución
   */
  static async loadInstitutionData() {
    try {
      console.log('📊 Cargando datos de institución (modo simplificado)...');

      // Usar datos por defecto directamente (sin fetch a archivos JSON externos)
      this.institutionData = this.getDefaultInstitutionData();

      console.log('✅ Datos de institución cargados exitosamente');
    } catch (error) {
      console.error('Error cargando datos de la institución:', error);
      // Usar datos por defecto en caso de error
      this.institutionData = this.getDefaultInstitutionData();
    }
  }

  /**
   * Obtiene los programas académicos
   */
  static async getPrograms() {
    const defaultPrograms = [
      {
        id: 1,
        name: 'Ingeniería de Sistemas',
        duration: '5 años',
        modality: 'Presencial',
        description:
          'Programa de formación integral en desarrollo de software y sistemas de información.',
        image: 'src/assets/images/programs/sistemas.jpg',
      },
      {
        id: 2,
        name: 'Administración de Empresas',
        duration: '4 años',
        modality: 'Presencial/Virtual',
        description:
          'Formación de líderes empresariales con visión global y responsabilidad social.',
        image: 'src/assets/images/programs/administracion.jpg',
      },
      {
        id: 3,
        name: 'Diseño Gráfico',
        duration: '3 años',
        modality: 'Presencial',
        description:
          'Desarrollo de competencias creativas y técnicas en comunicación visual.',
        image: 'src/assets/images/programs/diseno.jpg',
      },
    ];

    try {
      return (
        (await this.fetchJSON('src/data/programs.json')) || defaultPrograms
      );
    } catch {
      return defaultPrograms;
    }
  }

  /**
   * Obtiene información del cuerpo docente
   */
  static async getFaculty() {
    const defaultFaculty = [
      {
        id: 1,
        name: 'Dr. María González',
        position: 'Directora Académica',
        department: 'Administración',
        email: 'm.gonzalez@instituto.edu',
        image: 'src/assets/images/faculty/maria-gonzalez.jpg',
        bio: 'Doctora en Administración con 15 años de experiencia.',
      },
      {
        id: 2,
        name: 'Ing. Carlos Rodríguez',
        position: 'Coordinador de Sistemas',
        department: 'Ingeniería',
        email: 'c.rodriguez@instituto.edu',
        image: 'src/assets/images/faculty/carlos-rodriguez.jpg',
        bio: 'Ingeniero de Sistemas especialista en desarrollo de software.',
      },
    ];

    try {
      return (await this.fetchJSON('src/data/faculty.json')) || defaultFaculty;
    } catch {
      return defaultFaculty;
    }
  }

  /**
   * Obtiene las noticias
   */
  static async getNews() {
    const defaultNews = [
      {
        id: 1,
        title: 'Inauguración del Nuevo Campus',
        summary:
          'La institución inaugura modernas instalaciones para el año académico 2025.',
        content: 'Lorem ipsum dolor sit amet, consectetur adipiscing elit...',
        date: '2025-01-15',
        author: 'Comunicaciones',
        image: 'src/assets/images/news/campus.jpg',
        category: 'Institucional',
      },
      {
        id: 2,
        title: 'Convenio con Empresas Tecnológicas',
        summary:
          'Nuevos acuerdos de práctica profesional con empresas líderes del sector.',
        content: 'Lorem ipsum dolor sit amet, consectetur adipiscing elit...',
        date: '2025-01-10',
        author: 'Coordinación Académica',
        image: 'src/assets/images/news/convenio.jpg',
        category: 'Académico',
      },
    ];

    try {
      return (await this.fetchJSON('src/data/news.json')) || defaultNews;
    } catch {
      return defaultNews;
    }
  }

  /**
   * Obtiene contenidos del backend por área/rol
   * @param {string} role - Rol o área del contenido (direccion_departamental, subdireccion_regular, etc.)
   * @returns {Promise<Array>} Array de contenidos
   */
  static async getContenidos(role = null) {
    try {
      console.log(`📰 Cargando contenidos para: ${role || 'todos'}`);
      
      // Construir URL con el helper de ApiUrls
      const url = typeof ApiUrls !== 'undefined' && ApiUrls.contenidos 
        ? ApiUrls.contenidos(role)
        : `/web_dde/backend-php/contenido-usuario.php${role ? `?role=${role}` : ''}`;
      
      console.log(`📡 URL de contenidos: ${url}`);
      
      const response = await fetch(url, {
        method: 'GET',
        headers: {
          'Content-Type': 'application/json',
        },
        cache: 'no-cache'
      });

      if (!response.ok) {
        throw new Error(`HTTP ${response.status}: ${response.statusText}`);
      }

      const result = await response.json();
      
      if (result.success && result.data) {
        console.log(`✅ Contenidos cargados: ${result.data.length} items`);
        return result.data;
      } else {
        console.warn('⚠️ Respuesta sin datos:', result);
        return [];
      }
    } catch (error) {
      console.error('❌ Error cargando contenidos:', error);
      return [];
    }
  }

  /**
   * Obtiene los eventos
   */
  static async getEvents() {
    const defaultEvents = [
      {
        id: 1,
        title: 'Feria de Proyectos 2025',
        description:
          'Exposición de proyectos estudiantiles de todos los programas académicos.',
        date: '2025-05-15',
        time: '09:00 AM',
        location: 'Auditorio Principal',
        type: 'Académico',
      },
      {
        id: 2,
        title: 'Conferencia: Innovación Tecnológica',
        description:
          'Charla magistral sobre las últimas tendencias en tecnología.',
        date: '2025-03-20',
        time: '02:00 PM',
        location: 'Sala de Conferencias',
        type: 'Conferencia',
      },
    ];

    try {
      return (await this.fetchJSON('src/data/events.json')) || defaultEvents;
    } catch {
      return defaultEvents;
    }
  }

  /**
   * Obtiene testimonios
   */
  static async getTestimonials() {
    const defaultTestimonials = [
      {
        id: 1,
        name: 'Ana Martínez',
        program: 'Ingeniería de Sistemas',
        year: '2023',
        message:
          'La formación recibida me permitió conseguir empleo inmediatamente después de graduarme.',
        image: 'src/assets/images/testimonials/ana-martinez.jpg',
      },
      {
        id: 2,
        name: 'Juan Pérez',
        program: 'Administración de Empresas',
        year: '2022',
        message:
          'Los conocimientos adquiridos me ayudaron a emprender mi propia empresa.',
        image: 'src/assets/images/testimonials/juan-perez.jpg',
      },
    ];

    try {
      return (
        (await this.fetchJSON('src/data/testimonials.json')) ||
        defaultTestimonials
      );
    } catch {
      return defaultTestimonials;
    }
  }

  /**
   * Obtiene estadísticas de la institución
   */
  static async getStatistics() {
    const defaultStats = {
      students: 2500,
      graduates: 5000,
      programs: 8,
      faculty: 120,
      yearsActive: new Date().getFullYear() - 1985,
    };

    try {
      return (await this.fetchJSON('src/data/statistics.json')) || defaultStats;
    } catch {
      return defaultStats;
    }
  }

  /**
   * Datos por defecto de la institución
   */
  static getDefaultInstitutionData() {
    return {
      programs: [],
      faculty: [],
      news: [],
      events: [],
      testimonials: [],
      statistics: {},
    };
  }

  /**
   * Fetch JSON con cache, retry y timeout
   */
  static async fetchJSON(url, maxRetries = 2) {
    if (this.cache.has(url)) {
      return this.cache.get(url);
    }

    for (let attempt = 1; attempt <= maxRetries; attempt++) {
      try {
        console.log(
          `📡 Cargando datos desde ${url} (intento ${attempt}/${maxRetries})`
        );

        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 8000); // 8 segundos timeout

        const response = await fetch(url, {
          signal: controller.signal,
          cache: 'default',
        });

        clearTimeout(timeoutId);

        if (!response.ok) {
          throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }

        const data = await response.json();
        this.cache.set(url, data);

        console.log(`✅ Datos cargados exitosamente desde ${url}`);
        return data;
      } catch (error) {
        console.warn(
          `⚠️ Intento ${attempt} fallido para ${url}:`,
          error.message
        );

        if (attempt === maxRetries) {
          console.log(
            `❌ Todos los intentos fallaron para ${url}, usando datos por defecto`
          );
          return null;
        }

        // Esperar antes del siguiente intento
        await new Promise((resolve) => setTimeout(resolve, 1000 * attempt));
      }
    }

    return null;
  }

  /**
   * Getters para acceso a datos
   */
  static getConfig(key = null) {
    return key ? this.config[key] : this.config;
  }

  static getInstitutionData(key = null) {
    return key ? this.institutionData[key] : this.institutionData;
  }

  /**
   * Actualiza configuración
   */
  static updateConfig(newConfig) {
    this.config = { ...this.config, ...newConfig };
  }

  /**
   * Limpia el cache
   */
  static clearCache() {
    this.cache.clear();
    console.log('🧹 Cache de datos limpiado');
  }

  /**
   * Obtiene estadísticas del cache
   */
  static getCacheStats() {
    return {
      entries: this.cache.size,
      keys: Array.from(this.cache.keys()),
    };
  }
}

// Hacer disponible globalmente
window.DataManager = DataManager;
