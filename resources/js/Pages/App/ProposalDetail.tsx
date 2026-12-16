import { usePage } from "@inertiajs/react";
import ShellLayout from "@/layouts/ShellLayout";
import { ProposalDetail as ProposalDetailView } from "@/modules/proposal/ProposalDetail";

export default function ProposalDetail() {
  const { queryInputs } = usePage<{ queryInputs: Record<string, { id: string }> }>().props;
  const id = queryInputs["proposal.get"].id;
  return (
    <ShellLayout title="Detail proposal">
      <ProposalDetailView id={id} />
    </ShellLayout>
  );
}
