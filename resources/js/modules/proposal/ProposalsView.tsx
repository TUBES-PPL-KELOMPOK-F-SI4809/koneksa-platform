import { Link } from "@inertiajs/react";
import { usePathname, useRouter, useSearchParams } from "@/lib/navigation";
import {
  ArrowDownLeft,
  ArrowRight,
  ArrowUpRight,
  BadgeCheck,
  Clock,
  FileText,
  Inbox,
  MapPin,
  Search,
  Send,
  Target,
  X,
  type LucideIcon,
} from "lucide-react";
import { EmptyState } from "@/components/koneksa/EmptyState";
import { OrgAvatar } from "@/components/koneksa/OrgAvatar";
import { PageHeader } from "@/components/koneksa/PageHeader";
import { ProposalActions } from "./components/ProposalActions";
import { StatusBadge } from "@/components/koneksa/StatusBadge";
import { Button } from "@/components/ui/button";
import { Skeleton } from "@/components/ui/skeleton";
import { Tabs, TabsList, TabsTrigger } from "@/components/ui/tabs";
import {
  COLLAB_TYPE_LABEL,
  PROPOSAL_STATUSES,
  PROPOSAL_TONE,
  proposalLabel,
  type OrgType,
  type ProposalStatus,
} from "@/lib/domain";
import { timeAgo } from "@/lib/format";
import { useMyOrg } from "@/lib/me";
import { intentProps } from "@/lib/query-cache";
import { usePrefetchProposal, type ProposalSummary } from "./queries";
import { useTRPC } from "@/lib/trpc/client";
import { cn } from "@/lib/utils";
import { useHydratedQuery } from "@/lib/hydration";

type Box = "inbox" | "outbox" | "all";

const BOX_VALUES: readonly Box[] = ["inbox", "outbox", "all"];

const HEADER_BY_MODE = {
  awaiting: {
    title: "Proposal menunggu keputusan",
    description:
      "Proposal masuk yang belum Anda jawab. Tinjau lalu terima atau tolak agar pengirim tidak menunggu lama.",
    tone: "secondary" as const,
    icon: Inbox,
    crumbs: [
      { label: "Dashboard", href: "/app" },
      { label: "Proposal", href: "/app/proposal" },
      { label: "Menunggu keputusan" },
    ],
  },
  all: {
    title: "Proposal Kolaborasi",
    description:
      "Hanya penerima yang dapat menerima atau menolak; pengirim dapat menarik proposal yang masih menunggu.",
    tone: "primary" as const,
    icon: undefined,
    crumbs: [{ label: "Dashboard", href: "/app" }, { label: "Proposal" }],
  },
};

const DISCOVER_TARGET: Record<OrgType, { href: string; label: string; emptyDescription: string }> = {
  umkm: {
    href: "/app/mitra",
    label: "Cari Mitra",
    emptyDescription:
      "Publikasikan kebutuhan agar Mitra menemukan Anda, atau kirim proposal langsung ke Mitra.",
  },
  mitra: {
    href: "/app/cari",
    label: "Cari UMKM",
    emptyDescription:
      "Cari UMKM berdasarkan kebutuhannya, lalu kirim proposal dari halaman profilnya.",
  },
};

const EMPTY_STATE_BY_BOX: Record<Box, { icon: LucideIcon; title: string }> = {
  inbox: { icon: Inbox, title: "Belum ada proposal masuk" },
  outbox: { icon: FileText, title: "Belum ada proposal terkirim" },
  all: { icon: FileText, title: "Belum ada proposal" },
};

const DIRECTION_BADGE = {
  inbox: {
    label: "Masuk",
    counterpartPrefix: "Dari",
    className: "bg-lightsuccess text-success-emphasis",
    Icon: ArrowDownLeft,
  },
  outbox: {
    label: "Terkirim",
    counterpartPrefix: "Kepada",
    className: "bg-lightprimary text-primary",
    Icon: ArrowUpRight,
  },
} as const;

function parseBoxParam(raw: string | null): Box {
  return BOX_VALUES.includes(raw as Box) ? (raw as Box) : "all";
}

function parseStatusParam(raw: string | null): ProposalStatus | undefined {
  return PROPOSAL_STATUSES.includes(raw as ProposalStatus)
    ? (raw as ProposalStatus)
    : undefined;
}

function statusPillClass(isActive: boolean, awaiting: boolean): string {
  if (!isActive) return "bg-card text-ink-muted shadow-card hover:text-primary";
  return awaiting ? "bg-secondary text-white" : "bg-primary text-white";
}

