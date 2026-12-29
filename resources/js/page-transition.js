let initialized = false;

function isInternalNavigation(link) {
    const href = link.getAttribute('href');

    if (!href || href === '#' || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:') || href.startsWith('javascript:')) {
        return false;
    }

    if (link.target === '_blank' || link.hasAttribute('download') || link.dataset.noProgress !== undefined) {
        return false;
    }

    if (link.getAttribute('aria-disabled') === 'true') {
        return false;
    }

    try {
        const url = new URL(link.href, window.location.href);
        return url.origin === window.location.origin && url.pathname !== window.location.pathname;
    } catch (error) {
        return false;
    }
}

export function initPageProgress() {
    if (initialized) {
        return;
    }

    const bar = document.getElementById('page-progress');
    if (!bar) {
        return;
    }

    initialized = true;

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        const link = event.target.closest('a');
        if (!link || !isInternalNavigation(link)) {
            return;
        }

        bar.classList.add('is-active');
    });

    window.addEventListener('pageshow', () => {
        bar.classList.remove('is-active');
    });
}
