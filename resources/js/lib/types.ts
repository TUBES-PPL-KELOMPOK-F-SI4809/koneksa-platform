import { usePage } from "@inertiajs/react";
import type {
  AccountStage,
  CollabType,
  NotificationKind,
  OrgType,
  PartnerKind,
  PartnershipStatus,
  ProposalStatus,
} from "@/lib/domain";
import type { SharedProps } from "@/lib/me";

/**
 * Bentuk data yang dikirim controller Laravel (App\Services\Koneksa\Presenter) ke halaman.
 * Menggantikan `RouterOutputs` tRPC pada referensi.
 */
export type OrgSummary = {
  id: string;
  type: OrgType;
  name: string;
  slug: string;
  category: string;
  city: string;
  logoUrl: string | null;
  status: "draft" | "published";
  verifiedAt: string | null;
};

export type PublicOrg = {
  id: string;
  type: OrgType;
  name: string;
  slug: string;
  category: string;
  city: string;
  description: string;
  logoUrl: string | null;
  partnerKind: PartnerKind | null;
  supportTypes: CollabType[];
  supportOffered: string | null;
  productionCapacity: string | null;
  foundedYear: number | null;
  verifiedAt: string | null;
};

export type PerformanceConfig = { showStats: boolean; showSales: boolean; showProducts: boolean };

/** FR-22.2: indikator performa yang diizinkan UMKM; null bila disembunyikan. */
export type PublicPerformance = {
  activeProducts: number | null;
  completedSales: number | null;
  completedPartnerships: number;
  joinedSince: string | null;
} | null;

export type OwnedOrg = PublicOrg & {
  address: string | null;
  contactPhone: string | null;
  performance?: PerformanceConfig | null;
  identityLocked?: boolean;
  status: "draft" | "published";
  createdAt: string | null;
  updatedAt: string | null;
};

export type Product = {
  variants?: { id: string; variant_key: string; selling_price: string; low_stock_threshold: number; stock_quantity: number; stock_status: "healthy" | "low" | "out" | "archived"; sku: string | null; size: string | null; color: string | null }[];
  id: string;
  orgId: string;
  name: string;
  priceIdr: number;
  unit: string;
  description: string;
  imageUrl: string | null;
  minOrderQty: number | null;
  wholesalePriceIdr: number | null;
  netContent: string | null;
  shelfLife: string | null;
  leadTimeDays: number | null;
  archivedAt: string | null;
  createdAt: string | null;
  updatedAt: string | null;
};

export type Need = {
  id: string;
  orgId: string;
  type: CollabType;
  title: string;
  description: string;
  volume: string | null;
  region: string | null;
  budget: string | null;
  deadline: string | null;
  status: "open" | "closed";
  createdAt: string | null;
  updatedAt: string | null;
};

export type DirectoryItem = PublicOrg & {
  openNeedTypes: CollabType[];
  productCount: number;
  coverUrl: string | null;
};

export type DirectoryResult = {
  total: number;
  page: number;
  pageSize: number;
  items: DirectoryItem[];
};

export type Facets = {
  categories: { value: string; count: number }[];
  cities: { value: string; count: number }[];
};

export type UmkmProfile = PublicOrg & { products: Product[]; needs: Need[]; performance?: PublicPerformance };

export type Track = { total: number; active: number; completed: number };

export type Proposal = {
  id: string;
  senderOrgId: string;
  receiverOrgId: string;
  needId: string | null;
  senderUserId: string;
  type: CollabType;
  title: string;
  message: string;
  region: string | null;
  volume: string | null;
  pricingTerms: string | null;
  durationMonths: number | null;
  targetStart: string | null;
  status: ProposalStatus;
  responseNote: string | null;
  respondedBy: string | null;
  respondedAt: string | null;
  createdAt: string;
  direction: "inbox" | "outbox";
  sender: OrgSummary | null;
  receiver: OrgSummary | null;
  needTitle: string | null;
};

export type ProposalDetailData = Proposal & {
  partnershipId: string | null;
  counterpart: (PublicOrg & { products: Product[]; needs: Need[]; partnerships: Track }) | null;
};

export type Partnership = {
  id: string;
  proposalId: string;
  umkmOrgId: string;
  mitraOrgId: string;
  type: CollabType;
  title: string;
  status: PartnershipStatus;
  currentVersion: number;
  completionRound: number;
  completionRequestedBy: string | null;
  lastActivityAt: string;
  startedAt: string | null;
  completedAt: string | null;
  cancelledAt: string | null;
  createdAt: string;
  umkm: OrgSummary | null;
  mitra: OrgSummary | null;
  progressPct: number;
  stalled: boolean;
};

