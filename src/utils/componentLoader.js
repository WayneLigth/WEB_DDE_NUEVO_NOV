/**
 * Component Loader - Sistema de Carga de Componentes
 * Permite cargar componentes HTML de forma dinámica
 */

class ComponentLoader {
  static cache = new Map();
  static loadingPromises = new Map();

  /**
   * Carga un componente HTML desde un archivo
   * @param {string} elementId - ID del elemento donde cargar el componente
   * @param {string} componentName - Nombre del archivo del componente
   * @param {Object} data - Datos para pasar al componente
   */
  static async loadComponent(elementId, componentName, data = {}) {
    try {
      const element = document.getElementById(elementId);
      if (!element) {
        throw new Error(`Elemento con ID "${elementId}" no encontrado`);
      }

      // Verificar si ya se está cargando este componente
      const cacheKey = `${componentName}`;
      if (this.loadingPromises.has(cacheKey)) {
        const cachedContent = await this.loadingPromises.get(cacheKey);
        this.renderComponent(element, cachedContent, data);
        return;
      }

      // Crear promesa de carga
      const loadingPromise = this.fetchComponent(componentName);
      this.loadingPromises.set(cacheKey, loadingPromise);

      // Cargar y renderizar componente
      const content = await loadingPromise;
      this.renderComponent(element, content, data);

      console.log(`✅ Componente "${componentName}" cargado en "${elementId}"`);
    } catch (error) {
      console.error(`❌ Error cargando componente "${componentName}":`, error);
      this.renderError(elementId, componentName, error.message);
    }
  }

  /**
   * Obtiene el contenido del componente desde el archivo
   * @param {string} componentName - Nombre del componente
   */
  static async fetchComponent(componentName) {
    const componentPath = `src/components/${componentName}.html`;

    try {
      const response = await fetch(componentPath, {
        method: 'GET',
        cache: 'default',
        timeout: 10000, // 10 segundos timeout
      });

      if (!response.ok) {
        throw new Error(`HTTP ${response.status}: ${response.statusText}`);
      }

      const content = await response.text();

      // Validar que el contenido no esté vacío
      if (!content || content.trim().length === 0) {
        throw new Error('Contenido del componente está vacío');
      }

      // Cachear el contenido
      this.cache.set(componentName, content);

      return content;
    } catch (error) {
      console.error(`❌ Error cargando componente "${componentName}":`, error);

      // Intentar cargar un componente de fallback
      const fallbackContent = this.getFallbackContent(componentName);
      return fallbackContent;
    }
  }

  /**
   * Genera contenido de fallback para componentes que fallan
   */
  static getFallbackContent(componentName) {
    return `
            <div class="component-error" style="
                background: #ffe6e6; 
                border: 1px solid #ff9999; 
                padding: 20px; 
                margin: 10px 0; 
                border-radius: 5px;
                text-align: center;
            ">
                <h3>⚠️ Error de Carga</h3>
                <p>No se pudo cargar el componente "${componentName}"</p>
                <button onclick="window.location.reload()" style="
                    background: #007bff; 
                    color: white; 
                    border: none; 
                    padding: 10px 20px; 
                    border-radius: 3px; 
                    cursor: pointer;
                ">Recargar Página</button>
            </div>
        `;
  }

  /**
   * Renderiza el componente en el elemento
   * @param {HTMLElement} element - Elemento donde renderizar
   * @param {string} content - Contenido HTML del componente
   * @param {Object} data - Datos para interpolar
   */
  static renderComponent(element, content, data = {}) {
    // Verificar si el elemento ya tiene contenido y es del mismo tipo
    const componentId = element.id;
    
    // Permitir recargar siempre para el contenedor de subdirectores
    const isSubdirectorContainer = componentId === 'subdirector-container';
    
    if (!isSubdirectorContainer && 
        element.hasAttribute('data-component-loaded') && 
        element.getAttribute('data-component-loaded') === 'true') {
      console.log(`🔄 Componente ya cargado en "${componentId}", saltando renderizado`);
      return;
    }

    // Interpolar datos en el template
    const processedContent = this.interpolateTemplate(content, data);

    // Insertar contenido
    element.innerHTML = processedContent;

    // Marcar como cargado (excepto para subdirector-container que necesita recargarse)
    if (componentId !== 'subdirector-container') {
      element.setAttribute('data-component-loaded', 'true');
    }

    // Procesar scripts del componente
    this.processComponentScripts(element);

    // Disparar evento de componente cargado
    this.dispatchComponentLoadedEvent(element);
  }

