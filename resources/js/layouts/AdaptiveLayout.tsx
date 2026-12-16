import type { ReactNode } from "react";
import { Head } from "@inertiajs/react";
import { useMaybeMe } from "@/lib/me";
import PublicLayout from "@/layouts/PublicLayout";
import ShellLayout from "@/layouts/ShellLayout";

/**
 * Halaman publik (direktori, program) tetap di AppShell sesuai role saat pengguna sudah login
 * (KSA-196); tamu melihatnya dengan header publik.
 */
export default function AdaptiveLayout({ title, children }: { title: string; children: ReactNode }) {
  const me = useMaybeMe();
  if (me) return <ShellLayout title={title}>{children}</ShellLayout>;
  return (
    <PublicLayout>
      <Head title={title} />
      <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6">{children}</div>
    </PublicLayout>
  );
}
