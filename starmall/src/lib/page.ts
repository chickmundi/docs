import { notFound } from "next/navigation";
import { isLocale, t, type Locale } from "./i18n.ts";

export type LangParams = { params: Promise<{ lang: string }> };
export type SlugParams = { params: Promise<{ lang: string; slug: string }> };

/** Resolve the [lang] segment or 404. */
export async function pageLocale(params: Promise<{ lang: string }>): Promise<Locale> {
  const { lang } = await params;
  if (!isLocale(lang)) notFound();
  return lang;
}

export async function metaLocale(params: Promise<{ lang: string }>): Promise<Locale> {
  const { lang } = await params;
  return isLocale(lang) ? lang : "fr";
}

export const dict = (l: Locale) => t(l);