  /**
   * Interpola datos en el template usando sintaxis {{variable}}
   * @param {string} template - Template HTML
   * @param {Object} data - Datos a interpolar
   */
  static interpolateTemplate(template, data) {
    return template.replace(/\{\{(\w+)\}\}/g, (match, key) => {
      return data.hasOwnProperty(key) ? data[key] : match;
    });
  }

  /**
   * Procesa y ejecuta scripts dentro del componente
   * @param {HTMLElement} element - Elemento del componente
   */
  static processComponentScripts(element) {
    const scripts = element.querySelectorAll('script');

    scripts.forEach((script) => {
      const newScript = document.createElement('script');

      // Copiar atributos
      Array.from(script.attributes).forEach((attr) => {
        newScript.setAttribute(attr.name, attr.value);
      });

      // Copiar contenido
      newScript.textContent = script.textContent;

      // Reemplazar script original
      script.parentNode.replaceChild(newScript, script);
    });
  }

  /**
   * Dispara evento personalizado cuando un componente se carga
   * @param {HTMLElement} element - Elemento del componente
   */
  static dispatchComponentLoadedEvent(element) {
    const event = new CustomEvent('componentLoaded', {
      detail: { element },
      bubbles: true,
    });
    element.dispatchEvent(event);
  }

  /**
   * Renderiza un mensaje de error
   * @param {string} elementId - ID del elemento
   * @param {string} componentName - Nombre del componente
   * @param {string} errorMessage - Mensaje de error
   */
  static renderError(elementId, componentName, errorMessage) {
    const element = document.getElementById(elementId);
    if (!element) return;

    element.innerHTML = `
            <div class="component-error">
                <div class="error-icon">⚠️</div>
                <h3>Error de Componente</h3>
                <p><strong>Componente:</strong> ${componentName}</p>
                <p><strong>Error:</strong> ${errorMessage}</p>
                <p class="error-suggestion">
                    Verifica que el archivo <code>src/components/${componentName}.html</code> existe.
                </p>
            </div>
        `;

    element.classList.add('component-error-container');
  }

  /**
   * Recarga un componente específico
   * @param {string} elementId - ID del elemento
   * @param {string} componentName - Nombre del componente
   * @param {Object} data - Nuevos datos
   */
  static async reloadComponent(elementId, componentName, data = {}) {
    // Limpiar cache
    this.cache.delete(componentName);
    this.loadingPromises.delete(componentName);

    // Recargar
    await this.loadComponent(elementId, componentName, data);
  }

  /**
   * Carga múltiples componentes en paralelo
   * @param {Array} components - Array de objetos {elementId, componentName, data}
   */
  static async loadMultipleComponents(components) {
    const loadPromises = components.map((comp) =>
      this.loadComponent(comp.elementId, comp.componentName, comp.data || {})
    );

    await Promise.allSettled(loadPromises);
  }

  /**
   * Obtiene estadísticas del cache
   */
  static getCacheStats() {
    return {
      cached: this.cache.size,
      loading: this.loadingPromises.size,
      components: Array.from(this.cache.keys()),
    };
  }

  /**
   * Limpia el cache de componentes
   */
  static clearCache() {
    this.cache.clear();
    this.loadingPromises.clear();
    console.log('🧹 Cache de componentes limpiado');
  }
}

// Hacer disponible globalmente
window.ComponentLoader = ComponentLoader;
