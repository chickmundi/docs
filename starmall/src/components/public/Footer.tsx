import Link from "next/link";
import { StarMark } from "../icons";
import { href, formatPhone, type Dict, type Locale } from "@/lib/i18n";
import type { MallSettings } from "@/lib/services/settings";

export function Footer({ locale, d, s }: { locale: Locale; d: Dict; s: MallSettings }) {
  const socials = Object.entries(s.socials).filter(([, v]) => v);
  return (
    <footer className="site-footer">
      <div className="wrap">
        <div className="footer-grid">
          <div>
            <p className="lead" style={{ color: "var(--porcelain)", maxWidth: "30ch" }}>
              {d.footer.tagline}
            </p>
            <p className="muted" style={{ color: "var(--mist)" }}>
              {s.address}, {s.city}
              <br />
              <a href={`tel:${s.phone}`}>{formatPhone(s.phone)}</a>
            </p>
          </div>
          <div>
            <h2>{d.footer.explore}</h2>
            <ul>
              <li>
                <Link href={href(locale, "a-propos")}>{d.nav.about}</Link>
              </li>
              <li>
                <Link href={href(locale, "boutiques")}>{d.nav.stores}</Link>
              </li>
              <li>
                <Link href={href(locale, "restaurants")}>{d.nav.dining}</Link>
              </li>
              <li>
                <Link href={href(locale, "promotions")}>{d.nav.promotions}</Link>
              </li>
              <li>
                <Link href={href(locale, "evenements")}>{d.nav.events}</Link>
              </li>
            </ul>
          </div>
          <div>
            <h2>{d.footer.info}</h2>
            <ul>
              <li>
                <Link href={href(locale, "visite")}>{d.nav.visit}</Link>
              </li>
              <li>
                <Link href={href(locale, "contact")}>{d.nav.contact}</Link>
              </li>
              <li>
                <Link href={href(locale, "confidentialite")}>{d.footer.privacy}</Link>
              </li>
              <li>
                <Link href={href(locale, "conditions")}>{d.footer.terms}</Link>
              </li>
              <li>
                <Link href="/connexion">{d.footer.portal}</Link>
              </li>
            </ul>
          </div>
          <div>
            <h2>{d.footer.follow}</h2>
            <ul>
              {socials.length ? (
                socials.map(([k, v]) => (
                  <li key={k}>
                    <a href={v} target="_blank" rel="noopener noreferrer">
                      {k.charAt(0).toUpperCase() + k.slice(1)}
                    </a>
                  </li>
                ))
              ) : (
                <li>
                  <a href={`https://wa.me/${s.whatsapp.replace(/\D/g, "")}`} target="_blank" rel="noopener noreferrer">
                    WhatsApp
                  </a>
                </li>
              )}
            </ul>
          </div>
        </div>
        <p className="footer-word" aria-hidden="true">
          STAR
          <StarMark />
          MALL
        </p>
        <div className="footer-bottom">
          <span>
            © {new Date().getFullYear()} {s.name}. {d.footer.rights}
          </span>
          <span>Yaoundé, Cameroun</span>
        </div>
      </div>
    </footer>
  );
}
