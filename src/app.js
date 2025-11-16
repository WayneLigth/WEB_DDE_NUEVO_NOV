/**
 * Aplicación Principal - Sistema de Componentes
 * Institución Educativa
 */

class InstitutionApp {
  constructor() {
    this.components = [];
    this.isLoaded = false;
    this.eventsInitialized = false;
    this.init();
  }

  /**
   * Inicializa la aplicación
   */
  async init() {
    try {
      this.showLoadingSpinner();

      // Cargar datos de configuración
      await DataManager.loadConfig();

      // Cargar todos los componentes
      await this.loadAllComponents();

      // Inicializar eventos globales (solo una vez)
      if (!this.eventsInitialized) {
        this.initGlobalEvents();
        this.initCarouselHealthCheck();
        this.eventsInitialized = true;
      }

      this.hideLoadingSpinner();
      this.isLoaded = true;

      console.log('✅ Aplicación cargada correctamente');
    } catch (error) {
      console.error('❌ Error al cargar la aplicación:', error);
      this.showError(
        'Error al cargar la aplicación. Recargando en 3 segundos...'
      );
      // Auto-reload en caso de error
      setTimeout(() => {
        window.location.reload();
      }, 3000);
    }
  }

  /**
   * Carga todos los componentes de la aplicación
   */
  async loadAllComponents() {
    const componentsToLoad = [
      { id: 'navigation-component', file: 'navigation' },
      { id: 'main-carousel-component', file: 'main-carousel' },
      { id: 'secondary-carousel-component', file: 'secondary-carousel' },
      { id: 'direccion-news-component', file: 'direccion-news' },
      { id: 'subdireccion-regular-component', file: 'subdireccion-regular-news' },
      { id: 'subdireccion-alternativa-component', file: 'subdireccion-alternativa-news' },
      { id: 'subdireccion-superior-component', file: 'subdireccion-superior-news' },
      { id: 'prevencion-trata-component', file: 'prevencion-trata' },
      { id: 'rendicion-cuentas-component', file: 'rendicion-cuentas' },
      { id: 'footer-component', file: 'footer' },
      { id: 'social-sidebar-component', file: 'social-sidebar' },
    ];

    // Cargar componentes en paralelo para mejor rendimiento
    const loadPromises = componentsToLoad.map((component) =>
      ComponentLoader.loadComponent(component.id, component.file)
    );

    await Promise.all(loadPromises);
  }

  /**
   * Inicializa el sistema de monitoreo del carrusel
   */
  initCarouselHealthCheck() {
    // Verificar el estado del carrusel cada 30 segundos
    setInterval(() => {
      this.checkCarouselHealth();
    }, 30000);

    // También verificar cuando la página gana foco (usuario vuelve a la pestaña)
    document.addEventListener('visibilitychange', () => {
      if (!document.hidden) {
        setTimeout(() => {
          this.checkCarouselHealth();
        }, 1000);
      }
    });

    console.log('🔍 Sistema de monitoreo del carrusel inicializado');
  }

  /**
   * Verifica la salud de ambos carruseles y los reinicia si es necesario
   */
  checkCarouselHealth() {
    // Verificar carrusel principal
    this.checkMainCarouselHealth();
    
    // Verificar carrusel secundario
    this.checkSecondaryCarouselHealth();
  }

  /**
   * Verifica la salud del carrusel principal
   */
  checkMainCarouselHealth() {
    const carouselElement = document.getElementById('mainCarouselModerno');
    if (!carouselElement) return;

    // Verificar si el carrusel está visible pero no funciona
    const isVisible = carouselElement.offsetHeight > 0 && carouselElement.offsetWidth > 0;
    const hasInstance = window.mainCarouselInstance;

    if (isVisible && !hasInstance) {
      console.warn('⚠️ Carrusel principal visible pero sin instancia, reinicializando...');
      
      // Disparar evento de recarga del componente
      const event = new CustomEvent('componentLoaded', {
        detail: { element: { id: 'main-carousel-component' } }
      });
      document.dispatchEvent(event);
    } else if (hasInstance) {
      // Verificar si las imágenes están cargadas
      const slides = carouselElement.querySelectorAll('.carousel-slide img');
      let brokenImages = 0;
      
      slides.forEach(img => {
        if (!img.complete || img.naturalHeight === 0) {
          brokenImages++;
        }
      });

      if (brokenImages > 0) {
        console.warn(`⚠️ ${brokenImages} imágenes rotas detectadas en el carrusel principal`);
      }
    }
  }

