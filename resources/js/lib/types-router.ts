import type { CollabType, PartnerKind, PartnershipStatus, ProposalStatus, AccountStage, OrgType } from "@/lib/domain";
import type {
  AccountDetailData,
  AccountListData,
  MonitoringSummaryData,
  Need,
  OrgDashboardData,
  OwnedOrg,
  Partnership,
  PartnershipDetailData,
  Product,
  Proposal,
  ProposalDetailData,
  PublicOrg,
} from "@/lib/types";

type Q<I, O> = { input: I; output: O };
type Id = { id: string };

/** Peta prosedur (nama endpoint referensi) → input & output, pengganti tipe router tRPC. */
export type Api = {
  organization: {
    mine: Q<void, OwnedOrg | null>;
    upsertProfile: Q<Record<string, unknown>, null>;
    setPublished: Q<{ published: boolean }, { status: "published" | "draft" }>;
  };
  product: {
    list: Q<{ status?: "active" | "archived" }, Product[]>;
    create: Q<Record<string, unknown>, null>;
    update: Q<Id & { data: Record<string, unknown> }, null>;
    setArchived: Q<Id & { archived: boolean }, Id & { archivedAt: string | null }>;
  };
  need: {
    list: Q<void, Need[]>;
    create: Q<Record<string, unknown>, null>;
    update: Q<Id & { data: Record<string, unknown> }, null>;
    setStatus: Q<Id & { status: "open" | "closed" }, Id & { status: "open" | "closed" }>;
  };
  directory: {
    mitra: Q<{ q?: string; supportType?: CollabType; partnerKind?: PartnerKind }, PublicOrg[]>;
  };
  proposal: {
    list: Q<{ box?: string | null; status?: ProposalStatus }, Proposal[]>;
    get: Q<Id, ProposalDetailData>;
    send: Q<Record<string, unknown>, Id>;
    respond: Q<Id & { decision: "accepted" | "rejected"; note?: string }, Id & { status: string; partnershipId: string | null }>;
    withdraw: Q<Id, Id>;
  };
  partnership: {
    dashboard: Q<void, OrgDashboardData>;
    list: Q<void, Partnership[]>;
    get: Q<Id, PartnershipDetailData>;
    proposeAgreement: Q<{ partnershipId: string } & Record<string, unknown>, Id & { version: number }>;
    approveAgreement: Q<Id & { version: number }, Id & { status: PartnershipStatus }>;
    addProgress: Q<{ partnershipId: string } & Record<string, unknown>, null>;
    requestCompletion: Q<{ partnershipId: string } & Record<string, unknown>, null>;
    approveCompletion: Q<Id, null>;
    rejectCompletion: Q<Id & { reason: string }, null>;
    cancel: Q<Id & { reason: string }, null>;
  };
  monitoring: {
    summary: Q<void, MonitoringSummaryData>;
    accounts: Q<{ q?: string; role?: OrgType; stage?: AccountStage }, AccountListData>;
    account: Q<{ userId: string }, AccountDetailData>;
    partnerships: Q<
      { q?: string; status?: PartnershipStatus; type?: CollabType; stalledOnly?: boolean; from?: string; to?: string },
      Partnership[]
    >;
    setVerified: Q<{ orgId: string; verified: boolean; note?: string }, null>;
    setAccountStatus: Q<{ userId: string; status: "enabled" | "disabled" }, { userId: string; accountStatus: "enabled" | "disabled" }>;
    remind: Q<{ partnershipId: string; message: string }, null>;
  };
  notification: { markRead: Q<{ ids?: string[] }, { ok: boolean }> };
  media: { upload: Q<{ data: string }, { url: string; width: number; height: number }> };
};

/** Alias kompatibel untuk tipe `RouterOutputs` tRPC yang dipakai komponen referensi. */
export type RouterOutputs = { [N in keyof Api]: { [P in keyof Api[N]]: Api[N][P] extends Q<any, infer O> ? O : never } };
export type RouterInputs = { [N in keyof Api]: { [P in keyof Api[N]]: Api[N][P] extends Q<infer I, any> ? I : never } };
