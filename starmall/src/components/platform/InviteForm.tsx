"use client";

import { ActionForm, Field, Submit } from "./ui";
import { acceptInviteAction } from "@/app/actions/auth";

export function InviteForm({ token }: { token: string }) {
  return (
    <ActionForm action={acceptInviteAction.bind(null, token)}>
      <Field name="password" label="Choisissez un mot de passe" type="password" hint="10 caractères minimum, lettres et chiffres." autoComplete="new-password" required />
      <Field name="password2" label="Confirmez le mot de passe" type="password" autoComplete="new-password" required />
      <div>
        <Submit>Activer mon compte</Submit>
      </div>
    </ActionForm>
  );
}
