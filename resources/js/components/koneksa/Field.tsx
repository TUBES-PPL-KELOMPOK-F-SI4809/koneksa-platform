import type { ReactNode } from "react";
import { Label } from "@/components/ui/label";
import { cn } from "@/lib/utils";

function FieldMessage({ id, error, hint }: { id: string; error?: string; hint?: string }) {
  if (error) {
    return (
      <p id={`${id}-error`} role="alert" className="text-xs font-medium text-error">
        {error}
      </p>
    );
  }
  if (hint) {
    return <p className="text-xs text-ink-subtle">{hint}</p>;
  }
  return null;
}

/** Label + kontrol + pesan bantuan/error yang konsisten untuk semua form. */
export function Field({
  id,
  label,
  hint,
  error,
  required,
  className,
  children,
}: {
  id: string;
  label: string;
  hint?: string;
  error?: string;
  required?: boolean;
  className?: string;
  children: ReactNode;
}) {
  return (
    <div className={cn("flex flex-col gap-2", className)}>
      <Label htmlFor={id} className="text-sm font-semibold text-ink">
        {label}
        {required ? <span className="text-error">*</span> : null}
      </Label>
      {children}
      <FieldMessage id={id} error={error} hint={hint} />
    </div>
  );
}
