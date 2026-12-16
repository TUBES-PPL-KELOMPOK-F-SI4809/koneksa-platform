import ShellLayout from "@/layouts/ShellLayout";
import { OrgTypeGate } from "@/lib/me";
import { ProductsView } from "@/modules/organization/ProductsView";

export default function Products() {
  return (
    <ShellLayout title="Produk">
      <OrgTypeGate type="umkm">
        <ProductsView />
      </OrgTypeGate>
    </ShellLayout>
  );
}
