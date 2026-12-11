import { Star } from 'lucide-react'
import { cn } from '@/lib/utils'

export interface StarRatingProps {
  stars: number
  maxStars?: number
  size?: 'sm' | 'md' | 'lg'
  interactive?: boolean
  onChange?: (stars: number) => void
  className?: string
}

export const StarRating = ({
  stars,
  maxStars = 5,
  size = 'md',
  interactive = false,
  onChange,
  className,
}: StarRatingProps) => {
  const sizeStyles = {
    sm: 'w-3.5 h-3.5',
    md: 'w-4 h-4',
    lg: 'w-6 h-6',
  }

  return (
    <div className={cn('inline-flex items-center gap-1 select-none', className)}>
      {Array.from({ length: maxStars }).map((_, index) => {
        const starValue = index + 1
        const isFilled = starValue <= stars

        return (
          <button
            key={index}
            type="button"
            disabled={!interactive}
            onClick={() => interactive && onChange?.(starValue)}
            className={cn(
              'transition-transform',
              interactive && 'cursor-pointer hover:scale-110 active:scale-95'
            )}
          >
            <Star
              className={cn(
                sizeStyles[size],
                isFilled
                  ? 'fill-[#F59E0B] text-[#F59E0B] drop-shadow-sm'
                  : 'text-gray-300 dark:text-[#252D4A]'
              )}
            />
          </button>
        )
      })}
    </div>
  )
}
