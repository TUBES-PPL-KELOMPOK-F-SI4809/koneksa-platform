// Konstanta domain KONEKSA (diporting dari server/src/shared/domain.ts referensi) ditambah
// pemetaan tampilan khusus web. Backend Laravel mengirim nilai dengan kunci yang sama.

export const CATEGORIES = [
  "Kuliner",
  "Fesyen",
  "Kriya",
  "Pertanian",
  "Kecantikan",
  "Jasa",
  "Teknologi",
  "Lainnya",
] as const;
export type Category = (typeof CATEGORIES)[number];

/** Jenis kerja sama: dipakai untuk kebutuhan UMKM, dukungan Mitra, proposal, dan kemitraan. */
export const COLLAB_TYPES = [
  "distribusi",
  "reseller",
  "private_label",
  "pendanaan",
  "pendampingan",
  "lainnya",
] as const;
export type CollabType = (typeof COLLAB_TYPES)[number];
export const COLLAB_TYPE_LABEL: Record<CollabType, string> = {
  distribusi: "Distribusi",
  reseller: "Reseller",
  private_label: "Private label",
  pendanaan: "Pendanaan",
  pendampingan: "Pendampingan",
  lainnya: "Lainnya",
};

export const PARTNER_KINDS = ["distributor", "ritel", "investor", "penyedia_layanan"] as const;
export type PartnerKind = (typeof PARTNER_KINDS)[number];
export const PARTNER_KIND_LABEL: Record<PartnerKind, string> = {
  distributor: "Distributor",
  ritel: "Ritel",
  investor: "Investor",
  penyedia_layanan: "Penyedia layanan",
};

export const ORG_TYPES = ["umkm", "mitra"] as const;
export type OrgType = (typeof ORG_TYPES)[number];

export const PROPOSAL_STATUSES = ["pending", "accepted", "rejected", "withdrawn"] as const;
export type ProposalStatus = (typeof PROPOSAL_STATUSES)[number];
export const PROPOSAL_STATUS_LABEL: Record<ProposalStatus, string> = {
  pending: "Menunggu respons",
  accepted: "Diterima",
  rejected: "Ditolak",
  withdrawn: "Ditarik",
};

/**
 * Status kemitraan. `ongoing` = berjalan (istilah FR-17.2 / baseline),
 * setara `active` pada dokumen KONEKSA Core.
 */
export const PARTNERSHIP_STATUSES = [
  "drafting",
  "awaiting_approval",
  "ongoing",
  "completion_requested",
  "completed",
  "cancelled",
] as const;
export type PartnershipStatus = (typeof PARTNERSHIP_STATUSES)[number];
export const PARTNERSHIP_STATUS_LABEL: Record<PartnershipStatus, string> = {
  drafting: "Penyusunan kesepakatan",
  awaiting_approval: "Menunggu persetujuan",
  ongoing: "Berjalan",
  completion_requested: "Konfirmasi selesai",
  completed: "Selesai",
  cancelled: "Dibatalkan",
};

/** Kemitraan `ongoing` tanpa aktivitas lebih lama dari ini dianggap macet (indikator Pemda). */
export const STALLED_DAYS = 14;

/** Jenis notifikasi dalam aplikasi; menghubungkan aktivitas antar role (UMKM, Mitra, Pemda). */
export const NOTIFICATION_KINDS = [
  // Untuk Pemda/Admin
  "account_registered",
  "org_onboarded",
  "org_published",
  "partnership_created",
  "partnership_started",
  "partnership_completed",
  "partnership_cancelled",
  // Untuk UMKM/Mitra
  "proposal_received",
  "proposal_accepted",
  "proposal_rejected",
  "proposal_withdrawn",
  "agreement_proposed",
  "agreement_approved",
  "progress_added",
  "completion_requested",
  "completion_approved",
  "completion_rejected",
  "org_verified",
  "org_unverified",
  "pemda_reminder",
] as const;
export type NotificationKind = (typeof NOTIFICATION_KINDS)[number];

/**
 * Tahap pelaku usaha di monitoring Pemda: akun terdaftar -> profil organisasi dibuat ->
 * profil terpublikasi -> terverifikasi administratif.
 */
export const ACCOUNT_STAGES = ["registered", "onboarded", "published", "verified"] as const;
export type AccountStage = (typeof ACCOUNT_STAGES)[number];
export const ACCOUNT_STAGE_LABEL: Record<AccountStage, string> = {
  registered: "Baru mendaftar",
  onboarded: "Profil draf",
  published: "Terpublikasi",
  verified: "Terverifikasi",
};

/** Jeda minimal antar pengingat Pemda untuk kemitraan yang sama. */
export const REMINDER_COOLDOWN_HOURS = 24;

export type Tone = "primary" | "secondary" | "success" | "warning" | "error" | "info" | "neutral";

export const PARTNERSHIP_TONE: Record<PartnershipStatus, Tone> = {
  drafting: "info",
  awaiting_approval: "warning",
  ongoing: "primary",
  completion_requested: "secondary",
  completed: "success",
  cancelled: "neutral",
};

export const PROPOSAL_TONE: Record<ProposalStatus, Tone> = {
  pending: "warning",
  accepted: "success",
  rejected: "error",
  withdrawn: "neutral",
};

export function partnershipLabel(s: PartnershipStatus) {
  return PARTNERSHIP_STATUS_LABEL[s];
}
export function proposalLabel(s: ProposalStatus) {
  return PROPOSAL_STATUS_LABEL[s];
}

/** Warna chart per status kemitraan (sesuai token MaterialM). */
export const PARTNERSHIP_CHART_COLOR: Record<PartnershipStatus, string> = {
  drafting: "var(--info)",
  awaiting_approval: "var(--warning)",
  ongoing: "var(--primary)",
  completion_requested: "var(--secondary)",
  completed: "var(--success)",
  cancelled: "var(--subtle)",
};

export const ACCOUNT_STAGE_TONE: Record<AccountStage, Tone> = {
  registered: "neutral",
  onboarded: "warning",
  published: "info",
  verified: "success",
};
