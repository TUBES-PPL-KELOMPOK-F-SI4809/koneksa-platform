import { Head, Link } from "@inertiajs/react";
import { Send } from "lucide-react";
import type { ReactNode } from "react";
import { Button } from "@/components/ui/button";
import AdaptiveLayout from "@/layouts/AdaptiveLayout";
import { useMaybeMe, type MeData } from "@/lib/me";
import type { UmkmProfile as UmkmProfileData } from "@/lib/types";
import { UmkmProfileView } from "@/modules/organization/UmkmProfileView";

function renderProposalCta(me: MeData | null, panelHref: string): ReactNode {
  if (me?.role === "mitra") {
    return (
      <Button asChild>
        <Link href={panelHref}>
          <Send /> Ajukan proposal di panel Mitra
        </Link>
      </Button>
    );
  }

  if (!me) {
    return (
      <Button asChild>
        <Link href={`/login?next=${panelHref}`}>
          Masuk sebagai Mitra untuk mengajukan kerja sama
        </Link>
      </Button>
    );
  }

  return null;
}

export default function UmkmProfile({ org }: { org: UmkmProfileData }) {
  const me = useMaybeMe();
  // Proposal hanya dikirim dari panel Mitra; halaman publik cukup mengantar ke sana.
  const panelHref = `/app/cari/${org.slug}`;
  const proposalCta = renderProposalCta(me, panelHref);

  return (
    <AdaptiveLayout title={org.name}>
      <Head>
        <meta name="description" content={org.description.slice(0, 160)} />
      </Head>
        <UmkmProfileView
          org={org}
          cta={proposalCta}
          crumbs={[
            { label: "Beranda", href: "/" },
            { label: "Direktori UMKM", href: "/umkm" },
            { label: org.name },
          ]}
        />
    </AdaptiveLayout>
  );
}
