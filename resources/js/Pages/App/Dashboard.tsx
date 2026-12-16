import { Link } from "@inertiajs/react";
import { ArrowRight, Crown, Sparkles } from "lucide-react";
import { Card, CardContent } from "@/components/ui/card";
import ShellLayout from "@/layouts/ShellLayout";
import { OrgDashboard } from "@/modules/dashboard/OrgDashboard";

type Offerings = { published: number; draft: number; interest: number } | null;

/** KSA-198: ringkasan penawaran solusi digital Mitra (FR-18) di bawah dashboard kemitraan. */
function OfferingSummary({ o }: { o: NonNullable<Offerings> }) {
  return (
    <Card className="mt-6">
      <CardContent className="flex flex-wrap items-center gap-6">
        <div className="flex items-center gap-3">
          <span className="grid size-11 place-items-center rounded-xl bg-lightsecondary text-secondary">
            <Sparkles className="size-5" aria-hidden="true" />
          </span>
          <div>
            <p className="font-semibold text-ink">Solusi digital</p>
            <p className="text-sm text-ink-muted">Penawaran yang terlihat oleh UMKM</p>
          </div>
        </div>
        <dl className="flex flex-1 flex-wrap gap-6 text-sm">
          <div>
            <dt className="text-ink-muted">Terpublikasi</dt>
            <dd className="text-xl font-bold text-ink">{o.published}</dd>
          </div>
          <div>
            <dt className="text-ink-muted">Draf</dt>
            <dd className="text-xl font-bold text-ink">{o.draft}</dd>
          </div>
          <div>
            <dt className="text-ink-muted">Minat UMKM</dt>
            <dd className="text-xl font-bold text-ink">{o.interest}</dd>
          </div>
        </dl>
        <Link href="/mitra/offerings" className="inline-flex items-center gap-1 text-sm font-medium text-primary hover:underline">
          Kelola penawaran <ArrowRight className="size-4" aria-hidden="true" />
        </Link>
      </CardContent>
    </Card>
  );
}

export default function Dashboard({
  offerings,
  pendingVipInvitationsCount = 0,
}: {
  offerings?: Offerings;
  pendingVipInvitationsCount?: number;
}) {
  return (
    <ShellLayout title="Dashboard">
      {pendingVipInvitationsCount > 0 ? (
        <Link
          href="/my-invitations"
          className="mb-6 flex items-center gap-3 rounded-xl border border-secondary/30 bg-lightsecondary p-4 text-sm text-ink hover:border-secondary"
        >
          <Crown className="size-5 shrink-0 text-secondary" aria-hidden="true" />
          <span className="flex-1">
            Anda mendapat <strong>{pendingVipInvitationsCount} undangan VIP</strong> program Pemda yang menunggu konfirmasi.
          </span>
          <ArrowRight className="size-4" aria-hidden="true" />
        </Link>
      ) : null}
      <OrgDashboard />
      {offerings ? <OfferingSummary o={offerings} /> : null}
    </ShellLayout>
  );
}
