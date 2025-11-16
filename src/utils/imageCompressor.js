/**
 * Compresor automático de imágenes para el sistema DDE
 * Comprime imágenes ANTES de enviarlas al servidor
 * Permite subir hasta 10 imágenes respetando el límite de 8MB de PHP
 */

class ImageCompressor {
  /**
   * Comprime una imagen automáticamente
   * @param {File} file - Archivo de imagen original
   * @param {number} targetSizeMB - Tamaño objetivo en MB (default: 1.2MB para caber 10 en 8MB)
   * @param {number} quality - Calidad inicial (0-1, default: 0.8)
   * @returns {Promise<File>} Archivo comprimido
   */
  static async compressImage(file, targetSizeMB = 1.2, quality = 0.8) {
    return new Promise((resolve, reject) => {
      // Si no es imagen, retornar sin comprimir (PDFs, etc)
      if (!file.type.startsWith('image/')) {
        console.log(`📄 Archivo ${file.name} no es imagen, no se comprime`);
        resolve(file);
        return;
      }

      const targetSizeBytes = targetSizeMB * 1024 * 1024;
      const originalSizeKB = (file.size / 1024).toFixed(2);

      // Si ya es pequeña, no comprimir
      if (file.size <= targetSizeBytes) {
        console.log(`✅ ${file.name} ya es pequeña (${originalSizeKB} KB), no necesita compresión`);
        resolve(file);
        return;
      }

      console.log(`🗜️ Comprimiendo ${file.name} (${originalSizeKB} KB)...`);

      const reader = new FileReader();
      reader.readAsDataURL(file);

      reader.onload = (event) => {
        const img = new Image();
        img.src = event.target.result;

        img.onload = () => {
          const canvas = document.createElement('canvas');
          let width = img.width;
          let height = img.height;

          // Redimensionar si es muy grande
          const maxDimension = 1920; // Full HD
          if (width > maxDimension || height > maxDimension) {
            if (width > height) {
              height = Math.round((height / width) * maxDimension);
              width = maxDimension;
            } else {
              width = Math.round((width / height) * maxDimension);
              height = maxDimension;
            }
          }

          canvas.width = width;
          canvas.height = height;

          const ctx = canvas.getContext('2d');
          ctx.fillStyle = '#FFFFFF'; // Fondo blanco para JPGs
          ctx.fillRect(0, 0, width, height);
          ctx.drawImage(img, 0, 0, width, height);

          // Intentar comprimir con diferentes calidades hasta alcanzar el tamaño objetivo
          const tryCompress = (currentQuality) => {
            canvas.toBlob(
              (blob) => {
                if (!blob) {
                  reject(new Error('Error al comprimir imagen'));
                  return;
                }

                const compressedSizeKB = (blob.size / 1024).toFixed(2);
                const savedPercent = ((1 - blob.size / file.size) * 100).toFixed(1);

                // Si el blob es suficientemente pequeño o la calidad es muy baja, aceptarlo
                if (blob.size <= targetSizeBytes || currentQuality <= 0.3) {
                  const compressedFile = new File([blob], file.name, {
                    type: 'image/jpeg',
                    lastModified: Date.now()
                  });

                  console.log(`✅ ${file.name} comprimida:`);
                  console.log(`   Original: ${originalSizeKB} KB`);
                  console.log(`   Comprimida: ${compressedSizeKB} KB`);
                  console.log(`   Ahorro: ${savedPercent}%`);
                  console.log(`   Calidad: ${Math.round(currentQuality * 100)}%`);

                  resolve(compressedFile);
                } else {
                  // Intentar con menor calidad
                  console.log(`   Probando calidad ${Math.round((currentQuality - 0.1) * 100)}%...`);
                  tryCompress(currentQuality - 0.1);
                }
              },
              'image/jpeg',
              currentQuality
            );
          };

          tryCompress(quality);
        };

        img.onerror = () => reject(new Error(`Error al cargar imagen: ${file.name}`));
      };

      reader.onerror = () => reject(new Error(`Error al leer archivo: ${file.name}`));
    });
  }

