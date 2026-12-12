// Module 1 presentation only. The existing GET routes perform all searching in the database.
(() => {
    const form = document.querySelector('[data-module1-live-search]');
    const input = form?.querySelector('[data-module1-search-input]');
    if (!input || form.dataset.liveSearchBound || !window.fetch || !window.AbortController) return;
    form.dataset.liveSearchBound = 'true';

    const feedback = document.querySelector('[data-module1-search-feedback]');
    const targets = [...document.querySelectorAll('[data-module1-search-target]')];
    const delay = 400;
    let timer = null, active = null, generation = 0, composing = false;
    let lastInput = input.value;

    // Normalize equivalent default/empty parameters for request deduplication only.
    function key(url) {
        const params = new URLSearchParams(url.search);
        for (const [name, value] of [...params]) if (value === '') params.delete(name);
        if (params.get('page') === '1') params.delete('page');
        if (params.get('sort') === 'pending_first') params.delete('sort');
        params.sort();
        return url.pathname + '?' + params.toString();
    }
    let applied = key(new URL(window.location.href));

    function formUrl() {
        const url = new URL(form.action, window.location.href);
        url.search = '';
        for (const [name, value] of new FormData(form)) {
            if (name !== 'page' && value !== '') url.searchParams.append(name, value);
        }
        return url;
    }
    function message(text = '') {
        if (!feedback) return;
        feedback.textContent = text;
        feedback.hidden = !text;
    }
    function busy(value) {
        for (const target of targets) target.setAttribute('aria-busy', String(value));
    }
    function invalidate() {
        clearTimeout(timer);
        timer = null;
        generation++;
        active?.controller.abort();
        active = null;
        busy(false);
    }

    async function load(url) {
        const requestKey = key(url);
        if (requestKey === applied) { message(); return; }
        const current = generation;
        const controller = new AbortController();
        active = {key: requestKey, controller};
        busy(true);
        message();
        try {
            const response = await fetch(url, {
                signal: controller.signal,
                credentials: 'same-origin',
                headers: {'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest'},
            });
            // 422 = the existing server validation rejected a filter (e.g. a supplier deleted elsewhere).
            // Show that page normally so its explanation banner is displayed exactly as before.
            if (response.status === 422 && !response.redirected) {
                if (current === generation) window.location.assign(url);
                return;
            }
            if (!response.ok || response.redirected) throw new Error('Search response unavailable');
            const html = await response.text();
            if (current !== generation) return;
            const page = new DOMParser().parseFromString(html, 'text/html');
            // Validate every fragment before changing anything; never execute returned scripts.
            const replacements = targets.map(target => {
                const name = target.dataset.module1SearchTarget;
                const replacement = page.querySelector(`[data-module1-search-target="${name}"]`);
                if (!replacement) throw new Error('Incomplete search response');
                return [target, replacement.innerHTML];
            });
            const dateBounds = [...form.querySelectorAll('input[type="date"]')].map(field => {
                const updated = page.querySelector(`[data-module1-live-search] [name="${field.name}"]`);
                if (!updated) throw new Error('Incomplete filter response');
                return [field, updated];
            });
            if (current !== generation) return;
            window.history.replaceState(window.history.state, '', url);
            for (const [target, content] of replacements) target.innerHTML = content;
            for (const [field, updated] of dateBounds) {
                for (const bound of ['min', 'max']) {
                    if (updated.hasAttribute(bound)) field.setAttribute(bound, updated.getAttribute(bound));
                    else field.removeAttribute(bound);
                }
            }
            applied = requestKey;
            // The form and input nodes were retained, including focus, selection and filter values.
        } catch (error) {
            if (current === generation && error.name !== 'AbortError') {
                message('Search could not be updated. Previous results are still shown. Try again or press Enter.');
            }
        } finally {
            if (current === generation) { active = null; busy(false); }
        }
    }

    function queue(event) {
        if (composing || event?.isComposing || input.value === lastInput) return;
        lastInput = input.value;
        // Invalidate immediately, including during the 400 ms before the replacement request starts.
        invalidate();
        message();
        timer = setTimeout(() => { timer = null; load(formUrl()); }, delay);
    }
    input.addEventListener('input', queue);
    input.addEventListener('compositionstart', () => { composing = true; invalidate(); });
    input.addEventListener('compositionend', () => { composing = false; queue(); });
    form.addEventListener('submit', event => {
        event.preventDefault();
        const url = formUrl();
        clearTimeout(timer);
        timer = null;
        lastInput = input.value;
        if (active?.key === key(url)) return;
        invalidate();
        load(url); // Apply, Enter and the existing filter autosubmit do not wait for a debounce.
    });
    window.addEventListener('pagehide', invalidate);
})();
