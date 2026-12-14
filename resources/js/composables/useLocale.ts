import translations from '@/data/siteTexts.json';
import {
    computed,
    inject,
    type ComputedRef,
    type InjectionKey,
    onMounted,
    provide,
    ref,
    watch,
} from 'vue';

export type Locale = 'en' | 'ru';

export type LocaleContext = {
    locale: ComputedRef<Locale>;
    locales: { code: Locale; label: string }[];
    setLocale: (locale: Locale) => void;
    /** Translates a key, replacing any `{name}` placeholders with `params.name`. */
    t: (
        key: TranslationKey,
        params?: Record<string, string | number>,
    ) => string;
};

export type SiteTexts = Partial<
    Record<TranslationKey, Partial<Record<Locale, string>>>
>;

export type TranslationKey = keyof typeof translations;

const LOCALE_KEY: InjectionKey<LocaleContext> = Symbol('locale');
const STORAGE_KEY = 'hotel-locale';
const LOCALES: { code: Locale; label: string }[] = [
    { code: 'en', label: 'EN' },
    { code: 'ru', label: 'RU' },
];

/**
 * Provides the guest's language choice to the whole landing page, the same
 * way `provideCurrency` does. Created once per page instance, so it never
 * leaks between server-rendered requests.
 *
 * `forcedLocale` is set when the admin's "Global Language Mode" restricts
 * the whole site to one language (see HotelSettings.locale_mode): the
 * locale is pinned to it, any previously stored choice is ignored, and
 * `setLocale` becomes a no-op — a defensive backstop in case anything
 * still calls it, since SiteHeader.vue already hides the switcher itself
 * in that mode.
 */
export function provideLocale(
    forcedLocale?: Locale,
    custom: SiteTexts = {},
): LocaleContext {
    const locale = ref<Locale>(forcedLocale ?? 'en');

    onMounted(() => {
        watch(
            locale,
            (value) => {
                document.documentElement.lang = value;
            },
            { immediate: true },
        );
    });

    const setLocale = (next: Locale): void => {
        if (forcedLocale) {
            return;
        }

        locale.value = next;

        try {
            localStorage.setItem(STORAGE_KEY, next);
        } catch {
            // Storage can be blocked (private mode); the choice still applies for this visit.
        }
    };

    // Restore the guest's last choice only after mount, so server and client
    // markup match on the first render.
    onMounted(() => {
        if (forcedLocale) {
            return;
        }

        let stored: string | null = null;

        try {
            stored = localStorage.getItem(STORAGE_KEY);
        } catch {
            stored = null;
        }

        if (stored === 'en' || stored === 'ru') {
            locale.value = stored;
        }
    });

    const t = (
        key: TranslationKey,
        params?: Record<string, string | number>,
    ): string => {
        const template =
            custom[key]?.[locale.value] || translations[key][locale.value];

        if (!params) {
            return template;
        }

        return template.replace(/\{(\w+)\}/g, (_match, name: string) =>
            String(params[name] ?? ''),
        );
    };

    const context: LocaleContext = {
        locale: computed(() => locale.value),
        locales: LOCALES,
        setLocale,
        t,
    };

    provide(LOCALE_KEY, context);

    return context;
}

/**
 * Picks the active language from an admin-entered, per-locale value (e.g. a
 * section heading), falling back to English and then to an empty string if
 * even that is missing.
 */
export function localized(
    value: Partial<Record<Locale, string | null>> | null | undefined,
    locale: Locale,
): string {
    return value?.[locale] || value?.en || '';
}

export function useLocale(): LocaleContext {
    const context = inject(LOCALE_KEY);

    if (!context) {
        throw new Error('useLocale() must be used inside the landing page.');
    }

    return context;
}
