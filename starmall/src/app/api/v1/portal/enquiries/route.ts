import { apiActor, json, errorResponse } from "@/lib/api";
import { listEnquiries } from "@/lib/services/enquiries";

export async function GET(req: Request) {
  try {
    return json({ data: listEnquiries(await apiActor(req)) });
  } catch (e) {
    return errorResponse(e);
  }
}
