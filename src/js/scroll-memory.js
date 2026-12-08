// Overview pages (Shop, Ausstellungen, Reisen) keep their scroll position in
// their history entry, next to swup's own state: going back from a single
// page shows the overview where it was left. Kept are the window (mobile) and
// the page's own scroll containers (desktop), plus anything else the page
// needs to look the same (`getState`/`setState`, e.g. an opened row), which
// is applied before scrolling.
//
// Only set for an entry that was left before: restored on back/forward and on
// a reload, not when the overview is opened anew from a link.

const STATE_KEY = 'kvOverviewScroll'

export function keepScrollPosition({
    containers = [],
    signal,
    getState = () => null,
    setState = () => {},
}) {
    const saved = window.history.state?.[STATE_KEY]
    if (saved) {
        if (saved.extra != null) setState(saved.extra)
        containers.forEach((container, index) => {
            container.scrollTop = saved.containers?.[index] ?? 0
        })
        window.scrollTo(0, saved.window ?? 0)
    }

    let timer = null
    const save = () => {
        clearTimeout(timer)
        window.history.replaceState(
            {
                ...(window.history.state ?? {}),
                [STATE_KEY]: {
                    window: window.scrollY,
                    containers: containers.map((container) => container.scrollTop),
                    extra: getState(),
                },
            },
            ''
        )
    }
    // Not on every scroll event: Safari limits how often the history may be
    // changed. Shortly after scrolling stops is enough for leaving the page
    // with the browser's back button.
    const saveSoon = () => {
        clearTimeout(timer)
        timer = setTimeout(save, 250)
    }

    ;[window, ...containers].forEach((target) =>
        target.addEventListener('scroll', saveSoon, { passive: true, signal })
    )
    // Leaving by a link: right away, in the capture phase, before swup adds
    // the next history entry
    document.addEventListener(
        'click',
        (event) => {
            if (event.target.closest?.('a[href]')) save()
        },
        { capture: true, signal }
    )
    // Other clicks may change the state (rows, filters, tabs)
    document.addEventListener('click', saveSoon, { signal })
    window.addEventListener('pagehide', save, { signal })
    signal.addEventListener('abort', () => clearTimeout(timer))

    return save
}
