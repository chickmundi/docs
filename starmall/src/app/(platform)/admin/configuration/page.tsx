import { requireStaff } from "@/lib/auth";
import { getSettings } from "@/lib/services/settings";
import { listOutbox } from "@/lib/services/mailer";
import { aiConfigured } from "@/lib/services/assistant";
import { databasePath } from "@/lib/db";
import { saveSettingsAction } from "@/app/actions/admin";
import { ActionForm, Check, Submit } from "@/components/platform/ui";
import { MainHead, fmt } from "@/components/platform/Shell";

export const metadata = { title: "Configuration" };

export default async function Config() {
  await requireStaff("platform.settings");
  const f = getSettings().features;
  const outbox = listOutbox(30);
  return (
    <>
      <MainHead title="Configuration" lead="Réservé au super administrateur." />
      <div className="split">
        <section className="panel">
          <h2>Fonctionnalités</h2>
          <ActionForm action={saveSettingsAction.bind(null, "features")}>
            <Check name="assistant_enabled" label="STAR Assistant visible sur le site" defaultChecked={f.assistant_enabled} />
            <Check name="catalogue_default" label="Activer le catalogue produits par défaut pour les nouvelles enseignes" defaultChecked={f.catalogue_default} />
            <Check name="retailer_can_schedule" label="Les commerçants peuvent programmer des promotions à l'avance" defaultChecked={f.retailer_can_schedule} />
            <div>
              <Submit>Enregistrer</Submit>
            </div>
          </ActionForm>
        </section>
        <section className="panel">
          <h2>État du système</h2>
          <ul className="list-plain small">
            <li>Assistant : {aiConfigured() ? "modèle d'IA connecté (clé côté serveur)" : "mode règles (clé ou modèle d'IA non configuré) — réponses fondées sur les données du site"}</li>
            <li>Base de données : {databasePath()}</li>
            <li>Envoi d&apos;e-mails : aucun fournisseur configuré — les messages sont conservés dans la file ci-dessous.</li>
          </ul>
        </section>
      </div>
      <section className="panel">
        <h2>File d&apos;e-mails (outbox)</h2>
        {outbox.length ? (
          <table className="table">
            <thead>
              <tr>
                <th>Date</th>
                <th>Destinataire</th>
                <th>Objet</th>
              </tr>
            </thead>
            <tbody>
              {outbox.map((m) => (
                <tr key={m.id}>
                  <td>{fmt(m.created_at, true)}</td>
                  <td>{m.to_address}</td>
                  <td>
                    <details>
                      <summary>{m.subject}</summary>
                      <pre className="small" style={{ whiteSpace: "pre-wrap" }}>
                        {m.body}
                      </pre>
                    </details>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        ) : (
          <p className="muted">File vide.</p>
        )}
      </section>
    </>
  );
}