export function ProposalsView() {
  const orgType = useMyOrg().type;
  const trpc = useTRPC();
  const prefetch = usePrefetchProposal();
  const router = useRouter();
  const pathname = usePathname();
  const params = useSearchParams();
  const box = parseBoxParam(params.get("box"));
  const status = parseStatusParam(params.get("status"));
  const list = useHydratedQuery(trpc.proposal.list.queryOptions({ box, status }));

  const setParam = (k: string, v: string | null) => {
    const sp = new URLSearchParams(params.toString());
    if (v) sp.set(k, v);
    else sp.delete(k);
    router.replace(`${pathname}?${sp.toString()}`, { scroll: false });
  };

  // Dibuka dari kartu ungu "Proposal menunggu" di dashboard: tampilan antrean keputusan.
  const awaiting = box === "inbox" && status === "pending";

  return (
    <>
      <ProposalPageHeader awaiting={awaiting} orgType={orgType} />
      <ProposalFilters
        box={box}
        status={status}
        awaiting={awaiting}
        onBoxChange={(v) => setParam("box", v === "all" ? null : v)}
        onStatusChange={(s) => setParam("status", s ?? null)}
      />
      <ProposalListSection
        isLoading={list.isLoading}
        proposals={list.data}
        box={box}
        orgType={orgType}
        onPrefetch={prefetch}
      />
    </>
  );
}

function ProposalPageHeader({ awaiting, orgType }: { awaiting: boolean; orgType: OrgType }) {
  const mode = awaiting ? "awaiting" : "all";
  const config = HEADER_BY_MODE[mode];
  const discover = DISCOVER_TARGET[orgType];

  return (
    <PageHeader
      key={mode}
      title={config.title}
      description={config.description}
      tone={config.tone}
      icon={config.icon}
      crumbs={config.crumbs}
      actions={
        awaiting ? (
          <Button variant="outline" asChild>
            <Link href="/app/proposal" preserveScroll>
              <X /> Lihat semua
            </Link>
          </Button>
        ) : (
          <Button asChild>
            <Link href={discover.href}>
              <Send /> Kirim proposal baru
            </Link>
          </Button>
        )
      }
    />
  );
}

function ProposalFilters({
  box,
  status,
  awaiting,
  onBoxChange,
  onStatusChange,
}: {
  box: Box;
  status: ProposalStatus | undefined;
  awaiting: boolean;
  onBoxChange: (box: string) => void;
  onStatusChange: (status: ProposalStatus | undefined) => void;
}) {
  return (
    <div className="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
      <Tabs value={box} onValueChange={onBoxChange}>
        <TabsList>
          <TabsTrigger value="all">Semua</TabsTrigger>
          <TabsTrigger value="inbox">
            <ArrowDownLeft /> Masuk
          </TabsTrigger>
          <TabsTrigger value="outbox">
            <ArrowUpRight /> Keluar
          </TabsTrigger>
        </TabsList>
      </Tabs>
      <div
        className="flex scrollbar-none gap-2 overflow-x-auto"
        role="group"
        aria-label="Filter status"
      >
        {[undefined, ...PROPOSAL_STATUSES].map((s) => (
          <button
            key={s ?? "all"}
            onClick={() => onStatusChange(s)}
            aria-pressed={status === s}
            className={cn(
              "shrink-0 rounded-full px-3.5 py-1.5 text-xs font-semibold transition",
              statusPillClass(status === s, awaiting)
            )}
          >
            {s ? proposalLabel(s) : "Semua status"}
          </button>
        ))}
      </div>
    </div>
  );
}

function ProposalListSection({
  isLoading,
  proposals,
  box,
  orgType,
  onPrefetch,
}: {
  isLoading: boolean;
  proposals: ProposalSummary[] | undefined;
  box: Box;
  orgType: OrgType;
  onPrefetch: (id: string) => void;
}) {
  if (isLoading) {
    return (
      <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        {Array.from({ length: 6 }).map((_, i) => (
          <Skeleton key={i} className="h-64 rounded-xl" />
        ))}
      </div>
    );
  }

  if (!proposals?.length) {
    const empty = EMPTY_STATE_BY_BOX[box];
    const discover = DISCOVER_TARGET[orgType];
    return (
      <EmptyState
        icon={empty.icon}
        title={empty.title}
        description={discover.emptyDescription}
        action={
          <Button asChild variant="soft">
            <Link href={discover.href}>
              <Search /> {discover.label}
            </Link>
          </Button>
        }
      />
    );
  }

  return (
    <ul className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
      {proposals.map((p) => (
        <li key={p.id} className="min-w-0">
          <ProposalCard p={p} {...intentProps(() => onPrefetch(p.id))} />
        </li>
      ))}
    </ul>
  );
}

function ProposalDirectionBadge({ direction }: { direction: "inbox" | "outbox" }) {
  const { label, className, Icon } = DIRECTION_BADGE[direction];
  return (
    <span
      className={cn(
        "inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold",
        className
      )}
    >
      <Icon className="size-3.5" aria-hidden="true" />
      {label}
    </span>
  );
}

