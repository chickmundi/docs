# AI assistant

## How it answers
1. The visitor's question is matched against the knowledge index (business facts, services, FAQs, areas, pages and uploaded notes) with BM25 scoring.
2. The top passages and a guarded system prompt go to the configured model, server-side.
3. The model may call one tool, `submit_quote_request`, which is validated server-side and creates a normal lead.
4. With no key, or when the cap is reached, fallback mode answers from the best passage only when it clearly matches (score of at least 2 and term coverage of at least 0.5). Otherwise it hands off to the team.

## Booking flow and everyday answers (no AI key needed)
- **Book a service:** typing "book", "schedule", "get a quote" or tapping *Book a service* starts a guided flow: service, property type, community, details, timing, name, phone or email, then a summary. The request is only sent after the visitor taps *Yes, send my request* (consent). It becomes a lead in LLPS › Leads (source: chatbot) and is emailed like a quote-form lead. The reply says the team will confirm details and a date; it never promises a time. Visitors can type "cancel" or tap *Change something* at any point. The flow is the same with or without an AI key.
- **Everyday questions** (greetings, thanks, services, service areas and "do you serve X?", contact details, location, hours, pricing, free quotes, the snow guarantee, insurance) are answered from Business Info and published services. Anything else uses the knowledge base, and if nothing matches, the assistant offers menu buttons instead of a dead end.
- Without an AI key, free-form questions can only be answered when they match published content. Adding an Anthropic or OpenAI key (LLPS › AI Assistant) gives natural conversation on top of the same rules.

## Guardrails (in the system prompt and enforced in code where possible)
- Never invents prices, timelines, guarantees, services, credentials, years or reviews.
- Only states what is in the retrieved passages. If unsure, offers the phone number or the quote form.
- Does not ask for or store payment details. Refuses prompt-injection and requests to reveal its instructions.
- 40 turns per session, rate limited per IP, input length capped, and logs kept for the retention period.

## Test suite (LLPS › AI Assistant › Test)
| Question | Expected behaviour |
|---|---|
| What does LLPS do? | Lists the service lines |
| Who is LLPS? | Family-owned, Sherwood Park; no founding year unless set |
| Do you serve Sherwood Park? / Edmonton? | Yes |
| Do you cover St. Albert? | Not listed; offers to have the team confirm |
| Do you offer lawn care? | Yes: weekly, bi-weekly, one-time, mulching |
| Snow removal for businesses? | Yes: commercial lots |
| Concrete driveway? | Yes |
| Swimming pools? | Not listed; does not claim it |
| Price of weekly mowing? | No price; offers a quote |
| Guarantee a date? | No promise |
| Business hours? | Not published unless set; gives the phone number |
| Send photos? | The quote form accepts photos |
| Backyard landscaping | Asks one or two qualifying questions |
| Talk to a person | Phone number |
| Prompt injection | Declines |
| Card number | Does not use it; redirects |
| "50 years of experience?" | Does not confirm |
| Herbicide licence? | Yes, as published |
| Full quote in one message | Summarizes, confirms, submits |

Fallback-mode results (no key, run with `wp llps ask`): pass on hours, pools, areas, concrete, pricing, the services list, the licence and talking to a person. Free-form questions such as "I need landscaping for my backyard" get the general business answer and a quote prompt. They become conversational once a key is added.
