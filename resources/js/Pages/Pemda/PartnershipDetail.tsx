import { usePage } from "@inertiajs/react";
import ShellLayout from "@/layouts/ShellLayout";
import { PartnershipDetail as PartnershipDetailView } from "@/modules/partnership/PartnershipDetail";

export default function PartnershipDetail() {
  const { queryInputs } = usePage<{ queryInputs: Record<string, { id: string }> }>().props;
  const id = queryInputs["partnership.get"].id;
  return (
    <ShellLayout title="Detail kemitraan">
      <PartnershipDetailView id={id} basePath="/pemda" />
    </ShellLayout>
  );
}