export type AgreementVersion = {
  id: string;
  partnershipId: string;
  version: number;
  summary: string;
  scope: string;
  startDate: string;
  endDate: string;
  targets: string;
  createdByOrgId: string;
  createdBy: string;
  createdAt: string;
};

export type ProgressUpdate = {
  id: string;
  partnershipId: string;
  orgId: string;
  authorId: string;
  title: string;
  note: string;
  progressPct: number;
  createdAt: string;
};

export type TimelineEntry = {
  id: string;
  action: string;
  actorOrgId: string | null;
  actorRole: string | null;
  meta: Record<string, unknown> | null;
  createdAt: string;
};

export type PartnershipDetailData = Partnership & {
  versions: AgreementVersion[];
  approvals: { subject: "agreement" | "completion"; version: number; orgId: string; createdAt: string }[];
  progress: ProgressUpdate[];
  result: {
    summary: string;
    realization: string;
    declaredValueIdr: number;
    achievementStatus: AchievementStatus;
    achievementPercentage: number | null;
    createdAt: string | null;
    updatedAt: string | null;
  } | null;
  timeline: TimelineEntry[];
  viewer: { orgId: string | null; side: OrgType | null; readOnly: boolean };
};

export type AchievementStatus = "achieved" | "partial" | "not_achieved";

export const ACHIEVEMENT_LABEL: Record<AchievementStatus, string> = {
  achieved: "Target tercapai",
  partial: "Tercapai sebagian",
  not_achieved: "Belum tercapai",
};

export type DashboardTaskKind =
  | "approve_agreement"
  | "confirm_completion"
  | "draft_agreement"
  | "update_progress";

export type OrgDashboardData = {
  byStatus: Record<PartnershipStatus, number>;
  total: number;
  tasks: { kind: DashboardTaskKind; partnership: Partnership }[];
  recent: Partnership[];
};

export type NotificationItem = {
  id: string;
  kind: NotificationKind | string;
  title: string;
  body: string;
  link: string | null;
  readAt: string | null;
  createdAt: string;
};

export type AccountBase = {
  userId: string;
  name: string;
  email: string;
  role: OrgType;
  emailVerified: boolean;
  accountStatus: "enabled" | "disabled";
  registeredAt: string;
  stage: AccountStage;
};

export type AccountRow = AccountBase & { org: OrgSummary | null; partnerships: Track };

export type AccountListData = {
  stages: Partial<Record<AccountStage, number>>;
  items: AccountRow[];
};

export type AuditEntry = {
  id: string;
  action: string;
  actorOrgId: string | null;
  actorRole: string | null;
  meta: Record<string, unknown> | null;
  createdAt: string;
};

export type AccountDetailData = AccountBase & {
  phone: string | null;
  org: (OwnedOrg & { ownerUserId: string }) | null;
  products: { id: string; name: string; priceIdr: number; unit: string; archivedAt: string | null }[];
  needs: Need[];
  partnerships: Partnership[];
  proposals: { direction: "sent" | "received"; status: ProposalStatus; count: number }[];
  timeline: AuditEntry[];
};

export type MonitoringSummaryData = {
  orgs: {
    umkmTotal: number;
    umkmPublished: number;
    mitraTotal: number;
    mitraPublished: number;
    umkmVerified: number;
    mitraVerified: number;
    umkmByCategory: { category: string; count: number }[];
  };
  accounts: {
    byStage: { role: OrgType; stage: AccountStage; count: number }[];
    newLast7Days: number;
    latest: {
      userId: string;
      name: string;
      role: OrgType;
      registeredAt: string;
      stage: AccountStage;
      orgName: string | null;
    }[];
  };
  proposals: { status: ProposalStatus; count: number }[];
  partnerships: {
    byStatus: { status: PartnershipStatus; count: number }[];
    byType: { type: CollabType; count: number }[];
    stalledCount: number;
    monthly: { month: string; count: number }[];
    completedCount: number;
    declaredValueIdr: number;
  };
  verifications: { pending: number; approved: number; rejected: number };
  programs: { total: number; published: number; applications: number; pending: number; participants: number };
  mediationsOpen: number;
  stalled: Partnership[];
};

export type MitraItem = PublicOrg;

/** Props halaman Inertia beserta shared props. */
export function usePageProps<T>() {
  return usePage<SharedProps & T>().props;
}
