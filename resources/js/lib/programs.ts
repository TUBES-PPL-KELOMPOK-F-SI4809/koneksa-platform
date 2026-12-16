import type { Tone } from "@/lib/domain";

export type ProgramTarget = "umkm" | "mitra" | "both";

export type ProgramCard = {
  id: number;
  title: string;
  description: string;
  category: string | null;
  target_participant: ProgramTarget;
  status: "draft" | "published" | "closed";
  is_registration_open: boolean;
  registration_opens_at: string | null;
  registration_closes_at: string | null;
  starts_at?: string | null;
  ends_at?: string | null;
  location: string | null;
  quota: number;
  accepted_count: number;
  remaining_quota: number;
  my_application?: { status: string } | null;
};

export const TARGET_LABEL: Record<ProgramTarget, string> = {
  umkm: "UMKM",
  mitra: "Mitra Industri",
  both: "UMKM & Mitra Industri",
};

export function programStatus(p: Pick<ProgramCard, "status" | "is_registration_open">): { label: string; tone: Tone } {
  if (p.status === "closed") return { label: "Pendaftaran ditutup", tone: "error" };
  if (p.status === "draft") return { label: "Draf", tone: "neutral" };
  if (p.is_registration_open) return { label: "Pendaftaran dibuka", tone: "success" };
  return { label: "Terjadwal", tone: "info" };
}

export const APPLICATION_STATUS: Record<string, { label: string; tone: Tone }> = {
  pending: { label: "Menunggu review", tone: "warning" },
  accepted: { label: "Diterima", tone: "success" },
  confirmed: { label: "Terkonfirmasi hadir", tone: "success" },
  rejected: { label: "Ditolak", tone: "error" },
  declined: { label: "Menolak undangan", tone: "neutral" },
};

export const applicationStatus = (s: string) => APPLICATION_STATUS[s] ?? { label: s, tone: "neutral" as Tone };

export const quotaPercent = (p: Pick<ProgramCard, "quota" | "accepted_count">) =>
  !p.quota || p.quota <= 0 ? 0 : Math.min(100, Math.round((p.accepted_count / p.quota) * 100));

export const wib = (iso: string | null | undefined) =>
  iso
    ? `${new Date(iso).toLocaleString("id-ID", {
        timeZone: "Asia/Jakarta",
        day: "2-digit",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
      })} WIB`
    : "-";

export const shortDate = (iso: string | null | undefined) =>
  iso
    ? new Date(iso).toLocaleDateString("id-ID", { timeZone: "Asia/Jakarta", day: "2-digit", month: "short", year: "numeric" })
    : "-";
