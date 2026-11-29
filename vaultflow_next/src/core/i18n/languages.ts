// Supported UI languages (shared by server and client code, no browser APIs).
export const SUPPORTED_LANGUAGES = ["it", "en"] as const;
export type SupportedLanguage = (typeof SUPPORTED_LANGUAGES)[number];
export const DEFAULT_LANGUAGE: SupportedLanguage = "it";
export const LANGUAGE_COOKIE = "i18next";

/** Maps "en-US", "it_IT", "EN"... to a supported language. */
export function normalizeLanguage(
  value: string | null | undefined
): SupportedLanguage {
  const base = (value ?? "").trim().toLowerCase().slice(0, 2);
  return (SUPPORTED_LANGUAGES as readonly string[]).includes(base)
    ? (base as SupportedLanguage)
    : DEFAULT_LANGUAGE;
}

/** Picks the first supported language from an Accept-Language header. */
export function languageFromAcceptHeader(
  header: string | null | undefined
): SupportedLanguage {
  if (!header) return DEFAULT_LANGUAGE;
  const ranked = header
    .split(",")
    .map((part) => {
      const [tag, ...params] = part.trim().split(";");
      const q = params.find((p) => p.trim().startsWith("q="));
      return { tag, q: q ? Number(q.trim().slice(2)) || 0 : 1 };
    })
    .sort((a, b) => b.q - a.q);
  for (const { tag } of ranked) {
    const base = tag.toLowerCase().slice(0, 2);
    if ((SUPPORTED_LANGUAGES as readonly string[]).includes(base)) {
      return base as SupportedLanguage;
    }
  }
  return DEFAULT_LANGUAGE;
}
