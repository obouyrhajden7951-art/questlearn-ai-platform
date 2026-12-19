import { useState, useRef, useEffect, useCallback } from 'react'
import { Bell, CheckCheck, AlertCircle, Award, Sparkles, UserPlus } from 'lucide-react'
import { cn } from '@/lib/utils'
import { apiClient, isMockEnabled } from '@/services/api'
import { useAuthStore } from '@/stores/useAuthStore'

export interface UserNotificationItem {
  idNotificationUser: number
  typeNotification: string
  titre: string
  message: string
  estLue: boolean
  dateCreation: string | null
}

export const NotificationPopover = () => {
  const { isAuthenticated } = useAuthStore()
  const [isOpen, setIsOpen] = useState(false)
  const [notifications, setNotifications] = useState<UserNotificationItem[]>([])
  const [unreadCount, setUnreadCount] = useState(0)
  const menuRef = useRef<HTMLDivElement>(null)

  const loadNotifications = useCallback(async () => {
    if (!isAuthenticated || isMockEnabled()) return
    try {
      const response = await apiClient.get<{
        notifications?: UserNotificationItem[]
        unreadCount?: number
      }>('/notifications')
      setNotifications(Array.isArray(response.data.notifications) ? response.data.notifications : [])
      setUnreadCount(Number(response.data.unreadCount ?? 0))
    } catch {
      /* ne pas bloquer l'interface si le polling échoue ponctuellement */
    }
  }, [isAuthenticated])

  useEffect(() => {
    void loadNotifications()
  }, [loadNotifications])

  useEffect(() => {
    const handleClickOutside = (event: MouseEvent) => {
      if (menuRef.current && !menuRef.current.contains(event.target as Node)) {
        setIsOpen(false)
      }
    }
    if (isOpen) {
      document.addEventListener('mousedown', handleClickOutside)
      void loadNotifications()
    }
    return () => document.removeEventListener('mousedown', handleClickOutside)
  }, [isOpen, loadNotifications])

  const markAsRead = async (id: number) => {
    try {
      await apiClient.patch(`/notifications/${id}/read`)
      setNotifications((prev) => prev.map((n) => (n.idNotificationUser === id ? { ...n, estLue: true } : n)))
      setUnreadCount((c) => Math.max(0, c - 1))
    } catch {
      /* ignoré */
    }
  }

  const markAllAsRead = async () => {
    try {
      await apiClient.post('/notifications/read-all')
      setNotifications((prev) => prev.map((n) => ({ ...n, estLue: true })))
      setUnreadCount(0)
    } catch {
      /* ignoré */
    }
  }

  const iconFor = (type: string) => {
    if (type === 'NOUVELLE_INSCRIPTION') return <UserPlus className="w-4 h-4 text-[#6366F1]" />
    if (type === 'COMPTE_VALIDE' || type === 'COMPTE_REACTIVE') return <Award className="w-4 h-4 text-[#10B981]" />
    if (type === 'COMPTE_REFUSE' || type === 'COMPTE_SUSPENDU') return <AlertCircle className="w-4 h-4 text-[#EF4444]" />
    return <Sparkles className="w-4 h-4 text-[#06B6D4]" />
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
              <span className="text-xs font-bold text-[#0F172A] dark:text-white uppercase tracking-wider">
                Notifications
              </span>
              {unreadCount > 0 && (
                <span className="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-[#EF4444]/15 text-[#EF4444]">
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
                <button
                  type="button"
                  key={item.idNotificationUser}
                  onClick={() => !item.estLue && void markAsRead(item.idNotificationUser)}
                  className={cn(
                    'p-3 flex items-start justify-between gap-3 transition-colors',
                    item.estLue ? 'opacity-70' : 'bg-[#2F6BFF]/5'
                  )}
                >
                  <div className="mt-0.5 shrink-0">{iconFor(item.typeNotification)}</div>
                  <div className="min-w-0 flex-1">
                    <p className="text-xs font-bold text-[#0F172A] dark:text-[#F8FAFC]">{item.titre}</p>
                    <p className="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">{item.message}</p>
                    {item.dateCreation && (
                      <span className="text-[10px] text-gray-400 mt-1 block">
                        {item.dateCreation.slice(0, 16).replace('T', ' ')}
                      </span>
                    )}
                  </div>
                </button>
              ))
            )}
          </div>
        </div>
      )}
    </div>
  )
}
