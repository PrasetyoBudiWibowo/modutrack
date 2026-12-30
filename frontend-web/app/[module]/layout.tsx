import { ReactNode } from "react";
import ModuleLayout from "@/src/components/layouts/ModuleLayout";

export default function Layout({ children }: { children: ReactNode }) {
  return <ModuleLayout>{children}</ModuleLayout>;
}
