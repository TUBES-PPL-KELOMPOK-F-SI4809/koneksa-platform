import ShellLayout from "@/layouts/ShellLayout";
import { AccountDetail as AccountDetailView } from "@/modules/monitoring/AccountDetail";

export default function AccountDetail({ userId }: { userId: string }) {
  return (
    <ShellLayout title="Detail pelaku usaha">
      <AccountDetailView userId={userId} />
    </ShellLayout>
  );
}
