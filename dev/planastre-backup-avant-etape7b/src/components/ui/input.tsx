import { Input as InputPrimitive } from "@base-ui/react/input";
import { cn } from "@/lib/utils";

// Champ texte shadcn (Base UI). `control` (globals.css) = hauteur des boutons, contour à 3:1.
function Input({ className, ...props }: InputPrimitive.Props) {
  return (
    <InputPrimitive
      data-slot="input"
      className={cn(
        "control w-full min-w-0 placeholder:text-muted disabled:opacity-60",
        className,
      )}
      {...props}
    />
  );
}

export { Input };
