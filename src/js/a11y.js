// Keyboard and screen reader support for the site menu. The menu is hidden
// with opacity/transform while closed; `inert` keeps its links out of the tab
// order and away from screen readers then. The menu buttons (in the page
// content, swapped on every visit) tell whether it is open.

function syncMenuState() {
    const menu = document.getElementById('site-menu')
    if (!menu) return
    const open = menu.classList.contains('is-open')
    menu.inert = !open
    menu.setAttribute('aria-hidden', String(!open))
    document.querySelectorAll('.menu-button-js').forEach((button) => {
        button.setAttribute('aria-controls', 'site-menu')
        button.setAttribute('aria-expanded', String(open))
    })
}

export function setupMenuA11y() {
    const menu = document.getElementById('site-menu')
    if (!menu) return syncMenuState
    new MutationObserver(syncMenuState).observe(menu, {
        attributes: true,
        attributeFilter: ['class'],
    })
    // Escape closes the open menu, like a click on its close button
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !menu.classList.contains('is-open')) return
        const button = document.querySelector('.menu-button-js')
        if (button) {
            button.click()
            button.focus({ preventScroll: true })
        }
    })
    syncMenuState()
    return syncMenuState
}

// Browser zoom (--zoom, head.php) enlarges the text only. The small sidebars
// are as wide as their longest word, so they would widen with it: while
// zoomed they keep the width they have at 100 %. Their text grows only up to
// 125 % (like the F-Stop site's H1): in the narrow column single words would
// otherwise break apart.
const SIDEBAR_MAX_ZOOM = 1.25

function lockSidebarWidths() {
    const html = document.documentElement
    const zoomed = html.classList.contains('is-zoomed')
    const zoom = parseFloat(html.style.getPropertyValue('--zoom')) || 1
    const own = ['flex', 'min-width', '--zoom', 'font-size']
    document.querySelectorAll('.sidebar-small').forEach((sidebar) => {
        own.forEach((key) => sidebar.style.removeProperty(key))
        if (!zoomed) return
        // Text without a font-size of its own inherits the zoomed size in px,
        // so the sidebar's own size is set along with --zoom
        const fontSize = parseFloat(getComputedStyle(sidebar).fontSize) / zoom
        const at = (z) => ({ '--zoom': String(z), 'font-size': `${fontSize * z}px` })
        // Measured as at 100 %, without the zoom's hyphenation; no paint
        // happens in between
        const measure = { ...at(1), hyphens: 'manual', '-webkit-hyphens': 'manual' }
        Object.entries(measure).forEach(([key, value]) => sidebar.style.setProperty(key, value))
        const width = sidebar.getBoundingClientRect().width
        Object.keys(measure).forEach((key) => sidebar.style.removeProperty(key))

        Object.entries(at(Math.min(zoom, SIDEBAR_MAX_ZOOM))).forEach(([key, value]) =>
            sidebar.style.setProperty(key, value)
        )
        sidebar.style.setProperty('flex', `0 0 ${width}px`)
        sidebar.style.setProperty('min-width', '0')
    })
}

export function setupZoomLayout() {
    lockSidebarWidths()
    // head.php's listener sets --zoom first, it was added earlier
    window.addEventListener('resize', lockSidebarWidths)
    return lockSidebarWidths
}
