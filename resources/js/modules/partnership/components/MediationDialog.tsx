import { useState, type FormEvent } from "react";
import { router } from "@inertiajs/react";
import { LifeBuoy } from "lucide-react";
import { toast } from "sonner";
import { Field } from "@/components/koneksa/Field";
import { Button } from "@/components/ui/button";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  DialogTrigger,
} from "@/components/ui/dialog";
import { Textarea } from "@/components/ui/input";

/** FR-28.1: pihak bermitra meminta fasilitasi/mediasi Pemda atas kendala kerja sama. */
export function MediationDialog({ partnershipId }: { partnershipId: string }) {
  const [open, setOpen] = useState(false);
  const [text, setText] = useState("");
  const [error, setError] = useState<string | undefined>();
  const [pending, setPending] = useState(false);

  const submit = (e: FormEvent) => {
    e.preventDefault();
    router.post(
      `/proposals/${partnershipId}/mediation`,
      { issue_description: text },
      {
        preserveScroll: true,
        onStart: () => setPending(true),
        onFinish: () => setPending(false),
        onError: (errs) => setError(Object.values(errs)[0]),
        onSuccess: (page) => {
          const flash = (page.props as { flash?: { error?: string | null } }).flash;
          if (flash?.error) return;
          toast.success("Permintaan mediasi terkirim ke Pemda.");
          setText("");
          setError(undefined);
          setOpen(false);
        },
      },
    );
  };

  return (
    <Dialog open={open} onOpenChange={(o) => !pending && setOpen(o)}>
      <DialogTrigger asChild>
        <Button variant="ghost" size="sm">
          <LifeBuoy /> Minta mediasi Pemda
        </Button>
      </DialogTrigger>
      <DialogContent>
        <form onSubmit={submit} className="flex flex-col gap-4">
          <DialogHeader>
            <DialogTitle>Minta fasilitasi / mediasi</DialogTitle>
            <DialogDescription>
              Jelaskan kendala kerja sama. Petugas Pemda akan meninjau dan mencatat tindak lanjutnya.
            </DialogDescription>
          </DialogHeader>
          <Field id="med-issue" label="Deskripsi kendala" required error={error}>
            <Textarea
              id="med-issue"
              rows={5}
              required
              maxLength={5000}
              value={text}
              onChange={(e) => setText(e.target.value)}
              aria-invalid={!!error}
            />
          </Field>
          <DialogFooter>
            <Button type="button" variant="outline" onClick={() => setOpen(false)} disabled={pending}>
              Batal
            </Button>
            <Button type="submit" disabled={pending}>
              Kirim permintaan
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  );
}
