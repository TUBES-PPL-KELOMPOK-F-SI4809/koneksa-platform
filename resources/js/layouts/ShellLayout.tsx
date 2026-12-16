import type { ReactNode } from "react";
import { Head } from "@inertiajs/react";
import { useMe } from "@/lib/me";
import { AppShell, type ShellVariant } from "@/modules/shell/AppShell";

/** Area aplikasi (UMKM/Mitra/Pemda): sidebar + topbar sesuai role pengguna. */
export default function ShellLayout({ title, children }: { title: string; children: ReactNode }) {
  const me = useMe();
  const variant: ShellVariant =
    me.role === "pemda" || me.role === "admin" ? "pemda" : (me.org?.type ?? (me.role as ShellVariant));
  return (
    <AppShell variant={variant}>
      <Head title={title} />
      {children}
    </AppShell>
  );
}
