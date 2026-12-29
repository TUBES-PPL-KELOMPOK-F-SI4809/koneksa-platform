import { useRef, useState } from "react";
import { useMutation } from "@/lib/query";
import { ImageOff, ImageUp, Link2, Trash2 } from "lucide-react";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Tabs, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { errorMessage } from "@/lib/errors";
import {
  blobToBase64,
  compressImage,
  IMAGE_ACCEPT,
  ImageCompressError,
} from "./lib/image-compress";
import { useTRPC } from "@/lib/trpc/client";

function canPreview(value: string): boolean {
  if (/^\/storage\/(?:[a-z0-9_-]+\/)*[a-z0-9_.-]+\.(?:jpe?g|png|webp)$/i.test(value)) return true;
  try {
    const url = new URL(value);
    return url.protocol === "https:" && url.hostname.includes(".") && !url.username && !url.password;
  } catch {
    return false;
  }
}

function previewLabel(value: string, failed: boolean): string {
  if (failed) return "Pratinjau gambar tidak tersedia";
  return value.startsWith("/storage/") ? "Gambar terunggah" : value;
}

/** Input gambar dengan dua cara: tempel URL https atau unggah file (dikompres di browser). */
export function ImageInput({
  id,
  value,
  onChange,
  maxSide = 1280,
  invalid,
}: {
  id: string;
  value: string;
  onChange: (v: string) => void;
  maxSide?: number;
  invalid?: boolean;
}) {
  const trpc = useTRPC();
  const fileRef = useRef<HTMLInputElement>(null);
  const [mode, setMode] = useState<"url" | "file">(
    value.startsWith("/storage/") ? "file" : "url"
  );
  const [busy, setBusy] = useState(false);
  const [failedUrl, setFailedUrl] = useState<string | null>(null);
  const upload = useMutation(trpc.media.upload.mutationOptions());
  const validUrl = canPreview(value);
  const loadFailed = failedUrl === value;
  const previewError = Boolean(value) && (!validUrl || loadFailed);
  const previewErrorId = previewError ? `${id}-preview-error` : undefined;

  async function onFile(file: File | undefined) {
    if (!file) return;
    setBusy(true);
    try {
      const blob = await compressImage(file, maxSide);
      const res = await upload.mutateAsync({ data: await blobToBase64(blob) });
      onChange(res.url);
      toast.success("Gambar berhasil diunggah.");
    } catch (err) {
      toast.error(err instanceof ImageCompressError ? err.message : errorMessage(err));
    } finally {
      setBusy(false);
      if (fileRef.current) fileRef.current.value = "";
    }
  }

  return (
    <div className="flex flex-col gap-3">
      <Tabs value={mode} onValueChange={(v) => setMode(v as "url" | "file")}>
        <TabsList className="h-auto">
          <TabsTrigger value="url" className="h-8 px-3">
            <Link2 /> Tautan URL
          </TabsTrigger>
          <TabsTrigger value="file" className="h-8 px-3">
            <ImageUp /> Unggah file
          </TabsTrigger>
        </TabsList>
      </Tabs>
      {mode === "url" ? (
        <Input
          id={id}
          type="url"
          inputMode="url"
          value={value.startsWith("/storage/") ? "" : value}
          onChange={(e) => onChange(e.target.value)}
          placeholder="https://…"
          aria-invalid={invalid || previewError || undefined}
          aria-describedby={invalid ? `${id}-error` : previewErrorId}
        />
      ) : (
        <div className="flex flex-wrap items-center gap-3">
          <input
            ref={fileRef}
            id={id}
            type="file"
            accept={IMAGE_ACCEPT}
            className="sr-only"
            onChange={(e) => void onFile(e.target.files?.[0])}
          />
          <Button
            type="button"
            variant="outline"
            loading={busy}
            onClick={() => fileRef.current?.click()}
          >
            <ImageUp /> {busy ? "Mengunggah…" : "Pilih gambar"}
          </Button>
          <span className="text-xs text-ink-subtle">JPEG, PNG, atau WebP. Otomatis dikompres.</span>
        </div>
      )}
      {value ? (
        <div className="flex items-center gap-3 rounded-lg border border-hairline bg-muted/50 p-2">
          {validUrl && !loadFailed ? (
            /* eslint-disable-next-line @next/next/no-img-element -- pratinjau gambar pengguna */
            <img
              key={value}
              src={value}
              alt="Pratinjau"
              className="size-16 rounded-md object-cover"
              onError={() => setFailedUrl(value)}
              onLoad={() => setFailedUrl(null)}
            />
          ) : (
            <span
              aria-hidden="true"
              className="flex size-16 shrink-0 items-center justify-center rounded-md bg-muted text-ink-subtle"
            >
              <ImageOff className="size-5" />
            </span>
          )}
          <span className="min-w-0 flex-1 truncate text-xs text-ink-muted">
            {previewLabel(value, previewError)}
          </span>
          <Button
            type="button"
            variant="ghost"
            size="sm"
            onClick={() => onChange("")}
            aria-label="Hapus gambar"
          >
            <Trash2 />
          </Button>
        </div>
      ) : null}
      {previewError && !invalid ? (
        <p id={`${id}-preview-error`} role="alert" className="text-xs font-medium text-error">
          Gambar tidak dapat dimuat. Periksa tautannya atau unggah JPEG, PNG, atau WebP.
        </p>
      ) : null}
    </div>
  );
}
