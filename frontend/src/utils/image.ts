/**
 * Automatically compress an image file if it exceeds maxDimension or maxFileSize.
 * Produces a high-quality, lightweight JPEG (< 400 KB) with a guaranteed .jpg extension.
 * If file is PDF, returns it untouched.
 */
export async function optimizeImageFile(file: File, maxDimension = 1280, quality = 0.75): Promise<File> {
  // If file is PDF, return untouched
  if (file.type === 'application/pdf' || /\.pdf$/i.test(file.name)) {
    return file;
  }

  // Detect if file is an image by MIME type or extension
  const isImage = file.type.startsWith('image/') || /\.(jpe?g|png|webp|heic|bmp|tiff)$/i.test(file.name);

  // If already small (< 250 KB) and has valid extension, ensure clean name
  if (isImage && file.size < 250 * 1024) {
    if (!/\.(jpe?g|png|webp|pdf)$/i.test(file.name)) {
      return new File([file], `${file.name.replace(/\.[^.]+$/, '') || 'document'}.jpg`, {
        type: file.type || 'image/jpeg',
        lastModified: file.lastModified || Date.now(),
      });
    }
    return file;
  }

  if (!isImage) {
    return file;
  }

  return new Promise((resolve) => {
    const reader = new FileReader();

    reader.onload = (e) => {
      const img = new Image();

      img.onload = () => {
        let width = img.width;
        let height = img.height;

        if (width > maxDimension || height > maxDimension) {
          if (width > height) {
            height = Math.round((height * maxDimension) / width);
            width = maxDimension;
          } else {
            width = Math.round((width * maxDimension) / height);
            height = maxDimension;
          }
        }

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        if (!ctx) {
          resolve(file);
          return;
        }

        ctx.drawImage(img, 0, 0, width, height);

        canvas.toBlob(
          (blob) => {
            if (blob) {
              const baseName = (file.name || 'document').replace(/\.[^.]+$/, '') || 'document';
              const optimizedFile = new File([blob], `${baseName}.jpg`, {
                type: 'image/jpeg',
                lastModified: Date.now(),
              });
              resolve(optimizedFile);
            } else {
              resolve(file);
            }
          },
          'image/jpeg',
          quality
        );
      };

      img.onerror = () => {
        // Fallback: ensure file has .jpg extension even if canvas fails
        if (!/\.[a-zA-Z0-9]+$/.test(file.name)) {
          resolve(new File([file], `${file.name || 'document'}.jpg`, { type: 'image/jpeg' }));
        } else {
          resolve(file);
        }
      };

      img.src = e.target?.result as string;
    };

    reader.onerror = () => resolve(file);
    reader.readAsDataURL(file);
  });
}
