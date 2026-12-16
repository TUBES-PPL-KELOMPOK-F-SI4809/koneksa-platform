import ShellLayout from "@/layouts/ShellLayout";
import { ProposalsView } from "@/modules/proposal/ProposalsView";

export default function Proposals() {
  return (
    <ShellLayout title="Proposal">
      <ProposalsView />
    </ShellLayout>
  );
}
