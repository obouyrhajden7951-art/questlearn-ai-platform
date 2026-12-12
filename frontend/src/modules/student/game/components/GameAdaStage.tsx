import React from 'react'
import { AnimatePresence, motion } from 'framer-motion'
import { Sparkles } from 'lucide-react'
import adaImage from '@/assets/characters/guide-female.png'

interface GameAdaStageProps {
  name: string
  message: string
  open: boolean
}

/**
 * Ada sur la scène : avatar à droite (cadré en buste) et bulle « Conseil Ada ».
 * Pour utiliser un autre visuel, remplacez src/assets/characters/guide-female.png.
 */
export const GameAdaStage: React.FC<GameAdaStageProps> = ({ name, message, open }) => (
  <>
    <img
      src={adaImage}
      alt={`${name}, guide IA`}
      draggable={false}
      className="absolute object-cover object-top pointer-events-none select-none"
      style={{
        left: '86.5%',
        top: '17%',
        width: '13%',
        height: '41%',
        filter: 'drop-shadow(0 6px 14px rgba(0,0,0,0.55))',
        maskImage: 'linear-gradient(to bottom, #000 82%, transparent 100%)',
        WebkitMaskImage: 'linear-gradient(to bottom, #000 82%, transparent 100%)',
      }}
    />

    <AnimatePresence>
      {open && (
        <motion.aside
          aria-label={`Conseil ${name}`}
          initial={{ opacity: 0, x: 14 }}
          animate={{ opacity: 1, x: 0 }}
          exit={{ opacity: 0, x: 14 }}
          transition={{ duration: 0.3, delay: 0.25 }}
          className="gl-glass absolute text-white"
          style={{ left: '71.5%', top: '27%', width: '17.6%', borderRadius: '1.3em', padding: '1.2em 1.3em' }}
        >
          <p className="flex items-center gap-[0.6em] font-bold text-amber-300 !text-amber-300 text-[1em] mb-[0.7em]">
            <Sparkles className="w-[1.3em] h-[1.3em]" />
            Conseil {name}
          </p>
          <p className="text-[0.95em] leading-snug !text-white/90">{message}</p>
        </motion.aside>
      )}
    </AnimatePresence>
  </>
)
