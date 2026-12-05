import "server-only";
import { cookies, headers } from "next/headers";
import {
  LANGUAGE_COOKIE,
  SupportedLanguage,
  languageFromAcceptHeader,
  normalizeLanguage,
} from "./languages";

/** Resolves the UI language for the current request (cookie > Accept-Language). */
export async function getRequestLanguage(): Promise<SupportedLanguage> {
  const cookieStore = await cookies();
  const fromCookie = cookieStore.get(LANGUAGE_COOKIE)?.value;
  if (fromCookie) return normalizeLanguage(fromCookie);
  const headerStore = await headers();
  return languageFromAcceptHeader(headerStore.get("accept-language"));
}
