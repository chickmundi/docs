import type { NextConfig } from "next";
import { EN_SEGMENTS } from "./src/lib/routes-map.ts";

const nextConfig: NextConfig = {
  poweredByHeader: false,
  serverExternalPackages: ["@anthropic-ai/sdk"],
  experimental: { serverActions: { bodySizeLimit: "8mb" } },
  async redirects() {
    return [
      { source: "/", destination: "/fr", permanent: false },
      { source: "/business/login", destination: "/connexion", permanent: true },
      { source: "/portail-commercant/connexion", destination: "/connexion", permanent: true },
      { source: "/admin/login", destination: "/connexion", permanent: true },
    ];
  },
  async rewrites() {
    // English URLs are localized (/en/stores) but rendered by the same route tree (/[lang]/boutiques).
    return Object.entries(EN_SEGMENTS).flatMap(([fr, en]) =>
      fr === en
        ? []
        : [
            { source: `/en/${en}`, destination: `/en/${fr}` },
            { source: `/en/${en}/:path*`, destination: `/en/${fr}/:path*` },
          ],
    );
  },
  async headers() {
    return [
      {
        source: "/:path*",
        headers: [
          { key: "X-Content-Type-Options", value: "nosniff" },
          { key: "Referrer-Policy", value: "strict-origin-when-cross-origin" },
          { key: "X-Frame-Options", value: "SAMEORIGIN" },
          { key: "Permissions-Policy", value: "camera=(), microphone=(), geolocation=()" },
        ],
      },
    ];
  },
};

export default nextConfig;