  /**
   * Verifica la salud del carrusel secundario
   */
  checkSecondaryCarouselHealth() {
    const carouselElement = document.getElementById('secondaryCarouselModerno');
    if (!carouselElement) return;

    // Verificar si el carrusel está visible pero no funciona
    const isVisible = carouselElement.offsetHeight > 0 && carouselElement.offsetWidth > 0;
    const hasInstance = window.secondaryCarouselInstance;

    if (isVisible && !hasInstance) {
      console.warn('⚠️ Carrusel secundario visible pero sin instancia, reinicializando...');
      
      // Disparar evento de recarga del componente
      const event = new CustomEvent('componentLoaded', {
        detail: { element: { id: 'secondary-carousel-component' } }
      });
      document.dispatchEvent(event);
    } else if (hasInstance) {
      // Verificar si las imágenes están cargadas
      const slides = carouselElement.querySelectorAll('.carousel-slide img');
      let brokenImages = 0;
      
      slides.forEach(img => {
        if (!img.complete || img.naturalHeight === 0) {
          brokenImages++;
        }
      });

      if (brokenImages > 0) {
        console.warn(`⚠️ ${brokenImages} imágenes rotas detectadas en el carrusel secundario`);
      }
    }
  }

  /**
   * Inicializa eventos globales de la aplicación
   */
  initGlobalEvents() {
    // Evento para navegación suave
    document.addEventListener('click', (e) => {
      if (e.target.matches('a[href^="#"]')) {
        e.preventDefault();
        const targetId = e.target.getAttribute('href').substring(1);
        console.log('🔗 Click en enlace:', targetId);
        
        // Manejo especial para la sección del subdirector
        if (targetId === 'subdirector-regular') {
          console.log('🎯 Navegando a subdirector-regular');
          this.showSubdirectorSection('regular');
          return;
        }
        
        if (targetId === 'subdirector-alternativa') {
          console.log('🎯 Navegando a subdirector-alternativa');
          this.showSubdirectorSection('alternativa');
          return;
        }
        
        if (targetId === 'subdirector-superior') {
          console.log('🎯 Navegando a subdirector-superior');
          this.showSubdirectorSection('superior');
          return;
        }
        
        // Manejo especial para la página "Saber Más"
        if (targetId === 'saber-mas-page') {
          console.log('🎯 Navegando a saber-mas-page');
          this.showSaberMasPage();
          return;
        }
        
        const targetElement = document.getElementById(targetId);

        if (targetElement) {
          // Asegurar que las secciones especiales estén ocultas al navegar a otras secciones
          this.hideSubdirectorSection();
          this.hideSaberMasPage();
          
          targetElement.scrollIntoView({
            behavior: 'smooth',
            block: 'start',
          });
        }
      }
    });

    // Evento para manejo de formularios
    document.addEventListener('submit', (e) => {
      if (e.target.matches('form')) {
        this.handleFormSubmission(e);
      }
    });

    // Evento de scroll para efectos
    window.addEventListener(
      'scroll',
      this.throttle(() => {
        this.handleScroll();
      }, 16)
    ); // ~60fps

    // Evento de resize
    window.addEventListener(
      'resize',
      this.debounce(() => {
        this.handleResize();
      }, 250)
    );
  }

  /**
   * Maneja el envío de formularios
   */
  handleFormSubmission(event) {
    event.preventDefault();
    const form = event.target;
    const formData = new FormData(form);

    // Aquí puedes agregar lógica específica para cada tipo de formulario
    console.log('Formulario enviado:', Object.fromEntries(formData));

    // Mostrar mensaje de confirmación
    this.showMessage('Formulario enviado correctamente', 'success');
  }

  /**
   * Maneja eventos de scroll
   */
  handleScroll() {
    const scrollTop = window.pageYOffset || document.documentElement.scrollTop;

    // Navegación suave ya no necesita el header
    // Se mantiene la funcionalidad de animaciones de scroll
    this.animateOnScroll();
  }

