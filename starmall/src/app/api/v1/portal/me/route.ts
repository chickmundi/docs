import { apiActor, json, errorResponse } from "@/lib/api";
import { getOwnTenant } from "@/lib/services/tenants";
import { isRetailer } from "@/lib/rbac";

export async function GET(req: Request) {
  try {
    const a = await apiActor(req);
    return json({ data: { name: a.name, email: a.email, role: a.role, tenant: isRetailer(a) ? { id: a.tenantId, name: getOwnTenant(a).name } : null } });
  } catch (e) {
    return errorResponse(e);
  }
}