  /**
   * Comprime múltiples imágenes mostrando progreso
   * @param {FileList|Array} files - Lista de archivos
   * @param {Function} onProgress - Callback (current, total, fileName)
   * @returns {Promise<Array>} Array de archivos comprimidos
   */
  static async compressMultiple(files, onProgress = null) {
    const filesArray = Array.from(files);
    const compressed = [];
    let totalOriginal = 0;
    let totalCompressed = 0;

    console.log(`🗜️ Iniciando compresión de ${filesArray.length} archivo(s)...`);

    for (let i = 0; i < filesArray.length; i++) {
      const file = filesArray[i];
      totalOriginal += file.size;

      if (onProgress) {
        onProgress(i + 1, filesArray.length, file.name);
      }

      try {
        const compressedFile = await this.compressImage(file);
        compressed.push(compressedFile);
        totalCompressed += compressedFile.size;
      } catch (error) {
        console.error(`❌ Error al comprimir ${file.name}:`, error);
        // Si falla la compresión, usar archivo original
        compressed.push(file);
        totalCompressed += file.size;
      }
    }

    const totalOriginalMB = (totalOriginal / 1024 / 1024).toFixed(2);
    const totalCompressedMB = (totalCompressed / 1024 / 1024).toFixed(2);
    const savedPercent = ((1 - totalCompressed / totalOriginal) * 100).toFixed(1);

    console.log(`✅ Compresión completada:`);
    console.log(`   Total original: ${totalOriginalMB} MB`);
    console.log(`   Total comprimido: ${totalCompressedMB} MB`);
    console.log(`   Ahorro total: ${savedPercent}%`);

    return compressed;
  }

  /**
   * Valida que los archivos cumplan con los límites
   * @param {Array} files - Array de archivos
   * @param {string} tipoContenido - Tipo de contenido (noticias, eventos, circulares, etc)
   * @returns {Object} {valid: boolean, error: string|null}
   */
  static validateFiles(files, tipoContenido) {
    const limites = {
      'noticias': { max: 10, tipo: 'imagen', mensaje: 'Noticias permite máximo 10 imágenes' },
      'eventos': { max: 10, tipo: 'imagen', mensaje: 'Eventos permite máximo 10 imágenes' },
      'circulares': { max: 1, tipo: 'pdf', mensaje: 'Circulares permite máximo 1 archivo PDF' },
      'comunicados': { max: 1, tipo: 'pdf', mensaje: 'Comunicados permite máximo 1 archivo PDF' },
      'convocatorias': { max: 1, tipo: 'pdf', mensaje: 'Convocatorias permite máximo 1 archivo PDF' },
      'instructivos': { max: 1, tipo: 'pdf', mensaje: 'Instructivos permite máximo 1 archivo PDF' }
    };

    const limite = limites[tipoContenido] || { max: 10, tipo: 'imagen', mensaje: 'Máximo 10 archivos' };

    if (files.length > limite.max) {
      return {
        valid: false,
        error: `❌ ${limite.mensaje}. Has seleccionado ${files.length} archivo(s).`
      };
    }

    // Validar tipo de archivo
    if (limite.tipo === 'pdf') {
      const noPdf = files.filter(f => !f.type.includes('pdf'));
      if (noPdf.length > 0) {
        return {
          valid: false,
          error: `❌ Solo se permiten archivos PDF para ${tipoContenido}`
        };
      }
    } else if (limite.tipo === 'imagen') {
      const noImagen = files.filter(f => !f.type.startsWith('image/'));
      if (noImagen.length > 0) {
        return {
          valid: false,
          error: `❌ Solo se permiten imágenes para ${tipoContenido}`
        };
      }
    }

    return { valid: true, error: null };
  }

  /**
   * Calcula el tamaño total de archivos en MB
   * @param {Array} files - Array de archivos
   * @returns {number} Tamaño total en MB
   */
  static getTotalSizeMB(files) {
    const bytes = files.reduce((sum, file) => sum + file.size, 0);
    return (bytes / 1024 / 1024).toFixed(2);
  }
}

// Hacer disponible globalmente
window.ImageCompressor = ImageCompressor;
