/**
 * Preparazione delle immagini da incorporare nell'editor rich text come data URL base64.
 * Le immagini vengono ridimensionate lato client per contenere il peso dell'email.
 */

export const IMAGE_ACCEPT = 'image/png,image/jpeg,image/gif,image/webp';

/** Larghezza massima (px) dopo il ridimensionamento. */
export const IMAGE_MAX_WIDTH = 1200;

/** Qualità JPEG usata nella ricompressione. */
export const IMAGE_JPEG_QUALITY = 0.85;

/** Dimensione massima per immagine (byte decodificati), allineata al limite lato server. */
export const IMAGE_MAX_BYTES = 3 * 1024 * 1024;

/** Oltre questa dimensione un PNG ricompresso viene convertito in JPEG (se senza trasparenza). */
const PNG_TO_JPEG_THRESHOLD = 1024 * 1024;

function readAsDataUrl(file) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(reader.result);
        reader.onerror = () => reject(new Error(`Impossibile leggere il file ${file.name}.`));
        reader.readAsDataURL(file);
    });
}

function loadImage(src) {
    return new Promise((resolve, reject) => {
        const img = new window.Image();
        img.onload = () => resolve(img);
        img.onerror = () => reject(new Error('Immagine non leggibile o danneggiata.'));
        img.src = src;
    });
}

/** Byte decodificati di un data URL base64. */
export function dataUrlBytes(dataUrl) {
    const comma = dataUrl.indexOf(',');
    const b64 = comma >= 0 ? dataUrl.slice(comma + 1) : dataUrl;
    const padding = b64.endsWith('==') ? 2 : b64.endsWith('=') ? 1 : 0;
    return Math.floor((b64.length * 3) / 4) - padding;
}

function hasTransparency(ctx, width, height) {
    const { data } = ctx.getImageData(0, 0, width, height);
    for (let i = 3; i < data.length; i += 4) {
        if (data[i] < 255) return true;
    }
    return false;
}

function formatMb(bytes) {
    return (bytes / 1048576).toFixed(1).replace('.', ',');
}

/**
 * Restituisce un data URL pronto da inserire nell'editor.
 * GIF: lasciate invariate (per non perdere l'animazione). Altri formati: ridimensionati a
 * IMAGE_MAX_WIDTH; JPEG/WebP ricompressi in JPEG, PNG mantenuti PNG salvo se pesanti e opachi.
 */
export async function prepareImageFile(file) {
    if (!IMAGE_ACCEPT.split(',').includes(file.type)) {
        throw new Error(`Formato non supportato (${file.name}): usa PNG, JPEG, GIF o WebP.`);
    }

    const original = await readAsDataUrl(file);

    if (file.type === 'image/gif') {
        if (file.size > IMAGE_MAX_BYTES) {
            throw new Error(`La GIF ${file.name} pesa ${formatMb(file.size)} MB: il massimo è ${formatMb(IMAGE_MAX_BYTES)} MB.`);
        }
        return original;
    }

    const img = await loadImage(original);
    const scale = img.naturalWidth > IMAGE_MAX_WIDTH ? IMAGE_MAX_WIDTH / img.naturalWidth : 1;
    const width = Math.max(1, Math.round(img.naturalWidth * scale));
    const height = Math.max(1, Math.round(img.naturalHeight * scale));

    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const ctx = canvas.getContext('2d');

    let result;
    if (file.type === 'image/png') {
        ctx.drawImage(img, 0, 0, width, height);
        result = canvas.toDataURL('image/png');
        if (dataUrlBytes(result) > PNG_TO_JPEG_THRESHOLD && !hasTransparency(ctx, width, height)) {
            result = canvas.toDataURL('image/jpeg', IMAGE_JPEG_QUALITY);
        }
    } else {
        // Sfondo bianco per eventuali trasparenze WebP.
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, width, height);
        ctx.drawImage(img, 0, 0, width, height);
        result = canvas.toDataURL('image/jpeg', IMAGE_JPEG_QUALITY);
    }

    // Se la ricompressione non ha ridotto il peso e l'originale non andava ridimensionato, tieni l'originale.
    if (scale === 1 && file.type !== 'image/png' && file.size <= dataUrlBytes(result)) {
        result = original;
    }

    const bytes = dataUrlBytes(result);
    if (bytes > IMAGE_MAX_BYTES) {
        throw new Error(`L'immagine ${file.name} è troppo pesante anche dopo il ridimensionamento (${formatMb(bytes)} MB, massimo ${formatMb(IMAGE_MAX_BYTES)} MB).`);
    }

    return result;
}
