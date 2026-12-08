"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";

export type NavItem = { href: string; label: string; count?: number; group?: string };

export function NavLinks({ items, root }: { items: NavItem[]; root: string }) {
  const path = usePathname();
  return (
    <nav aria-label="Navigation">
      <ul>
        {items.map((i) => {
          const active = i.href === root ? path === root : path === i.href || path.startsWith(i.href + "/");
          return (
            <li key={i.href}>
              {i.group && <div className="group">{i.group}</div>}
              <Link href={i.href} aria-current={active ? "page" : undefined}>
                <span>{i.label}</span>
                {i.count ? <span className="count-pill">{i.count}</span> : null}
              </Link>
            </li>
          );
        })}
      </ul>
    </nav>
  );
}