  /**
   * Maneja eventos de resize
   */
  handleResize() {
    // Aquí puedes agregar lógica para responsive design
    console.log('Ventana redimensionada');
  }

  /**
   * Anima elementos cuando entran en el viewport
   */
  animateOnScroll() {
    const elements = document.querySelectorAll('[data-animate]');

    elements.forEach((element) => {
      if (
        this.isInViewport(element) &&
        !element.classList.contains('animated')
      ) {
        element.classList.add('animated');
      }
    });
  }

  /**
   * Verifica si un elemento está en el viewport
   */
  isInViewport(element) {
    const rect = element.getBoundingClientRect();
    return (
      rect.top >= 0 &&
      rect.left >= 0 &&
      rect.bottom <=
        (window.innerHeight || document.documentElement.clientHeight) &&
      rect.right <= (window.innerWidth || document.documentElement.clientWidth)
    );
  }

  /**
   * Muestra el spinner de carga
   */
  showLoadingSpinner() {
    const spinner = document.getElementById('loading-spinner');
    if (spinner) {
      spinner.style.display = 'flex';
    }
  }

  /**
   * Oculta el spinner de carga
   */
  hideLoadingSpinner() {
    const spinner = document.getElementById('loading-spinner');
    if (spinner) {
      spinner.style.display = 'none';
    }
  }

  /**
   * Muestra un mensaje al usuario
   */
  showMessage(message, type = 'info') {
    const messageDiv = document.createElement('div');
    messageDiv.className = `app-message app-message--${type}`;
    messageDiv.textContent = message;

    document.body.appendChild(messageDiv);

    // Auto-remover después de 3 segundos
    setTimeout(() => {
      messageDiv.remove();
    }, 3000);
  }

  /**
   * Muestra un error
   */
  showError(message) {
    this.showMessage(message, 'error');
  }

  /**
   * Utility: Throttle function
   */
  throttle(func, limit) {
    let inThrottle;
    return function () {
      const args = arguments;
      const context = this;
      if (!inThrottle) {
        func.apply(context, args);
        inThrottle = true;
        setTimeout(() => (inThrottle = false), limit);
      }
    };
  }

