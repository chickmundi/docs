"use client";

import { useEffect, useRef, useState } from "react";
import { StarMark, CloseIcon, WhatsappIcon, PhoneIcon } from "../icons";
import type { Dict, Locale } from "@/lib/i18n";
import type { AssistantReply } from "@/lib/services/assistant";

type Msg = { role: "user" | "assistant"; content: string; reply?: AssistantReply };

export function Assistant({ locale, d }: { locale: Locale; d: Dict["assistant"] }) {
  const [open, setOpen] = useState(false);
  const [msgs, setMsgs] = useState<Msg[]>([{ role: "assistant", content: d.welcome }]);
  const [input, setInput] = useState("");
  const [busy, setBusy] = useState(false);
  const logRef = useRef<HTMLDivElement>(null);
  const inputRef = useRef<HTMLInputElement>(null);

  useEffect(() => {
    logRef.current?.scrollTo({ top: logRef.current.scrollHeight });
  }, [msgs, busy]);
  useEffect(() => {
    if (open) inputRef.current?.focus();
    const onKey = (e: KeyboardEvent) => e.key === "Escape" && setOpen(false);
    window.addEventListener("keydown", onKey);
    return () => window.removeEventListener("keydown", onKey);
  }, [open]);

  async function ask(question: string) {
    const q = question.trim();
    if (!q || busy) return;
    const history = msgs.slice(1).map((m) => ({ role: m.role, content: m.content }));
    setMsgs((m) => [...m, { role: "user", content: q }]);
    setInput("");
    setBusy(true);
    try {
      const res = await fetch("/api/v1/assistant", {
        method: "POST",
        headers: { "content-type": "application/json" },
        body: JSON.stringify({ message: q, locale, history }),
      });
      if (!res.ok) throw new Error(String(res.status));
      const reply = (await res.json()) as AssistantReply;
      setMsgs((m) => [...m, { role: "assistant", content: reply.answer, reply }]);
    } catch {
      setMsgs((m) => [...m, { role: "assistant", content: d.error }]);
    } finally {
      setBusy(false);
    }
  }

  if (!open)
    return (
      <button className="assistant-fab" onClick={() => setOpen(true)} aria-haspopup="dialog" data-testid="assistant-open">
        <StarMark />
        {d.name}
      </button>
    );

  return (
    <section className="assistant-panel" role="dialog" aria-modal="false" aria-label={d.name}>
      <header className="assistant-head">
        <StarMark />
        <strong>{d.name}</strong>
        <button onClick={() => setOpen(false)} aria-label={d.close}>
          <CloseIcon />
        </button>
      </header>
      <div className="assistant-log" ref={logRef} aria-live="polite" data-testid="assistant-log">
        {msgs.map((m, i) => (
          <div key={i} style={{ display: "grid", gap: "0.5rem" }}>
            <div className={`msg ${m.role === "user" ? "msg-user" : "msg-bot"}`}>{m.content}</div>
            {m.reply?.cards.length ? (
              <div className="msg-cards">
                {m.reply.cards.map((c, j) =>
                  c.kind === "store" ? (
                    <a key={j} className="msg-card" href={c.url} data-testid="assistant-store">
                      <strong>{c.name}</strong>
                      <span>
                        {c.category}
                        {c.location ? `, ${c.location}` : ""}
                      </span>
                    </a>
                  ) : c.kind === "promotion" ? (
                    <a key={j} className="msg-card" href={c.url}>
                      <strong>{c.title}</strong>
                      <span>
                        {c.store ? `${c.store}, ` : ""}
                        {locale === "fr" ? "jusqu'au" : "until"} {c.until}
                      </span>
                    </a>
                  ) : c.kind === "event" ? (
                    <a key={j} className="msg-card" href={c.url}>
                      <strong>{c.title}</strong>
                      <span>{c.date}</span>
                    </a>
                  ) : (
                    <a key={j} className="msg-card" href={c.url}>
                      <strong>{c.name}</strong>
                      <span>
                        {c.store}
                        {c.price ? `, ${c.price}` : ""}
                      </span>
                    </a>
                  ),
                )}
              </div>
            ) : null}
            {m.reply?.actions.length ? (
              <div className="msg-actions">
                {m.reply.actions.map((a, j) => (
                  <a key={j} className="btn btn-sm" href={a.url} {...(a.kind !== "phone" ? { target: "_blank", rel: "noopener noreferrer" } : {})}>
                    {a.kind === "whatsapp" ? <WhatsappIcon /> : a.kind === "phone" ? <PhoneIcon /> : null}
                    {a.label}
                  </a>
                ))}
              </div>
            ) : null}
          </div>
        ))}
        {msgs.length === 1 && (
          <div className="assistant-suggest">
            {d.suggestions.map((s) => (
              <button key={s} className="chip" onClick={() => ask(s)}>
                {s}
              </button>
            ))}
          </div>
        )}
        {busy && (
          <div className="msg msg-bot" aria-label="…">
            <span className="typing">
              <i />
              <i />
              <i />
            </span>
          </div>
        )}
      </div>
      <div>
        <form
          className="assistant-form"
          onSubmit={(e) => {
            e.preventDefault();
            ask(input);
          }}
        >
          <label htmlFor="assistant-input" className="sr-only">
            {d.placeholder}
          </label>
          <input id="assistant-input" ref={inputRef} value={input} onChange={(e) => setInput(e.target.value)} placeholder={d.placeholder} maxLength={500} autoComplete="off" />
          <button className="btn btn-primary btn-sm" disabled={busy || !input.trim()}>
            {d.send}
          </button>
        </form>
        <p className="assistant-foot">{d.disclaimer}</p>
      </div>
    </section>
  );
}
