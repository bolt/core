import Vue from 'vue';
import { enableAutoDestroy } from '@vue/test-utils';
import $ from 'jquery';
import { afterEach, beforeEach, expect, vi } from 'vitest';
import { eventBus } from '@/eventBus';
import { resetDom } from './helpers/dom';
import { installWarningHandler, resetWarnings, reviewWarnings } from './helpers/warnings';
import { webpackContext } from './helpers/webpack-context';

Vue.config.productionTip = false;
Vue.config.devtools = false;

// Several components reach for the global jQuery rather than importing it:
// Collection.vue uses `window.$` directly, and assets/js/jquery.js — which sets
// the globals in the browser build — is never imported by a component.
(window as unknown as Record<string, unknown>).$ = $;
(window as unknown as Record<string, unknown>).jQuery = $;

// The target vitest.config.ts rewrites `import.meta.webpackContext` to. Html.vue
// calls it when the module is first imported, so it has to exist before any spec
// imports a component.
(globalThis as unknown as Record<string, unknown>).__webpackContext = webpackContext;

// Date.vue's updated() hook calls both on the flatpickr input. jsdom's
// constraint-validation support is partial, so make sure they exist.
if (!HTMLInputElement.prototype.reportValidity) {
    HTMLInputElement.prototype.reportValidity = () => true;
}
if (!HTMLInputElement.prototype.setCustomValidity) {
    HTMLInputElement.prototype.setCustomValidity = () => undefined;
}

// jsdom implements no innerText at all. Collection.vue uses it to strip markup
// out of a collection item's title before displaying it. textContent is close
// enough here: the source node is detached and unstyled, so the two agree.
if (!Object.getOwnPropertyDescriptor(HTMLElement.prototype, 'innerText')) {
    Object.defineProperty(HTMLElement.prototype, 'innerText', {
        configurable: true,
        get(this: HTMLElement) {
            return this.textContent;
        },
        set(this: HTMLElement, value: string) {
            this.textContent = value;
        },
    });
}

// jsdom has no layout, so it implements no scrollIntoView. ajax-save.js scrolls
// the validation errors into view after a rejected save.
if (!Element.prototype.scrollIntoView) {
    Element.prototype.scrollIntoView = () => undefined;
}

installWarningHandler();

beforeEach(() => {
    resetWarnings();
});

afterEach(() => {
    const { unexpected, missing } = reviewWarnings();
    resetWarnings();

    resetDom();
    localStorage.clear();
    vi.clearAllTimers();
    vi.useRealTimers();

    // Select.vue keeps two module-less caches on `window`; without this they
    // leak between tests and a cached response answers the wrong assertion.
    delete (window as unknown as Record<string, unknown>).selectCache;
    delete (window as unknown as Record<string, unknown>).requestCache;

    // The event bus is a module singleton, so recordBus() listeners would
    // otherwise outlive their test.
    eventBus.all.clear();

    expect(unexpected, `Unexpected Vue warning(s):\n${unexpected.join('\n')}`).toEqual([]);
    expect(missing, `Expected Vue warning(s) that never happened:\n${missing.join('\n')}`).toEqual([]);
});

// Registered after the hook above so that it runs first (Vitest runs afterEach
// hooks in reverse order): every wrapper is destroyed while its DOM is still in
// place, and any warning the teardown raises is still reviewed. Without it a
// component outlives its test, along with its watchers, timers and listeners.
enableAutoDestroy(afterEach);
