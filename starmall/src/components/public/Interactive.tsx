"use client";

import { useEffect, useRef, useState, type ReactNode } from "react";
import { ChevronLeft, ChevronRight } from "../icons";

type TrackType =
  | "profile_view"
  | "promotion_impression"
  | "promotion_click"
  | "product_view"
  | "contact_click"
  | "whatsapp_click"
  | "website_click"
  | "phone_click"
  | "cta_click"
  | "event_view";

export function sendTrack(type: TrackType, entityType: string, entityId: string, locale: string) {
  const body = JSON.stringify({ type, entityType, entityId, locale });
  try {
    if (navigator.sendBeacon) navigator.sendBeacon("/api/v1/track", new Blob([body], { type: "application/json" }));
    else fetch("/api/v1/track", { method: "POST", body, headers: { "content-type": "application/json" }, keepalive: true });
  } catch {
    /* analytics must never break the page */
  }
}

/** Fires once when mounted (page views). */
export function TrackView({ type, entityType, entityId, locale }: { type: TrackType; entityType: string; entityId: string; locale: string }) {
  useEffect(() => {
    sendTrack(type, entityType, entityId, locale);
  }, [type, entityType, entityId, locale]);
  return null;
}

/** Fires once when at least half of the element has been visible (promotion impressions). */
export function TrackImpression({ children, entityId, locale }: { children: ReactNode; entityId: string; locale: string }) {
  const ref = useRef<HTMLDivElement>(null);
  useEffect(() => {
    const el = ref.current;
    if (!el || !("IntersectionObserver" in window)) return;
    const io = new IntersectionObserver(
      (entries) => {
        if (entries.some((e) => e.isIntersecting)) {
          sendTrack("promotion_impression", "promotion", entityId, locale);
          io.disconnect();
        }
      },
      { threshold: 0.5 },
    );
    io.observe(el);
    return () => io.disconnect();
  }, [entityId, locale]);
  return (
    <div ref={ref} style={{ display: "contents" }}>
      {children}
    </div>
  );
}

export function TrackedLink({
  href,
  children,
  className,
  type,
  entityType,
  entityId,
  locale,
  external,
  ariaLabel,
}: {
  href: string;
  children: ReactNode;
  className?: string;
  type: TrackType;
  entityType: string;
  entityId: string;
  locale: string;
  external?: boolean;
  ariaLabel?: string;
}) {
  return (
    <a
      href={href}
      className={className}
      aria-label={ariaLabel}
      onClick={() => sendTrack(type, entityType, entityId, locale)}
      {...(external ? { target: "_blank", rel: "noopener noreferrer" } : {})}
    >
      {children}
    </a>
  );
}

/** Horizontal, swipeable promotion rail with previous/next controls. */
export function Rail({ children, labelPrev, labelNext }: { children: ReactNode; labelPrev: string; labelNext: string }) {
  const ref = useRef<HTMLDivElement>(null);
  const scroll = (dir: number) => {
    const el = ref.current;
    if (!el) return;
    el.scrollBy({ left: dir * el.clientWidth * 0.8, behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth" });
  };
  return (
    <div>
      <div className="promo-rail" ref={ref} tabIndex={0} role="region" aria-label={labelNext}>
        {children}
      </div>
      <div className="rail-controls">
        <button type="button" onClick={() => scroll(-1)} aria-label={labelPrev}>
          <ChevronLeft />
        </button>
        <button type="button" onClick={() => scroll(1)} aria-label={labelNext}>
          <ChevronRight />
        </button>
      </div>
    </div>
  );
}

/** Enables .reveal clip-path transitions for editorial images, once. */
export function RevealObserver() {
  useEffect(() => {
    document.documentElement.classList.add("js");
    const els = document.querySelectorAll(".reveal");
    if (!("IntersectionObserver" in window)) {
      els.forEach((e) => e.classList.add("is-in"));
      return;
    }
    const io = new IntersectionObserver(
      (entries) =>
        entries.forEach((e) => {
          if (e.isIntersecting) {
            e.target.classList.add("is-in");
            io.unobserve(e.target);
          }
        }),
      { rootMargin: "0px 0px -10% 0px" },
    );
    els.forEach((e) => io.observe(e));
    return () => io.disconnect();
  }, []);
  return null;
}

export function ShareButtons({ url, title, labels }: { url: string; title: string; labels: { share: string; copy: string; copied: string } }) {
  const [copied, setCopied] = useState(false);
  const text = `${title} — ${url}`;
  return (
    <div className="share" aria-label={labels.share}>
      <a className="btn btn-sm" href={`https://wa.me/?text=${encodeURIComponent(text)}`} target="_blank" rel="noopener noreferrer">
        WhatsApp
      </a>
      <a className="btn btn-sm" href={`https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(url)}`} target="_blank" rel="noopener noreferrer">
        Facebook
      </a>
      <button
        type="button"
        className="btn btn-sm"
        onClick={async () => {
          if (navigator.share) {
            try {
              await navigator.share({ title, url });
              return;
            } catch {
              /* fall through to copy */
            }
          }
          await navigator.clipboard?.writeText(url);
          setCopied(true);
          setTimeout(() => setCopied(false), 2000);
        }}
      >
        {copied ? labels.copied : labels.copy}
      </button>
      <span role="status" className="sr-only">
        {copied ? labels.copied : ""}
      </span>
    </div>
  );
}
