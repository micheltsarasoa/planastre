import { Button as ButtonPrimitive } from "@base-ui/react/button";
import { cva, type VariantProps } from "class-variance-authority";
import { cn } from "@/lib/utils";

// Primitive shadcn (Base UI) quasi par défaut ; la marque vit dans les jetons de globals.css.
// Pas de variante rouge : le rouge est réservé à « aucune personne » (CLAUDE.md, Interface).
const buttonVariants = cva(
  "inline-flex h-(--control-h) shrink-0 items-center justify-center gap-2 rounded-control px-3 text-sm font-medium whitespace-nowrap transition-colors disabled:pointer-events-none disabled:opacity-60 aria-pressed:bg-surface aria-pressed:font-semibold aria-[current=true]:bg-surface aria-[current=true]:font-semibold",
  {
    variants: {
      variant: {
        default: "bg-accent text-accent-fg hover:bg-accent-hover",
        secondary:
          "border border-line-strong bg-raised text-fg shadow-soft hover:bg-surface",
        ghost: "text-fg hover:bg-surface",
      },
    },
    defaultVariants: { variant: "default" },
  },
);

function Button({
  className,
  variant,
  ...props
}: ButtonPrimitive.Props & VariantProps<typeof buttonVariants>) {
  return (
    <ButtonPrimitive
      className={cn(buttonVariants({ variant }), className)}
      {...props}
    />
  );
}

export { Button, buttonVariants };
