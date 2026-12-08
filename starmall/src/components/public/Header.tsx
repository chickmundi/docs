"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { useEffect, useState } from "react";
import { StarMark, MenuIcon, CloseIcon } from "../icons";
import { EN_SEGMENTS } from "@/lib/routes-map";
import type { Dict, Locale } from "@/lib/i18n";

/** Swap /fr/boutiques/x <-> /en/stores/x */
function alternatePath(path: string, from: Locale): string {
  const to: Locale = from === "fr" ? "en" : "fr";
  const parts = path.split("/").filter(Boolean);
  parts[0] = to;
  if (parts[1]) {
    if (from === "fr") parts[1] = EN_SEGMENTS[parts[1]] ?? parts[1];
    else parts[1] = Object.entries(EN_SEGMENTS).find(([, en]) => en === parts[1])?.[0] ?? parts[1];
  }
  return "/" + parts.join("/");
}

export function Header({ locale, nav, links, siteName }: { locale: Locale; nav: Dict["nav"]; links: { href: string; label: string }[]; siteName: string }) {
  const path = usePathname() ?? `/${locale}`;
  const [open, setOpen] = useState(false);
  const isHome = path === `/${locale}`;
  const [overHero, setOverHero] = useState(isHome);

  useEffect(() => setOpen(false), [path]);
  useEffect(() => {
    if (!isHome) return setOverHero(false);
    const onScroll = () => setOverHero(window.scrollY < window.innerHeight * 0.7);
    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });
    return () => window.removeEventListener("scroll", onScroll);
  }, [isHome]);
  useEffect(() => {
    document.body.style.overflow = open ? "hidden" : "";
  }, [open]);

  return (
    <header className={`site-header${overHero || open ? " on-night" : ""}`}>
      <a className="skip" href="#main">
        {nav.skip}
      </a>
      <div className="wrap header-row">
        <Link href={`/${locale}`} className="brand" aria-label={`${siteName}, ${locale === "fr" ? "accueil" : "home"}`}>
          <StarMark />
          {siteName}
        </Link>
        <nav className="main-nav" aria-label={locale === "fr" ? "Navigation principale" : "Main navigation"}>
          {links.map((l) => (
            <Link key={l.href} href={l.href} aria-current={path.startsWith(l.href) ? "page" : undefined}>
              {l.label}
            </Link>
          ))}
        </nav>
        <div className="header-tools">
          <Link className="lang-switch" href={alternatePath(path, locale)} hrefLang={locale === "fr" ? "en" : "fr"} lang={locale === "fr" ? "en" : "fr"}>
            {locale === "fr" ? "EN" : "FR"}
            <span className="sr-only"> — {nav.switchLang}</span>
          </Link>
          <button className="menu-btn" aria-expanded={open} aria-controls="mobile-nav" onClick={() => setOpen((o) => !o)}>
            {open ? <CloseIcon /> : <MenuIcon />}
            <span className="sr-only">{open ? nav.close : nav.menu}</span>
          </button>
        </div>
      </div>
      <nav id="mobile-nav" className="mobile-nav" data-open={open} aria-label={nav.menu} hidden={!open}>
        {links.map((l) => (
          <Link key={l.href} href={l.href}>
            {l.label}
          </Link>
        ))}
        <Link className="portal-link" href="/connexion">
          {nav.portal}
        </Link>
      </nav>
    </header>
  );
}
