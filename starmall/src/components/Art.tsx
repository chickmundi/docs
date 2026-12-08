/**
 * Architectural line-art used wherever real photography has not yet been uploaded.
 * Deterministic per `seed`, drawn in the STAR MALL palette. It is intentionally
 * abstract (arches, colonnades, light) so it never pretends to be a real photo of the mall.
 */
type Variant = "arches" | "colonnade" | "atrium" | "table" | "night";

function hash(s: string) {
  let h = 2166136261;
  for (let i = 0; i < s.length; i++) h = Math.imul(h ^ s.charCodeAt(i), 16777619);
  return h >>> 0;
}

export function Art({ seed = "star", variant, tone = "night", className }: { seed?: string; variant?: Variant; tone?: "night" | "light"; className?: string }) {
  const h = hash(seed);
  const v: Variant = variant ?? (["arches", "colonnade", "atrium", "night"] as const)[h % 4];
  const bg = tone === "night" ? "#0F1B2D" : "#E4E4DF";
  const ink = tone === "night" ? "rgba(241,241,238,0.22)" : "rgba(15,27,45,0.22)";
  const ink2 = tone === "night" ? "rgba(241,241,238,0.5)" : "rgba(15,27,45,0.45)";
  const light = "#E5A82E";
  const shift = (h % 7) * 12;

  return (
    <svg className={className} viewBox="0 0 800 600" preserveAspectRatio="xMidYMid slice" aria-hidden="true" role="presentation">
      <rect width="800" height="600" fill={bg} />
      {v === "arches" &&
        Array.from({ length: 6 }).map((_, i) => {
          const x = -40 + i * 150 + (shift % 40);
          return (
            <g key={i}>
              <path d={`M${x} 600 V280 a65 65 0 0 1 130 0 V600`} fill="none" stroke={ink} strokeWidth="2" />
              <path d={`M${x + 18} 600 V290 a47 47 0 0 1 94 0 V600`} fill="none" stroke={ink} strokeWidth="1" />
              {i === (h % 4) + 1 && <path d={`M${x + 18} 600 V290 a47 47 0 0 1 94 0 V600 Z`} fill={light} opacity="0.85" />}
            </g>
          );
        })}
      {v === "colonnade" && (
        <g>
          {Array.from({ length: 12 }).map((_, i) => (
            <line key={i} x1={40 + i * 66} y1="90" x2={40 + i * 66} y2="600" stroke={i === (h % 9) + 2 ? light : ink} strokeWidth={i === (h % 9) + 2 ? 6 : 2} />
          ))}
          <line x1="0" y1="90" x2="800" y2="90" stroke={ink2} strokeWidth="2" />
          <line x1="0" y1="110" x2="800" y2="110" stroke={ink} strokeWidth="1" />
          <path d="M0 520 L800 470" stroke={ink} />
          <path d="M0 560 L800 520" stroke={ink} />
        </g>
      )}
      {v === "atrium" && (
        <g>
          {Array.from({ length: 9 }).map((_, i) => (
            <line key={i} x1="400" y1="-40" x2={-200 + i * 150} y2="600" stroke={ink} strokeWidth="1.5" />
          ))}
          {Array.from({ length: 6 }).map((_, i) => (
            <ellipse key={"e" + i} cx="400" cy="-40" rx={120 + i * 110} ry={60 + i * 60} fill="none" stroke={ink} />
          ))}
          <path d="M400 150 c4 44 38 78 82 82 -44 4 -78 38 -82 82 -4-44-38-78-82-82 44-4 78-38 82-82Z" fill={light} />
        </g>
      )}
      {v === "night" && (
        <g>
          {Array.from({ length: 5 }).map((_, i) => (
            <rect key={i} x={60 + i * 140} y={200 - ((h >> i) % 5) * 30} width="110" height="600" fill="none" stroke={ink} strokeWidth="1.5" />
          ))}
          {Array.from({ length: 30 }).map((_, i) => (
            <rect key={"w" + i} x={75 + (i % 5) * 140 + ((i * 7) % 3) * 28} y={250 + Math.floor(i / 5) * 55} width="16" height="22" fill={(h >> (i % 24)) & 1 ? light : ink} opacity={(h >> (i % 24)) & 1 ? 0.8 : 1} />
          ))}
          <path d="M640 70 c2 22 19 39 41 41 -22 2-39 19-41 41 -2-22-19-39-41-41 22-2 39-19 41-41Z" fill={light} />
        </g>
      )}
      {v === "table" && (
        <g>
          <circle cx="400" cy="330" r="190" fill="none" stroke={ink} strokeWidth="2" />
          <circle cx="400" cy="330" r="120" fill="none" stroke={ink2} strokeWidth="1.5" />
          <circle cx={330 + (h % 60)} cy="300" r="42" fill={light} />
          <path d="M140 600 L260 470 M660 600 L540 470" stroke={ink} strokeWidth="2" />
          <path d="M600 160 v120 M620 160 v120 M640 160 v120" stroke={ink} strokeWidth="2" />
        </g>
      )}
    </svg>
  );
}
