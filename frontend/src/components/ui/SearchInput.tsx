import React from 'react'
import { Input, type InputProps } from './Input'
import { Search, X } from 'lucide-react'

export interface SearchInputProps extends Omit<InputProps, 'type' | 'leftIcon'> {
  onClear?: () => void
}

export const SearchInput = React.forwardRef<HTMLInputElement, SearchInputProps>(
  ({ value, onClear, placeholder = 'Rechercher...', rightIcon, ...props }, ref) => {
    return (
      <Input
        ref={ref}
        type="search"
        value={value}
        placeholder={placeholder}
        leftIcon={<Search className="w-4 h-4" />}
        rightIcon={
          value && onClear ? (
            <button
              type="button"
              onClick={onClear}
              className="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 pointer-events-auto"
            >
              <X className="w-4 h-4" />
            </button>
          ) : (
            rightIcon
          )
        }
        {...props}
      />
    )
  }
)

SearchInput.displayName = 'SearchInput'