function ProposalMetaTags({ p }: { p: ProposalSummary }) {
  return (
    <div className="mt-4 mb-5 flex flex-wrap gap-1.5">
      <span className="rounded-full bg-lightprimary px-2.5 py-1 text-xs font-semibold text-brand-ink">
        {COLLAB_TYPE_LABEL[p.type]}
      </span>
      {p.region ? (
        <span className="inline-flex max-w-full items-center gap-1 rounded-full bg-muted px-2.5 py-1 text-xs font-medium text-ink-muted">
          <MapPin className="size-3 shrink-0" aria-hidden="true" />
          <span className="truncate">{p.region}</span>
        </span>
      ) : null}
      {p.durationMonths ? (
        <span className="rounded-full bg-muted px-2.5 py-1 text-xs font-medium text-ink-muted">
          {p.durationMonths} bulan
        </span>
      ) : null}
      {p.needTitle ? (
        <span className="inline-flex max-w-full items-center gap-1 rounded-full bg-muted px-2.5 py-1 text-xs font-medium text-ink-muted">
          <Target className="size-3 shrink-0" aria-hidden="true" />
          <span className="truncate">{p.needTitle}</span>
        </span>
      ) : null}
    </div>
  );
}

function ProposalCardFooter({
  proposal,
  counterpartName,
}: {
  proposal: ProposalSummary;
  counterpartName: string;
}) {
  return (
    <div className="mt-auto flex items-center justify-between gap-3 border-t border-hairline pt-4">
      <span className="inline-flex items-center gap-1 text-xs text-ink-subtle">
        <Clock className="size-3.5" aria-hidden="true" /> {timeAgo(proposal.createdAt)}
      </span>
      <div className="relative z-10 flex flex-wrap items-center justify-end gap-2">
        {proposal.status === "pending" ? (
          <ProposalActions
            id={proposal.id}
            direction={proposal.direction}
            status={proposal.status}
            counterpartName={counterpartName}
          />
        ) : (
          <span className="inline-flex items-center gap-1 text-xs font-semibold text-primary">
            Lihat detail <ArrowRight className="size-3.5" aria-hidden="true" />
          </span>
        )}
      </div>
    </div>
  );
}

/**
 * Kartu proposal: siapa pihak lawannya, arah & status, jenis kolaborasi, kebutuhan terkait,
 * dan cuplikan pesan — cukup untuk memutuskan tanpa membuka detail.
 */
function ProposalCard({
  p,
  ...linkProps
}: { p: ProposalSummary } & ReturnType<typeof intentProps>) {
  const counterpart = p.direction === "inbox" ? p.sender : p.receiver;
  const needsReply = p.direction === "inbox" && p.status === "pending";
  return (
    <article
      className={cn(
        "group relative flex h-full flex-col rounded-xl bg-card p-5 shadow-card transition-all duration-200 hover:-translate-y-1 hover:shadow-raised dark:border dark:border-hairline",
        needsReply && "ring-2 ring-warning/50"
      )}
    >
      <div className="flex items-center justify-between gap-2">
        <ProposalDirectionBadge direction={p.direction} />
        <StatusBadge tone={PROPOSAL_TONE[p.status]}>{proposalLabel(p.status)}</StatusBadge>
      </div>

      <div className="mt-4 flex items-center gap-3">
        <OrgAvatar name={counterpart?.name ?? "?"} logoUrl={counterpart?.logoUrl} />
        <div className="min-w-0">
          <p className="text-[11px] font-semibold tracking-wide text-ink-subtle uppercase">
            {DIRECTION_BADGE[p.direction].counterpartPrefix}{" "}
            {counterpart?.type === "umkm" ? "UMKM" : "Mitra"}
          </p>
          <p className="flex items-center gap-1 font-semibold text-ink">
            <span className="truncate">{counterpart?.name ?? "Organisasi"}</span>
            {counterpart?.verifiedAt ? (
              <BadgeCheck
                className="size-4 shrink-0 text-primary"
                aria-label="Terverifikasi administratif"
              />
            ) : null}
          </p>
          <p className="flex items-center gap-1 truncate text-xs text-ink-muted">
            <MapPin className="size-3 shrink-0" aria-hidden="true" />
            {counterpart?.city}
            {counterpart?.category ? ` · ${counterpart.category}` : ""}
          </p>
        </div>
      </div>

      <h3 className="mt-4 line-clamp-2 leading-snug font-semibold text-ink">
        <Link
          href={`/app/proposal/${p.id}`}
          {...linkProps}
          className="transition group-hover:text-primary after:absolute after:inset-0 after:rounded-xl focus-visible:outline-none"
        >
          {p.title}
        </Link>
      </h3>
      <p className="mt-1.5 line-clamp-3 text-sm leading-relaxed text-ink-muted">{p.message}</p>

      <ProposalMetaTags p={p} />
      <ProposalCardFooter
        proposal={p}
        counterpartName={counterpart?.name ?? "pihak lain"}
      />
    </article>
  );
}
