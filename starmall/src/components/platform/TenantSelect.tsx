"use client";

import { Select } from "./ui";

export function TenantSelect({ tenants, defaultValue, label = "Enseigne" }: { tenants: { id: string; name: string }[]; defaultValue?: string | null; label?: string }) {
  return <Select name="tenant_id" label={label} defaultValue={defaultValue ?? ""} options={[{ value: "", label: "STAR MALL (opération du mall)" }, ...tenants.map((t) => ({ value: t.id, label: t.name }))]} />;
}
