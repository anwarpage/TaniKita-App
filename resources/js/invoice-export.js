import { domToJpeg } from 'modern-screenshot';

/**
 * Capture the rendered Midtrans-grade HTML invoice sheet pixel-for-pixel
 * and download it directly as a high-DPI JPG file without print dialogs.
 */
export async function downloadInvoiceElementAsJpg(
    selector = '#invoice-sheet',
    filename = 'Invoice-TaniKita.jpg',
    triggerBtn = null
) {
    const target = typeof selector === 'string' ? document.querySelector(selector) : selector;
    if (!target) {
        return;
    }

    const originalHtml = triggerBtn ? triggerBtn.innerHTML : null;
    if (triggerBtn) {
        triggerBtn.disabled = true;
        triggerBtn.classList.add('opacity-75', 'cursor-wait');
        triggerBtn.innerHTML = '<span>Menyiapkan JPG...</span>';
    }

    try {
        if (document.fonts && document.fonts.ready) {
            await document.fonts.ready;
        }

        const images = Array.from(target.querySelectorAll('img'));
        await Promise.all(
            images.map((img) => {
                if (img.complete) {
                    return Promise.resolve();
                }
                return new Promise((resolve) => {
                    img.addEventListener('load', resolve, { once: true });
                    img.addEventListener('error', resolve, { once: true });
                });
            })
        );

        const dataUrl = await domToJpeg(target, {
            scale: 2,
            quality: 0.96,
            backgroundColor: '#ffffff',
            features: {
                copyScrollbar: false,
            },
            font: {
                preferredFormat: 'woff2',
            },
            filter: (node) => {
                if (node instanceof HTMLElement && node.classList.contains('no-print')) {
                    return false;
                }
                return true;
            },
            onCloneEachNode: (cloned) => {
                if (!(cloned instanceof HTMLElement)) {
                    return;
                }
                if (cloned.style.overflow === 'auto' || cloned.style.overflow === 'scroll') {
                    cloned.style.overflow = 'visible';
                }
                if (cloned.style.overflowX === 'auto' || cloned.style.overflowX === 'scroll') {
                    cloned.style.overflowX = 'visible';
                }
                if (cloned.style.overflowY === 'auto' || cloned.style.overflowY === 'scroll') {
                    cloned.style.overflowY = 'visible';
                }
            },
            style: {
                boxShadow: 'none',
                margin: '0',
                overflow: 'visible',
            },
        });

        const link = document.createElement('a');
        link.href = dataUrl;
        link.download = filename.endsWith('.jpg') ? filename : `${filename}.jpg`;
        document.body.appendChild(link);
        link.click();
        link.remove();
    } catch (error) {
        console.error('Gagal mengekspor invoice ke JPG:', error);
        alert('Gagal menyimpan nota sebagai JPG. Silakan coba lagi.');
    } finally {
        if (triggerBtn && originalHtml !== null) {
            triggerBtn.disabled = false;
            triggerBtn.classList.remove('opacity-75', 'cursor-wait');
            triggerBtn.innerHTML = originalHtml;
        }
    }
}
