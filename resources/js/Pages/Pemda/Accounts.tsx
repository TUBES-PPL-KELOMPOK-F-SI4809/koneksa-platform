import ShellLayout from "@/layouts/ShellLayout";
import { AccountsList } from "@/modules/monitoring/AccountsList";

export default function Accounts() {
  return (
    <ShellLayout title="Pelaku usaha">
      <AccountsList />
    </ShellLayout>
  );
}
