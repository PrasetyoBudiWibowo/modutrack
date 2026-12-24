"use client";

import { useId } from "react";
import SearchSelect, { type Option } from "@/src/components/ui/common/SearchSelect";

type Props = {
  options: Option[];
  value: string;
  onChange: (value: string) => void;
  placeholder?: string;
  disabled?: boolean;
  loading?: boolean;
  clearable?: boolean;
};

export default function PilihSelect(props: Props) {
  const id = useId();

  return <SearchSelect id={id} {...props} />;
}
