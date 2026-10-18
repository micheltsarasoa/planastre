import type { ComponentProps } from "react";
import { cn } from "@/lib/utils";

// Liste déroulante native (shadcn « native-select ») : clavier, lecteur d'écran et formulaire
// sans JavaScript. `control` (globals.css) = hauteur des boutons, contour à 3:1.
function NativeSelect({ className, ...props }: ComponentProps<"select">) {
  return (
    <select
      data-slot="native-select"
      className={cn("control min-w-0", className)}
      {...props}
    />
  );
}

export { NativeSelect };
