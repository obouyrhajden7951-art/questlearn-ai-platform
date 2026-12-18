import { useState, useRef, useEffect } from 'react'
import { Bell, CheckCheck, AlertCircle, Award, Sparkles, X } from 'lucide-react'
import { cn } from '@/lib/utils'

export interface NotificationItem {
  id: string
  title: string
  message: string
  time: string
  type: 'alert' | 'reward' | 'ai'
  isRead: boolean
}

export const NotificationPopover = () => {
  const [isOpen, setIsOpen] = useState(false)
  const [notifications, setNotifications] = useState<NotificationItem[]>([
    {
      id: '1',
      title: 'Alerte Pédagogique (3 échecs)',
      message: 'Lucas Martin a échoué 3 fois sur le défi AES. Remédiation requise.',
      time: 'Il y a 10 min',
      type: 'alert',
      isRead: false,
    },
    {
      id: '2',
      title: 'Récompense débloquée',
      message: 'Alex Dupont a terminé la Salle 1 avec 5 étoiles intactes.',
      time: 'Il y a 1 heure',
      type: 'reward',
      isRead: false,
    },
    {
      id: '3',
      title: 'Diagnostic Ada IA',
      message: 'Analyse cognitive complétée pour le groupe Cyber 2026.',
      time: 'Il y a 2 heures',
      type: 'ai',
      isRead: true,
    },
  ])

  const menuRef = useRef<HTMLDivElement>(null)
  const unreadCount = notifications.filter((n) => !n.isRead).length

  useEffect(() => {
    const handleClickOutside = (event: MouseEvent) => {
      if (menuRef.current && !menuRef.current.contains(event.target as Node)) {
        setIsOpen(false)
      }
    }
    if (isOpen) document.addEventListener('mousedown', handleClickOutside)
    return () => document.removeEventListener('mousedown', handleClickOutside)
  }, [isOpen])

  const markAllAsRead = () => {
    setNotifications((prev) => prev.map((n) => ({ ...n, isRead: true })))
  }

  const removeNotification = (id: string) => {
    setNotifications((prev) => prev.filter((n) => n.id !== id))
  }

  return (
    <div ref={menuRef} className="relative inline-block">
      <button
        type="button"
        onClick={() => setIsOpen((prev) => !prev)}
        className="relative p-2 rounded-xl text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-[#1B2B5E] transition-colors cursor-pointer"
        aria-label="Centre de notifications"
      >
        <Bell className="w-5 h-5" />
        {unreadCount > 0 && (
          <span className="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-[#EF4444] text-white text-[10px] font-extrabold flex items-center justify-center ring-2 ring-[var(--color-bg)]">
            {unreadCount}
          </span>
        )}
      </button>

      {isOpen && (
        <div className="absolute right-0 mt-2 w-80 sm:w-96 bg-white dark:bg-[#0C1739] border border-[#E2E8F0] dark:border-[#1B2B5E] rounded-2xl shadow-2xl p-2 z-50 animate-in fade-in zoom-in-95 duration-150">
          <div className="flex items-center justify-between px-3 py-2 border-b border-[#E2E8F0] dark:border-[#1B2B5E]">
            <div className="flex items-center gap-2">
              <span className="text-xs font-bold text-[#0F172A] dark:text-white uppercase tracking-wider">Notifications</span>
              {unreadCount > 0 && (
                <span className="px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-[#EF4444]/15 text-[#EF4444]">
                  {unreadCount}
                </span>
              )}
            </div>
            {unreadCount > 0 && (
              <button
                onClick={markAllAsRead}
                className="text-[11px] font-semibold text-[#2F6BFF] hover:underline flex items-center gap-1 cursor-pointer"
              >
                <CheckCheck className="w-3 h-3" /> Tout marquer lu
              </button>
            )}
          </div>

          <div className="divide-y divide-[#E2E8F0] dark:divide-[#1B2B5E] max-h-72 overflow-y-auto">
            {notifications.length === 0 ? (
              <p className="p-6 text-center text-xs text-gray-400">Aucune notification</p>
            ) : (
              notifications.map((item) => (
                <div
                  key={item.id}
                  className={cn(
                    'p-3 flex items-start justify-between gap-3 transition-colors',
                    item.isRead ? 'opacity-70' : 'bg-[#2F6BFF]/5'
                  )}
                >
                  <div className="flex items-start gap-2.5">
                    <div className="mt-0.5">
                      {item.type === 'alert' && <AlertCircle className="w-4 h-4 text-[#EF4444]" />}
                      {item.type === 'reward' && <Award className="w-4 h-4 text-[#F59E0B]" />}
                      {item.type === 'ai' && <Sparkles className="w-4 h-4 text-[#06B6D4]" />}
                    </div>
                    <div>
                      <p className="text-xs font-bold text-[#0F172A] dark:text-[#F8FAFC]">{item.title}</p>
                      <p className="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">{item.message}</p>
                      <span className="text-[10px] text-gray-400 mt-1 block">{item.time}</span>
                    </div>
                  </div>
                  <button
                    onClick={() => removeNotification(item.id)}
                    className="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 p-1"
                  >
                    <X className="w-3 h-3" />
                  </button>
                </div>
              ))
            )}
          </div>
        </div>
      )}
    </div>
  )
}