  /**
   * Utility: Debounce function
   */
  debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
      const later = () => {
        clearTimeout(timeout);
        func(...args);
      };
      clearTimeout(timeout);
      timeout = setTimeout(later, wait);
    };
  }

  /**
   * Función de recuperación automática ultra-conservadora
   */
  setupAutoRecovery() {
    // Solo detectar errores JavaScript críticos (no AJAX)
    window.addEventListener('error', (event) => {
      // Solo actuar en errores realmente críticos
      if (
        event.error &&
        event.error.message &&
        event.error.message.includes('Cannot read properties')
      ) {
        console.error('❌ Error crítico detectado:', event.error);
        setTimeout(() => {
          window.location.reload();
        }, 10000); // 10 segundos de espera
      }
    });

    // Verificar estado solo muy ocasionalmente
    setInterval(() => {
      this.healthCheck();
    }, 300000); // Cada 5 minutos (no 60 segundos)
  }

  /**
   * Manejo de errores críticos
   */
  handleCriticalError(error) {
    console.error('🚨 Error crítico detectado:', error);

    // Mostrar mensaje amigable al usuario
    this.showError(`
            🔄 Actualizando página automáticamente...<br>
            <small>El sistema se está optimizando para una mejor experiencia.</small>
        `);

    // Recargar automáticamente después de 3 segundos (menos tiempo)
    setTimeout(() => {
      window.location.reload();
    }, 3000);
  }

  /**
   * Verificación de salud ultra-conservadora (solo emergencias)
   */
  healthCheck() {
    // Solo verificar si la página está completamente vacía
    const body = document.body;
    const hasContent =
      body && body.innerHTML && body.innerHTML.trim().length > 1000;

    // Solo recargar si no hay absolutamente nada en la página
    if (!hasContent) {
      console.warn('⚠️ Página completamente vacía detectada');
      setTimeout(() => {
        window.location.reload();
      }, 5000); // 5 segundos de espera
    }
  }

  /**
   * Muestra la sección del subdirector en pantalla completa
   * @param {string} tipo - Tipo de subdirección: 'regular', 'alternativa', 'superior'
   */
  async showSubdirectorSection(tipo = 'regular') {
    console.log(`🔍 Iniciando showSubdirectorSection para: ${tipo}...`);
    
    // Ocultar el contenido principal
    const mainContent = document.querySelector('.main-content');
    const footer = document.querySelector('#footer-component');
    const socialSidebar = document.querySelector('#social-sidebar-component');
    
    if (mainContent) {
      mainContent.style.display = 'none';
      console.log('✅ Main content ocultado');
    }
    if (footer) {
      footer.style.display = 'none';
      console.log('✅ Footer ocultado');
    }
    if (socialSidebar) {
      socialSidebar.style.display = 'none';
      console.log('✅ Social sidebar ocultado');
    }
    
    // Asegurar que el navbar permanezca visible
    const navbar = document.getElementById('navigation-component');
    if (navbar) {
      navbar.style.display = 'block';
      navbar.style.zIndex = '1000';
      console.log('✅ Navbar mantenido visible');
    }
    
    // Mostrar el contenedor de subdirectores
    const container = document.getElementById('subdirector-container');
    if (container) {
      container.classList.add('active');
      container.style.display = 'block';
    }
    
    // Cargar el componente específico del subdirector
    try {
      console.log(`📁 Cargando componente: subdirector-${tipo}-pages`);
      await ComponentLoader.loadComponent(
        'subdirector-container',
        `subdirector-${tipo}-pages`
      );
      console.log(`✅ Componente subdirector-${tipo}-pages cargado exitosamente`);
      
      // Mostrar la sección específica después de cargar
      const subdirectorId = `subdirector-${tipo}`;
      console.log(`🔍 Buscando sección: ${subdirectorId}`);
      const subdirectorSection = document.getElementById(subdirectorId);
      
      if (subdirectorSection) {
        subdirectorSection.classList.add('active');
        subdirectorSection.style.display = 'block';
        
        // Asegurar nuevamente que el navbar esté visible después de cargar el contenido
        const navbar = document.getElementById('navigation-component');
        if (navbar) {
          navbar.style.display = 'block';
          navbar.style.zIndex = '1000';
        }
        
        // Scroll al top
        window.scrollTo({ top: 0, behavior: 'smooth' });
        
        console.log(`✅ Sección ${subdirectorId} cargada y mostrada dinámicamente`);
      } else {
        console.error(`❌ Sección ${subdirectorId} no encontrada después de cargar`);
      }
    } catch (error) {
      console.error(`❌ Error cargando subdirector ${tipo}:`, error);
    }
    
    // IMPORTANTE: No bloquear el scroll del body
    document.body.style.overflow = 'auto'; // Permitir scroll
    document.documentElement.style.overflow = 'auto'; // Permitir scroll en html también
    
    console.log('✅ Sección del subdirector mostrada');
    console.log('🔍 Clases de la sección:', subdirectorSection.className);
    console.log('🔍 Display de la sección:', subdirectorSection.style.display);
    
    // Scroll al top
    window.scrollTo({ top: 0, behavior: 'smooth' });
    
    // Agregar evento al botón de volver
    const backButton = document.getElementById('back-to-home');
    if (backButton) {
      backButton.onclick = () => this.hideSubdirectorSection();
      console.log('✅ Botón de volver configurado');
    } else {
      console.warn('⚠️ Botón de volver no encontrado');
    }
    
    // Configurar botón "Saber Más" con múltiples intentos
    this.initSaberMasButton();
    
    // Backup: configurar el botón también con setTimeout
    setTimeout(() => {
      this.initSaberMasButton();
    }, 500);
    
    // Backup adicional: agregar listener directo al documento
    document.addEventListener('click', function(e) {
      if (e.target && (e.target.id === 'saber-mas-btn' || e.target.closest('#saber-mas-btn'))) {
        e.preventDefault();
        console.log('🖱️ Click detectado en botón Saber Más (backup)');
        
        const saberMasSection = document.getElementById('saber-mas-section');
        const btn = document.getElementById('saber-mas-btn');
        
        if (saberMasSection && btn) {
          const isExpanded = saberMasSection.classList.contains('expanded');
          
          if (isExpanded) {
            saberMasSection.classList.remove('expanded');
            btn.classList.remove('expanded');
            btn.innerHTML = '<i class="fas fa-chevron-down"></i> Saber Más';
          } else {
            saberMasSection.classList.add('expanded');
            btn.classList.add('expanded');
            btn.innerHTML = '<i class="fas fa-chevron-up"></i> Saber Menos';
          }
        }
      }
    });
    
    console.log('🎉 Sección del subdirector mostrada completamente');
  }

  /**
   * Inicializa la funcionalidad del botón "Saber Más"
   */
  initSaberMasButton() {
    console.log('🔍 Inicializando botón Saber Más...');
    
    // Esperar un poco para asegurar que el DOM esté listo
    setTimeout(() => {
      const saberMasBtn = document.getElementById('saber-mas-btn');
      const saberMasSection = document.getElementById('saber-mas-section');
      
      console.log('🔍 Botón encontrado:', !!saberMasBtn);
      console.log('🔍 Sección encontrada:', !!saberMasSection);
      
      if (saberMasBtn && saberMasSection) {
        // Remover listeners anteriores si existen
        saberMasBtn.replaceWith(saberMasBtn.cloneNode(true));
        const newSaberMasBtn = document.getElementById('saber-mas-btn');
        
        newSaberMasBtn.addEventListener('click', function(e) {
          e.preventDefault();
          console.log('🖱️ Click en botón Saber Más');
          
          const isExpanded = saberMasSection.classList.contains('expanded');
          console.log('🔍 Estado actual expandido:', isExpanded);
          console.log('🔍 Clases actuales de la sección:', saberMasSection.className);
          console.log('🔍 Display actual de la sección:', window.getComputedStyle(saberMasSection).display);
          
          if (isExpanded) {
            // Contraer
            saberMasSection.classList.remove('expanded');
            newSaberMasBtn.classList.remove('expanded');
            newSaberMasBtn.innerHTML = '<i class="fas fa-chevron-down"></i> Saber Más';
            
            // Forzar el ocultamiento con estilos directos como backup
            saberMasSection.style.display = 'none';
            saberMasSection.style.opacity = '0';
            
            console.log('📉 Sección contraída');
          } else {
            // Expandir
            saberMasSection.classList.add('expanded');
            newSaberMasBtn.classList.add('expanded');
            newSaberMasBtn.innerHTML = '<i class="fas fa-chevron-up"></i> Saber Menos';
            
            // Forzar la visualización con estilos directos como backup
            saberMasSection.style.display = 'block';
            saberMasSection.style.opacity = '1';
            saberMasSection.style.visibility = 'visible';
            
            console.log('📈 Sección expandida');
            console.log('🔍 Clases después de expandir:', saberMasSection.className);
            console.log('🔍 Display después de expandir:', window.getComputedStyle(saberMasSection).display);
            console.log('🔍 Visibilidad después de expandir:', window.getComputedStyle(saberMasSection).visibility);
            
            // Scroll suave hacia la sección expandida después de la animación
            setTimeout(() => {
              const buttonRect = newSaberMasBtn.getBoundingClientRect();
              const scrollTop = window.pageYOffset + buttonRect.bottom + 20;
              
              window.scrollTo({
                top: scrollTop,
                behavior: 'smooth'
              });
            }, 300);
          }
        });
        
        console.log('✅ Botón "Saber Más" configurado correctamente');
      } else {
        console.error('❌ No se encontraron elementos del "Saber Más"');
        if (!saberMasBtn) console.error('❌ Botón saber-mas-btn no encontrado');
        if (!saberMasSection) console.error('❌ Sección saber-mas-section no encontrada');
      }
    }, 100);
  }

  /**
   * Oculta la sección del subdirector y restaura la página principal
   */
  hideSubdirectorSection() {
    console.log('🔍 Iniciando hideSubdirectorSection...');
    
    // Ocultar el contenedor de subdirectores completo
    const container = document.getElementById('subdirector-container');
    if (container) {
      container.classList.remove('active');
      container.style.display = 'none';
      // Limpiar el contenido para evitar acumulación
      container.innerHTML = '';
      console.log('✅ Contenedor de subdirectores ocultado y limpiado');
    }
    
    // Mostrar el contenido principal
    const mainContent = document.querySelector('.main-content');
    const footer = document.querySelector('#footer-component');
    const socialSidebar = document.querySelector('#social-sidebar-component');
    
    if (mainContent) {
      mainContent.style.display = 'block';
      console.log('✅ Main content mostrado');
    }
    if (footer) {
      footer.style.display = 'block';
      console.log('✅ Footer mostrado');
    }
    if (socialSidebar) {
      socialSidebar.style.display = 'block';
      console.log('✅ Social sidebar mostrado');
    }
    
    // Scroll al top suavemente
    window.scrollTo({ top: 0, behavior: 'smooth' });
    
    console.log('🏠 Regresado a la página principal');
  }

  /**
   * Muestra la página "Saber Más" en pantalla completa
   */
  showSaberMasPage() {
    console.log('🔍 Iniciando showSaberMasPage...');
    
    // Ocultar otros contenidos
    this.hideSubdirectorSection();
    
    const mainContent = document.querySelector('.main-content');
    const footer = document.querySelector('#footer-component');
    const socialSidebar = document.querySelector('#social-sidebar-component');
    
    if (mainContent) mainContent.style.display = 'none';
    if (footer) footer.style.display = 'none';
    if (socialSidebar) socialSidebar.style.display = 'none';
    
    // Mostrar la página "Saber Más"
    const saberMasPage = document.getElementById('saber-mas-page');
    if (saberMasPage) {
      saberMasPage.classList.add('active');
      saberMasPage.style.display = 'block';
      
      // Permitir scroll
      document.body.style.overflow = 'auto';
      document.documentElement.style.overflow = 'auto';
      
      // Scroll al top
      window.scrollTo({ top: 0, behavior: 'smooth' });
      
      // Configurar botón de regreso
      const backButton = document.getElementById('back-to-subdirector');
      if (backButton) {
        backButton.onclick = () => this.showSubdirectorSection();
      }
      
      console.log('✅ Página Saber Más mostrada');
    } else {
      console.error('❌ Página Saber Más no encontrada');
    }
  }

  /**
   * Oculta la página "Saber Más"
   */
  hideSaberMasPage() {
    const saberMasPage = document.getElementById('saber-mas-page');
    if (saberMasPage) {
      saberMasPage.classList.remove('active');
      saberMasPage.style.display = 'none';
    }
  }
}

