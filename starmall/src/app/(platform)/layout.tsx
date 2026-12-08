import type { Metadata, Viewport } from "next";
import "../globals.css";
import { archivo } from "@/lib/fonts";

export const dynamic = "force-dynamic";
export const metadata: Metadata = {
  title: { default: "STAR MALL — Espace pro", template: "%s · STAR MALL" },
  robots: { index: false, follow: false },
  icons: { icon: "/icon.svg" },
};
export const viewport: Viewport = { themeColor: "#0F1B2D", width: "device-width", initialScale: 1 };

/** Root layout for the authenticated platform (retailer portal and mall admin). French-only UI. */
export default function PlatformLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="fr" className={archivo.variable}>
      <body className="platform">{children}</body>
    </html>
  );
}
