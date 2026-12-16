import { useEffect, type ReactNode } from "react";
import { router } from "@inertiajs/react";
import { Toaster, toast } from "sonner";

/** Flash message Laravel (`success`/`error`) ditampilkan sebagai toast sonner seperti referensi. */
function FlashToasts() {
  useEffect(
    () =>
      router.on("success", (event) => {
        const flash = (
          event.detail.page.props as { flash?: { success?: string; error?: string; status?: string } }
        ).flash;
        if (flash?.success) toast.success(flash.success);
        // `status` modul Jira berupa kalimat; kode status bawaan auth (mis. "profile-updated") diabaikan.
        else if (flash?.status && flash.status.includes(" ")) toast.success(flash.status);
        if (flash?.error) toast.error(flash.error);
      }),
    [],
  );
  return null;
}

export function AppProviders({ children }: { children: ReactNode }) {
  return (
    <>
      {children}
      <FlashToasts />
      <Toaster richColors position="top-center" closeButton />
    </>
  );
}