// Funciones globales para navegación (llamadas desde los componentes)
function navegarASaberMas() {
  console.log('🔗 Navegando a Saber Más - Regular');
  if (window.app && typeof window.app.showSaberMasPage === 'function') {
    window.app.showSaberMasPage();
  } else {
    console.error('❌ Función showSaberMasPage no encontrada en window.app');
  }
}

function navegarASaberMasAlternativa() {
  console.log('🔗 Navegando a Saber Más - Alternativa');
  if (window.app && typeof window.app.showSaberMasPage === 'function') {
    window.app.showSaberMasPage();
  } else {
    console.error('❌ Función showSaberMasPage no encontrada en window.app');
  }
}

function navegarASaberMasSuperior() {
  console.log('🔗 Navegando a Saber Más - Superior');
  if (window.app && typeof window.app.showSaberMasPage === 'function') {
    window.app.showSaberMasPage();
  } else {
    console.error('❌ Función showSaberMasPage no encontrada en window.app');
  }
}

function volverAInicio() {
  console.log('🏠 Volviendo al inicio');
  if (window.app && typeof window.app.hideSubdirectorSection === 'function') {
    window.app.hideSubdirectorSection();
  } else {
    console.error('❌ Función hideSubdirectorSection no encontrada en window.app');
  }
}

// Inicializar la aplicación cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
  window.app = new InstitutionApp();

  // TEMPORALMENTE DESACTIVADO - Auto-recovery demasiado agresivo
  // window.app.setupAutoRecovery();
});

// Exportar para uso global
window.InstitutionApp = InstitutionApp;
