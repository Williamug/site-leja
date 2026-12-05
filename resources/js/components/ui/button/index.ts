import type { VariantProps } from "class-variance-authority"
import { cva } from "class-variance-authority"

export { default as Button } from "./Button.vue"

/**
 * SiteLedger buttons (Foundations · Buttons & fields): radius 2, height 36,
 * 30 for small. One primary (ink) button per view. Approve is `success` and
 * states the amount; Reject and Return use `destructive`. Hover turns an
 * outline border ink. Focus is the global 2px blue outline.
 */
export const buttonVariants = cva(
  "inline-flex items-center justify-center gap-2 whitespace-nowrap rounded border text-[13.5px] font-medium transition-colors cursor-pointer disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg:not([class*='size-'])]:size-4 shrink-0 [&_svg]:shrink-0",
  {
    variants: {
      variant: {
        default:
          "border-ink bg-ink text-on-ink hover:bg-ink/90",
        outline:
          "border-field bg-surface text-ink hover:border-ink",
        success:
          "border-approve bg-approve text-white hover:bg-approve-hover",
        destructive:
          "border-status-red-rule bg-surface text-status-red hover:border-status-red",
        secondary:
          "border-field bg-surface text-ink hover:border-ink",
        ghost:
          "border-transparent hover:bg-surface-hover",
        link: "border-transparent px-0 text-status-blue underline-offset-2 hover:text-link-hover hover:underline",
      },
      size: {
        "default": "min-h-9 px-3.5",
        "sm": "min-h-[30px] px-2.5 text-[13px]",
        "lg": "min-h-11 px-5",
        "icon": "size-9",
        "icon-sm": "size-[30px]",
        "icon-lg": "size-11",
      },
    },
    defaultVariants: {
      variant: "default",
      size: "default",
    },
  },
)
export type ButtonVariants = VariantProps<typeof buttonVariants>
